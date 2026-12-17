{{-- Label konfirmasi Delivery 7L: 1 label per kanban header (ditempel di kanban header), berisi semua kanban child
     yang masuk box export yang sama. Jaminan ke customer: kanban child, QR label internal, operator & jam cek.
     Ukuran sama dengan label lain (printer thermal). --}}
@php($checkedAt = $delivery->completed_at ?? $items->max('created_at'))
@php($operators = $items->pluck('user.name')->unique()->implode(', '))
<x-label.layout :title="'Konfirmasi 7L '.$delivery->header_code" :auto-print="$autoPrint">
    <style>
        .kids td { padding: .5mm 1.2mm; }
        .kid-no { width: 5mm; text-align: center; font-weight: 900; font-size: 9pt; vertical-align: middle; }
        .kid-main { font-family: 'Consolas', monospace; font-weight: 700; font-size: 7.5pt; white-space: nowrap; overflow: hidden; }
        .kid-label { font-family: 'Consolas', monospace; font-size: 5.5pt; word-break: break-all; line-height: 1.15; }
        .head .tag { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    </style>
    <div class="label legacy">
        <div class="head">
            <span>{{ config('packing.company') }}</span>
            <span class="tag">DELIVERY 7L · OK</span>
        </div>
        <div class="body">
            <table class="kids">
                <colgroup><col style="width: 5mm"><col><col style="width: 46%"></colgroup>
                <tr>
                    <td colspan="3">
                        <span class="cap">{{ $delivery->isWithoutHeader() ? 'Kanban Special (Tanpa Header)' : 'Kanban Header' }} · {{ $items->count() }} Kanban Child</span>
                        <span class="val big">{{ $delivery->isWithoutHeader() ? $items->first()->kanbanShort() : $delivery->header_code }}</span>
                    </td>
                </tr>
                @foreach ($items as $index => $item)
                    <tr>
                        <td class="kid-no">{{ $index + 1 }}</td>
                        <td colspan="2">
                            <div class="kid-main">{{ $item->kanbanShort() }} · {{ $item->part?->part_no }} · {{ $item->qty }} PCS · {{ $item->stockIn?->tagCaption() ?? '-' }}</div>
                            <div class="kid-label">LABEL: {{ $item->label_raw }}</div>
                        </td>
                    </tr>
                @endforeach
                <tr>
                    <td colspan="2"><span class="cap">Operator</span><span class="val" style="white-space: normal">{{ $operators }}</span></td>
                    <td><span class="cap">Jam Pengecekan</span><span class="val" style="font-size: 7.5pt">{{ $checkedAt->format('d/m/y H:i:s') }}</span></td>
                </tr>
            </table>
            <div class="qr">
                <img src="{{ $qr }}" alt="QR">
                <small style="font-size: 11pt; font-weight: 900;">OK</small>
            </div>
        </div>
    </div>
</x-label.layout>
