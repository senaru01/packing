<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Mutasi stok export 7L. Saldo per part = SUM(bags) / SUM(qty).
 * Masuk = label special tercetak di Packing 7L, keluar = label dikirim (scan kanban child di Pengiriman 7L).
 */
#[Fillable(['part_id', 'packing_log_id', 'delivery_item_id', 'source_movement_id', 'user_id', 'type', 'tag_no', 'bags', 'qty', 'qr_content', 'note'])]
class StockMovement extends Model
{
    public const TYPE_IN = 'in';

    public const TYPE_OUT = 'out';

    /**
     * @return BelongsTo<Part, $this>
     */
    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }

    /**
     * @return BelongsTo<PackingLog, $this>
     */
    public function packingLog(): BelongsTo
    {
        return $this->belongsTo(PackingLog::class);
    }

    /**
     * @return BelongsTo<DeliveryItem, $this>
     */
    public function deliveryItem(): BelongsTo
    {
        return $this->belongsTo(DeliveryItem::class);
    }

    /**
     * Stok keluar yang mengirim label (stok masuk) ini, bila sudah dikirim.
     *
     * @return HasOne<StockMovement, $this>
     */
    public function shipment(): HasOne
    {
        return $this->hasOne(StockMovement::class, 'source_movement_id');
    }

    /**
     * Nomor label special dari isi QR (kanban#part#STEP#n/total#qty#waktu), mis. "2/3".
     */
    public function tagCaption(): ?string
    {
        return explode('#', (string) $this->qr_content)[3] ?? null;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array{bags: int, qty: int}
     */
    public static function balanceFor(Part $part): array
    {
        $row = static::query()->where('part_id', $part->id)->selectRaw('coalesce(sum(bags), 0) as bags, coalesce(sum(qty), 0) as qty')->first();

        return ['bags' => (int) $row->bags, 'qty' => (int) $row->qty];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tag_no' => 'integer',
            'bags' => 'integer',
            'qty' => 'integer',
        ];
    }
}
