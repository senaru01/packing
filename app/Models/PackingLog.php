<?php

namespace App\Models;

use App\Enums\PackingLine;
use App\Enums\ScanStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id', 'part_id', 'line', 'status', 'ekanban_raw', 'ekanban_hash', 'label_raw', 'label_hash', 'module_no',
    'ekanban_part_no', 'label_part_no', 'qty', 'casemark', 'special_tags_printed', 'print_count',
    'first_printed_at', 'printed_at', 'unlocked_by', 'unlocked_at', 'unlock_note',
])]
class PackingLog extends Model
{
    /**
     * True bila scan ini melanjutkan log lama yang label special-nya belum lengkap (bukan baris baru).
     */
    public bool $resumed = false;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Part, $this>
     */
    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function unlocker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'unlocked_by');
    }

    /**
     * @param  Builder<PackingLog>  $query
     */
    public function scopeOk(Builder $query): void
    {
        $query->where('status', ScanStatus::Ok);
    }

    public function isLocked(): bool
    {
        return $this->status->locksStation() && $this->unlocked_at === null;
    }

    /**
     * Jejak cetak label box & label anakan dari scan ini (termasuk cetak ulang).
     *
     * @return HasMany<LabelPrint, $this>
     */
    public function labelPrints(): HasMany
    {
        return $this->hasMany(LabelPrint::class)->orderBy('id');
    }

    /**
     * @return HasMany<StockMovement, $this>
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * Catat cetak label box: printed_at = cetak terakhir, first_printed_at = cetak pertama (tracking).
     */
    public function recordPrint(): void
    {
        $now = now();
        $this->increment('print_count', 1, array_filter([
            'printed_at' => $now,
            'first_printed_at' => $this->first_printed_at ? null : $now,
        ]));
    }

    /**
     * Log ini mencetak label special per kantong (part special packing, atau semua part Export 7L).
     */
    public function usesSpecialTags(): bool
    {
        return $this->specialTagTotal() > 0;
    }

    /**
     * Jumlah label special. Export 7L: part tanpa special packing tetap 1 label (1 box utuh = 1 stok).
     */
    public function specialTagTotal(): int
    {
        $tagCount = (int) $this->part?->tag_count;

        if ($this->line === PackingLine::Export7l && $this->part) {
            return max(1, $tagCount);
        }

        return $this->part?->hasSpecialPacking() ? $tagCount : 0;
    }

    public function specialTagQty(int $tag): int
    {
        return $this->part->tag_count > 0
            ? $this->part->specialTagQty($tag, $this->qty)
            : (int) $this->qty;
    }

    public function specialTagsRemaining(): int
    {
        return max(0, $this->specialTagTotal() - $this->special_tags_printed);
    }

    /**
     * Isi QR label anakan (per kantong): kode kanban#part no#unique STEP#kantong ke/total#qty#waktu scan.
     * Unik per kantong sehingga tiap kantong bisa ditelusuri ke box & operatornya.
     */
    public function specialTagQrContent(int $tag): string
    {
        return implode('#', [
            $this->line === PackingLine::Adm ? $this->module_no : $this->part->kanban_code,
            $this->part->part_no,
            $this->part->unique_step ?: '-',
            $tag.'/'.$this->specialTagTotal(),
            $this->specialTagQty($tag),
            $this->created_at->format('YmdHis'),
        ]);
    }

    /**
     * Isi QR label utama. TMMIN mengikuti VBA ("Master Qr" = kode kanban), ADM memakai casemark.
     */
    public function mainQrContent(): string
    {
        return $this->line === PackingLine::Tmmin ? (string) $this->ekanban_raw : (string) $this->casemark;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'line' => PackingLine::class,
            'status' => ScanStatus::class,
            'qty' => 'integer',
            'special_tags_printed' => 'integer',
            'print_count' => 'integer',
            'first_printed_at' => 'datetime',
            'printed_at' => 'datetime',
            'unlocked_at' => 'datetime',
        ];
    }
}
