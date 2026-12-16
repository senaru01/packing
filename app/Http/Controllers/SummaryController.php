<?php

namespace App\Http\Controllers;

use App\Enums\DeliveryStatus;
use App\Enums\PackingLine;
use App\Enums\ScanStatus;
use App\Models\Delivery;
use App\Models\DeliveryItem;
use App\Models\PackingLog;
use App\Models\StockMovement;
use App\Models\User;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * General summary semua sistem: Packing ADM D40L, TMMIN CEVD, Export 7L (stok) dan Pengiriman 7L.
 */
class SummaryController extends Controller
{
    /**
     * Maksimal hari yang ditampilkan di tren harian.
     */
    private const MAX_TREND_DAYS = 31;

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $from = Carbon::parse($validated['from'] ?? today())->startOfDay();
        $to = Carbon::parse($validated['to'] ?? today())->endOfDay();

        if ($from->greaterThan($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        $range = [$from, $to];

        return view('summary.index', [
            'from' => $from,
            'to' => $to,
            'lines' => $this->packingByLine($range),
            'stock' => $this->stock($range),
            'delivery' => $this->delivery($range),
            'trend' => $this->trend($from, $to),
            'operators' => $this->operators($range),
            'activeLocks' => PackingLog::query()->where('status', ScanStatus::Mismatch)->whereNull('unlocked_at')->count()
                + DeliveryItem::query()->whereIn('status', DeliveryStatus::lockingStatuses())->whereNull('unlocked_at')->count(),
        ]);
    }

    /**
     * Hasil scan packing per line.
     *
     * @param  array{Carbon, Carbon}  $range
     * @return Collection<string, array{line: PackingLine, scans: int, ok: int, ok_qty: int, ng: int, accuracy: float, statuses: array<string, int>}>
     */
    private function packingByLine(array $range): Collection
    {
        $rows = PackingLog::query()
            ->toBase()
            ->whereBetween('created_at', $range)
            ->selectRaw('line, status, count(*) as total, coalesce(sum(qty), 0) as qty')
            ->groupBy('line', 'status')
            ->get()
            ->groupBy('line');

        return collect(PackingLine::cases())->mapWithKeys(function (PackingLine $line) use ($rows): array {
            $statuses = ($rows->get($line->value) ?? collect())->mapWithKeys(fn (object $row): array => [$row->status => (int) $row->total]);
            $scans = (int) $statuses->sum();
            $ok = (int) ($statuses[ScanStatus::Ok->value] ?? 0);

            return [$line->value => [
                'line' => $line,
                'scans' => $scans,
                'ok' => $ok,
                'ok_qty' => (int) (($rows->get($line->value) ?? collect())->firstWhere('status', ScanStatus::Ok->value)->qty ?? 0),
                'ng' => $scans - $ok,
                'accuracy' => $scans > 0 ? round($ok / $scans * 100, 1) : 0.0,
                'statuses' => $statuses->all(),
            ]];
        });
    }

    /**
     * @param  array{Carbon, Carbon}  $range
     * @return array{in_bags: int, in_qty: int, out_bags: int, out_qty: int, balance_bags: int, balance_qty: int}
     */
    private function stock(array $range): array
    {
        $period = StockMovement::query()
            ->toBase()
            ->whereBetween('created_at', $range)
            ->selectRaw('type, coalesce(sum(bags), 0) as bags, coalesce(sum(qty), 0) as qty')
            ->groupBy('type')
            ->get()
            ->keyBy('type');

        $balance = StockMovement::query()->toBase()->selectRaw('coalesce(sum(bags), 0) as bags, coalesce(sum(qty), 0) as qty')->first();

        return [
            'in_bags' => (int) ($period->get(StockMovement::TYPE_IN)->bags ?? 0),
            'in_qty' => (int) ($period->get(StockMovement::TYPE_IN)->qty ?? 0),
            'out_bags' => -(int) ($period->get(StockMovement::TYPE_OUT)->bags ?? 0),
            'out_qty' => -(int) ($period->get(StockMovement::TYPE_OUT)->qty ?? 0),
            'balance_bags' => (int) $balance->bags,
            'balance_qty' => (int) $balance->qty,
        ];
    }

    /**
     * @param  array{Carbon, Carbon}  $range
     * @return array{headers: int, completed: int, open: int, ok: int, ok_qty: int, ng: int, statuses: array<string, int>}
     */
    private function delivery(array $range): array
    {
        $statuses = DeliveryItem::query()
            ->toBase()
            ->whereBetween('created_at', $range)
            ->selectRaw('status, count(*) as total, coalesce(sum(qty), 0) as qty')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $headers = Delivery::query()->toBase()->whereBetween('created_at', $range)
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $ok = (int) ($statuses->get(DeliveryStatus::Ok->value)->total ?? 0);

        return [
            'headers' => (int) $headers->sum(),
            'completed' => (int) ($headers[Delivery::STATUS_COMPLETED] ?? 0),
            'open' => (int) ($headers[Delivery::STATUS_OPEN] ?? 0),
            'ok' => $ok,
            'ok_qty' => (int) ($statuses->get(DeliveryStatus::Ok->value)->qty ?? 0),
            'ng' => (int) $statuses->sum('total') - $ok,
            'statuses' => $statuses->map(fn (object $row): int => (int) $row->total)->all(),
        ];
    }

    /**
     * Tren harian: box OK ADM & TMMIN, label stok 7L masuk, kanban child 7L terkirim.
     *
     * @return array{days: Collection<int, array{day: Carbon, values: array<string, int>}>, series: array<string, string>, max: int}
     */
    private function trend(Carbon $from, Carbon $to): array
    {
        $start = $from->copy()->max($to->copy()->startOfDay()->subDays(self::MAX_TREND_DAYS - 1));
        $range = [$start, $to];

        $packing = PackingLog::query()->toBase()->whereBetween('created_at', $range)
            ->where('status', ScanStatus::Ok->value)
            ->whereIn('line', [PackingLine::Adm->value, PackingLine::Tmmin->value])
            ->selectRaw('date(created_at) as day, line as series, count(*) as total')
            ->groupByRaw('date(created_at), line')
            ->get();

        $stockIn = StockMovement::query()->toBase()->whereBetween('created_at', $range)
            ->where('type', StockMovement::TYPE_IN)
            ->selectRaw("date(created_at) as day, 'stock_in' as series, coalesce(sum(bags), 0) as total")
            ->groupByRaw('date(created_at)')
            ->get();

        $shipped = DeliveryItem::query()->toBase()->whereBetween('created_at', $range)
            ->where('status', DeliveryStatus::Ok->value)
            ->selectRaw("date(created_at) as day, 'shipped' as series, count(*) as total")
            ->groupByRaw('date(created_at)')
            ->get();

        $counts = $packing->concat($stockIn)->concat($shipped)
            ->groupBy(fn (object $row): string => Carbon::parse($row->day)->toDateString());

        $series = [
            PackingLine::Adm->value => PackingLine::Adm->label(),
            PackingLine::Tmmin->value => PackingLine::Tmmin->label(),
            'stock_in' => 'Stok 7L Masuk',
            'shipped' => 'Delivery 7L',
        ];

        $days = collect(CarbonPeriod::create($start, $to->copy()->startOfDay()))
            ->map(function (Carbon $day) use ($counts, $series): array {
                $dayCounts = $counts->get($day->toDateString()) ?? collect();

                return [
                    'day' => $day->copy(),
                    'values' => collect($series)->map(fn (string $caption, string $key): int => (int) $dayCounts->where('series', $key)->sum('total'))->all(),
                ];
            });

        return [
            'days' => $days,
            'series' => $series,
            'max' => (int) $days->flatMap(fn (array $day): array => array_values($day['values']))->max(),
        ];
    }

    /**
     * Pencapaian per operator di semua sistem.
     *
     * @param  array{Carbon, Carbon}  $range
     * @return Collection<int, object>
     */
    private function operators(array $range): Collection
    {
        $packing = PackingLog::query()->toBase()->whereBetween('created_at', $range)
            ->selectRaw('user_id, line, sum(case when status = ? then 1 else 0 end) as ok, sum(case when status <> ? then 1 else 0 end) as ng', [ScanStatus::Ok->value, ScanStatus::Ok->value])
            ->groupBy('user_id', 'line')
            ->get();

        $shipping = DeliveryItem::query()->toBase()->whereBetween('created_at', $range)
            ->selectRaw('user_id, sum(case when status = ? then 1 else 0 end) as ok, sum(case when status <> ? then 1 else 0 end) as ng', [DeliveryStatus::Ok->value, DeliveryStatus::Ok->value])
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        $userIds = $packing->pluck('user_id')->merge($shipping->keys())->unique();
        $users = User::query()->whereIn('id', $userIds)->get()->keyBy('id');

        return $userIds
            ->map(function (int|string $userId) use ($packing, $shipping, $users): object {
                $userId = (int) $userId;
                $userPacking = $packing->where('user_id', $userId)->keyBy('line');
                $lines = collect(PackingLine::cases())->mapWithKeys(fn (PackingLine $line): array => [$line->value => (int) ($userPacking->get($line->value)->ok ?? 0)]);
                $shipped = (int) ($shipping->get($userId)->ok ?? 0);
                $ng = (int) $userPacking->sum('ng') + (int) ($shipping->get($userId)->ng ?? 0);
                $total = $lines->sum() + $shipped;

                return (object) [
                    'user' => $users->get($userId),
                    'lines' => $lines->all(),
                    'shipped' => $shipped,
                    'total' => $total,
                    'ng' => $ng,
                    'accuracy' => $total + $ng > 0 ? round($total / ($total + $ng) * 100, 1) : 0.0,
                ];
            })
            ->sortByDesc('total')
            ->values();
    }
}
