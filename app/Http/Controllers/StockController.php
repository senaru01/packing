<?php

namespace App\Http\Controllers;

use App\Enums\PackingLine;
use App\Models\Part;
use App\Models\StockMovement;
use App\Services\PackingScanService;
use App\Services\StockRefillService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Stok export 7L (Timur Tengah): masuk dari cetak label special, keluar dari Pengiriman 7L.
 */
class StockController extends Controller
{
    public function index(Request $request, StockRefillService $refill): View
    {
        $validated = $request->validate(['date' => ['nullable', 'date']]);
        $date = Carbon::parse($validated['date'] ?? today())->startOfDay();

        $balances = StockMovement::query()
            ->selectRaw('part_id, sum(bags) as bags, sum(qty) as qty, max(created_at) as last_at')
            ->groupBy('part_id')
            ->get()
            ->keyBy('part_id');

        $dayMovements = fn (string $type) => StockMovement::query()
            ->where('type', $type)
            ->whereDate('created_at', $date)
            ->selectRaw('part_id, sum(bags) as bags, sum(qty) as qty')
            ->groupBy('part_id')
            ->get()
            ->keyBy('part_id');

        $dayIn = $dayMovements(StockMovement::TYPE_IN);
        $dayOut = $dayMovements(StockMovement::TYPE_OUT);

        $parts = Part::query()
            ->forLine(PackingLine::Export7l->partLine())
            ->where(fn ($query) => $query
                ->where(fn ($query) => $query->where('dock', PackingScanService::EXPORT_7L_DOCK)->where('is_active', true))
                ->orWhereIn('id', $balances->keys()))
            ->orderByRaw('rack_address is null')
            ->orderBy('rack_address')
            ->orderBy('part_no')
            ->get();

        return view('stock.index', [
            'date' => $date,
            'parts' => $parts,
            'balances' => $balances,
            'dayIn' => $dayIn,
            'dayOut' => $dayOut,
            'refillList' => $refill->belowMinimum(),
            'movements' => StockMovement::query()
                ->with('part', 'user', 'deliveryItem.delivery')
                ->whereDate('created_at', $date)
                ->latest('id')
                ->limit(200)
                ->get(),
        ]);
    }
}
