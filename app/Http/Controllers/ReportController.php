<?php

namespace App\Http\Controllers;

use App\Enums\PackingLine;
use App\Enums\ScanStatus;
use App\Models\PackingLog;
use App\Models\User;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pengganti sheet RecordAll / RecordDay + MdlEksport1/2 (export ke Excel).
 */
class ReportController extends Controller
{
    /**
     * Maksimal kolom tanggal di matriks harian operator.
     */
    private const MAX_DAILY_COLUMNS = 31;

    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $query = $this->query($filters);
        $days = $this->days($filters);

        return view('report.index', [
            'filters' => $filters,
            'statuses' => ScanStatus::cases(),
            'logs' => (clone $query)->with('user', 'unlocker')->latest('id')->paginate(50)->withQueryString(),
            'statusSummary' => (clone $query)->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'partSummary' => (clone $query)->toBase()
                ->where('status', ScanStatus::Ok->value)
                ->selectRaw('ekanban_part_no, count(*) as boxes, coalesce(sum(qty), 0) as total_qty')
                ->groupBy('ekanban_part_no')
                ->orderByDesc('boxes')
                ->get(),
            'operatorSummary' => $this->operatorSummary($filters),
            'days' => $days,
            'dailyMatrix' => $this->dailyMatrix($filters, $days),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);
        $query = $this->query($filters)->with('user', 'unlocker')->oldest('id');

        return $this->csv('Packing Report', $filters, function ($handle) use ($query): void {
            fputcsv($handle, [
                'No', 'Tanggal/Jam', 'Line', 'Operator', 'NIK', 'Status', 'Module / Kanban', 'Part No E-Kanban', 'Part No Label',
                'Qty', 'Casemark', 'Jumlah Print', 'Dibuka Oleh', 'Catatan', 'QR E-Kanban', 'QR Label',
            ], ';');

            $number = 0;
            $query->chunk(500, function ($logs) use ($handle, &$number): void {
                foreach ($logs as $log) {
                    fputcsv($handle, [
                        ++$number,
                        $log->created_at->format('Y-m-d H:i:s'),
                        $log->line->label(),
                        $log->user?->name,
                        $log->user?->nik,
                        $log->status->label(),
                        $log->module_no,
                        $log->ekanban_part_no,
                        $log->label_part_no,
                        $log->qty,
                        $log->casemark,
                        $log->print_count,
                        $log->unlocker?->name,
                        $log->unlock_note,
                        $log->ekanban_raw,
                        $log->label_raw,
                    ], ';');
                }
            });
        });
    }

    /**
     * Rekap harian per operator (1 baris = 1 operator per tanggal), siap dijadikan grafik di Excel.
     */
    public function exportOperators(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);

        $rows = $this->baseQuery($filters)
            ->toBase()
            ->join('users', 'users.id', '=', 'packing_logs.user_id')
            ->selectRaw('date(packing_logs.created_at) as day, users.nik, users.name')
            ->selectRaw($this->statusCountsSql())
            ->groupByRaw('date(packing_logs.created_at), users.id, users.nik, users.name')
            ->orderBy('day')
            ->orderBy('users.name')
            ->get();

        return $this->csv('Rekap Operator', $filters, function ($handle) use ($rows): void {
            fputcsv($handle, ['Tanggal', 'NIK', 'Operator', 'Box OK', 'Qty OK', 'NG (Berbeda)', 'Belum Terdaftar', 'Scan Ganda', 'Akurasi %'], ';');

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row->day, $row->nik, $row->name, $row->ok_boxes, $row->ok_qty,
                    $row->mismatch, $row->unregistered, $row->duplicate, $this->accuracy($row),
                ], ';');
            }
        });
    }

    /**
     * @param  array{from: Carbon, to: Carbon, status: ?string, line: ?string, search: ?string}  $filters
     * @return Collection<int, object>
     */
    private function operatorSummary(array $filters): Collection
    {
        $rows = $this->baseQuery($filters)
            ->toBase()
            ->selectRaw('user_id, min(created_at) as first_scan, max(created_at) as last_scan, count(distinct date(created_at)) as active_days')
            ->selectRaw($this->statusCountsSql())
            ->groupBy('user_id')
            ->get();

        $users = User::query()->whereIn('id', $rows->pluck('user_id'))->get()->keyBy('id');

        return $rows
            ->map(function (object $row) use ($users): object {
                $row->user = $users->get($row->user_id);
                $row->first_scan = Carbon::parse($row->first_scan);
                $row->last_scan = Carbon::parse($row->last_scan);
                $row->accuracy = $this->accuracy($row);

                return $row;
            })
            ->sortByDesc('ok_boxes')
            ->values();
    }

    /**
     * Box OK per operator per tanggal.
     *
     * @param  array{from: Carbon, to: Carbon, status: ?string, line: ?string, search: ?string}  $filters
     * @param  Collection<int, Carbon>  $days
     * @return array{rows: Collection<int, array{user: ?User, counts: array<string, int>, total: int}>, max: int, dayTotals: array<string, int>}
     */
    private function dailyMatrix(array $filters, Collection $days): array
    {
        $counts = $this->baseQuery($filters)
            ->toBase()
            ->where('status', ScanStatus::Ok->value)
            ->where('created_at', '>=', $days->first()->copy()->startOfDay())
            ->selectRaw('user_id, date(created_at) as day, count(*) as boxes')
            ->groupByRaw('user_id, date(created_at)')
            ->get();

        $users = User::query()->whereIn('id', $counts->pluck('user_id')->unique())->get()->keyBy('id');

        $rows = $counts->groupBy('user_id')
            ->map(fn (Collection $userCounts, int $userId): array => [
                'user' => $users->get($userId),
                'counts' => $userCounts->mapWithKeys(fn (object $count): array => [Carbon::parse($count->day)->toDateString() => (int) $count->boxes])->all(),
                'total' => (int) $userCounts->sum('boxes'),
            ])
            ->sortByDesc('total')
            ->values();

        return [
            'rows' => $rows,
            'max' => (int) $counts->max('boxes'),
            'dayTotals' => $counts->groupBy(fn (object $count): string => Carbon::parse($count->day)->toDateString())
                ->map(fn (Collection $dayCounts): int => (int) $dayCounts->sum('boxes'))
                ->all(),
        ];
    }

    /**
     * @param  array{from: Carbon, to: Carbon, status: ?string, line: ?string, search: ?string}  $filters
     * @return Collection<int, Carbon>
     */
    private function days(array $filters): Collection
    {
        $from = $filters['from']->copy()->max($filters['to']->copy()->startOfDay()->subDays(self::MAX_DAILY_COLUMNS - 1));

        return collect(CarbonPeriod::create($from, $filters['to']->copy()->startOfDay()))
            ->map(fn (Carbon $day): Carbon => $day->copy());
    }

    private function statusCountsSql(): string
    {
        return collect([
            'ok_boxes' => ScanStatus::Ok,
            'mismatch' => ScanStatus::Mismatch,
            'unregistered' => ScanStatus::Unregistered,
            'duplicate' => ScanStatus::Duplicate,
        ])
            ->map(fn (ScanStatus $status, string $alias): string => "sum(case when status = '{$status->value}' then 1 else 0 end) as {$alias}")
            ->push("coalesce(sum(case when status = '".ScanStatus::Ok->value."' then qty else 0 end), 0) as ok_qty")
            ->implode(', ');
    }

    /**
     * Akurasi = box OK dibanding semua scan operator (OK + NG + belum terdaftar + ganda).
     */
    private function accuracy(object $row): float
    {
        $total = $row->ok_boxes + $row->mismatch + $row->unregistered + $row->duplicate;

        return $total > 0 ? round($row->ok_boxes / $total * 100, 1) : 0.0;
    }

    /**
     * @param  array{from: Carbon, to: Carbon, status: ?string, line: ?string, search: ?string}  $filters
     * @param  callable(resource): void  $write
     */
    private function csv(string $title, array $filters, callable $write): StreamedResponse
    {
        $fileName = $title.' '.$filters['from']->format('Ymd').'-'.$filters['to']->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($write): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            $write($handle);
            fclose($handle);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array{from: Carbon, to: Carbon, status: ?string, line: ?string, search: ?string}
     */
    private function filters(Request $request): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'status' => ['nullable', 'string'],
            'line' => ['nullable', 'string'],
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
            'status' => ScanStatus::tryFrom($validated['status'] ?? '')?->value,
            'line' => PackingLine::tryFrom($validated['line'] ?? '')?->value,
            'search' => $validated['search'] ?? null,
        ];
    }

    /**
     * Filter periode + pencarian part (tanpa filter status), dipakai rekap operator.
     *
     * @param  array{from: Carbon, to: Carbon, status: ?string, line: ?string, search: ?string}  $filters
     * @return Builder<PackingLog>
     */
    private function baseQuery(array $filters): Builder
    {
        return PackingLog::query()
            ->whereBetween('packing_logs.created_at', [$filters['from'], $filters['to']])
            ->when($filters['line'], fn (Builder $query, string $line) => $query->where('packing_logs.line', $line))
            ->when($filters['search'], fn (Builder $query, string $search) => $query->where(function (Builder $query) use ($search): void {
                $query->where('ekanban_part_no', 'like', "%{$search}%")
                    ->orWhere('label_part_no', 'like', "%{$search}%")
                    ->orWhere('module_no', 'like', "%{$search}%");
            }));
    }

    /**
     * @param  array{from: Carbon, to: Carbon, status: ?string, line: ?string, search: ?string}  $filters
     * @return Builder<PackingLog>
     */
    private function query(array $filters): Builder
    {
        return $this->baseQuery($filters)
            ->when($filters['status'], fn (Builder $query, string $status) => $query->where('status', $status));
    }
}
