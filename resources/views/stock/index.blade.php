<x-layouts.app title="Stok 7L" main-class="mx-auto max-w-[1600px] p-6">
    <div class="mb-5 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Stok Export 7L</h1>
            <p class="text-sm text-muted">Stok masuk dari label special yang tercetak di <a href="{{ route('packing.line', \App\Enums\PackingLine::Export7l) }}" class="text-scan hover:underline">Packing Export 7L</a>, keluar dari <a href="{{ route('delivery.index') }}" class="text-scan hover:underline">Delivery 7L</a>. 1 label = 1 stok.</p>
        </div>
        <form method="GET" class="flex items-end gap-2">
            <div>
                <label class="field-label">Tanggal Masuk</label>
                <input type="date" name="date" value="{{ $date->toDateString() }}" class="input py-1.5">
            </div>
            <button class="btn-primary">Tampilkan</button>
        </form>
    </div>

    <div class="mb-5 grid gap-4 md:grid-cols-4">
        <div class="panel p-4">
            <p class="field-label">Total stok</p>
            <p class="font-mono text-3xl font-black text-scan">{{ number_format($balances->sum('bags')) }} <span class="text-base text-muted">label</span></p>
            <p class="font-mono text-sm text-muted">{{ number_format($balances->sum('qty')) }} pcs</p>
        </div>
        <div class="panel p-4">
            <p class="field-label">Masuk {{ $date->translatedFormat('d M Y') }}</p>
            <p class="font-mono text-3xl font-black text-green-400">+{{ number_format($dayIn->sum('bags')) }} <span class="text-base text-muted">label</span></p>
            <p class="font-mono text-sm text-muted">+{{ number_format($dayIn->sum('qty')) }} pcs</p>
        </div>
        <div class="panel p-4">
            <p class="field-label">Keluar {{ $date->translatedFormat('d M Y') }}</p>
            <p class="font-mono text-3xl font-black text-red-400">{{ number_format($dayOut->sum('bags')) }} <span class="text-base text-muted">label</span></p>
            <p class="font-mono text-sm text-muted">{{ number_format($dayOut->sum('qty')) }} pcs</p>
        </div>
        <div class="panel p-4">
            <p class="field-label">Part export 7L</p>
            <p class="font-mono text-3xl font-black">{{ $parts->count() }}</p>
            <p class="text-sm text-muted">Part TMMIN dengan dock 7L (atur di Master Part).</p>
        </div>
    </div>

    <div @class(['panel mb-5 overflow-hidden', 'border-red-500' => $refillList->isNotEmpty()])>
        <div class="panel-title">
            <span @class(['text-red-400' => $refillList->isNotEmpty()])>⚠ Perintah Cek &amp; Isi Stok — di bawah minimum</span>
            <span class="normal-case tracking-normal">{{ $refillList->count() }} part</span>
        </div>
        @if ($refillList->isEmpty())
            <p class="px-4 py-4 text-sm text-muted">Semua part 7L di atas stok minimum. Atur Min / Max &amp; alamat rak di Master Part.</p>
        @else
            <table class="table-grid">
                <thead><tr><th>Rak</th><th>Part No</th><th>Part Name</th><th class="text-right">Stok (label)</th><th class="text-right">Min</th><th class="text-right">Max</th><th class="text-right">Perlu Isi</th><th>Perintah</th></tr></thead>
                <tbody>
                    @foreach ($refillList as $row)
                        <tr class="hover:bg-panel-2">
                            <td class="font-mono font-black text-scan">{{ $row['rack'] ?? '—' }}</td>
                            <td class="font-mono font-bold whitespace-nowrap">{{ $row['part']->part_no }}</td>
                            <td>{{ $row['part']->part_name }}</td>
                            <td class="text-right font-mono font-black text-red-400">{{ $row['stock'] }}</td>
                            <td class="text-right font-mono">{{ $row['min'] }}</td>
                            <td class="text-right font-mono">{{ $row['max'] ?? '—' }}</td>
                            <td class="text-right font-mono font-bold text-green-400">+{{ $row['refill_labels'] }} label · {{ number_format($row['refill_qty']) }} pcs</td>
                            <td class="text-xs">Cek fisik rak {{ $row['rack'] ?? '(rak belum diatur)' }}, lalu packing 7L sampai stok {{ $row['max'] ?? $row['min'] }} label.</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="grid gap-5 xl:grid-cols-5">
        <div class="panel overflow-hidden xl:col-span-3">
            <div class="panel-title"><span>Saldo Stok per Part</span></div>
            <table class="table-grid">
                <thead>
                    <tr>
                        <th>Rak</th>
                        <th>Part No</th>
                        <th>Part Name</th>
                        <th>Kantong</th>
                        <th class="text-right">Masuk Tgl Ini</th>
                        <th class="text-right">Keluar Tgl Ini</th>
                        <th class="text-right">Stok (label)</th>
                        <th class="text-right">Min / Max</th>
                        <th class="text-right">Stok (pcs)</th>
                        <th>Terakhir Masuk</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($parts as $part)
                        @php($balance = $balances->get($part->id))
                        @php($in = $dayIn->get($part->id))
                        @php($stockLabels = (int) ($balance->bags ?? 0))
                        <tr @class(['hover:bg-panel-2', 'bg-red-950/40' => $part->isBelowStockMin($stockLabels)])>
                            <td class="font-mono text-xs whitespace-nowrap text-scan">{{ $part->rack_address ?? '—' }}</td>
                            <td class="font-mono font-bold whitespace-nowrap"><a href="{{ route('parts.edit', $part) }}" class="hover:underline" title="Atur min / max / rak">{{ $part->part_no }}</a></td>
                            <td>{{ $part->part_name }}</td>
                            <td class="text-xs whitespace-nowrap text-muted">{{ $part->tag_count ? $part->special_packing_qty.' pcs · '.$part->special_packing_type : '1 box · '.$part->qty_per_box.' pcs' }}</td>
                            <td class="text-right font-mono text-green-400">{{ $in ? '+'.$in->bags : '' }}</td>
                            <td class="text-right font-mono text-red-400">{{ $dayOut->get($part->id)?->bags ?: '' }}</td>
                            <td @class(['text-right font-mono text-lg font-black', 'text-red-400' => $part->isBelowStockMin($stockLabels), 'text-scan' => ! $part->isBelowStockMin($stockLabels)])>{{ number_format($stockLabels) }}</td>
                            <td class="text-right font-mono text-xs whitespace-nowrap text-muted">{{ $part->stock_min ?? '—' }} / {{ $part->stock_max ?? '—' }}</td>
                            <td class="text-right font-mono">{{ number_format($balance->qty ?? 0) }}</td>
                            <td class="font-mono text-xs whitespace-nowrap text-muted">{{ $balance ? \Illuminate\Support\Carbon::parse($balance->last_at)->format('d/m/Y H:i') : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="py-8 text-center text-muted">Belum ada part dengan dock 7L.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="panel overflow-hidden xl:col-span-2">
            <div class="panel-title"><span>Mutasi Label {{ $date->translatedFormat('d M Y') }}</span><span class="normal-case tracking-normal">{{ $movements->count() }} label</span></div>
            <div class="max-h-[60vh] overflow-auto">
                <table class="table-grid">
                    <thead><tr><th>Jam</th><th>Part</th><th class="text-center">Label</th><th class="text-right">Qty</th><th>Operator</th></tr></thead>
                    <tbody>
                        @forelse ($movements as $movement)
                            <tr class="hover:bg-panel-2">
                                <td class="font-mono text-xs">{{ $movement->created_at->format('H:i:s') }}</td>
                                <td class="font-mono">{{ $movement->part?->part_no }}</td>
                                <td class="text-center font-mono text-xs">
                                    @if ($movement->type === \App\Models\StockMovement::TYPE_OUT)
                                        <span class="text-red-400" title="Header {{ $movement->deliveryItem?->delivery?->header_code }}">Kirim</span>
                                    @elseif ($movement->packing_log_id && $movement->tag_no)
                                        <a href="{{ route('label.special', [$movement->packing_log_id, $movement->tag_no]) }}?print=0" target="_blank" class="text-scan hover:underline">#{{ $movement->tag_no }}</a>
                                    @endif
                                </td>
                                <td class="text-right font-mono">{{ $movement->qty }}</td>
                                <td class="whitespace-nowrap">{{ $movement->user?->name }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-8 text-center text-muted">Belum ada mutasi label.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts.app>
