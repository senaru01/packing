@props(['user', 'size' => 'sm'])

<div {{ $attributes->class('flex items-center gap-2.5') }}>
    @if ($user->photoUrl())
        <img src="{{ $user->photoUrl() }}" alt="" @class(['rounded-full object-cover ring-2 ring-scan/60', 'size-9' => $size === 'sm', 'size-12' => $size === 'lg'])>
    @else
        <span @class(['grid place-items-center rounded-full bg-panel-2 font-bold text-scan ring-2 ring-scan/60', 'size-9 text-xs' => $size === 'sm', 'size-12 text-base' => $size === 'lg'])>{{ $user->initials() }}</span>
    @endif
    <span class="leading-tight">
        <span @class(['block font-semibold', 'text-sm' => $size === 'sm', 'text-lg' => $size === 'lg'])>{{ $user->name }}</span>
        <span class="block text-[11px] tracking-wider text-muted">NIK {{ $user->nik }} · {{ $user->role->label() }}</span>
    </span>
</div>
