<x-layouts.app title="Summary" main-class="mx-auto max-w-[1600px] p-6">
    <div class="mb-5 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">General Summary</h1>
            <p class="text-sm text-muted">Ringkasan semua sistem: Packing ADM D40L, TMMIN PBOD, Export 7L (stok) &amp; Delivery 7L.</p>
        </div>

        <form method="GET" class="flex flex-wrap items-end gap-2">
            <div>
                <label class="field-label">Dari</label>
                <input type="date" name="from" value="{{ $from->toDateString() }}" class="input py-1.5">
            </div>
            <div>
                <label class="field-label">Sampai</label>
                <input type="date" name="to" value="{{ $to->toDateString() }}" class="input py-1.5">
            </div>
            <button class="btn-primary">Tampilkan</button>
        </form>
    </div>

    <x-period-shortcuts route="summary.index" :from="$from" :to="$to" class="mb-5" />

    @if ($activeLocks > 0)
        <div class="mb-5 rounded-md border border-ng/60 bg-ng/15 px-4 py-3 text-sm font-semibold text-red-300">
            ⚠ {{ $activeLocks }} stasiun masih terkunci abnormal (packing / pengiriman) dan menunggu dibuka Admin.
        </div>
    @endif

    {{-- Packing per line --}}
    <div class="mb-5 grid gap-4 md:grid-cols-3">
        @foreach ($lines as $row)
            @php($isStockLine = $row['line']->buildsStock())
            <div class="panel overflow-hidden">
                <div class="panel-title">
                    <span>Packing {{ $row['line']->label() }}</span>
                    <a href="{{ route('report.index', ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'line' => $row['line']->value]) }}" class="normal-case tracking-normal text-scan hover:underline">Detail</a>
                </div>
                <div class="grid grid-cols-2 gap-3 p-4">
                    <div>
                        <p class="field-label">{{ $isStockLine ? 'Scan OK' : 'Box OK' }}</p>
                        <p class="font-mono text-4xl font-black text-green-400">{{ number_format($row['ok']) }}</p>
                        @unless ($isStockLine)
                            <p class="font-mono text-sm text-muted">{{ number_format($row['ok_qty']) }} pcs</p>
                        @endunless
                    </div>
                    <div>
                        <p class="field-label">Akurasi</p>
                        <p @class(['font-mono text-4xl font-black', 'text-green-400' => $row['accuracy'] >= 99, 'text-amber-400' => $row['accuracy'] < 99 && $row['scans'] > 0, 'text-muted' => $row['scans'] === 0])>{{ $row['scans'] ? number_format($row['accuracy'], 1).'%' : '—' }}</p>
                        <p class="font-mono text-sm text-muted">{{ number_format($row['scans']) }} scan</p>
                    </div>
                </div>
                <div class="grid grid-cols-3 divide-x divide-line border-t border-line text-center text-xs">
                    @foreach ([\App\Enums\ScanStatus::Mismatch, \App\Enums\ScanStatus::Unregistered, \App\Enums\ScanStatus::Duplicate] as $status)
                        <div class="px-2 py-2">
                            <p class="truncate text-[10px] tracking-wider text-muted uppercase">{{ $status->label() }}</p>
                            <p @class(['font-mono text-lg font-bold', 'text-red-400' => ($row['statuses'][$status->value] ?? 0) > 0])>{{ $row['statuses'][$status->value] ?? 0 }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    {{-- Stok & pengiriman 7L --}}
    <div class="mb-5 grid gap-4 lg:grid-cols-2">
        <div class="panel overflow-hidden">
            <div class="panel-title">
                <span>Stok Export 7L</span>
                <a href="{{ route('report-7l.index', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="normal-case tracking-normal text-scan hover:underline">Report 7L</a>
            </div>
            <div class="grid grid-cols-3 gap-3 p-4">
                <div>
                    <p class="field-label">Masuk</p>
                    <p class="font-mono text-3xl font-black text-green-400">+{{ number_format($stock['in_bags']) }}</p>
                    <p class="font-mono text-sm text-muted">{{ number_format($stock['in_qty']) }} pcs</p>
                </div>
                <div>
                    <p class="field-label">Keluar (delivery)</p>
                    <p class="font-mono text-3xl font-black text-red-400">−{{ number_format($stock['out_bags']) }}</p>
                    <p class="font-mono text-sm text-muted">{{ number_format($stock['out_qty']) }} pcs</p>
                </div>
                <div>
                    <p class="field-label">Saldo saat ini</p>
                    <p class="font-mono text-3xl font-black text-scan">{{ number_format($stock['balance_bags']) }}</p>
                    <p class="font-mono text-sm text-muted">{{ number_format($stock['balance_qty']) }} pcs</p>
                </div>
            </div>
            <p class="border-t border-line px-4 py-2 text-[11px] text-muted">Satuan: label (1 label special = 1 stok). Masuk &amp; keluar sesuai periode, saldo = posisi stok sekarang.</p>
        </div>

        <div class="panel overflow-hidden">
            <div class="panel-title"><span>Delivery 7L</span></div>
            <div class="grid grid-cols-3 gap-3 p-4">
                <div>
                    <p class="field-label">Kanban header</p>
                    <p class="font-mono text-3xl font-black">{{ number_format($delivery['headers']) }}</p>
                    <p class="text-sm text-muted">{{ $delivery['completed'] }} selesai · {{ $delivery['open'] }} terbuka</p>
                </div>
                <div>
                    <p class="field-label">Kanban child OK</p>
                    <p class="font-mono text-3xl font-black text-green-400">{{ number_format($delivery['ok']) }}</p>
                    <p class="font-mono text-sm text-muted">{{ number_format($delivery['ok_qty']) }} pcs</p>
                </div>
                <div>
                    <p class="field-label">Scan NG</p>
                    <p @class(['font-mono text-3xl font-black', 'text-red-400' => $delivery['ng'] > 0])>{{ number_format($delivery['ng']) }}</p>
                    <p class="truncate text-xs text-muted">
                        @foreach (\App\Enums\DeliveryStatus::cases() as $status)
                            @continue($status === \App\Enums\DeliveryStatus::Ok || empty($delivery['statuses'][$status->value]))
                            {{ $status->label() }}: {{ $delivery['statuses'][$status->value] }}@if (! $loop->last) · @endif
                        @endforeach
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Tren harian --}}
    @php($trendMax = max(1, $trend['max']))
    <div class="panel mb-5 overflow-hidden">
        <div class="panel-title">
            <span>Tren Harian</span>
            <span class="normal-case tracking-normal">{{ $trend['days']->first()['day']->format('d M') }} – {{ $trend['days']->last()['day']->format('d M Y') }}{{ $trend['days']->count() >= 31 ? ' (31 hari terakhir)' : '' }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="table-grid">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        @foreach ($trend['series'] as $caption)
                            <th class="w-1/5">{{ $caption }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($trend['days'] as $day)
                        <tr class="hover:bg-panel-2">
                            <td class="font-mono text-xs whitespace-nowrap">{{ $day['day']->translatedFormat('D, d M') }}</td>
                            @foreach ($trend['series'] as $key => $caption)
                                @php($value = $day['values'][$key])
                                <td title="{{ $caption }} {{ $day['day']->format('d/m/Y') }}: {{ $value }}">
                                    <div class="flex items-center gap-2">
                                        <div class="h-3 flex-1 rounded-r bg-panel-2">
                                            @if ($value > 0)
                                                <div class="h-full rounded-r bg-scan" style="width: {{ $value / $trendMax * 100 }}%"></div>
                                            @endif
                                        </div>
                                        <span @class(['w-12 text-right font-mono', 'font-bold' => $value > 0, 'text-muted' => $value === 0])>{{ number_format($value) }}</span>
                                    </div>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="border-t border-line px-4 py-2 text-[11px] text-muted">ADM &amp; TMMIN = box OK · Stok 7L Masuk = label special tercetak · Delivery 7L = kanban child OK.</p>
    </div>

    {{-- Operator --}}
    @php($operatorMax = max(1, (int) $operators->max('total')))
    <div class="panel overflow-hidden">
        <div class="panel-title"><span>Pencapaian Operator (Semua Sistem)</span></div>
        <div class="overflow-x-auto">
            <table class="table-grid">
                <thead>
                    <tr>
                        <th>Operator</th>
                        <th class="w-[28%]">Total OK</th>
                        @foreach (\App\Enums\PackingLine::cases() as $line)
                            <th class="text-right">{{ $line->label() }}</th>
                        @endforeach
                        <th class="text-right">Delivery 7L</th>
                        <th class="text-right">NG</th>
                        <th class="text-right">Akurasi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($operators as $row)
                        <tr class="hover:bg-panel-2">
                            <td class="whitespace-nowrap">
                                <span class="font-semibold">{{ $row->user?->name ?? '—' }}</span>
                                <span class="block text-[11px] text-muted">NIK {{ $row->user?->nik }}</span>
                            </td>
                            <td title="{{ $row->user?->name }}: {{ $row->total }} OK">
                                <div class="flex items-center gap-2">
                                    <div class="h-3 flex-1 rounded-r bg-panel-2">
                                        <div class="h-full rounded-r bg-scan" style="width: {{ $row->total / $operatorMax * 100 }}%"></div>
                                    </div>
                                    <span class="w-12 text-right font-mono font-bold">{{ number_format($row->total) }}</span>
                                </div>
                            </td>
                            @foreach (\App\Enums\PackingLine::cases() as $line)
                                <td class="text-right font-mono">{{ $row->lines[$line->value] ?: '' }}</td>
                            @endforeach
                            <td class="text-right font-mono">{{ $row->shipped ?: '' }}</td>
                            <td @class(['text-right font-mono', 'font-bold text-red-400' => $row->ng > 0])>{{ $row->ng }}</td>
                            <td @class(['text-right font-mono font-bold', 'text-green-400' => $row->accuracy >= 99, 'text-amber-400' => $row->accuracy < 99])>{{ number_format($row->accuracy, 1) }}%</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-8 text-center text-muted">Belum ada aktivitas pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="border-t border-line px-4 py-2 text-[11px] text-muted">Total OK = box/scan OK semua line packing + kanban child terkirim. Akurasi = OK ÷ (OK + NG).</p>
    </div>
</x-layouts.app>
