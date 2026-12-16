<?php

namespace App\Models;

use App\Enums\ScanStatus;
use App\Enums\WeighingStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 1 box di menu Timbang TMMIN: scan kanban + label internal, lalu timbang (pengganti baris sheet RecordAll).
 * Standar berat disalin saat scan supaya riwayat tetap utuh walau master berubah.
 */
#[Fillable([
    'user_id', 'weighing_part_id', 'status', 'result', 'kanban_raw', 'kanban_code', 'label_raw', 'label_part_no',
    'qty', 'weight_min', 'weight_max', 'weight_per_box', 'completed_at', 'unlocked_by', 'unlocked_at', 'unlock_note',
])]
class WeighingLog extends Model
{
    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<WeighingPart, $this>
     */
    public function part(): BelongsTo
    {
        return $this->belongsTo(WeighingPart::class, 'weighing_part_id');
    }

    /**
     * @return HasMany<WeighingAttempt, $this>
     */
    public function attempts(): HasMany
    {
        return $this->hasMany(WeighingAttempt::class)->orderBy('id');
    }

    /**
     * Admin yang membuka kunci (kanban & label berbeda).
     *
     * @return BelongsTo<User, $this>
     */
    public function unlocker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'unlocked_by');
    }

    public function isLocked(): bool
    {
        return $this->status->locksStation() && $this->unlocked_at === null;
    }

    public function awaitsWeighing(): bool
    {
        return $this->status === ScanStatus::Ok && $this->result === WeighingStatus::Pending;
    }

    /**
     * Estimasi isi box dari berat (berat ÷ berat per pcs master), null bila berat per pcs kosong.
     */
    public function estimateQty(float $weight): ?int
    {
        $perPcs = $this->part?->weight_per_pcs;

        return $perPcs > 0 ? (int) round($weight / $perPcs) : null;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ScanStatus::class,
            'result' => WeighingStatus::class,
            'qty' => 'integer',
            'weight_min' => 'float',
            'weight_max' => 'float',
            'weight_per_box' => 'float',
            'completed_at' => 'datetime',
            'unlocked_at' => 'datetime',
        ];
    }
}
