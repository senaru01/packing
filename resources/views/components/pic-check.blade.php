@props(['user'])

{{-- Panel "PIC CHECK" seperti di FormPacking: siapa yang sedang login + slogan Stop, Call, Wait --}}
<div {{ $attributes->class('flex items-stretch gap-4 rounded-lg border-2 border-fuchsia-300/60 bg-[#7a0a7a] py-1.5 pr-1.5 pl-5 text-white shadow-lg shadow-black/30') }}>
    <div class="flex min-w-0 flex-1 flex-col justify-center gap-1.5">
        <div class="flex items-center gap-4">
            <p class="shrink-0 text-2xl leading-none font-black tracking-wide short:text-xl">PIC CHECK</p>
            <div class="min-w-0 flex-1 truncate border-2 border-white/70 bg-[#6a056a] px-4 py-0.5 text-center text-2xl leading-tight short:text-lg font-extrabold text-teal-300 italic">
                {{ $user->name }}
            </div>
        </div>
        <p class="text-center text-base leading-tight font-extrabold short:hidden tracking-wide uppercase">
            Jika terjadi abnormal lakukan <span class="text-yellow-300">Stop, Call, Wait</span>
        </p>
    </div>

    <div class="grid w-16 shrink-0 short:w-12 place-items-center overflow-hidden border-2 border-white/80 bg-slate-100">
        @if ($user->photoUrl())
            <img src="{{ $user->photoUrl() }}" alt="{{ $user->name }}" class="size-full object-cover">
        @else
            <span class="text-2xl font-black text-[#7a0a7a]">{{ $user->initials() }}</span>
        @endif
    </div>
</div>
