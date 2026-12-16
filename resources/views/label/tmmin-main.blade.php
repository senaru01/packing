{{-- Label box TMMIN CEVD — pengganti sheet "Report" (QR = kode kanban, sama seperti "Master Qr" di VBA). --}}
@php($part = $log->part)
<x-label.layout :title="'Label '.$part->part_no" :auto-print="$autoPrint">
    <div class="label">
        <div class="head">
            <span>{{ config('packing.company') }}</span>
            <span class="tag">{{ $log->line->label() }}</span>
        </div>
        <div class="body">
            <table>
                <colgroup><col style="width: 34%"><col style="width: 36%"><col></colgroup>
                <tr>
                    <td><span class="cap">Unique</span><span class="val big">{{ $part->unique_no ?: '-' }}</span></td>
                    <td colspan="2"><span class="cap">Part No</span><span class="val big">{{ $part->part_no }}</span></td>
                </tr>
                <tr>
                    <td colspan="3"><span class="cap">Part Name</span><span class="val">{{ $part->part_name }}</span></td>
                </tr>
                <tr>
                    <td><span class="cap">Customer Code</span><span class="val big">{{ $part->dock ?: '-' }}</span></td>
                    <td><span class="cap">Customer</span><span class="val">{{ $part->customer }}</span></td>
                    <td><span class="cap">Qty/Box</span><span class="val big">{{ $log->qty }}</span></td>
                </tr>
                <tr>
                    <td><span class="cap">Box Type · STEP</span><span class="val">{{ $part->box_type ?: '-' }} · {{ $part->unique_step ?: '-' }}</span></td>
                    <td><span class="cap">Operator</span><span class="val" style="white-space: normal">{{ $log->user->name }}</span></td>
                    <td><span class="cap">Tanggal</span><span class="val">{{ $log->created_at->format('d/m/y') }}</span><span class="val">{{ $log->created_at->format('H:i:s') }}</span></td>
                </tr>
            </table>
            <div class="qr">
                <img src="{{ $qr }}" alt="QR">
                <small>{{ $part->kanban_code }}</small>
            </div>
        </div>
    </div>
</x-label.layout>
