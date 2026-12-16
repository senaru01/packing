<?php

namespace App\Http\Controllers;

use App\Enums\DeliveryStatus;
use App\Enums\PackingLine;
use App\Models\Delivery;
use App\Models\DeliveryItem;
use App\Models\Part;
use App\Models\StockMovement;
use App\Services\PackingScanService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Report Export 7L: mutasi stok (awal, masuk dari packing, keluar dari pengiriman, akhir) + riwayat pengiriman.
 */
class DeliveryReportController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $stock = $this->stockSummary($filters);

        return view('report-7l.index', [
            'filters' => $filters,
            'statuses' => DeliveryStatus::cases(),
            'stock' => $stock,
            'totals' => [
                'open_bags' => $stock->sum('open_bags'), 'open_qty' => $stock->sum('open_qty'),
                'in_bags' => $stock->sum('in_bags'), 'in_qty' => $stock->sum('in_qty'),
                'out_bags' => $stock->sum('out_bags'), 'out_qty' => $stock->sum('out_qty'),
                'close_bags' => $stock->sum('close_bags'), 'close_qty' => $stock->sum('close_qty'),
            ],
            'statusSummary' => $this->itemQuery($filters, withStatus: false)->toBase()
                ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'headers' => Delivery::query()
                ->with('user', 'completer')
                ->withCount(['okItems as ok_count', 'items as scan_count'])
                ->withSum('okItems as ok_qty', 'qty')
                ->whereBetween('created_at', [$filters['from'], $filters['to']])
                ->when($filters['search'], fn (Builder $query, string $search) => $query->where(fn (Builder $query) => $query
                    ->where('header_code', 'like', "%{$search}%")
                    ->orWhereHas('items', fn (Builder $query) => $query->where('kanban_part_no', 'like', "%{$search}%"))))
                ->latest('id')
                ->paginate(20, pageName: 'headers_page')
                ->withQueryString(),
            'items' => $this->itemQuery($filters)
                ->with('delivery', 'user', 'unlocker', 'stockIn')
                ->latest('id')
                ->paginate(50)
                ->withQueryString(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);
        $query = $this->itemQuery($filters)->with('delivery', 'user', 'unlocker', 'stockIn')->oldest('id');
        $fileName = 'Report Delivery 7L '.$filters['from']->format('Ymd').'-'.$filters['to']->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($query): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'No', 'Tanggal/Jam', 'Kanban Header', 'Status Header', 'Operator', 'NIK', 'Status', 'Part No Kanban Child',
                'Part No Label Stok', 'Label', 'Qty', 'Jumlah Print', 'Dibuka Oleh', 'Catatan', 'QR Kanban Child', 'QR Label Stok',
            ], ';');

            $number = 0;
            $query->chunk(500, function ($items) use ($handle, &$number): void {
                foreach ($items as $item) {
                    fputcsv($handle, [
                        ++$number,
                        $item->created_at->format('Y-m-d H:i:s'),
                        $item->delivery->header_code,
                        $item->delivery->isOpen() ? 'Belum selesai' : 'Selesai',
                        $item->user?->name,
                        $item->user?->nik,
                        $item->status->label(),
                        $item->kanban_part_no,
                        $item->label_part_no,
                        $item->stockIn?->tagCaption(),
                        $item->qty,
                        $item->print_count,
                        $item->unlocker?->name,
                        $item->unlock_note,
                        $item->kanban_raw,
                        $item->label_raw,
                    ], ';');
                }
            });

            fclose($handle);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Mutasi stok per part pada periode: awal (sebelum periode), masuk, keluar, akhir.
     *
     * @param  array{from: Carbon, to: Carbon, status: ?string, search: ?string}  $filters
     * @return Collection<int, object>
     */
    private function stockSummary(array $filters): Collection
    {
        $from = $filters['from']->toDateTimeString();
        $in = StockMovement::TYPE_IN;
        $out = StockMovement::TYPE_OUT;

        $movements = StockMovement::query()
            ->toBase()
            ->where('created_at', '<=', $filters['to'])
            ->selectRaw('part_id')
            ->selectRaw('sum(case when created_at < ? then bags else 0 end) as open_bags', [$from])
            ->selectRaw('sum(case when created_at < ? then qty else 0 end) as open_qty', [$from])
            ->selectRaw('sum(case when created_at >= ? and type = ? then bags else 0 end) as in_bags', [$from, $in])
            ->selectRaw('sum(case when created_at >= ? and type = ? then qty else 0 end) as in_qty', [$from, $in])
            ->selectRaw('sum(case when created_at >= ? and type = ? then -bags else 0 end) as out_bags', [$from, $out])
            ->selectRaw('sum(case when created_at >= ? and type = ? then -qty else 0 end) as out_qty', [$from, $out])
            ->groupBy('part_id')
            ->get()
            ->keyBy('part_id');

        return Part::query()
            ->forLine(PackingLine::Export7l->partLine())
            ->where(fn (Builder $query) => $query
                ->where(fn (Builder $query) => $query->where('dock', PackingScanService::EXPORT_7L_DOCK)->where('is_active', true))
                ->orWhereIn('id', $movements->keys()))
            ->when($filters['search'], fn (Builder $query, string $search) => $query->where('part_no', 'like', "%{$search}%"))
            ->orderBy('part_no')
            ->get()
            ->map(function (Part $part) use ($movements): object {
                $row = $movements->get($part->id);
                $values = collect(['open_bags', 'open_qty', 'in_bags', 'in_qty', 'out_bags', 'out_qty'])
                    ->mapWithKeys(fn (string $key): array => [$key => (int) ($row->{$key} ?? 0)]);

                return (object) [
                    'part' => $part,
                    ...$values->all(),
                    'close_bags' => $values['open_bags'] + $values['in_bags'] - $values['out_bags'],
                    'close_qty' => $values['open_qty'] + $values['in_qty'] - $values['out_qty'],
                ];
            });
    }

    /**
     * @param  array{from: Carbon, to: Carbon, status: ?string, search: ?string}  $filters
     * @return Builder<DeliveryItem>
     */
    private function itemQuery(array $filters, bool $withStatus = true): Builder
    {
        return DeliveryItem::query()
            ->whereBetween('delivery_items.created_at', [$filters['from'], $filters['to']])
            ->when($withStatus && $filters['status'], fn (Builder $query) => $query->where('status', $filters['status']))
            ->when($filters['search'], fn (Builder $query, string $search) => $query->where(fn (Builder $query) => $query
                ->where('kanban_part_no', 'like', "%{$search}%")
                ->orWhere('label_part_no', 'like', "%{$search}%")
                ->orWhereHas('delivery', fn (Builder $query) => $query->where('header_code', 'like', "%{$search}%"))));
    }

    /**
     * @return array{from: Carbon, to: Carbon, status: ?string, search: ?string}
     */
    private function filters(Request $request): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'status' => ['nullable', 'string'],
            'search' => ['nullable', 'string', 'max:50'],
        ]);

        $from = Carbon::parse($validated['from'] ?? today())->startOfDay();
        $to = Carbon::parse($validated['to'] ?? today())->endOfDay();

        if ($from->greaterThan($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        return [
            'from' => $from,
            'to' => $to,
            'status' => DeliveryStatus::tryFrom($validated['status'] ?? '')?->value,
            'search' => $validated['search'] ?? null,
        ];
    }
}
