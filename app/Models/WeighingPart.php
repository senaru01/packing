<?php

namespace App\Models;

use App\Models\Concerns\MatchesLabelPartNo;
use Database\Factories\WeighingPartFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Master Timbangan TMMIN (pengganti sheet "Database" Form Timbangan Ekport): standar berat per kode kanban.
 */
#[Fillable(['kanban_code', 'part_no', 'part_name', 'label_pattern', 'qty_per_box', 'weight_per_box', 'weight_min', 'weight_max', 'weight_per_pcs', 'image', 'is_active'])]
class WeighingPart extends Model
{
    /** @use HasFactory<WeighingPartFactory> */
    use HasFactory;

    use MatchesLabelPartNo;

    public const IMAGE_DIRECTORY = 'parts/timbangan';

    /**
     * @return HasMany<WeighingLog, $this>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(WeighingLog::class);
    }

    public function weightInRange(float $weight): bool
    {
        return $weight >= $this->weight_min && $weight <= $this->weight_max;
    }

    public function imageUrl(): ?string
    {
        return Part::imageUrl($this->image);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'qty_per_box' => 'integer',
            'weight_per_box' => 'float',
            'weight_min' => 'float',
            'weight_max' => 'float',
            'weight_per_pcs' => 'float',
            'is_active' => 'boolean',
        ];
    }
}
