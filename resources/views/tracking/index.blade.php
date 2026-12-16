<x-layouts.app title="History & Tracer" main-class="mx-auto max-w-[1600px] p-6">
    @php($tabUrl = fn (string $target): string => request()->fullUrlWithQuery(['tab' => $target, 'page' => null, 'prints_page' => null]))
    <div class="mb-5 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">History &amp; Tracer</h1>
            <p class="text-sm text-muted">Jejak semua aplikasi: label internal dipasangkan dengan kanban apa, kapan discan, ditimbang, dikirim, dan setiap label yang dicetak.</p>
        </div>
        <form method="GET" class="flex flex-wrap items-end gap-2">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div>
                <label class="field-label">Scan / ketik QR apa saja</label>
                <input name="q" value="{{ $search }}" autofocus class="input w-96 py-1.5 font-mono" placeholder="Kanban, label internal, label box, label anakan, label konfirmasi…">
            </div>
            <div>
                <label class="field-label">Dari</label>
                <input type="date" name="from" value="{{ $from->toDateString() }}" class="input py-1.5">
            </div>
            <div>
                <label class="field-label">Sampai</label>
                <input type="date" name="to" value="{{ $to->toDateString() }}" class="input py-1.5">
            </div>
            <div>
                <label class="field-label">Aplikasi</label>
                <select name="app" class="input py-1.5">
                    <option value="">Semua</option>
                    @foreach (\App\Enums\TraceApp::cases() as $traceApp)
                        <option value="{{ $traceApp->value }}" @selected($app === $traceApp)>{{ $traceApp->label() }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn-primary">Cari</button>
            @if ($search !== '' || $app)
                <a href="{{ route('tracking.index', ['tab' => $tab]) }}" class="btn-ghost">Reset</a>
            @endif
        </form>
    </div>

    <p class="mb-3 text-sm text-slate-300">
        @if ($isSearching)
            Hasil pencarian <span class="font-mono text-scan">{{ $search }}</span> di semua tanggal.
        @else
            @if ($search !== '')<span class="text-yellow-300">Ketik minimal 3 karakter untuk mencari.</span>@endif
            Periode {{ $from->translatedFormat('d M Y') }}{{ $from->isSameDay($to) ? '' : ' – '.$to->translatedFormat('d M Y') }}.
        @endif
        {{ $app ? 'Aplikasi: '.$app->label().'.' : 'Semua aplikasi.' }}
    </p>

    <div class="mb-4 flex gap-1 border-b border-line">
        @foreach ([\App\Http\Controllers\TrackingController::TAB_SCAN => ['Jejak Scan', $scanCount], \App\Http\Controllers\TrackingController::TAB_PRINT => ['Jejak Cetak Label', $prints->total()]] as $tabKey => [$tabCaption, $tabCount])
            <a href="{{ $tabUrl($tabKey) }}" @class([
                '-mb-px rounded-t-md border px-5 py-2 text-sm font-semibold',
                'border-line border-b-panel bg-panel text-scan' => $tab === $tabKey,
                'border-transparent text-muted hover:text-white' => $tab !== $tabKey,
            ])>{{ $tabCaption }} <span class="ml-1 rounded bg-panel-2 px-1.5 font-mono text-xs">{{ $tabCount }}</span></a>
        @endforeach
    </div>

    @if ($tab === \App\Http\Controllers\TrackingController::TAB_SCAN)
    @if (! $app || $app->packingLine())
    <div class="panel mb-5 overflow-auto">
        <div class="panel-title"><span>Scan Packing (ADM · TMMIN · Export 7L)</span><span class="normal-case tracking-normal">{{ $logs->total() }} scan · klik baris untuk detail tracer</span></div>
        <table class="table-grid">
            <thead>
                <tr>
                    <th>Waktu Scan</th>
                    <th>Line</th>
                    <th>Operator</th>
                    <th>Part No</th>
                    <th>Kanban Customer</th>
                    <th>Label Internal</th>
                    <th>Status</th>
                    <th>Label Dicetak</th>
                    <th>Dikirim (7L)</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr class="cursor-pointer hover:bg-panel-2" onclick="window.location='{{ route('tracking.show', $log) }}'">
                        <td class="font-mono text-xs whitespace-nowrap"><a href="{{ route('tracking.show', $log) }}" class="text-scan hover:underline">{{ $log->created_at->format('d/m/Y H:i:s') }}</a></td>
                        <td class="text-xs whitespace-nowrap">{{ $log->line->label() }}</td>
                        <td class="whitespace-nowrap">{{ $log->user?->name }}</td>
                        <td class="font-mono font-bold whitespace-nowrap">{{ $log->part?->part_no ?? $log->ekanban_part_no }}</td>
                        <td class="max-w-56 truncate font-mono text-xs" title="{{ $log->ekanban_raw }}">{{ $log->line->requiresKanban() ? $log->ekanban_raw : '—' }}</td>
                        <td class="max-w-56 truncate font-mono text-xs" title="{{ $log->label_raw }}">{{ $log->label_raw }}</td>
                        <td><span class="badge {{ match ($log->status) { \App\Enums\ScanStatus::Ok => 'status-ok', \App\Enums\ScanStatus::Mismatch => 'status-mismatch', \App\Enums\ScanStatus::Duplicate => 'status-duplicate', default => 'status-unregistered' } }}">{{ $log->status->label() }}</span></td>
                        <td class="font-mono text-xs whitespace-nowrap">
                            @if ($log->line->buildsStock())
                                {{ $log->labels_count }} label anakan
                            @elseif ($log->first_printed_at ?? $log->printed_at)
                                {{ ($log->first_printed_at ?? $log->printed_at)->format('d/m H:i:s') }} <span class="text-muted">({{ $log->print_count }}×{{ $log->child_prints_count ? ' · '.$log->child_prints_count.' anakan' : '' }})</span>
                            @else
                                <span class="text-muted">belum</span>
                            @endif
                        </td>
                        <td class="font-mono text-xs whitespace-nowrap">
                            @if ($log->line->buildsStock())
                                <span @class(['text-green-400' => $log->labels_count > 0 && $log->shipped_count === $log->labels_count])>{{ $log->shipped_count }}/{{ $log->labels_count }}</span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="py-8 text-center text-muted">Tidak ada scan.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-4 py-3">{{ $logs->links() }}</div>
    </div>
    @endif

    @if ($weighingLogs->isNotEmpty())
        <div class="panel mb-5 overflow-auto">
            <div class="panel-title"><span>Scan Timbang TMMIN</span><span class="normal-case tracking-normal">{{ $weighingLogs->count() }} box</span></div>
            <table class="table-grid">
                <thead><tr><th>Waktu Scan</th><th>Operator</th><th>Kanban</th><th>Label Internal</th><th>Part No</th><th>Riwayat Timbang</th><th>Hasil</th><th>Selesai</th></tr></thead>
                <tbody>
                    @foreach ($weighingLogs as $weighingLog)
                        <tr class="hover:bg-panel-2">
                            <td class="font-mono text-xs whitespace-nowrap">{{ $weighingLog->created_at->format('d/m/Y H:i:s') }}</td>
                            <td class="whitespace-nowrap">{{ $weighingLog->user?->name }}</td>
                            <td class="max-w-56 truncate font-mono text-xs" title="{{ $weighingLog->kanban_raw }}">{{ $weighingLog->kanban_raw }}</td>
                            <td class="max-w-56 truncate font-mono text-xs" title="{{ $weighingLog->label_raw }}">{{ $weighingLog->label_raw }}</td>
                            <td class="font-mono font-bold whitespace-nowrap">{{ $weighingLog->part?->part_no ?? $weighingLog->label_part_no }}</td>
                            <td class="font-mono text-xs">
                                @foreach ($weighingLog->attempts as $attempt)
                                    <span @class(['text-green-400' => $attempt->result->passes(), 'text-red-400' => ! $attempt->result->passes()])>{{ $attempt->created_at->format('H:i:s') }} {{ $attempt->weight !== null ? number_format($attempt->weight, 2, ',', '.').' g' : 'hitung '.$attempt->manual_qty.' pcs' }}</span>@if (! $loop->last)<span class="text-muted"> → </span>@endif
                                @endforeach
                            </td>
                            <td>
                                @if ($weighingLog->status !== \App\Enums\ScanStatus::Ok)
                                    <span class="badge {{ $weighingLog->status === \App\Enums\ScanStatus::Mismatch ? 'status-mismatch' : 'status-unregistered' }}">{{ $weighingLog->status === \App\Enums\ScanStatus::Mismatch ? 'Kanban & Label Berbeda' : 'Kanban Belum Terdaftar' }}</span>
                                    @if ($weighingLog->unlocked_at)
                                        <p class="mt-1 text-[11px] text-muted">dibuka {{ $weighingLog->unlocker?->name }} {{ $weighingLog->unlocked_at->format('d/m H:i') }}{{ $weighingLog->unlock_note ? ' — '.$weighingLog->unlock_note : '' }}</p>
                                    @endif
                                @else
                                    <span class="badge {{ $weighingLog->result->cssClass() }}">{{ $weighingLog->result->label() }}</span>
                                @endif
                            </td>
                            <td class="font-mono text-xs whitespace-nowrap">{{ $weighingLog->completed_at?->format('d/m H:i:s') ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if ($deliveryItems->isNotEmpty())
        <div class="panel overflow-auto">
            <div class="panel-title"><span>Scan Delivery 7L</span><span class="normal-case tracking-normal">{{ $deliveryItems->count() }} scan</span></div>
            <table class="table-grid">
                <thead><tr><th>Waktu</th><th>Header</th><th>Kanban Child</th><th>Label Stok 7L</th><th>Part</th><th>Status</th><th>Operator</th><th>Asal Packing</th></tr></thead>
                <tbody>
                    @foreach ($deliveryItems as $item)
                        <tr class="hover:bg-panel-2">
                            <td class="font-mono text-xs whitespace-nowrap">{{ $item->created_at->format('d/m/Y H:i:s') }}</td>
                            <td class="font-mono text-xs">{{ $item->delivery?->header_code }}</td>
                            <td class="max-w-64 truncate font-mono text-xs" title="{{ $item->kanban_raw }}">{{ $item->kanbanShort() }}</td>
                            <td class="max-w-64 truncate font-mono text-xs" title="{{ $item->label_raw }}">{{ $item->label_raw }}</td>
                            <td class="font-mono font-bold">{{ $item->part?->part_no ?? $item->kanban_part_no }}</td>
                            <td>
                                <span class="badge {{ $item->status->cssClass() }}">{{ $item->status->label() }}</span>
                                @if ($item->unlocked_at)
                                    <p class="mt-1 text-[11px] text-muted">dibuka {{ $item->unlocker?->name }} {{ $item->unlocked_at->format('d/m H:i') }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap">{{ $item->user?->name }}</td>
                            <td class="text-xs">
                                @if ($item->stockIn?->packing_log_id)
                                    <a href="{{ route('tracking.show', $item->stockIn->packing_log_id) }}" class="text-scan hover:underline">Lihat packing →</a>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    @endif

    @if ($tab === \App\Http\Controllers\TrackingController::TAB_PRINT)
        <div class="panel overflow-auto">
            <div class="panel-title"><span>Jejak Cetak Label</span><span class="normal-case tracking-normal">label box · label anakan · label selesai konfirmasi, termasuk cetak ulang</span></div>
            <table class="table-grid">
                <thead>
                    <tr>
                        <th>Waktu Cetak</th>
                        <th>Aplikasi</th>
                        <th>Jenis Label</th>
                        <th>Dicetak Oleh</th>
                        <th>Part No</th>
                        <th class="text-right">Qty</th>
                        <th>Isi QR Label</th>
                        <th>Pasangan Kanban / Header</th>
                        <th>Label Internal</th>
                        <th>Asal Scan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($prints as $print)
                        <tr class="hover:bg-panel-2">
                            <td class="font-mono text-xs whitespace-nowrap">{{ $print->created_at->format('d/m/Y H:i:s') }}</td>
                            <td class="text-xs whitespace-nowrap">{{ $print->app->label() }}</td>
                            <td class="whitespace-nowrap">
                                <span class="badge {{ $print->type->cssClass() }}">{{ $print->type->label() }}{{ $print->tag_no ? ' #'.$print->tag_no : '' }}</span>
                                @if ($print->isReprint())
                                    <span class="ml-1 text-[11px] font-semibold text-amber-400">cetak ulang ke-{{ $print->print_no }}</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap">{{ $print->user?->name }}</td>
                            <td class="max-w-48 truncate font-mono font-bold" title="{{ $print->part_no }}">{{ $print->part_no }}</td>
                            <td class="text-right font-mono">{{ $print->qty }}</td>
                            <td class="max-w-64 truncate font-mono text-xs" title="{{ $print->qr_content }}">{{ $print->qr_content }}</td>
                            <td class="max-w-56 truncate font-mono text-xs" title="{{ $print->kanban_raw }}">{{ $print->kanban_raw ?? '—' }}</td>
                            <td class="max-w-56 truncate font-mono text-xs" title="{{ $print->label_raw }}">{{ $print->label_raw ?? '—' }}</td>
                            <td class="text-xs whitespace-nowrap">
                                @if ($print->packing_log_id)
                                    <a href="{{ route('tracking.show', $print->packing_log_id) }}" class="text-scan hover:underline">Scan #{{ $print->packing_log_id }} →</a>
                                @elseif ($print->delivery)
                                    <span class="font-mono">Header {{ $print->delivery->header_code }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="py-8 text-center text-muted">Tidak ada label yang dicetak.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="px-4 py-3">{{ $prints->links() }}</div>
        </div>
    @endif
</x-layouts.app>
