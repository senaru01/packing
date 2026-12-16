<?php

namespace App\Http\Controllers;

use App\Enums\DeliveryStatus;
use App\Enums\HeaderMatchRule;
use App\Models\Delivery;
use App\Models\DeliveryHeaderPart;
use App\Models\DeliveryItem;
use App\Models\LabelPrint;
use App\Models\Part;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\DeliveryScanService;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Pengiriman export 7L: scan kanban header, lalu tiap kanban child + label stok 7L.
 */
class DeliveryController extends Controller
{
    public function __construct(private DeliveryScanService $deliveries) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $lock = $this->deliveries->activeLock($user);

        // Lanjutkan header terbuka milik operator ini (mis. setelah refresh / ganti shift).
        $delivery = $lock?->delivery ?? Delivery::query()
            ->whereBelongsTo($user)
            ->where('status', Delivery::STATUS_OPEN)
            ->latest('id')
            ->first();

        return view('delivery.index', [
            'user' => $user,
            'delivery' => $delivery ? $this->presentDelivery($delivery) : null,
            'lock' => $lock ? $this->presentItem($lock->load('part', 'stockIn')) : null,
            'todayCount' => $this->todayCount($user),
        ]);
    }

    public function header(Request $request): JsonResponse
    {
        $validated = $request->validate(
            ['header' => ['required', 'string', 'max:255']],
            ['header.required' => 'Scan QR Kanban Header terlebih dahulu.'],
        );

        $delivery = $this->deliveries->openHeader($request->user(), $validated['header']);

        // Kanban special tanpa header: kanban child = QR yang baru discan, jeda cek ilustrasi mulai dari sini.
        if ($delivery->isWithoutHeader()) {
            $this->deliveries->markKanbanScanned($delivery, $request->user(), $delivery->header_raw);
        }

        return response()->json([
            'message' => $this->openMessage($delivery),
            'delivery' => $this->presentDelivery($delivery),
        ]);
    }

    /**
     * Kanban child discan (sebelum label stok): tampilkan gambar part dari Master Part untuk dicek operator,
     * dan beri tahu bila part bukan isi header / sudah ready. Waktu scan dicatat untuk jeda cek ilustrasi.
     */
    public function kanban(Request $request, Delivery $delivery): JsonResponse
    {
        $validated = $request->validate(
            ['kanban' => ['required', 'string', 'max:255']],
            ['kanban.required' => 'Scan QR Kanban child terlebih dahulu.'],
        );

        abort_unless($delivery->isOpen(), 422, "Header {$delivery->header_code} sudah selesai.");

        $part = $this->deliveries->findKanbanPart(mb_strtoupper(trim($validated['kanban'])));
        $status = $this->deliveries->kanbanStatus($delivery, $part);

        if ($status !== DeliveryStatus::HeaderPartDone) {
            $this->deliveries->markKanbanScanned($delivery, $request->user(), $validated['kanban']);
        }

        return response()->json([
            'status' => $status?->value ?? 'ok',
            'message' => match ($status) {
                null => 'Cek barang sesuai ilustrasi, lalu scan label stok 7L.',
                DeliveryStatus::HeaderPartDone => $this->readyMessage($delivery, $part->part_no),
                DeliveryStatus::NotInHeader => "Part {$part->part_no} BUKAN ISI HEADER / KANBAN SPECIAL INI! Cek kembali barang.",
                default => 'Kanban child bukan part export 7L (cek dock 7L di Master Part TMMIN).',
            },
            'part' => $part ? $this->presentPart($part) : null,
            'min_check_seconds' => Setting::deliveryMinCheckSeconds(),
        ]);
    }

    public function scan(Request $request, Delivery $delivery): JsonResponse
    {
        $validated = $request->validate([
            'kanban' => ['required', 'string', 'max:255'],
            'label' => ['required', 'string', 'max:255'],
        ], [
            'kanban.required' => 'Scan QR Kanban child terlebih dahulu.',
            'label.required' => 'Scan QR Label stok 7L terlebih dahulu.',
        ]);

        $user = $request->user();

        if ($lock = $this->deliveries->activeLock($user)) {
            return response()->json([
                'locked' => true,
                'message' => 'Stasiun terkunci karena abnormal. Hubungi Admin untuk membuka kunci.',
                'item' => $this->presentItem($lock->load('part', 'stockIn')),
            ], 423);
        }

        abort_unless($delivery->isOpen(), 422, "Header {$delivery->header_code} sudah selesai.");

        if ($wait = $this->deliveries->remainingCheckSeconds($delivery, $user, $validated['kanban'])) {
            return response()->json([
                'too_fast' => true,
                'message' => "Pastikan cek part sesuai ilustrasi sebelum scan label. Tunggu {$wait} detik lagi.",
            ], 422);
        }

        $item = $this->deliveries->scan($delivery, $user, $validated['kanban'], $validated['label']);
        $item->load('part', 'stockIn');

        $delivery->refresh();

        return response()->json([
            'locked' => $item->isLocked(),
            'completed' => ! $delivery->isOpen(),
            'message' => $this->message($item).match (true) {
                $delivery->isOpen() => '',
                $delivery->isWithoutHeader() => ' Kanban special tanpa header selesai, label konfirmasi dicetak.',
                default => " Header {$delivery->header_code} LENGKAP, packing selesai. Label konfirmasi dicetak.",
            },
            'item' => $this->presentItem($item, withStock: true),
            'delivery' => $this->presentDelivery($delivery),
            'today_count' => $this->todayCount($user),
        ]);
    }

    public function complete(Request $request, Delivery $delivery): JsonResponse
    {
        abort_unless($delivery->isOpen(), 422, "Header {$delivery->header_code} sudah selesai.");

        $this->deliveries->complete($delivery, $request->user());

        return response()->json([
            'message' => "Header {$delivery->header_code} selesai: {$delivery->okItems()->count()} kanban child terkirim.",
        ]);
    }

    /**
     * Buka kunci abnormal pengiriman dengan NIK + PIN Admin (sama seperti packing).
     */
    public function unlock(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nik' => ['required', 'string'],
            'pin' => ['required', 'string'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'nik.required' => 'NIK Admin wajib diisi.',
            'pin.required' => 'PIN wajib diisi.',
        ]);

        $supervisor = User::findUnlocker($validated['nik'], $validated['pin']);

        if (! $supervisor) {
            return response()->json(['message' => 'NIK / PIN Admin salah.'], 422);
        }

        if ($lock = $this->deliveries->activeLock($request->user())) {
            $this->deliveries->unlock($lock, $supervisor, $validated['note'] ?? null);
        }

        return response()->json(['message' => "Kunci dibuka oleh {$supervisor->name}."]);
    }

    /**
     * Cetak ulang dari 1 kanban child (riwayat scan / Report 7L) = label gabungan header-nya.
     */
    public function label(Request $request, DeliveryItem $item): View
    {
        abort_unless($item->status === DeliveryStatus::Ok, 404);

        return $this->headerLabel($request, $item->delivery);
    }

    /**
     * 1 label konfirmasi per kanban header (ditempel di kanban header): semua kanban child OK dalam box export yang sama.
     */
    public function headerLabel(Request $request, Delivery $delivery): View
    {
        $items = $delivery->okItems()->with('part', 'user', 'stockIn')->oldest('id')->get();

        abort_if($items->isEmpty(), 404);
        abort_unless(
            $delivery->user_id === $request->user()->id
                || $items->contains('user_id', $request->user()->id)
                || Gate::allows('view-report'),
            403,
        );

        $autoPrint = $request->boolean('print', true);

        if ($autoPrint) {
            $delivery->okItems()->increment('print_count', 1, ['printed_at' => now()]);
            LabelPrint::recordDelivery($request->user(), $delivery, $items);
        }

        return view('label.delivery', [
            'delivery' => $delivery->load('completer'),
            'items' => $items,
            'qr' => (new QRCode(new QROptions(['eccLevel' => EccLevel::M, 'quietzoneSize' => 1])))->render($delivery->confirmationQrContent($items)),
            'autoPrint' => $autoPrint,
        ]);
    }

    /**
     * Jumlah kanban child OK yang dikirim operator hari ini.
     */
    private function todayCount(User $user): int
    {
        return DeliveryItem::query()
            ->whereBelongsTo($user)
            ->where('status', DeliveryStatus::Ok)
            ->whereDate('created_at', today())
            ->count();
    }

    private function message(DeliveryItem $item): string
    {
        return match ($item->status) {
            DeliveryStatus::Ok => "OK — {$item->part->part_no} cocok, stok 7L −1 label.",
            DeliveryStatus::Mismatch => "KANBAN ({$item->kanban_part_no}) DAN LABEL STOK ({$item->label_part_no}) BERBEDA! Cek kembali barang.",
            DeliveryStatus::UnregisteredKanban => 'Kanban child bukan part export 7L (cek dock 7L di Master Part TMMIN).',
            DeliveryStatus::UnknownLabel => 'Label ini tidak ada di stok 7L. Scan label special hasil Packing Export 7L.',
            DeliveryStatus::AlreadyShipped => 'Label stok ini sudah pernah dikirim. Ambil label / kantong lain.',
            DeliveryStatus::NotInHeader => "PART {$item->kanban_part_no} BUKAN ISI HEADER / KANBAN SPECIAL INI! Cek kembali barang.",
            DeliveryStatus::HeaderPartDone => $this->readyMessage($item->delivery, $item->kanban_part_no),
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function presentDelivery(Delivery $delivery): array
    {
        $items = $delivery->items()->with('part', 'stockIn')->latest('id')->get();
        $okItems = $items->where('status', DeliveryStatus::Ok);

        return [
            'id' => $delivery->id,
            'header_code' => $delivery->header_code,
            'opened_at' => $delivery->created_at->format('d M Y H:i'),
            'without_header' => $delivery->isWithoutHeader(),
            'standalone_part' => $delivery->standalonePart ? $this->presentPart($delivery->standalonePart) : null,
            'min_check_seconds' => Setting::deliveryMinCheckSeconds(),
            'label_url' => $delivery->isOpen() ? null : route('delivery.header-label', $delivery),
            'cycle_time' => (int) $okItems->max(fn (DeliveryItem $item): int => (int) ($item->part?->cycle_time_seconds ?? 0)),
            'standalone_kanban' => $delivery->isWithoutHeader() ? $delivery->header_raw : null,
            'master' => $this->presentMaster($delivery, $okItems),
            'scan_url' => route('delivery.scan', $delivery),
            'kanban_url' => route('delivery.kanban', $delivery),
            'complete_url' => route('delivery.complete', $delivery),
            'ok_count' => $okItems->count(),
            'ok_qty' => (int) $okItems->sum('qty'),
            'ng_count' => $items->count() - $okItems->count(),
            'parts' => $okItems->groupBy('part_id')->map(fn ($partItems): array => [
                'part_no' => $partItems->first()->part?->part_no,
                'part_name' => $partItems->first()->part?->part_name,
                'labels' => $partItems->count(),
                'qty' => (int) $partItems->sum('qty'),
            ])->values(),
            'items' => $items->take(50)->map(fn (DeliveryItem $item): array => $this->presentItem($item))->values(),
        ];
    }

    /**
     * Kanban child part yang sudah OK discan lagi: sebutkan part itu dan part berikutnya yang harus discan.
     */
    private function readyMessage(Delivery $delivery, ?string $partNo): string
    {
        $remaining = $delivery->master
            ? $this->deliveries->missingParts($delivery, $delivery->master)->pluck('part_no')
            : collect();

        return "Kanban part {$partNo} sudah ready. ".($remaining->isNotEmpty()
            ? 'Silakan scan kanban untuk item selanjutnya: '.$remaining->implode(', ').'.'
            : 'Semua item di header ini sudah lengkap.');
    }

    /**
     * @return array{part_no: string, part_name: ?string, illustration_url: ?string}
     */
    private function presentPart(Part $part): array
    {
        return [
            'part_no' => $part->part_no,
            'part_name' => $part->part_name,
            // Path relatif: gambar tetap tampil walau stasiun membuka aplikasi lewat host/port selain APP_URL.
            'illustration_url' => $part->illustration ? parse_url($part->illustrationUrl(), PHP_URL_PATH) : null,
        ];
    }

    private function openMessage(Delivery $delivery): string
    {
        if ($part = $delivery->standalonePart) {
            return "Kanban special {$part->part_no} (tanpa header) diterima. Scan label stok 7L untuk konfirmasi.";
        }

        $master = $delivery->master;
        $parts = $master?->parts->pluck('part_no')->implode($master->match_rule === HeaderMatchRule::Any ? ' ATAU ' : ', ');

        return ($delivery->wasRecentlyCreated ? "Header {$delivery->header_code} dibuka" : "Melanjutkan header {$delivery->header_code}")
            .($parts ? " — isi: {$parts}." : '.');
    }

    /**
     * Isi Master Header beserta tanda part yang sudah OK.
     *
     * @param  Collection<int, DeliveryItem>  $okItems
     * @return array<string, mixed>|null
     */
    private function presentMaster(Delivery $delivery, Collection $okItems): ?array
    {
        if ($part = $delivery->standalonePart) {
            $done = $okItems->isNotEmpty();

            return [
                'caption' => 'Tanpa kanban header (part special)',
                'rule' => 'standalone',
                'rule_label' => '1 kanban child',
                'note' => null,
                'required' => 1,
                'done' => (int) $done,
                'parts' => [['part_no' => $part->part_no, 'part_name' => $part->part_name, 'done' => $done]],
            ];
        }

        $master = $delivery->master?->loadMissing('parts');

        if (! $master) {
            return null;
        }

        $okPartNos = $okItems->map(fn (DeliveryItem $item): ?string => $item->part?->part_no)->filter();
        $parts = $master->parts->map(fn (DeliveryHeaderPart $part): array => [
            'part_no' => $part->part_no,
            'part_name' => $part->part_name,
            'done' => $okPartNos->contains(fn (string $partNo): bool => $part->matchesPartNo($partNo)),
        ]);
        $doneCount = $parts->where('done', true)->count();

        return [
            'caption' => $master->caption(),
            'rule' => $master->match_rule->value,
            'rule_label' => $master->match_rule->label(),
            'note' => $master->note,
            'required' => $master->requiredKanban(),
            'done' => min($doneCount, $master->requiredKanban()),
            'parts' => $parts->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function presentItem(DeliveryItem $item, bool $withStock = false): array
    {
        return [
            'id' => $item->id,
            'status' => $item->status->value,
            'status_label' => $item->status->label(),
            'kanban_part_no' => $item->kanban_part_no,
            'label_part_no' => $item->label_part_no,
            'part_name' => $item->part?->part_name,
            'tag' => $item->stockIn?->tagCaption(),
            'qty' => $item->qty,
            'scanned_at' => $item->created_at->format('H:i:s'),
            // Label konfirmasi = 1 label gabungan per header, baru ada setelah header lengkap.
            'label_url' => $item->status === DeliveryStatus::Ok && ! $item->delivery->isOpen() ? route('delivery.label', $item) : null,
            'cycle_time' => (int) ($item->part?->cycle_time_seconds ?? 0),
            'stock' => $withStock && $item->part ? StockMovement::balanceFor($item->part) : null,
        ];
    }
}
