@props(['title' => null, 'mainClass' => 'mx-auto max-w-7xl p-6'])

@php($isOperator = auth()->check() && ! auth()->user()->role->canViewReport())
@php($hasSidebar = auth()->check() && ! $isOperator)
<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Packing Export' }} · {{ config('app.name') }}</title>
    @if ($hasSidebar)
        {{-- Pasang status sidebar sebelum render supaya tidak berkedip --}}
        <script>try { if (localStorage.getItem('sidebar.collapsed') === '1') document.documentElement.setAttribute('data-sidebar-collapsed', ''); } catch {}</script>
    @endif
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="h-full bg-ink font-sans text-slate-100 antialiased">
    <div class="flex h-full">
        @if ($hasSidebar)
            <x-admin-sidebar />
        @endif

        <div class="flex h-full min-w-0 flex-1 flex-col overflow-y-auto">
            @auth
                <header class="flex h-14 shrink-0 items-center gap-4 border-b border-line bg-panel px-4">
                    @if ($isOperator)
                        <a href="{{ route('packing.index') }}" class="flex shrink-0 items-center gap-2">
                            <span class="grid size-8 place-items-center rounded bg-scan font-black text-ink">PE</span>
                            <span class="leading-tight">
                                <span class="block text-sm font-bold">PACKING EXPORT</span>
                                <span class="block text-[10px] tracking-widest text-muted">PT SARI TAKAGI ELOK PRODUK</span>
                            </span>
                        </a>

                        {{-- Operator: 1 menu kerja saja, ganti menu = keluar & login ulang --}}
                        @php($workstation = \App\Enums\Workstation::tryFrom((string) session(\App\Enums\Workstation::SESSION_KEY)))
                        @if ($workstation)
                            <span class="ml-6 rounded-md bg-scan px-4 py-1.5 text-sm font-black tracking-wide text-ink">{{ $workstation->label() }}</span>
                        @endif
                    @else
                        <h1 class="truncate text-base font-bold">{{ $title ?? 'Packing Export' }}</h1>
                    @endif

                    <div class="ml-auto flex items-center gap-3">
                        <x-operator-chip :user="auth()->user()" />
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="btn-ghost py-1.5 text-xs">{{ $isOperator ? 'Keluar / Ganti Menu' : 'Ganti Operator' }}</button>
                        </form>
                    </div>
                </header>
            @endauth

            <main class="{{ $mainClass }} w-full flex-1">
                @if (session('success'))
                    <div class="mb-4 rounded-md border border-ok/40 bg-ok/10 px-4 py-3 text-sm text-green-300">{{ session('success') }}</div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
