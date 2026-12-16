{{-- Label anakan (per kantong / per wire) — pengganti sheet "ReportSpcial". QR unik per kantong. --}}
@php($part = $log->part)
@php($isTmmin = $log->line !== \App\Enums\PackingLine::Adm)
@php($tagName = $log->line->buildsStock() ? 'STOK 7L' : 'KANTONG')
<x-label.layout :title="'Tag '.$tag.'/'.$tagTotal.' '.$part->part_no" :auto-print="$autoPrint">
    <div class="label">
        <div class="head">
            <span>{{ config('packing.company') }}</span>
            <span class="tag">{{ $tagName }} {{ $tag }}/{{ $tagTotal }}</span>
        </div>
        <div class="body">
            <table>
                <colgroup><col style="width: 50%"><col></colgroup>
                <tr>
                    <td><span class="cap">Part No</span><span class="val big">{{ $part->part_no }}</span></td>
                    <td><span class="cap">{{ $isTmmin ? 'Kode Kanban' : 'Module No' }}</span><span class="val">{{ $isTmmin ? $part->kanban_code : $log->module_no }}</span></td>
                </tr>
                <tr>
                    <td colspan="2"><span class="cap">Part Name</span><span class="val">{{ $part->part_name }}</span></td>
                </tr>
                <tr>
                    <td><span class="cap">Unique / STEP</span><span class="val">{{ $part->unique_no ?: '-' }} · {{ $part->unique_step ?: '-' }}</span></td>
                    <td><span class="cap">Customer{{ $isTmmin ? ' · Dock' : '' }}</span><span class="val">{{ $part->customer }}{{ $isTmmin && $part->dock ? ' · '.$part->dock : '' }}</span></td>
                </tr>
                <tr>
                    <td><span class="cap">Qty Kantong</span><span class="val big">{{ $tagQty }} PCS</span></td>
                    <td><span class="cap">Jenis · Qty Box</span><span class="val">{{ $part->special_packing_type ?: '-' }} · {{ $log->qty }}</span></td>
                </tr>
                <tr>
                    <td><span class="cap">Inspection Date</span><span class="val">{{ $log->created_at->format('d/m/y H:i:s') }}</span></td>
                    <td><span class="cap">Operator</span><span class="val" style="white-space: normal">{{ $log->user->name }}</span></td>
                </tr>
            </table>
            <div class="qr">
                <img src="{{ $qr }}" alt="QR">
                <small>{{ $tagName }} {{ $tag }}/{{ $tagTotal }}</small>
            </div>
        </div>
    </div>
</x-label.layout>
