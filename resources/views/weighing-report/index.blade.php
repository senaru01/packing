<x-layouts.app title="Report Timbang" main-class="mx-auto max-w-[1600px] p-6">
    <div class="mb-5 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Report Timbang TMMIN</h1>
            <p class="text-sm text-muted">Riwayat menu TIMBANG TMMIN (pengganti sheet RecordAll Form Timbangan Ekport).</p>
        </div>
        <form method="GET" class="flex flex-wrap items-end gap-2">
            <div>
                <label class="field-label">Dari</label>
                <input type="date" name="from" value="{{ $filters['from']->toDateString() }}" class="input py-1.5">
            </div>
            <div>
                <label class="field-label">Sampai</label>
                <input type="date" name="to" value="{{ $filters['to']->toDateString() }}" class="input py-1.5">
            </div>
            <div>
                <label class="field-label">Hasil</label>
                <select name="result" class="input py-1.5">
                    <option value="">Semua</option>
                    @foreach (\App\Enums\WeighingStatus::cases() as $result)
                        <option value="{{ $result->value }}" @selected($filters['result'] === $result->value)>{{ $result->label() }}</option>
                    @endforeach
                    <option value="scan_ng" @selected($filters['result'] === 'scan_ng')>Scan NG</option>
                </select>
            </div>
            <div>
                <label class="field-label">Cari Part / Kanban</label>
                <input name="search" value="{{ $filters['search'] }}" class="input py-1.5" placeholder="53741-KK010">
            </div>
            <button class="btn-primary">Tampilkan</button>
            <a href="{{ route('weighing-report.export', request()->query()) }}" class="btn-ghost">Export (CSV)</a>
        </form>
    </div>

    <x-period-shortcuts route="weighing-report.index" :from="$filters['from']" :to="$filters['to']" class="mb-4" />

    <div class="mb-5 grid gap-4 md:grid-cols-4">
        @foreach ([['ok', 'Timbang OK', 'text-green-400'], ['manual', 'OK Hitung Manual', 'text-yellow-300'], ['pending', 'Belum Selesai', 'text-amber-400'], ['scan_ng', 'Scan NG', 'text-red-400']] as [$key, $caption, $color])
            <div class="panel p-4">
                <p class="field-label">{{ $caption }}</p>
                <p class="font-mono text-3xl font-black {{ $color }}">{{ number_format($summary[$key]) }}</p>
            </div>
        @endforeach
    </div>

    <div class="panel overflow-auto">
        <table class="table-grid">
            <thead>
                <tr>
                    <th>Waktu Scan</th>
                    <th>Operator</th>
                    <th>Kode Kanban</th>
                    <th>Part No</th>
                    <th class="text-right">Qty</th>
                    <th class="text-right">Standar</th>
                    <th class="text-right">Min – Max</th>
                    <th>Riwayat Timbang</th>
                    <th>Hasil</th>
                    <th>Selesai</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr class="hover:bg-panel-2">
                        <td class="font-mono text-xs whitespace-nowrap">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                        <td class="whitespace-nowrap">{{ $log->user?->name }}</td>
                        <td class="font-mono text-xs">{{ $log->kanban_code }}</td>
                        <td class="font-mono font-bold whitespace-nowrap">{{ $log->part?->part_no ?? $log->label_part_no }}</td>
                        <td class="text-right font-mono">{{ $log->qty }}</td>
                        <td class="text-right font-mono">{{ $log->weight_per_box !== null ? number_format($log->weight_per_box, 2, ',', '.') : '—' }}</td>
                        <td class="text-right font-mono text-xs whitespace-nowrap">{{ $log->weight_min !== null ? number_format($log->weight_min, 2, ',', '.').' – '.number_format($log->weight_max, 2, ',', '.') : '—' }}</td>
                        <td class="font-mono text-xs">
                            @foreach ($log->attempts as $attempt)
                                <span @class(['text-green-400' => $attempt->result->passes(), 'text-red-400' => ! $attempt->result->passes()])>{{ $attempt->weight !== null ? number_format($attempt->weight, 2, ',', '.').' g' : 'hitung '.$attempt->manual_qty.' pcs' }}</span>@if (! $loop->last)<span class="text-muted"> → </span>@endif
                            @endforeach
                        </td>
                        <td>
                            @if ($log->status !== \App\Enums\ScanStatus::Ok)
                                <span class="badge status-mismatch">{{ $log->status->label() }}</span>
                            @else
                                <span class="badge {{ $log->result->cssClass() }}">{{ $log->result->label() }}</span>
                            @endif
                        </td>
                        <td class="font-mono text-xs whitespace-nowrap">{{ $log->completed_at?->format('H:i:s') ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="py-8 text-center text-muted">Belum ada data timbang.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-4 py-3">{{ $logs->links() }}</div>
    </div>
</x-layouts.app>
