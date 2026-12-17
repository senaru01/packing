@props(['title', 'autoPrint' => true, 'length' => 109, 'across' => false])

{{--
    Kertas roll 80mm (printer thermal autocut). Label didesain mendatar: tinggi 80mm, panjang $length mm.
    - Label box (default): diputar -90° saat cetak, sisi 80mm = lebar kertas, panjangnya searah keluarnya kertas.
    - Label special ($across = true): TIDAK diputar, panjang desainnya = lebar kertas, jadi seluruh label diperkecil
      proporsional (139×80 → 80×46mm), sama skalanya dengan gambar format yang disepakati.
    Lebar kertas lain (mis. area cetak 72mm) = seluruh label diskalakan proporsional.
--}}
@php($paper = (float) config('packing.label.paper_width'))
@php($rotate = ! $across && (bool) config('packing.label.rotate'))
@php($scale = $across ? $paper / $length : $paper / 80)
@php($pageLength = round($length * $scale, 2))
@php($labelHeight = round(80 * $scale, 2))
{{-- Halaman yang lebih lebar daripada tingginya dianggap landscape oleh browser & driver lalu diputar lagi,
     jadi panjang halaman label special minimal selebar kertas; sisa kosong di bawah label. --}}
@php($acrossPageLength = round(max($labelHeight, $paper + 0.5), 2))
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    @fonts
    <style>
        @page { size: {{ $across ? "{$paper}mm {$acrossPageLength}mm" : ($rotate ? "{$paper}mm {$pageLength}mm" : "{$pageLength}mm {$paper}mm") }}; margin: 0; }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; background: #fff; color: #000; font-family: "Segoe UI", "Open Sans", Arial, Helvetica, sans-serif; }
        .sheet { position: relative; overflow: hidden; }
        .label { width: {{ $length }}mm; height: 80mm; transform-origin: 0 0; overflow: hidden; }

        /* Kotak & isi sel: semua sel flex supaya teks yang kepanjangan bisa dipadatkan (data-fit) tetap di tengah. */
        .box { width: 100%; height: 100%; border: .35mm solid #000; display: grid; }
        .c { display: flex; align-items: center; justify-content: center; overflow: hidden; white-space: nowrap; line-height: 1; min-width: 0; min-height: 0; }
        .bl { border-left: .3mm solid #000; }
        .bt { border-top: .3mm solid #000; }
        .b { font-weight: 700; }
        [data-fit] { display: inline-block; white-space: nowrap; transform: scaleX(var(--sx, 1)); transform-origin: center; }
        .right { justify-content: flex-end; padding-right: 2.2mm; }
        .right [data-fit] { transform-origin: right center; }
        .qr-img { image-rendering: pixelated; display: block; }

        /* Komponen lama (label konfirmasi Delivery 7L). */
        .label.legacy { padding: 2.5mm; display: flex; flex-direction: column; font-family: "Montserrat", Arial, Helvetica, sans-serif; }
        .head { display: flex; justify-content: space-between; align-items: center; border: .4mm solid #000; border-bottom: 0; padding: 1mm 2mm; font-weight: 700; font-size: 9pt; }
        .head .tag { background: #000; color: #fff; padding: .4mm 2mm; font-size: 8pt; letter-spacing: .5mm; }
        .body { flex: 1; display: grid; grid-template-columns: 1fr 30mm; border: .4mm solid #000; }
        table { width: 100%; height: 100%; border-collapse: collapse; table-layout: fixed; }
        td { border: .3mm solid #000; padding: .6mm 1.5mm; vertical-align: top; }
        .cap { display: block; font-size: 5.5pt; text-transform: uppercase; letter-spacing: .2mm; color: #333; }
        .val { display: block; font-size: 8pt; font-weight: 700; font-family: 'Consolas', monospace; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .big { font-size: 9.5pt; }
        .qr { border-left: .4mm solid #000; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 1mm; text-align: center; }
        .qr img { width: 27mm; height: 27mm; image-rendering: pixelated; }
        .qr small { font-size: 5.5pt; word-break: break-all; margin-top: .5mm; }

        @media screen {
            body { background: #555; padding: 10px; }
            .sheet { width: {{ $length }}mm; height: 80mm; box-shadow: 0 2px 10px #0008; background: #fff; }
        }

        @media print {
            @if ($across)
                .sheet { width: {{ $paper }}mm; height: {{ $labelHeight }}mm; }
                .label { transform: scale({{ $scale }}); }
            @elseif ($rotate)
                .sheet { width: {{ $paper }}mm; height: {{ $pageLength }}mm; }
                .label { transform: translateY({{ $pageLength }}mm) rotate(-90deg) scale({{ $scale }}); }
            @else
                .sheet { width: {{ $pageLength }}mm; height: {{ $paper }}mm; }
                .label { transform: scale({{ $scale }}); }
            @endif
        }
    </style>
</head>
<body>
    <div class="sheet">
        {{ $slot }}
    </div>
    <script>
        /**
         * Teks yang lebih panjang dari selnya dipadatkan horizontal (tinggi huruf tetap), seperti shrink-to-fit di Excel.
         * --sx awal di elemen = rasio lebar huruf yang disepakati di format label.
         */
        const fitLabelText = () => {
            document.querySelectorAll('[data-fit]').forEach((element) => {
                const cell = element.parentElement;
                const style = getComputedStyle(cell);
                const available = cell.clientWidth - parseFloat(style.paddingLeft) - parseFloat(style.paddingRight) - 4;
                const natural = element.offsetWidth;
                const base = parseFloat(element.dataset.sx || '1');
                element.style.setProperty('--sx', String(Math.min(base, natural > 0 ? available / natural : base)));
            });
        };
        const labelReady = document.fonts.ready.then(fitLabelText);
        @if ($autoPrint)
            window.addEventListener('load', () => labelReady.then(() => setTimeout(() => window.print(), 150)));
        @endif
    </script>
</body>
</html>
