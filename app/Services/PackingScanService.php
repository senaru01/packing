<?php

namespace App\Services;

use App\Enums\PackingLine;
use App\Enums\ScanStatus;
use App\Models\PackingLog;
use App\Models\Part;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Pengganti TxtEkanban_Exit + TxtLabel_Exit + CmdReset (record ke RecordAll) di FormPacking.
 */
class PackingScanService
{
    public const EXPORT_7L_DOCK = '7L';

    public function __construct(private QrParser $parser) {}

    public function scan(User $user, string $ekanbanRaw, string $labelRaw, PackingLine $line = PackingLine::Adm): PackingLog
    {
        $ekanbanRaw = mb_strtoupper(trim($ekanbanRaw));
        $labelRaw = mb_strtoupper(trim($labelRaw));

        $labelPartNo = $this->parser->parseLabel($labelRaw);
        $ekanban = match ($line) {
            PackingLine::Adm => $this->withAdmPart($this->parser->parseEkanban($ekanbanRaw)),
            PackingLine::Tmmin => $this->parseTmminKanban($ekanbanRaw),
            PackingLine::Export7l => $this->findExport7lPart($labelPartNo),
        };
        $part = $ekanban['part'];
        // Export 7L tanpa kanban: hash label internal dipakai untuk cek label yang sudah pernah dijadikan stok.
        $ekanbanHash = hash('sha256', $line === PackingLine::Export7l ? $labelRaw : $ekanbanRaw);
        $labelHash = hash('sha256', $labelRaw);

        $status = $this->determineStatus($line, $part, $ekanban['part_no'], $labelPartNo, $ekanbanHash);

        // Label internal hanya boleh discan 1x. Kecuali label special box itu belum lengkap: scan ulang = lanjut cetak sisanya.
        if (in_array($status, [ScanStatus::Ok, ScanStatus::Duplicate], true) && $previous = $this->firstLabelScan($labelHash)) {
            if ($previous->line === $line && $previous->specialTagsRemaining() > 0) {
                $previous->resumed = true;

                return $previous;
            }

            $status = ScanStatus::Duplicate;
        }

        return PackingLog::create([
            'user_id' => $user->id,
            'part_id' => $part?->id,
            'line' => $line,
            'status' => $status,
            'ekanban_raw' => $ekanbanRaw,
            'ekanban_hash' => $ekanbanHash,
            'label_raw' => $labelRaw,
            'label_hash' => $labelHash,
            'module_no' => $ekanban['module_no'],
            'ekanban_part_no' => $ekanban['part_no'],
            'label_part_no' => $labelPartNo,
            'qty' => $ekanban['qty'] ?? $part?->qty_per_box,
            'casemark' => $status === ScanStatus::Ok ? $this->casemark($ekanban['module_no'], $part) : null,
        ]);
    }

    /**
     * ADM: part dicari dari part no di dalam QR E-Kanban.
     *
     * @param  array{module_no: ?string, part_no: ?string, qty: ?int}  $parsed
     * @return array{module_no: ?string, part_no: ?string, qty: ?int, part: ?Part}
     */
    private function withAdmPart(array $parsed): array
    {
        $part = $parsed['part_no']
            ? Part::query()->forLine(PackingLine::Adm)->where('is_active', true)->where('part_no', $parsed['part_no'])->first()
            : null;

        return [...$parsed, 'part' => $part];
    }

    /**
     * Export 7L: hanya scan label internal, part dicari di master TMMIN dengan dock 7L.
     *
     * @return array{module_no: ?string, part_no: ?string, qty: ?int, part: ?Part}
     */
    private function findExport7lPart(?string $labelPartNo): array
    {
        $part = $labelPartNo === null ? null : Part::query()
            ->forLine(PackingLine::Export7l->partLine())
            ->where('is_active', true)
            ->where('dock', self::EXPORT_7L_DOCK)
            ->get()
            ->first(fn (Part $part): bool => $part->matchesLabelPartNo($labelPartNo));

        return [
            'module_no' => $part?->kanban_code,
            'part_no' => $part?->part_no ?? $labelPartNo,
            'qty' => null,
            'part' => $part,
        ];
    }

    /**
     * TMMIN: QR kanban hanya berisi kode, part dicari dari kolom kanban_code (pengganti Find di sheet CEVD kolom B).
     *
     * @return array{module_no: ?string, part_no: ?string, qty: ?int, part: ?Part}
     */
    private function parseTmminKanban(string $raw): array
    {
        $candidates = $this->parser->tmminKanbanCandidates($raw);

        $part = $candidates === [] ? null : Part::query()
            ->forLine(PackingLine::Tmmin)
            ->where('is_active', true)
            ->whereIn('kanban_code', $candidates)
            ->get()
            ->sortBy(fn (Part $part): int => array_search($part->kanban_code, $candidates, true))
            ->first();

        return [
            'module_no' => $part?->kanban_code ?? ($candidates[0] ?? null),
            'part_no' => $part?->part_no,
            'qty' => null,
            'part' => $part,
        ];
    }

    /**
     * Pengganti CmdSpcial: catat 1 label special tercetak. Export 7L: sekaligus menambah stok 7L.
     * Baris log dikunci supaya klik ganda tidak menghitung dua kali.
     */
    public function printSpecialTag(PackingLog $log): ?int
    {
        return DB::transaction(function () use ($log): ?int {
            $log = PackingLog::query()->with('part')->lockForUpdate()->findOrFail($log->id);

            if ($log->specialTagsRemaining() === 0) {
                return null;
            }

            $log->increment('special_tags_printed');
            $tag = $log->special_tags_printed;

            if ($log->line->buildsStock()) {
                $log->stockMovements()->create([
                    'part_id' => $log->part_id,
                    'user_id' => $log->user_id,
                    'type' => StockMovement::TYPE_IN,
                    'tag_no' => $tag,
                    'bags' => 1,
                    'qty' => $log->specialTagQty($tag),
                    'qr_content' => $log->specialTagQrContent($tag),
                ]);
            }

            return $tag;
        });
    }

    /**
     * Log abnormal terakhir milik operator yang belum dibuka leader.
     */
    public function activeLock(User $user): ?PackingLog
    {
        return PackingLog::query()
            ->whereBelongsTo($user)
            ->where('status', ScanStatus::Mismatch)
            ->whereNull('unlocked_at')
            ->latest('id')
            ->first();
    }

    public function unlock(PackingLog $log, User $supervisor, ?string $note): void
    {
        $log->update([
            'unlocked_by' => $supervisor->id,
            'unlocked_at' => now(),
            'unlock_note' => $note,
        ]);
    }

    private function determineStatus(PackingLine $line, ?Part $part, ?string $ekanbanPartNo, ?string $labelPartNo, string $ekanbanHash): ScanStatus
    {
        // TMMIN / Export 7L: kode tidak dikenal = belum terdaftar (VBA menampilkan gambar UNREGISTERED tanpa mengunci).
        if ($line !== PackingLine::Adm && ! $part) {
            return ScanStatus::Unregistered;
        }

        // Export 7L tanpa kanban: label yang sudah pernah dijadikan stok ditolak lewat cek label internal di scan().
        if ($line === PackingLine::Export7l) {
            return ScanStatus::Ok;
        }

        $labelMatches = $part
            ? $part->matchesLabelPartNo($labelPartNo)
            : ($ekanbanPartNo !== null && $ekanbanPartNo === $labelPartNo);

        if (! $labelMatches) {
            return ScanStatus::Mismatch;
        }

        if (! $part) {
            return ScanStatus::Unregistered;
        }

        if (! $line->rejectsDuplicateKanban()) {
            return ScanStatus::Ok;
        }

        return $this->alreadyScanned($line, $ekanbanHash) ? ScanStatus::Duplicate : ScanStatus::Ok;
    }

    /**
     * Scan OK pertama untuk QR label internal ini (semua line).
     */
    public function firstLabelScan(string $labelHash, ?int $beforeId = null): ?PackingLog
    {
        return PackingLog::query()
            ->with('part', 'user')
            ->ok()
            ->where('label_hash', $labelHash)
            ->when($beforeId, fn ($query) => $query->where('id', '<', $beforeId))
            ->oldest('id')
            ->first();
    }

    private function alreadyScanned(PackingLine $line, string $hash): bool
    {
        return PackingLog::query()
            ->where('line', $line)
            ->where('ekanban_hash', $hash)
            ->where('status', ScanStatus::Ok)
            ->exists();
    }

    /**
     * ADM sama seperti VBA: MODULE & PartNo & "-00-KZ-" & Now(). TMMIN: kode kanban & "-" & Now().
     */
    private function casemark(?string $moduleNo, Part $part): string
    {
        $prefix = $part->line === PackingLine::Adm ? $moduleNo.$part->customerCode() : $part->kanban_code;

        return $prefix.'-'.now()->format('d/m/Y H:i:s');
    }
}
