<x-label.layout :title="'Label '.$log->ekanban_part_no" :auto-print="$autoPrint">
    <div class="label">
        <div class="head">
            <span>{{ config('packing.company') }}</span>
            <span class="tag">EXPORT</span>
        </div>
        <div class="body">
            <table>
                <colgroup><col style="width: 40%"><col style="width: 33%"><col></colgroup>
                <tr>
                    <td><span class="cap">Module No</span><span class="val">{{ $log->module_no }}</span></td>
                    <td colspan="2"><span class="cap">Customer Code</span><span class="val big">{{ $log->part->customerCode() }}</span></td>
                </tr>
                <tr>
                    <td colspan="3"><span class="cap">Part Name</span><span class="val">{{ $log->part->part_name }}</span></td>
                </tr>
                <tr>
                    <td><span class="cap">Internal Code</span><span class="val">{{ $log->part->unique_step ?: '-' }}</span></td>
                    <td><span class="cap">Customer</span><span class="val">{{ $log->part->customer }}</span></td>
                    <td><span class="cap">Qty/Box</span><span class="val big">{{ $log->qty }}</span></td>
                </tr>
                <tr>
                    <td><span class="cap">Box Type</span><span class="val">{{ $log->part->box_type }}</span></td>
                    <td><span class="cap">Operator</span><span class="val" style="white-space: normal">{{ $log->user->name }}</span></td>
                    <td><span class="cap">Tanggal</span><span class="val">{{ $log->created_at->format('d/m/y') }}</span><span class="val">{{ $log->created_at->format('H:i:s') }}</span></td>
                </tr>
            </table>
            <div class="qr">
                <img src="{{ $qr }}" alt="QR">
                <small>{{ $log->part->part_no }}</small>
            </div>
        </div>
    </div>
</x-label.layout>
