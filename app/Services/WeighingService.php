<?php

namespace App\Services;

use App\Enums\ScanStatus;
use App\Enums\WeighingResult;
use App\Enums\WeighingStatus;
use App\Models\User;
use App\Models\WeighingAttempt;
use App\Models\WeighingLog;
use App\Models\WeighingPart;
use Illuminate\Support\Facades\DB;

/**
 * Menu Timbang TMMIN (pengganti FrmTimbangan): scan kanban + label internal → timbang → hitung manual bila di luar standar.
 */
class WeighingService
{
    public function __construct(private QrParser $parser) {}

    /**
     * Pengganti TxtBarcode_Exit: kanban dicari di Master Timbangan, part no label internal harus sama.
     */
    public function scan(User $user, string $kanbanRaw, string $labelRaw): WeighingLog
    {
        $kanbanRaw = mb_strtoupper(trim($kanbanRaw));
        $labelRaw = mb_strtoupper(trim($labelRaw));
        $code = str_replace(' ', '', $kanbanRaw);

        $part = $this->findPart($code);
        $labelPartNo = $this->parser->parseLabel($labelRaw);

        $status = match (true) {
            $part === null => ScanStatus::Unregistered,
            ! $part->matchesLabelPartNo($labelPartNo) => ScanStatus::Mismatch,
            default => ScanStatus::Ok,
        };

        return WeighingLog::create([
            'user_id' => $user->id,
            'weighing_part_id' => $part?->id,
            'status' => $status,
            'result' => $status === ScanStatus::Ok ? WeighingStatus::Pending : null,
            'kanban_raw' => $kanbanRaw,
            'kanban_code' => $part?->kanban_code ?? mb_substr($code, 0, 30),
            'label_raw' => $labelRaw,
            'label_part_no' => $labelPartNo,
            'qty' => $part?->qty_per_box,
            'weight_min' => $part?->weight_min,
            'weight_max' => $part?->weight_max,
            'weight_per_box' => $part?->weight_per_box,
        ]);
    }

    /**
     * Pengganti TxtIsi_Exit: berat di dalam range = OK, di luar range = wajib hitung manual satu per satu.
     */
    public function weigh(WeighingLog $log, User $user, float $weight): WeighingAttempt
    {
        return DB::transaction(function () use ($log, $user, $weight): WeighingAttempt {
            $log = WeighingLog::query()->lockForUpdate()->findOrFail($log->id);
            $passes = $weight >= $log->weight_min && $weight <= $log->weight_max;

            $attempt = $log->attempts()->create([
                'user_id' => $user->id,
                'result' => $passes ? WeighingResult::Ok : WeighingResult::Ng,
                'weight' => $weight,
            ]);

            if ($passes) {
                $log->update(['result' => WeighingStatus::Ok, 'completed_at' => now()]);
            }

            return $attempt;
        });
    }

    /**
     * Pengganti CheckBox1 "Part sudah di hitung secara manual (Hasil OK)": hasil hitung harus sama dengan qty kanban.
     * Kurang / lebih → perbaiki isi box lalu timbang ulang.
     */
    public function manualCount(WeighingLog $log, User $user, int $countedQty): WeighingAttempt
    {
        return DB::transaction(function () use ($log, $user, $countedQty): WeighingAttempt {
            $log = WeighingLog::query()->lockForUpdate()->findOrFail($log->id);
            $passes = $countedQty === (int) $log->qty;

            $attempt = $log->attempts()->create([
                'user_id' => $user->id,
                'result' => $passes ? WeighingResult::ManualOk : WeighingResult::ManualNg,
                'manual_qty' => $countedQty,
            ]);

            if ($passes) {
                $log->update(['result' => WeighingStatus::Manual, 'completed_at' => now()]);
            }

            return $attempt;
        });
    }

    /**
     * Scan kanban & label berbeda terakhir milik operator yang belum dibuka Admin (kanban belum terdaftar tidak mengunci).
     */
    public function activeLock(User $user): ?WeighingLog
    {
        return WeighingLog::query()
            ->whereBelongsTo($user)
            ->where('status', ScanStatus::Mismatch)
            ->whereNull('unlocked_at')
            ->latest('id')
            ->first();
    }

    public function unlock(WeighingLog $log, User $supervisor, ?string $note): void
    {
        $log->update([
            'unlocked_by' => $supervisor->id,
            'unlocked_at' => now(),
            'unlock_note' => $note,
        ]);
    }

    /**
     * Kode di Excel ada yang 14 karakter (part no + "0062") dan ada yang 12 karakter; kanban bisa berisi data tambahan di belakang.
     */
    private function findPart(string $code): ?WeighingPart
    {
        if ($code === '') {
            return null;
        }

        $candidates = array_values(array_unique([$code, mb_substr($code, 0, 14), mb_substr($code, 0, 12), ...$this->parser->tmminKanbanCandidates($code)]));

        return WeighingPart::query()
            ->where('is_active', true)
            ->whereIn('kanban_code', $candidates)
            ->get()
            ->sortBy(fn (WeighingPart $part): int => array_search($part->kanban_code, $candidates, true))
            ->first();
    }
}
