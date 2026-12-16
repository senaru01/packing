<?php

namespace App\Services;

use App\Enums\DeliveryStatus;
use App\Enums\HeaderMatchRule;
use App\Enums\PackingLine;
use App\Models\Delivery;
use App\Models\DeliveryHeader;
use App\Models\DeliveryHeaderPart;
use App\Models\DeliveryItem;
use App\Models\Part;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pengiriman export 7L: kanban header → tiap kanban child dicocokkan dengan label stok 7L
 * (label special hasil Packing 7L). Part sama = label konfirmasi OK & stok berkurang 1 label.
 * Isi header dicek dengan Master Header 7L; header otomatis selesai saat semua part wajib sudah OK.
 */
class DeliveryScanService
{
    public function __construct(private QrParser $parser) {}

    /**
     * Buka header baru, atau lanjutkan header yang masih terbuka (siapa pun operatornya).
     * Barcode header tidak unik (lot berbeda bisa ber-barcode sama), jadi header yang sudah selesai boleh dibuka lagi.
     * Part special tanpa header: kanban child-nya langsung discan di kolom header → 1 delivery untuk 1 kanban child.
     *
     * @throws ValidationException bila header tidak terdaftar di Master Header 7L dan bukan kanban part tanpa header
     */
    public function openHeader(User $user, string $headerRaw): Delivery
    {
        $headerRaw = mb_strtoupper(trim($headerRaw));
        $headerCode = mb_substr(str_replace(' ', '', $headerRaw), 0, 100);

        $master = DeliveryHeader::findForCode($headerCode);
        $standalonePart = $master ? null : $this->standalonePart($headerCode);

        $existing = Delivery::query()
            ->where('header_code', $headerCode)
            ->where('status', Delivery::STATUS_OPEN)
            ->latest('id')
            ->first();

        return $existing ?? Delivery::create([
            'user_id' => $user->id,
            'header_raw' => $headerRaw,
            'header_code' => $headerCode,
            'delivery_header_id' => $master?->id,
            'part_id' => $standalonePart?->id,
            'status' => Delivery::STATUS_OPEN,
        ]);
    }

    /**
     * Kanban child part special yang dikirim tanpa kanban header.
     *
     * @throws ValidationException bila QR bukan kanban header terdaftar maupun kanban part tanpa header
     */
    private function standalonePart(string $headerCode): Part
    {
        if ($key = DeliveryHeader::parseCode($headerCode)) {
            throw ValidationException::withMessages([
                'header' => "Header {$key['destination']} / {$key['case_code']} / Box {$key['box_no']} belum terdaftar di Master Header 7L. Hubungi Admin.",
            ]);
        }

        $part = $this->findKanbanPart($headerCode);

        if ($part?->ships_without_header) {
            return $part;
        }

        throw ValidationException::withMessages([
            'header' => $part
                ? "QR ini kanban child {$part->part_no}. Part ini wajib pakai kanban header: scan kanban header-nya dulu."
                : "QR {$headerCode} bukan kanban header 7L (format: 5007-1-811C-AR-C4-108) maupun kanban part tanpa header.",
        ]);
    }

    public function scan(Delivery $delivery, User $user, string $kanbanRaw, string $labelRaw): DeliveryItem
    {
        $kanbanRaw = mb_strtoupper(trim($kanbanRaw));
        // Isi QR label stok bisa mengandung huruf kecil (mis. unique STEP), jadi tidak di-uppercase.
        $labelRaw = trim($labelRaw);

        try {
            return DB::transaction(fn (): DeliveryItem => $this->record($delivery, $user, $kanbanRaw, $labelRaw));
        } catch (UniqueConstraintViolationException) {
            // Label yang sama discan bersamaan di dua stasiun: yang kalah dicatat sebagai sudah dikirim.
            return DB::transaction(fn (): DeliveryItem => $this->record($delivery, $user, $kanbanRaw, $labelRaw));
        }
    }

    private function record(Delivery $delivery, User $user, string $kanbanRaw, string $labelRaw): DeliveryItem
    {
        // Kunci baris header agar dua stasiun tidak sama-sama mengisi part yang sama.
        Delivery::query()->whereKey($delivery->id)->lockForUpdate()->first();

        $kanbanPart = $this->findKanbanPart($kanbanRaw);
        $master = $delivery->master?->loadMissing('parts');
        $standalonePartId = $delivery->part_id;

        $stockIn = StockMovement::query()
            ->with('part')
            ->where('type', StockMovement::TYPE_IN)
            ->whereIn('qr_content', array_unique([$labelRaw, mb_strtoupper($labelRaw)]))
            ->lockForUpdate()
            ->first();

        $status = $this->kanbanStatus($delivery, $kanbanPart) ?? match (true) {
            $stockIn === null => DeliveryStatus::UnknownLabel,
            $stockIn->part_id !== $kanbanPart->id => DeliveryStatus::Mismatch,
            $stockIn->shipment()->exists() => DeliveryStatus::AlreadyShipped,
            default => DeliveryStatus::Ok,
        };

        $item = $delivery->items()->create([
            'user_id' => $user->id,
            'part_id' => $kanbanPart?->id,
            'stock_movement_id' => $stockIn?->id,
            'status' => $status,
            'kanban_raw' => $kanbanRaw,
            'kanban_part_no' => $kanbanPart?->part_no ?? $this->guessPartNo($kanbanRaw),
            'label_raw' => $labelRaw,
            'label_part_no' => $stockIn?->part?->part_no ?? $this->guessPartNo($labelRaw),
            'qty' => $stockIn?->qty,
        ]);

        if ($status === DeliveryStatus::Ok) {
            $item->stockOut()->create([
                'part_id' => $stockIn->part_id,
                'source_movement_id' => $stockIn->id,
                'user_id' => $user->id,
                'type' => StockMovement::TYPE_OUT,
                'tag_no' => $stockIn->tag_no,
                'bags' => -1,
                'qty' => -$stockIn->qty,
                'qr_content' => $stockIn->qr_content,
                'note' => ($standalonePartId ? 'Kirim tanpa header ' : 'Kirim header ').$delivery->header_code,
            ]);

            // Tanpa header: 1 kanban child = 1 delivery, langsung selesai.
            if ($standalonePartId || ($master && $this->missingParts($delivery, $master)->isEmpty())) {
                $this->markCompleted($delivery, $user);
            }
        }

        return $item;
    }

    /**
     * Cek kanban child terhadap isi header (tanpa label stok). Null = kanban boleh dikirim.
     */
    public function kanbanStatus(Delivery $delivery, ?Part $kanbanPart): ?DeliveryStatus
    {
        $master = $delivery->master?->loadMissing('parts');
        $headerPart = $kanbanPart ? $master?->findPart($kanbanPart->part_no) : null;
        $standalonePartId = $delivery->part_id;

        return match (true) {
            $kanbanPart === null => DeliveryStatus::UnregisteredKanban,
            $master && $headerPart === null => DeliveryStatus::NotInHeader,
            $master && $this->isPartFulfilled($delivery, $master, $headerPart) => DeliveryStatus::HeaderPartDone,
            $standalonePartId && $kanbanPart->id !== $standalonePartId => DeliveryStatus::NotInHeader,
            $standalonePartId && $delivery->okItems()->exists() => DeliveryStatus::HeaderPartDone,
            default => null,
        };
    }

    /**
     * Kanban child baru discan: catat waktunya, supaya label stok baru boleh discan setelah jeda cek ilustrasi.
     */
    public function markKanbanScanned(Delivery $delivery, User $user, string $kanbanRaw): void
    {
        Cache::put($this->kanbanScanKey($delivery, $user), [
            'raw' => $this->normalizeKanban($kanbanRaw),
            'at' => now()->getTimestampMs(),
        ], now()->addHour());
    }

    /**
     * Sisa detik jeda cek ilustrasi sebelum label stok boleh discan (0 = boleh).
     * Hanya berlaku untuk kanban yang discan lewat layar (tercatat di markKanbanScanned).
     */
    public function remainingCheckSeconds(Delivery $delivery, User $user, string $kanbanRaw): int
    {
        $scan = Cache::get($this->kanbanScanKey($delivery, $user));

        if (! $scan || $scan['raw'] !== $this->normalizeKanban($kanbanRaw)) {
            return 0;
        }

        $elapsedMs = now()->getTimestampMs() - $scan['at'];

        return (int) max(0, ceil(Setting::deliveryMinCheckSeconds() - $elapsedMs / 1000));
    }

    private function kanbanScanKey(Delivery $delivery, User $user): string
    {
        return "delivery7l:kanban-scan:{$user->id}:{$delivery->id}";
    }

    private function normalizeKanban(string $kanbanRaw): string
    {
        return str_replace(' ', '', mb_strtoupper(trim($kanbanRaw)));
    }

    /**
     * Part ini sudah terpenuhi: rule OR = header sudah punya 1 kanban OK; rule AND = part ini sudah OK.
     */
    private function isPartFulfilled(Delivery $delivery, DeliveryHeader $master, DeliveryHeaderPart $headerPart): bool
    {
        $okPartNos = $this->okPartNos($delivery);

        if ($master->match_rule === HeaderMatchRule::Any) {
            return $okPartNos->isNotEmpty();
        }

        return $okPartNos->contains(fn (string $partNo): bool => $headerPart->matchesPartNo($partNo));
    }

    /**
     * Part master yang belum ada kanban child OK-nya (rule OR: kosong begitu 1 part OK).
     *
     * @return SupportCollection<int, DeliveryHeaderPart>
     */
    public function missingParts(Delivery $delivery, DeliveryHeader $master): SupportCollection
    {
        $okPartNos = $this->okPartNos($delivery);
        $parts = $master->loadMissing('parts')->parts;

        if ($master->match_rule === HeaderMatchRule::Any) {
            return $okPartNos->isNotEmpty() ? collect() : $parts->toBase();
        }

        return $parts->toBase()->reject(
            fn (DeliveryHeaderPart $part): bool => $okPartNos->contains(fn (string $partNo): bool => $part->matchesPartNo($partNo))
        )->values();
    }

    /**
     * @return SupportCollection<int, string>
     */
    private function okPartNos(Delivery $delivery): SupportCollection
    {
        return $delivery->okItems()->with('part')->get()->map(fn (DeliveryItem $item): ?string => $item->part?->part_no)->filter()->values();
    }

    /**
     * Kanban child dicari di master part 7L (TMMIN dock 7L). QR kanban child export "KBN…" memakai part no di posisinya;
     * format lain: kode kanban dulu, lalu part no di dalam QR.
     */
    public function findKanbanPart(string $kanbanRaw): ?Part
    {
        $parts = $this->export7lParts();

        // Kanban child export (KBN…): part no diambil dari posisinya, tidak ditebak dari isi QR.
        if ($childPartNo = $this->parser->parseChildKanban($kanbanRaw)) {
            return $parts->first(fn (Part $part): bool => mb_strtoupper($part->part_no) === $childPartNo);
        }

        $compact = str_replace(' ', '', $kanbanRaw);
        $candidates = $this->parser->tmminKanbanCandidates($kanbanRaw);

        foreach ($candidates as $candidate) {
            if ($part = $parts->firstWhere('kanban_code', $candidate)) {
                return $part;
            }
        }

        return $parts->first(fn (Part $part): bool => str_contains($compact, mb_strtoupper($part->part_no)))
            ?? $parts->first(fn (Part $part): bool => str_contains($compact, str_replace('-', '', mb_strtoupper($part->part_no))));
    }

    /**
     * @return Collection<int, Part>
     */
    private function export7lParts(): Collection
    {
        return Part::query()
            ->forLine(PackingLine::Export7l->partLine())
            ->where('is_active', true)
            ->where('dock', PackingScanService::EXPORT_7L_DOCK)
            ->get();
    }

    /**
     * Part no untuk ditampilkan saat tidak ditemukan: segmen ke-2 QR berformat "#", atau pola part no internal.
     */
    private function guessPartNo(string $raw): ?string
    {
        $raw = mb_strtoupper($raw);

        if ($childPartNo = $this->parser->parseChildKanban($raw)) {
            return $childPartNo;
        }

        if (str_contains($raw, '#')) {
            return mb_substr(explode('#', $raw)[1], 0, 30) ?: null;
        }

        return $this->parser->parseLabel($raw) ?? (mb_substr($raw, 0, 30) ?: null);
    }

    /**
     * Scan abnormal terakhir operator yang belum dibuka Admin.
     */
    public function activeLock(User $user): ?DeliveryItem
    {
        return DeliveryItem::query()
            ->whereBelongsTo($user)
            ->whereIn('status', DeliveryStatus::lockingStatuses())
            ->whereNull('unlocked_at')
            ->latest('id')
            ->first();
    }

    public function unlock(DeliveryItem $item, User $supervisor, ?string $note): void
    {
        $item->update([
            'unlocked_by' => $supervisor->id,
            'unlocked_at' => now(),
            'unlock_note' => $note,
        ]);
    }

    /**
     * @throws ValidationException bila belum ada kanban child OK, atau masih ada part Master Header yang belum dikirim
     */
    public function complete(Delivery $delivery, User $user): void
    {
        if (! $delivery->okItems()->exists()) {
            throw ValidationException::withMessages(['header' => 'Belum ada kanban child yang OK di header ini.']);
        }

        if ($delivery->master && ($missing = $this->missingParts($delivery, $delivery->master))->isNotEmpty()) {
            throw ValidationException::withMessages([
                'header' => 'Header belum lengkap, part belum dikirim: '.$missing->pluck('part_no')->implode(', ').'.',
            ]);
        }

        $this->markCompleted($delivery, $user);
    }

    private function markCompleted(Delivery $delivery, User $user): void
    {
        $delivery->update([
            'status' => Delivery::STATUS_COMPLETED,
            'completed_by' => $user->id,
            'completed_at' => now(),
        ]);
    }
}
