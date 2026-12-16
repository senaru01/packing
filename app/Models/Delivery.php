<?php

namespace App\Models;

use App\Enums\DeliveryStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * 1 kanban header customer (pengiriman export 7L) yang berisi beberapa kanban child.
 */
#[Fillable(['user_id', 'header_raw', 'header_code', 'delivery_header_id', 'part_id', 'status', 'completed_by', 'completed_at'])]
class Delivery extends Model
{
    public const STATUS_OPEN = 'open';

    public const STATUS_COMPLETED = 'completed';

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    /**
     * Master Header 7L yang menentukan part apa saja yang wajib ada di header ini.
     *
     * @return BelongsTo<DeliveryHeader, $this>
     */
    public function master(): BelongsTo
    {
        return $this->belongsTo(DeliveryHeader::class, 'delivery_header_id');
    }

    /**
     * Part special yang dikirim tanpa kanban header (header_code = kode kanban child-nya).
     *
     * @return BelongsTo<Part, $this>
     */
    public function standalonePart(): BelongsTo
    {
        return $this->belongsTo(Part::class, 'part_id');
    }

    public function isWithoutHeader(): bool
    {
        return $this->part_id !== null;
    }

    /**
     * @return HasMany<DeliveryItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(DeliveryItem::class);
    }

    /**
     * @return HasMany<DeliveryItem, $this>
     */
    public function okItems(): HasMany
    {
        return $this->items()->where('status', DeliveryStatus::Ok);
    }

    /**
     * Isi QR label konfirmasi gabungan: kode header#D7L id#part no/qty tiap kanban child (;)#waktu cek terakhir.
     *
     * @param  Collection<int, DeliveryItem>  $items  kanban child OK
     */
    public function confirmationQrContent(Collection $items): string
    {
        return implode('#', [
            $this->header_code,
            'D7L'.$this->id,
            $items->map(fn (DeliveryItem $item): string => $item->part?->part_no.'/'.$item->qty)->implode(';'),
            ($this->completed_at ?? $items->max('created_at'))->format('YmdHis'),
        ]);
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
        ];
    }
}
