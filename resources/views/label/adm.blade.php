{{-- Label box ADM D40L — format ADM yang sudah disepakati dengan customer (SPR ADM EXPORT).
     Kertas roll 80mm: tinggi label 80mm, panjang 114mm (proporsional), dicetak diputar. --}}
@php($part = $log->part)
<x-label.layout :title="'Label '.$part->part_no" :auto-print="$autoPrint" :length="114">
    <style>
        .adm { grid-template-columns: repeat(3, 1fr); grid-template-rows: 11.7mm 6.4mm 17.8mm 6mm 7mm 10.2mm 10.7mm 1fr;
            grid-template-areas:
                "title title title"
                "mh cc cc"
                "mv cv cv"
                "name name name"
                "ih ch qh"
                "qr cust qty"
                "qr exp box"
                "qr chk chk"; }
        .adm .title { grid-area: title; flex-direction: column; justify-content: flex-end; padding-bottom: .9mm; }
        .adm .company { font-size: 17.5pt; font-weight: 700; }
        .adm .version { font-size: 6.3pt; margin-top: .5mm; }
        .adm .hd { font-size: 10.5pt; }
        .adm .module { font-size: 13pt; }
        .adm .part-no { font-size: 33pt; }
        .adm .name { font-size: 14pt; }
        .adm .customer { font-size: 15pt; }
        .adm .export { font-size: 25pt; font-weight: 700; }
        .adm .qty { font-size: 30pt; font-weight: 700; }
        .adm .box-type { font-size: 21pt; }
        .adm .checked { flex-direction: column; align-items: stretch; justify-content: space-between; padding: .6mm 1.6mm .4mm; }
        .adm .checked > div { display: flex; overflow: hidden; }
        .adm .checked-caption { justify-content: center; font-size: 11pt; padding-right: 6mm; }
        .adm .checked-by { justify-content: flex-end; font-size: 13pt; }
        .adm .checked-by [data-fit] { transform-origin: right center; }
        .adm .qr-img { width: 28.9mm; height: 28.9mm; }
    </style>
    <div class="label">
        <div class="box adm">
            <div class="c title">
                <span class="company" data-fit>{{ config('packing.company') }}</span>
                <span class="version">{{ config('packing.label.version.adm') }}</span>
            </div>
            <div class="c bt hd" style="grid-area: mh">Module No</div>
            <div class="c bt bl hd" style="grid-area: cc">Customer Code</div>
            <div class="c bt" style="grid-area: mv"><span class="module" data-fit>{{ $log->module_no ?: '-' }}</span></div>
            <div class="c bt bl" style="grid-area: cv"><span class="part-no" data-fit>{{ $part->part_no }}</span></div>
            <div class="c bt" style="grid-area: name"><span class="name" data-fit>{{ $part->part_name ?: '-' }}</span></div>
            <div class="c bt hd b" style="grid-area: ih">Internal Code</div>
            <div class="c bt bl hd b" style="grid-area: ch">Customer</div>
            <div class="c bt bl hd b" style="grid-area: qh">Qty/Box</div>
            <div class="c bt" style="grid-area: qr"><img class="qr-img" src="{{ $qr }}" alt="QR"></div>
            <div class="c bt bl" style="grid-area: cust"><span class="customer" data-fit>{{ $part->customer }}</span></div>
            <div class="c bl" style="grid-area: exp"><span class="export" data-fit>EXPORT</span></div>
            <div class="c bt bl" style="grid-area: qty"><span class="qty" data-fit>{{ $log->qty }}</span></div>
            <div class="c bl" style="grid-area: box"><span class="box-type" data-fit>{{ $part->box_type ?: '-' }}</span></div>
            <div class="c bt bl checked" style="grid-area: chk">
                <div class="checked-caption">Checked:</div>
                <div class="checked-by"><span data-fit>{{ $log->user->name }} {{ $log->created_at->format('d-m-Y H:i') }}</span></div>
            </div>
        </div>
    </div>
</x-label.layout>
