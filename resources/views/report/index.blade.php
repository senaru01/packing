<x-layouts.app title="Report" main-class="mx-auto max-w-[1600px] p-6">
    <div class="mb-5 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Report Packing</h1>
            <p class="text-sm text-muted">Riwayat semua scan (pengganti sheet RecordAll / RecordDay).</p>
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
                <label class="field-label">Line</label>
                <select name="line" class="input py-1.5">
                    <option value="">Semua</option>
                    @foreach (\App\Enums\PackingLine::cases() as $packingLine)
                        <option value="{{ $packingLine->value }}" @selected($filters['line'] === $packingLine->value)>{{ $packingLine->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="field-label">Status</label>
                <select name="status" class="input py-1.5">
                    <option value="">Semua</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="field-label">Cari Part / Module / Kanban</label>
                <input name="search" value="{{ $filters['search'] }}" class="input py-1.5" placeholder="66130-BZ010">
            </div>
            <button class="btn-primary">Tampilkan</button>
            <a href="{{ route('report.export', request()->query()) }}" class="btn-ghost">Export Detail (CSV)</a>
        </form>
    </div>

    <x-period-shortcuts route="report.index" :from="$filters['from']" :to="$filters['to']" class="mb-5" />

    <div class="mb-5 grid grid-cols-2 gap-3 md:grid-cols-4">
        @foreach ($statuses as $status)
            <div class="panel px-4 py-3">
                <p class="text-[11px] font-semibold tracking-widest text-muted uppercase">{{ $status->label() }}</p>
                <p class="font-mono text-3xl font-black">{{ number_format($statusSummary[$status->value] ?? 0) }}</p>
            </div>
        @endforeach
    </div>

    @include('report.partials.operators')

    <div class="grid gap-5 lg:grid-cols-4">
        <div class="panel overflow-hidden lg:col-span-3">
            <div class="panel-title">Detail Scan</div>
            <div class="overflow-x-auto">
                <table class="table-grid">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Operator</th>
                            <th>Line</th>
                            <th>Status</th>
                            <th>Module / Kanban</th>
                            <th>Part E-Kanban</th>
                            <th>Part Label</th>
                            <th class="text-right">Qty</th>
                            <th>Print</th>
                            <th>Keterangan</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($logs as $log)
                            <tr class="hover:bg-panel-2">
                                <td class="font-mono text-xs whitespace-nowrap">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                                <td class="whitespace-nowrap">{{ $log->user?->name }}</td>
                                <td class="text-xs whitespace-nowrap text-muted">{{ $log->line->label() }}</td>
                                <td><span class="badge status-{{ $log->status->value }}">{{ $log->status->label() }}</span></td>
                                <td class="font-mono text-xs whitespace-nowrap">{{ $log->module_no }}</td>
                                <td class="font-mono whitespace-nowrap">{{ $log->ekanban_part_no }}</td>
                                <td @class(['font-mono whitespace-nowrap', 'text-red-400' => $log->ekanban_part_no !== $log->label_part_no])>{{ $log->label_part_no }}</td>
                                <td class="text-right font-mono">{{ $log->qty }}</td>
                                <td class="font-mono text-xs">{{ $log->print_count }}×</td>
                                <td class="text-xs text-muted">
                                    @if ($log->unlocked_at)
                                        Dibuka {{ $log->unlocker?->name }} {{ $log->unlocked_at->format('H:i') }}{{ $log->unlock_note ? ' — '.$log->unlock_note : '' }}
                                    @elseif ($log->isLocked())
                                        <span class="text-red-400">Masih terkunci</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($log->casemark)
                                        <a href="{{ route('label.main', $log) }}" target="_blank" class="text-xs font-semibold text-scan hover:underline">Cetak ulang</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="11" class="py-10 text-center text-muted">Belum ada data pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-3">{{ $logs->links() }}</div>
        </div>

        <div class="panel h-fit overflow-hidden">
            <div class="panel-title">Rekap per Part (OK)</div>
            <table class="table-grid">
                <thead><tr><th>Part No</th><th class="text-right">Box</th><th class="text-right">Qty</th></tr></thead>
                <tbody>
                    @forelse ($partSummary as $row)
                        <tr>
                            <td class="font-mono">{{ $row->ekanban_part_no }}</td>
                            <td class="text-right font-mono">{{ $row->boxes }}</td>
                            <td class="text-right font-mono">{{ number_format($row->total_qty) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="py-6 text-center text-muted">—</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.app>
