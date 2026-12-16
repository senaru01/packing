<?php

namespace App\Http\Controllers;

use App\Enums\LabelType;
use App\Enums\TraceApp;
use App\Models\DeliveryItem;
use App\Models\LabelPrint;
use App\Models\PackingLog;
use App\Models\StockMovement;
use App\Models\WeighingLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * History & Tracer semua aplikasi (terpisah dari Report pencapaian):
 * jejak scan (label internal dipasangkan dengan kanban apa) dan jejak cetak label (box, anakan, selesai konfirmasi).
 */
class TrackingController extends Controller
{
    private const MIN_SEARCH_LENGTH = 3;

    public const TAB_SCAN = 'scan';

    public const TAB_PRINT = 'print';

    private const LIST_LIMIT = 200;

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'app' => ['nullable', 'string'],
            'tab' => ['nullable', 'in:'.self::TAB_SCAN.','.self::TAB_PRINT],
        ]);

        $search = mb_strtoupper(trim((string) ($validated['q'] ?? '')));
        $isSearching = mb_strlen($search) >= self::MIN_SEARCH_LENGTH;
        $from = Carbon::parse($validated['from'] ?? today())->startOfDay();
        $to = Carbon::parse($validated['to'] ?? $from)->endOfDay();
        $app = TraceApp::tryFrom((string) ($validated['app'] ?? ''));
        $includes = fn (TraceApp ...$apps): bool => $app === null || in_array($app, $apps, true);
        $inPeriod = fn (Builder $query) => $query->whereBetween('created_at', [$from, $to]);

        $logs = PackingLog::query()
            ->with('user', 'part')
            ->withCount([
                'stockMovements as labels_count' => fn (Builder $query) => $query->where('type', StockMovement::TYPE_IN),
                'stockMovements as shipped_count' => fn (Builder $query) => $query->where('type', StockMovement::TYPE_IN)->whereHas('shipment'),
                'labelPrints as child_prints_count' => fn (Builder $query) => $query->where('type', LabelType::Child),
            ])
            ->when($app, fn (Builder $query) => $app->packingLine() ? $query->where('line', $app->packingLine()) : $query->whereRaw('1 = 0'))
            ->when($isSearching, fn (Builder $query) => $this->whereMatches($query, $search), $inPeriod)
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        $weighingLogs = $includes(TraceApp::Weighing) ? WeighingLog::query()
            ->with('user', 'part', 'attempts', 'unlocker')
            ->when($isSearching, fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('kanban_raw', 'like', "%{$search}%")
                ->orWhere('label_raw', 'like', "%{$search}%")
                ->orWhere('label_part_no', $search)), $inPeriod)
            ->latest('id')
            ->limit(self::LIST_LIMIT)
            ->get() : collect();

        $deliveryItems = $includes(TraceApp::Delivery7l) ? DeliveryItem::query()
            ->with('delivery', 'user', 'part', 'stockIn', 'unlocker')
            ->when($isSearching, fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('kanban_raw', 'like', "%{$search}%")
                ->orWhere('label_raw', 'like', "%{$search}%")
                ->orWhereHas('delivery', fn (Builder $query) => $query->where('header_code', 'like', "%{$search}%")->orWhere('header_raw', 'like', "%{$search}%"))), $inPeriod)
            ->latest('id')
            ->limit(self::LIST_LIMIT)
            ->get() : collect();

        $prints = LabelPrint::query()
            ->with('user', 'packingLog', 'delivery')
            ->when($app, fn (Builder $query) => $query->where('app', $app))
            ->when($isSearching, fn (Builder $query) => $query->matching($search), $inPeriod)
            ->latest('id')
            ->paginate(100, pageName: 'prints_page')
            ->withQueryString();

        return view('tracking.index', [
            'search' => $search,
            'isSearching' => $isSearching,
            'from' => $from,
            'to' => $to,
            'app' => $app,
            'tab' => $validated['tab'] ?? self::TAB_SCAN,
            'logs' => $logs,
            'weighingLogs' => $weighingLogs,
            'deliveryItems' => $deliveryItems,
            'prints' => $prints,
            'scanCount' => $logs->total() + $weighingLogs->count() + $deliveryItems->count(),
        ]);
    }

    public function show(PackingLog $log): View
    {
        $log->load([
            'user', 'part', 'unlocker', 'labelPrints.user',
            'stockMovements' => fn ($query) => $query->where('type', StockMovement::TYPE_IN)->orderBy('tag_no'),
            'stockMovements.shipment.user',
            'stockMovements.shipment.deliveryItem.delivery.completer',
        ]);

        return view('tracking.show', ['log' => $log]);
    }

    /**
     * Cocokkan QR apa pun: kanban customer, label internal, casemark label box, label anakan / stok 7L,
     * kanban child / header Delivery 7L.
     *
     * @param  Builder<PackingLog>  $query
     */
    private function whereMatches(Builder $query, string $search): void
    {
        $like = "%{$search}%";

        $query->where(fn (Builder $query) => $query
            ->where('ekanban_raw', 'like', $like)
            ->orWhere('label_raw', 'like', $like)
            ->orWhere('casemark', 'like', $like)
            ->orWhere('module_no', 'like', $like)
            ->orWhere('ekanban_part_no', $search)
            ->orWhere('label_part_no', $search)
            ->orWhereHas('labelPrints', fn (Builder $query) => $query->where('qr_content', 'like', $like))
            ->orWhereHas('stockMovements', fn (Builder $query) => $query->where('qr_content', 'like', $like))
            ->orWhereHas('stockMovements.shipment.deliveryItem', fn (Builder $query) => $query
                ->where('kanban_raw', 'like', $like)
                ->orWhereHas('delivery', fn (Builder $query) => $query->where('header_code', 'like', $like))));
    }
}
