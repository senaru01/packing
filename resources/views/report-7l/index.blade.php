<x-layouts.app title="Report 7L" main-class="mx-auto max-w-[1600px] p-6">
    <div class="mb-5 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Report Export 7L</h1>
            <p class="text-sm text-muted">Mutasi stok 7L (masuk dari <a href="{{ route('packing.line', \App\Enums\PackingLine::Export7l) }}" class="text-scan hover:underline">Packing 7L</a>, keluar dari <a href="{{ route('delivery.index') }}" class="text-scan hover:underline">Delivery 7L</a>) dan riwayat kanban header.</p>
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
                <label class="field-label">Status Scan</label>
                <select name="status" class="input py-1.5">
                    <option value="">Semua</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="field-label">Cari Part / Header</label>
                <input name="search" value="{{ $filters['search'] }}" class="input py-1.5" placeholder="51035-KK010">
            </div>
            <button class="btn-primary">Tampilkan</button>
            <a href="{{ route('report-7l.export', request()->query()) }}" class="btn-ghost">Export Delivery (CSV)</a>
        </form>
    </div>

    <x-period-shortcuts route="report-7l.index" :from="$filters['from']" :to="$filters['to']" class="mb-5" />

    <div class="mb-5 grid grid-cols-2 gap-3 md:grid-cols-4">
        @foreach ([
            ['Stok awal', 'open', 'text-slate-100', ''],
            ['Masuk (packing)', 'in', 'text-green-400', '+'],
            ['Keluar (delivery)', 'out', 'text-red-400', '−'],
            ['Stok akhir', 'close', 'text-scan', ''],
        ] as [$caption, $key, $color, $sign])
            <div class="panel px-4 py-3">
                <p class="field-label">{{ $caption }}</p>
                <p class="font-mono text-3xl font-black {{ $color }}">{{ $sign }}{{ number_format($totals[$key.'_bags']) }} <span class="text-base text-muted">label</span></p>
                <p class="font-mono text-sm text-muted">{{ $sign }}{{ number_format($totals[$key.'_qty']) }} pcs</p>
            </div>
        @endforeach
    </div>

    <div class="panel mb-5 overflow-hidden">
        <div class="panel-title"><span>Mutasi Stok per Part · {{ $filters['from']->format('d/m/Y') }} – {{ $filters['to']->format('d/m/Y') }}</span><span class="normal-case tracking-normal">label / pcs</span></div>
        <div class="overflow-x-auto">
            <table class="table-grid">
                <thead>
                    <tr>
                        <th>Part No</th>
                        <th>Part Name</th>
                        <th class="text-right">Awal</th>
                        <th class="text-right">Masuk</th>
                        <th class="text-right">Keluar</th>
                        <th class="text-right">Akhir</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($stock as $row)
                        <tr class="hover:bg-panel-2">
                            <td class="font-mono font-bold whitespace-nowrap">{{ $row->part->part_no }}</td>
                            <td>{{ $row->part->part_name }}</td>
                            @foreach ([['open', ''], ['in', 'text-green-400'], ['out', 'text-red-400'], ['close', 'font-black text-scan']] as [$key, $color])
                                <td class="text-right font-mono whitespace-nowrap {{ $color }}">
                                    {{ number_format($row->{$key.'_bags'}) }} <span class="text-xs text-muted">/ {{ number_format($row->{$key.'_qty'}) }}</span>
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-muted">Belum ada part export 7L.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mb-5 grid grid-cols-2 gap-3 md:grid-cols-5">
        @foreach ($statuses as $status)
            <div class="panel px-4 py-3">
                <p class="truncate text-[11px] font-semibold tracking-widest text-muted uppercase">{{ $status->label() }}</p>
                <p class="font-mono text-3xl font-black">{{ number_format($statusSummary[$status->value] ?? 0) }}</p>
            </div>
        @endforeach
    </div>

    <div class="panel mb-5 overflow-hidden">
        <div class="panel-title"><span>Kanban Header</span><span class="normal-case tracking-normal">{{ $headers->total() }} header</span></div>
        <div class="overflow-x-auto">
            <table class="table-grid">
                <thead>
                    <tr>
                        <th>Kanban Header</th>
                        <th>Dibuka</th>
                        <th>Operator</th>
                        <th class="text-right">Child OK</th>
                        <th class="text-right">Qty</th>
                        <th class="text-right">Scan NG</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($headers as $header)
                        <tr class="hover:bg-panel-2">
                            <td class="font-mono font-bold">
                                <a href="{{ route('report-7l.index', [...request()->except('page', 'search'), 'search' => $header->header_code]) }}" class="hover:text-scan">{{ $header->header_code }}</a>
                            </td>
                            <td class="font-mono text-xs whitespace-nowrap">{{ $header->created_at->format('d/m/Y H:i') }}</td>
                            <td class="whitespace-nowrap">{{ $header->user?->name }}</td>
                            <td class="text-right font-mono text-green-400">{{ $header->ok_count }}</td>
                            <td class="text-right font-mono">{{ number_format((int) $header->ok_qty) }}</td>
                            <td class="text-right font-mono text-red-400">{{ $header->scan_count - $header->ok_count ?: '' }}</td>
                            <td class="text-xs whitespace-nowrap">
                                @if ($header->isOpen())
                                    <span class="badge status-unregistered">Belum selesai</span>
                                @else
                                    <span class="badge status-ok">Selesai</span>
                                    <span class="text-muted">{{ $header->completed_at?->format('d/m H:i') }} · {{ $header->completer?->name }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-8 text-center text-muted">Belum ada kanban header pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($headers->hasPages())
            <div class="p-3">{{ $headers->links() }}</div>
        @endif
    </div>

    <div class="panel overflow-hidden">
        <div class="panel-title">Detail Scan Delivery</div>
        <div class="overflow-x-auto">
            <table class="table-grid">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Header</th>
                        <th>Operator</th>
                        <th>Status</th>
                        <th>Part Kanban Child</th>
                        <th>Part Label Stok</th>
                        <th class="text-center">Label</th>
                        <th class="text-right">Qty</th>
                        <th>Print</th>
                        <th>Keterangan</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        <tr class="hover:bg-panel-2">
                            <td class="font-mono text-xs whitespace-nowrap">{{ $item->created_at->format('d/m/Y H:i:s') }}</td>
                            <td class="font-mono text-xs whitespace-nowrap">{{ $item->delivery->header_code }}</td>
                            <td class="whitespace-nowrap">{{ $item->user?->name }}</td>
                            <td><span class="badge {{ $item->status->cssClass() }}">{{ $item->status->label() }}</span></td>
                            <td class="font-mono whitespace-nowrap">{{ $item->kanban_part_no }}</td>
                            <td @class(['font-mono whitespace-nowrap', 'text-red-400' => $item->kanban_part_no !== $item->label_part_no])>{{ $item->label_part_no }}</td>
                            <td class="text-center font-mono text-xs">{{ $item->stockIn?->tagCaption() }}</td>
                            <td class="text-right font-mono">{{ $item->qty }}</td>
                            <td class="font-mono text-xs">{{ $item->print_count }}×</td>
                            <td class="text-xs text-muted">
                                @if ($item->unlocked_at)
                                    Dibuka {{ $item->unlocker?->name }} {{ $item->unlocked_at->format('H:i') }}{{ $item->unlock_note ? ' — '.$item->unlock_note : '' }}
                                @elseif ($item->isLocked())
                                    <span class="text-red-400">Masih terkunci</span>
                                @endif
                            </td>
                            <td>
                                @if ($item->status === \App\Enums\DeliveryStatus::Ok && ! $item->delivery?->isOpen())
                                    <a href="{{ route('delivery.label', $item) }}" target="_blank" class="text-xs font-semibold text-scan hover:underline">Cetak ulang</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="py-10 text-center text-muted">Belum ada scan pengiriman pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $items->links() }}</div>
    </div>
</x-layouts.app>
