@props(['title', 'autoPrint' => true])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    @fonts
    <style>
        @page { size: {{ config('packing.label.width') }} {{ config('packing.label.height') }}; margin: 0; }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; background: #fff; color: #000; font-family: "Montserrat", Arial, Helvetica, sans-serif; }
        .label { width: {{ config('packing.label.width') }}; height: {{ config('packing.label.height') }}; padding: 2.5mm; display: flex; flex-direction: column; }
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
        @media screen { body { background: #555; padding: 10px; } .label { background: #fff; box-shadow: 0 2px 10px #0008; } }
    </style>
</head>
<body>
    {{ $slot }}
    @if ($autoPrint)
        <script>window.addEventListener('load', () => document.fonts.ready.then(() => setTimeout(() => window.print(), 150)));</script>
    @endif
</body>
</html>
