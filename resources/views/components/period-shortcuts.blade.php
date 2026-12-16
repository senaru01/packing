@props(['route', 'from', 'to'])

{{-- Tombol periode cepat (Hari ini / Kemarin / 7 hari / Bulan ini), filter lain di URL tetap dipertahankan. --}}
<div {{ $attributes->class('flex flex-wrap items-center gap-2 text-xs') }}>
    <span class="text-muted">Periode cepat:</span>
    @foreach ([
        'Hari ini' => [today(), today()],
        'Kemarin' => [today()->subDay(), today()->subDay()],
        '7 hari' => [today()->subDays(6), today()],
        'Bulan ini' => [today()->startOfMonth(), today()],
    ] as $caption => [$rangeFrom, $rangeTo])
        @php($isActive = $from->isSameDay($rangeFrom) && $to->isSameDay($rangeTo))
        <a href="{{ route($route, [...request()->except('page', 'headers_page', 'from', 'to'), 'from' => $rangeFrom->toDateString(), 'to' => $rangeTo->toDateString()]) }}"
           @class(['rounded-full border px-3 py-1 font-semibold', 'border-scan bg-scan/15 text-scan' => $isActive, 'border-line text-slate-300 hover:border-slate-500' => ! $isActive])>{{ $caption }}</a>
    @endforeach
</div>
