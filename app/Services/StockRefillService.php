<?php

namespace App\Services;

use App\Enums\PackingLine;
use App\Models\Part;
use App\Models\StockMovement;
use Illuminate\Support\Collection;

/**
 * Perintah cek & isi stok 7L: part yang saldo labelnya di bawah stok minimum.
 */
class StockRefillService
{
    /**
     * @return Collection<int, array{part: Part, rack: ?string, stock: int, stock_qty: int, min: int, max: ?int, refill_labels: int, refill_qty: int}>
     */
    public function belowMinimum(): Collection
    {
        $balances = StockMovement::query()
            ->selectRaw('part_id, sum(bags) as bags, sum(qty) as qty')
            ->groupBy('part_id')
            ->get()
            ->keyBy('part_id');

        return Part::query()
            ->forLine(PackingLine::Export7l->partLine())
            ->where('dock', PackingScanService::EXPORT_7L_DOCK)
            ->where('is_active', true)
            ->where('stock_min', '>', 0)
            ->get()
            ->map(function (Part $part) use ($balances): array {
                $stock = (int) ($balances->get($part->id)?->bags ?? 0);
                $refillLabels = $part->stockRefillLabels($stock);

                return [
                    'part' => $part,
                    'rack' => $part->rack_address,
                    'stock' => $stock,
                    'stock_qty' => (int) ($balances->get($part->id)?->qty ?? 0),
                    'min' => (int) $part->stock_min,
                    'max' => $part->stock_max,
                    'refill_labels' => $refillLabels,
                    'refill_qty' => $refillLabels * $this->qtyPerLabel($part),
                ];
            })
            ->filter(fn (array $row): bool => $row['part']->isBelowStockMin($row['stock']))
            // Urut alamat rak supaya operator bisa keliling rak berurutan; part tanpa rak di akhir.
            ->sortBy(fn (array $row): string => ($row['rack'] ?? '~').'|'.$row['part']->part_no)
            ->values();
    }

    /**
     * 1 label 7L = 1 kantong special, atau 1 box utuh bila part tanpa special packing.
     */
    private function qtyPerLabel(Part $part): int
    {
        return $part->tag_count > 0 && $part->special_packing_qty ? (int) $part->special_packing_qty : (int) $part->qty_per_box;
    }
}
