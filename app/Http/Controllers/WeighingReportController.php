<?php

namespace App\Http\Controllers;

use App\Enums\ScanStatus;
use App\Enums\WeighingStatus;
use App\Models\WeighingAttempt;
use App\Models\WeighingLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Report Timbang TMMIN (pengganti sheet RecordAll + MdlEksport2 "SPR Timbangan").
 */
class WeighingReportController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $query = $this->query($filters);

        return view('weighing-report.index', [
            'filters' => $filters,
            'logs' => (clone $query)->with('user', 'part', 'attempts')->latest('id')->paginate(50)->withQueryString(),
            'summary' => [
                'ok' => (clone $query)->where('result', WeighingStatus::Ok)->count(),
                'manual' => (clone $query)->where('result', WeighingStatus::Manual)->count(),
                'pending' => (clone $query)->where('result', WeighingStatus::Pending)->count(),
                'scan_ng' => (clone $query)->where('status', '!=', ScanStatus::Ok)->count(),
            ],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);
        $query = $this->query($filters)->with('user', 'part', 'attempts')->oldest('id');
        $fileName = 'SPR Timbangan '.$filters['from']->format('Ymd').'-'.$filters['to']->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($query): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'No', 'Tanggal/Jam Scan', 'Operator', 'NIK', 'Kode Kanban', 'Part No', 'Part No Label', 'Status Scan', 'Qty',
                'Standar Berat', 'Berat Min', 'Berat Max', 'Actual Check (terakhir)', 'Jumlah Timbang', 'Hitung Manual', 'Hasil', 'Selesai', 'QR Kanban', 'QR Label',
            ], ';');

            $number = 0;
            $query->chunk(500, function ($logs) use ($handle, &$number): void {
                foreach ($logs as $log) {
                    $weights = $log->attempts->whereNotNull('weight');
                    fputcsv($handle, [
                        ++$number,
                        $log->created_at->format('Y-m-d H:i:s'),
                        $log->user?->name,
                        $log->user?->nik,
                        $log->kanban_code,
                        $log->part?->part_no,
                        $log->label_part_no,
                        $log->status->label(),
                        $log->qty,
                        $log->weight_per_box,
                        $log->weight_min,
                        $log->weight_max,
                        $weights->last()?->weight,
                        $weights->count(),
                        $log->attempts->whereNotNull('manual_qty')->map(fn (WeighingAttempt $attempt): string => $attempt->manual_qty.' pcs')->implode(', '),
                        $log->result?->label() ?? 'Scan NG',
                        $log->completed_at?->format('Y-m-d H:i:s'),
                        $log->kanban_raw,
                        $log->label_raw,
                    ], ';');
                }
            });
            fclose($handle);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @param  array{from: Carbon, to: Carbon, result: ?string, search: ?string}  $filters
     * @return Builder<WeighingLog>
     */
    private function query(array $filters): Builder
    {
        return WeighingLog::query()
            ->whereBetween('created_at', [$filters['from'], $filters['to']])
            ->when($filters['result'] === 'scan_ng', fn (Builder $query) => $query->where('status', '!=', ScanStatus::Ok))
            ->when(WeighingStatus::tryFrom((string) $filters['result']), fn (Builder $query, WeighingStatus $result) => $query->where('result', $result))
            ->when($filters['search'], fn (Builder $query, string $search) => $query->where(fn (Builder $query) => $query
                ->where('kanban_code', 'like', "%{$search}%")
                ->orWhere('label_part_no', 'like', "%{$search}%")
                ->orWhereHas('part', fn (Builder $query) => $query->where('part_no', 'like', "%{$search}%"))));
    }

    /**
     * @return array{from: Carbon, to: Carbon, result: ?string, search: ?string}
     */
    private function filters(Request $request): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'result' => ['nullable', 'string'],
            'search' => ['nullable', 'string', 'max:50'],
        ]);

        $from = Carbon::parse($validated['from'] ?? today())->startOfDay();

        return [
            'from' => $from,
            'to' => Carbon::parse($validated['to'] ?? $from)->endOfDay(),
            'result' => $validated['result'] ?? null,
            'search' => isset($validated['search']) ? mb_strtoupper(trim($validated['search'])) : null,
        ];
    }
}
