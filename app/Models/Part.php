<?php

namespace App\Models;

use App\Enums\PackingLine;
use App\Models\Concerns\MatchesLabelPartNo;
use Database\Factories\PartFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'line', 'part_no', 'kanban_code', 'adm_code', 'dock', 'part_name', 'unique_no', 'label_pattern', 'qty_per_box', 'box_type',
    'customer', 'cycle_time_seconds', 'unique_step', 'special_packing_qty', 'special_packing_type',
    'anti_rust_oil', 'tag_count', 'ships_without_header', 'illustration', 'is_active',
    'stock_min', 'stock_max', 'rack_address',
])]
class Part extends Model
{
    /** @use HasFactory<PartFactory> */
    use HasFactory;

    /** Mendukung wildcard (mis. "77350-0K0??") untuk part yang labelnya bervariasi. */
    use MatchesLabelPartNo;

    public const IMAGE_DIRECTORY = 'parts';

    /**
     * @return HasMany<PartKeypoint, $this>
     */
    public function keypoints(): HasMany
    {
        return $this->hasMany(PartKeypoint::class)->orderBy('sequence');
    }

    /**
     * @param  Builder<Part>  $query
     */
    public function scopeForLine(Builder $query, PackingLine $line): void
    {
        $query->where('line', $line);
    }

    /**
     * ADM: part no + kode ADM (mis. 66130-BZ010-00-KZ). TMMIN: kode dock (mis. 8N) seperti sheet Report CEVD.
     */
    public function customerCode(): string
    {
        return $this->line === PackingLine::Tmmin
            ? (string) $this->dock
            : $this->part_no.$this->adm_code;
    }

    /**
     * Nomor "Unique" di label. Part ADM tidak punya unique customer ("-"), jadi memakai kode unique STEP.
     */
    public function labelUniqueNo(): string
    {
        $uniqueNo = trim((string) $this->unique_no);

        return $uniqueNo !== '' && $uniqueNo !== '-' ? $uniqueNo : ($this->unique_step ?: '-');
    }

    /**
     * Kode customer pendek di bawah nama customer pada label: dock TMMIN (mis. 8N) / kode ADM (mis. 00-KZ).
     */
    public function labelCustomerCode(): string
    {
        $code = $this->line === PackingLine::Adm ? trim((string) $this->adm_code, '-') : (string) $this->dock;

        return $code !== '' ? $code : '-';
    }

    /**
     * Logika special packing TMMIN CEVD: qty kanban dipecah per plastik / per wire,
     * jumlah label special = qty ÷ qty special (dibulatkan ke atas, kantong terakhir berisi sisa).
     * Contoh qty 100, special 10 per plastik → 10 label special, lalu label box.
     */
    public static function splitTagCount(?int $boxQty, ?int $specialQty): int
    {
        if (! $boxQty || ! $specialQty || $specialQty <= 0) {
            return 0;
        }

        return (int) ceil($boxQty / $specialQty);
    }

    /**
     * Isi per kantong; kantong terakhir berisi sisa bila qty box tidak habis dibagi.
     */
    public function specialTagQty(int $tag, ?int $boxQty = null): int
    {
        $perBag = (int) $this->special_packing_qty;
        $boxQty ??= $this->qty_per_box;

        if ($tag < $this->tag_count || $boxQty <= 0) {
            return $perBag;
        }

        $remainder = $boxQty - $perBag * ($this->tag_count - 1);

        return $remainder > 0 ? $remainder : $perBag;
    }

    public function hasSpecialPacking(): bool
    {
        return $this->tag_count > 0 && filled($this->special_packing_qty);
    }

    /**
     * Stok 7L di bawah minimum → masuk daftar perintah cek & isi stok.
     */
    public function isBelowStockMin(int $stockLabels): bool
    {
        return $this->stock_min !== null && $this->stock_min > 0 && $stockLabels < $this->stock_min;
    }

    /**
     * Jumlah label yang perlu diisi supaya stok kembali ke maksimum (atau minimum bila max kosong).
     */
    public function stockRefillLabels(int $stockLabels): int
    {
        return max(0, (int) ($this->stock_max ?: $this->stock_min) - $stockLabels);
    }

    public function illustrationUrl(): ?string
    {
        return static::imageUrl($this->illustration);
    }

    public static function imageUrl(?string $path): ?string
    {
        return $path ? Storage::disk('public')->url($path) : null;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'line' => PackingLine::class,
            'qty_per_box' => 'integer',
            'cycle_time_seconds' => 'integer',
            'special_packing_qty' => 'integer',
            'tag_count' => 'integer',
            'is_active' => 'boolean',
            'ships_without_header' => 'boolean',
            'stock_min' => 'integer',
            'stock_max' => 'integer',
        ];
    }
}
