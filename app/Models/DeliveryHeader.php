<?php

namespace App\Models;

use App\Enums\HeaderMatchRule;
use Database\Factories\DeliveryHeaderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Master Header 7L: kanban header customer (destination + case code + box no) dan part yang wajib ada di dalamnya.
 */
#[Fillable(['destination', 'case_code', 'box_no', 'match_rule', 'note', 'is_active'])]
class DeliveryHeader extends Model
{
    /** @use HasFactory<DeliveryHeaderFactory> */
    use HasFactory;

    /**
     * @return HasMany<DeliveryHeaderPart, $this>
     */
    public function parts(): HasMany
    {
        return $this->hasMany(DeliveryHeaderPart::class)->orderBy('part_no');
    }

    /**
     * @return HasMany<Delivery, $this>
     */
    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class);
    }

    /**
     * Pecah barcode kanban header "5007-1-811C-AR-C4-108" → destination, case code, box no.
     *
     * @return array{destination: string, case_code: string, box_no: string}|null
     */
    public static function parseCode(string $headerCode): ?array
    {
        $compact = mb_strtoupper(str_replace(' ', '', $headerCode));

        if (! preg_match('/-([A-Z0-9]{2,6})-[A-Z0-9]{2}-([A-Z0-9]{2})-(\d{2,4})$/', $compact, $matches)) {
            return null;
        }

        return ['destination' => $matches[1], 'case_code' => $matches[2], 'box_no' => $matches[3]];
    }

    public static function findForCode(string $headerCode): ?self
    {
        $key = self::parseCode($headerCode);

        return $key ? self::query()->with('parts')->where('is_active', true)->where($key)->first() : null;
    }

    /**
     * Jumlah kanban child yang harus OK agar header lengkap.
     */
    public function requiredKanban(): int
    {
        return $this->match_rule === HeaderMatchRule::Any ? min(1, $this->parts->count()) : $this->parts->count();
    }

    public function findPart(?string $partNo): ?DeliveryHeaderPart
    {
        return $this->parts->first(fn (DeliveryHeaderPart $part): bool => $part->matchesPartNo($partNo));
    }

    public function caption(): string
    {
        return "{$this->destination} / {$this->case_code} / Box {$this->box_no}";
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'match_rule' => HeaderMatchRule::class,
            'is_active' => 'boolean',
        ];
    }
}
