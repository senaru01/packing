<?php

namespace App\Models;

use App\Enums\DeliveryStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * 1 scan kanban child + label stok 7L. Status OK = label konfirmasi tercetak & stok berkurang 1 label.
 */
#[Fillable([
    'delivery_id', 'user_id', 'part_id', 'stock_movement_id', 'status', 'kanban_raw', 'kanban_part_no',
    'label_raw', 'label_part_no', 'qty', 'print_count', 'printed_at', 'unlocked_by', 'unlocked_at', 'unlock_note',
])]
class DeliveryItem extends Model
{
    /**
     * @return BelongsTo<Delivery, $this>
     */
    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class);
    }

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
     * Stok masuk (label special hasil packing 7L) yang discan.
     *
     * @return BelongsTo<StockMovement, $this>
     */
    public function stockIn(): BelongsTo
    {
        return $this->belongsTo(StockMovement::class, 'stock_movement_id');
    }

    /**
     * Mutasi stok keluar yang dibuat saat scan OK.
     *
     * @return HasOne<StockMovement, $this>
     */
    public function stockOut(): HasOne
    {
        return $this->hasOne(StockMovement::class);
    }

    /**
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

    /**
     * Kanban child dipersingkat untuk label: dari order no sampai part no,
     * mis. "KBN1261447652      827150DM600000650001 …" → "KBN1261447652 827150DM60".
     */
    public function kanbanShort(): string
    {
        $raw = mb_strtoupper(trim($this->kanban_raw));

        if (preg_match('/^(KBN\d{10})\s*([0-9A-Z]{10})/', $raw, $matches)) {
            return $matches[1].' '.$matches[2];
        }

        return mb_substr((string) preg_replace('/\s+/', ' ', $raw), 0, 30);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => DeliveryStatus::class,
            'qty' => 'integer',
            'print_count' => 'integer',
            'printed_at' => 'datetime',
            'unlocked_at' => 'datetime',
        ];
    }
}
