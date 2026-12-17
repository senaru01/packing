{{-- Label special (per kantong / per wire / stok 7L) — format yang sudah disepakati dengan customer. QR unik per kantong.
     Kertas roll 80mm: lebar label = lebar kertas 80mm, tinggi ±46mm (proporsional), tidak diputar.
     Address = alamat rak, supaya setelah jadi stok gampang ditaruh di rak. --}}
@php($part = $log->part)
<x-label.layout :title="'Tag '.$tag.'/'.$tagTotal.' '.$part->part_no" :auto-print="$autoPrint" :length="139" :across="true">
    <style>
        .spc { grid-template-columns: 46.2mm 47mm 1fr; grid-template-rows: 10.9mm 6.1mm 14.7mm 5.1mm 5.8mm 1fr;
            grid-template-areas:
                "title title title"
                "uh ph ph"
                "uv pv pv"
                "name name addr"
                "dh ch qh"
                "insp cust qty"; }
        .spc .company { font-size: 19pt; }
        .spc .cp { font-size: 11pt; }
        .spc .unique { font-size: 44pt; }
        .spc .part-no { font-size: 44pt; font-weight: 700; }
        .spc .name, .spc .addr { font-size: 12pt; }
        .spc .addr { justify-content: flex-start; padding-left: 1.3mm; }
        .spc .addr [data-fit] { transform-origin: left center; }
        .spc .stack { flex-direction: column; justify-content: flex-start; }
        .spc .half { flex: 1; width: 100%; display: flex; align-items: center; justify-content: center; overflow: hidden; }
        .spc .customer { font-size: 17pt; }
        .spc .code, .spc .qty { font-size: 43pt; font-weight: 700; }
        .spc .packing { font-size: 26pt; }
        .spc .qr-img { width: 23mm; height: 23mm; margin-top: 1.6mm; }
        .spc .insp-line { width: 100%; display: flex; justify-content: center; overflow: hidden; }
        .spc .date { font-size: 10pt; font-weight: 700; margin-top: 1.4mm; }
        .spc .pic { font-size: 8.5pt; margin-top: .6mm; }
        .spc .version { font-size: 7pt; margin-top: .5mm; }
    </style>
    <div class="label">
        <div class="box spc">
            <div class="c" style="grid-area: title"><span class="company" data-fit>{{ config('packing.company') }}</span></div>
            <div class="c bt cp" style="grid-area: uh">Unique</div>
            <div class="c bt bl cp" style="grid-area: ph">Part Nomor</div>
            <div class="c bt" style="grid-area: uv"><span class="unique" data-fit data-sx=".78">{{ $part->labelUniqueNo() }}</span></div>
            <div class="c bt bl" style="grid-area: pv"><span class="part-no" data-fit data-sx=".78">{{ $part->part_no }}</span></div>
            <div class="c bt" style="grid-area: name"><span class="name" data-fit>{{ $part->part_name }}</span></div>
            <div class="c bt bl addr" style="grid-area: addr"><span data-fit>Address : <b>{{ $part->rack_address }}</b></span></div>
            <div class="c bt cp" style="grid-area: dh">INPECTION DATE</div>
            <div class="c bt bl cp" style="grid-area: ch">Customer</div>
            <div class="c bt bl cp" style="grid-area: qh">QTY</div>
            <div class="c bt stack" style="grid-area: insp">
                <img class="qr-img" src="{{ $qr }}" alt="QR">
                <div class="insp-line"><span class="date" data-fit>{{ $log->created_at->format('d M Y  H.i.s') }}</span></div>
                <div class="insp-line"><span class="pic" data-fit>PIC {{ mb_strtoupper($log->user->name) }}</span></div>
                <div class="insp-line"><span class="version" data-fit>{{ config('packing.label.version.'.$log->line->value) }}</span></div>
            </div>
            <div class="c bt bl stack" style="grid-area: cust">
                <div class="half"><span class="customer" data-fit>{{ $part->customer }}</span></div>
                <div class="half"><span class="code" data-fit>{{ $part->labelCustomerCode() }}</span></div>
            </div>
            <div class="c bt bl stack" style="grid-area: qty">
                <div class="half"><span class="qty" data-fit>{{ $tagQty }}</span></div>
                <div class="half"><span class="packing" data-fit>{{ $part->special_packing_type ?: '-' }}</span></div>
            </div>
        </div>
    </div>
</x-label.layout>
