{{-- Label box standar TMMIN (ADM memakai label/adm.blade.php) — format yang sudah disepakati dengan customer.
     Kertas roll 80mm: tinggi label 80mm, panjang 109mm (proporsional), dicetak diputar. --}}
@php($part = $log->part)
<x-label.layout :title="'Label '.$part->part_no" :auto-print="$autoPrint" :length="109">
    <style>
        .std { grid-template-columns: repeat(3, 1fr); grid-template-rows: 11mm 6mm 16.9mm 6.2mm 6.3mm 13.9mm 15mm 1fr;
            grid-template-areas:
                "title title title"
                "uh ph ph"
                "uv pv pv"
                "name name name"
                "cch ch qh"
                "qr cust qty"
                "qr code box"
                "printed printed pic"; }
        .std .title { grid-area: title; flex-direction: column; justify-content: flex-end; padding-bottom: .9mm; }
        .std .company { font-size: 17pt; font-weight: 700; }
        .std .version { font-size: 6pt; margin-top: .5mm; }
        .std .hd { font-size: 10pt; }
        .std .unique { font-size: 31pt; }
        .std .part-no { font-size: 31pt; }
        .std .name { font-size: 15pt; }
        .std .customer { font-size: 15pt; }
        .std .qty { font-size: 29pt; font-weight: 700; }
        .std .code { font-size: 29pt; font-weight: 700; }
        .std .box-type { font-size: 20pt; }
        .std .foot { font-size: 9.5pt; }
        .std .qr-img { width: 26.4mm; height: 26.4mm; }
    </style>
    <div class="label">
        <div class="box std">
            <div class="c title">
                <span class="company" data-fit>{{ config('packing.company') }}</span>
                <span class="version">{{ config('packing.label.version.'.$log->line->value) }}</span>
            </div>
            <div class="c bt hd" style="grid-area: uh">Unique</div>
            <div class="c bt bl hd" style="grid-area: ph">Part Nomor</div>
            <div class="c bt right" style="grid-area: uv"><span class="unique" data-fit>{{ $part->labelUniqueNo() }}</span></div>
            <div class="c bt bl" style="grid-area: pv"><span class="part-no" data-fit>{{ $part->part_no }}</span></div>
            <div class="c bt" style="grid-area: name"><span class="name" data-fit>{{ $part->part_name }}</span></div>
            <div class="c bt hd b" style="grid-area: cch">Customer Code</div>
            <div class="c bt bl hd b" style="grid-area: ch">Customer</div>
            <div class="c bt bl hd b" style="grid-area: qh">Qty/Box</div>
            <div class="c bt" style="grid-area: qr"><img class="qr-img" src="{{ $qr }}" alt="QR"></div>
            <div class="c bt bl" style="grid-area: cust"><span class="customer" data-fit>{{ $part->customer }}</span></div>
            <div class="c bt bl" style="grid-area: qty"><span class="qty" data-fit>{{ $log->qty }}</span></div>
            <div class="c bt bl" style="grid-area: code"><span class="code" data-fit>{{ $part->labelCustomerCode() }}</span></div>
            <div class="c bt bl" style="grid-area: box"><span class="box-type" data-fit>{{ $part->box_type ?: '-' }}</span></div>
            <div class="c bt foot" style="grid-area: printed"><span data-fit>Printed : {{ $log->created_at->format('d M Y - H:i') }}</span></div>
            <div class="c bt bl foot" style="grid-area: pic"><span data-fit>{{ $log->user->name }}</span></div>
        </div>
    </div>
</x-label.layout>
