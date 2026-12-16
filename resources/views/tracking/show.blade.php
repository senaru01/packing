@php($part = $log->part)
<x-layouts.app :title="'Tracer '.($part?->part_no ?? $log->ekanban_part_no)" main-class="mx-auto max-w-[1300px] p-6">
    <div class="mb-5 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Tracer Scan #{{ $log->id }} · <span class="font-mono">{{ $part?->part_no ?? $log->ekanban_part_no }}</span></h1>
            <p class="text-sm text-muted">{{ $log->line->label() }} · {{ $part?->part_name }}</p>
        </div>
        <a href="{{ url()->previous() === url()->current() ? route('tracking.index') : url()->previous() }}" class="btn-ghost">Kembali</a>
    </div>

    <div class="grid gap-5 lg:grid-cols-3">
        <div class="panel lg:col-span-2">
            <div class="panel-title"><span>Pasangan QR</span></div>
            <dl class="grid grid-cols-[12rem_1fr] gap-x-4 gap-y-2 p-4 text-sm">
                <dt class="text-muted">Kanban customer</dt>
                <dd class="font-mono break-all">{{ $log->line->requiresKanban() ? $log->ekanban_raw : '— (Export 7L tanpa kanban)' }}</dd>
                <dt class="text-muted">{{ $log->line === \App\Enums\PackingLine::Adm ? 'Module / Part E-Kanban' : 'Kode kanban' }}</dt>
                <dd class="font-mono">{{ $log->module_no }} {{ $log->ekanban_part_no ? '· '.$log->ekanban_part_no : '' }}</dd>
                <dt class="text-muted">Label internal</dt>
                <dd class="font-mono break-all">{{ $log->label_raw }} <span class="text-muted">→ {{ $log->label_part_no ?? 'format tidak dikenal' }}</span></dd>
                <dt class="text-muted">QR label box (casemark)</dt>
                <dd class="font-mono break-all">{{ $log->line->buildsStock() ? '— (tanpa label box)' : ($log->casemark ?? '—') }}</dd>
                <dt class="text-muted">Qty</dt>
                <dd class="font-mono">{{ $log->qty }} pcs</dd>
            </dl>
        </div>
        <div class="panel">
            <div class="panel-title"><span>Status</span></div>
            <div class="space-y-2 p-4 text-sm">
                <p><span class="badge {{ match ($log->status) { \App\Enums\ScanStatus::Ok => 'status-ok', \App\Enums\ScanStatus::Mismatch => 'status-mismatch', \App\Enums\ScanStatus::Duplicate => 'status-duplicate', default => 'status-unregistered' } }}">{{ $log->status->label() }}</span></p>
                @if ($log->unlocked_at)
                    <p class="text-xs text-muted">Kunci dibuka {{ $log->unlocker?->name }} · {{ $log->unlocked_at->format('d/m/Y H:i:s') }}{{ $log->unlock_note ? ' — '.$log->unlock_note : '' }}</p>
                @endif
            </div>
        </div>
    </div>

    {{-- Timeline --}}
    <div class="panel mt-5">
        <div class="panel-title"><span>Timeline</span></div>
        <ol class="relative ml-6 space-y-5 border-l border-line py-5 pr-4">
            <li class="pl-5">
                <span class="absolute -left-1.5 mt-1.5 size-3 rounded-full bg-scan"></span>
                <p class="font-mono text-xs text-muted">{{ $log->created_at->format('d/m/Y H:i:s') }}</p>
                <p class="font-semibold">Scan {{ $log->line->requiresKanban() ? 'kanban + label internal' : 'label internal' }} oleh {{ $log->user?->name }} <span class="font-mono text-xs text-muted">({{ $log->user?->nik }})</span></p>
            </li>

            @if (! $log->line->buildsStock())
                <li class="pl-5">
                    <span @class(['absolute -left-1.5 mt-1.5 size-3 rounded-full', 'bg-green-500' => $log->print_count > 0, 'bg-slate-600' => ! $log->print_count])></span>
                    @if ($log->print_count > 0)
                        <p class="font-mono text-xs text-muted">{{ ($log->first_printed_at ?? $log->printed_at)?->format('d/m/Y H:i:s') }}</p>
                        <p class="font-semibold">Label box dicetak {{ $log->print_count }}× @if ($log->print_count > 1)<span class="text-xs font-normal text-muted">(terakhir {{ $log->printed_at?->format('d/m/Y H:i:s') }})</span>@endif</p>
                        @if ($log->special_tags_printed)
                            <p class="text-xs text-muted">{{ $log->special_tags_printed }} label special per kantong tercetak.</p>
                        @endif
                    @else
                        <p class="font-semibold text-muted">Label box belum dicetak.</p>
                    @endif
                </li>
                <li class="pl-5">
                    <span class="absolute -left-1.5 mt-1.5 size-3 rounded-full bg-slate-600"></span>
                    <p class="text-sm text-muted">Pengiriman {{ $log->line->label() }} belum dicatat aplikasi (hanya Delivery 7L yang ter-scan).</p>
                </li>
            @endif
        </ol>
    </div>

    <div class="panel mt-5 overflow-auto">
        <div class="panel-title"><span>Jejak Cetak Label</span><span class="normal-case tracking-normal">{{ $log->labelPrints->count() }}× cetak</span></div>
        <table class="table-grid">
            <thead><tr><th>Waktu Cetak</th><th>Jenis Label</th><th>Dicetak Oleh</th><th class="text-right">Qty</th><th>Isi QR Label</th></tr></thead>
            <tbody>
                @forelse ($log->labelPrints as $print)
                    <tr class="hover:bg-panel-2">
                        <td class="font-mono text-xs whitespace-nowrap">{{ $print->created_at->format('d/m/Y H:i:s') }}</td>
                        <td class="whitespace-nowrap">
                            <span class="badge {{ $print->type->cssClass() }}">{{ $print->type->label() }}{{ $print->tag_no ? ' #'.$print->tag_no : '' }}</span>
                            @if ($print->isReprint())
                                <span class="ml-1 text-[11px] font-semibold text-amber-400">cetak ulang ke-{{ $print->print_no }}</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap">{{ $print->user?->name }} <span class="font-mono text-xs text-muted">({{ $print->user?->nik }})</span></td>
                        <td class="text-right font-mono">{{ $print->qty }}</td>
                        <td class="max-w-md truncate font-mono text-xs" title="{{ $print->qr_content }}">{{ $print->qr_content }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-6 text-center text-muted">Belum ada label yang dicetak dari scan ini (cetak sebelum fitur jejak cetak tidak tercatat per label).</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($log->line->buildsStock())
        <div class="panel mt-5 overflow-auto">
            <div class="panel-title"><span>Label Stok 7L &amp; Pengiriman</span><span class="normal-case tracking-normal">{{ $log->stockMovements->count() }} label</span></div>
            <table class="table-grid">
                <thead><tr><th>Label</th><th>Dicetak (stok masuk)</th><th class="text-right">Qty</th><th>QR Label</th><th>Dikirim</th><th>Header</th><th>Kanban Child</th><th>Operator Kirim</th></tr></thead>
                <tbody>
                    @forelse ($log->stockMovements as $movement)
                        @php($shipment = $movement->shipment)
                        @php($item = $shipment?->deliveryItem)
                        <tr class="hover:bg-panel-2">
                            <td class="font-mono"><a href="{{ route('label.special', [$log, $movement->tag_no]) }}?print=0" target="_blank" class="text-scan hover:underline">{{ $movement->tagCaption() ?? '#'.$movement->tag_no }}</a></td>
                            <td class="font-mono text-xs whitespace-nowrap">{{ $movement->created_at->format('d/m/Y H:i:s') }}</td>
                            <td class="text-right font-mono">{{ $movement->qty }}</td>
                            <td class="max-w-72 truncate font-mono text-xs" title="{{ $movement->qr_content }}">{{ $movement->qr_content }}</td>
                            <td class="font-mono text-xs whitespace-nowrap">
                                @if ($shipment)
                                    <span class="text-green-400">{{ $shipment->created_at->format('d/m/Y H:i:s') }}</span>
                                @else
                                    <span class="text-amber-400">Masih stok</span>
                                @endif
                            </td>
                            <td class="font-mono text-xs">{{ $item?->delivery?->header_code ?? '—' }}</td>
                            <td class="max-w-56 truncate font-mono text-xs" title="{{ $item?->kanban_raw }}">{{ $item?->kanbanShort() ?? '—' }}</td>
                            <td class="text-xs whitespace-nowrap">{{ $shipment?->user?->name ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-6 text-center text-muted">Belum ada label stok tercetak.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
</x-layouts.app>
