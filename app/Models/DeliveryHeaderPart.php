<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 1 part (kanban child) di dalam Master Header 7L.
 */
#[Fillable(['delivery_header_id', 'part_no', 'part_name'])]
class DeliveryHeaderPart extends Model
{
    /**
     * @return BelongsTo<DeliveryHeader, $this>
     */
    public function header(): BelongsTo
    {
        return $this->belongsTo(DeliveryHeader::class, 'delivery_header_id');
    }

    /**
     * Part no customer berakhiran "-00" (82715-0K461-00) sedangkan master part bisa tanpa akhiran (82715-0K461):
     * dibandingkan 10 karakter alfanumerik pertama.
     */
    public function matchesPartNo(?string $partNo): bool
    {
        return filled($partNo) && self::basePartNo($this->part_no) === self::basePartNo($partNo);
    }

    public static function basePartNo(string $partNo): string
    {
        return mb_substr((string) preg_replace('/[^A-Z0-9]/', '', mb_strtoupper($partNo)), 0, 10);
    }
}
