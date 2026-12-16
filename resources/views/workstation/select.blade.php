<x-layouts.app title="Pilih Menu" main-class="grid min-h-[calc(100vh-3.5rem)] place-items-center p-6">
    <div class="w-full max-w-5xl">
        <div class="mb-8 text-center">
            <h1 class="text-3xl font-black tracking-tight">PILIH MENU KERJA</h1>
            <p class="mt-2 text-sm text-muted">Pastikan menu sesuai stasiun Anda. Untuk ganti menu, tekan <b>Keluar / Ganti Menu</b> lalu login ulang.</p>
        </div>

        <form method="POST" action="{{ route('workstation.store') }}" class="grid gap-4 sm:grid-cols-2">
            @csrf
            @foreach ($workstations as $workstation)
                <button name="workstation" value="{{ $workstation->value }}" @if ($loop->first) autofocus @endif
                        class="panel group flex items-center gap-5 p-6 text-left transition hover:border-scan hover:bg-panel-2 focus:border-scan focus:ring-2 focus:ring-scan/40 focus:outline-none">
                    <span class="grid size-16 shrink-0 place-items-center rounded-lg bg-scan font-mono text-3xl font-black text-ink">{{ $loop->iteration }}</span>
                    <span class="min-w-0">
                        <span class="block text-2xl font-black tracking-tight group-hover:text-scan">{{ $workstation->label() }}</span>
                        <span class="mt-1 block text-sm text-muted">{{ $workstation->description() }}</span>
                    </span>
                </button>
            @endforeach
        </form>

        @error('workstation')
            <p class="mt-4 text-center text-sm text-red-400">{{ $message }}</p>
        @enderror
        <p class="mt-6 text-center text-xs text-muted">Tekan angka <kbd class="rounded border border-line px-1">1</kbd>–<kbd class="rounded border border-line px-1">{{ count($workstations) }}</kbd> untuk memilih cepat.</p>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('keydown', (event) => {
                const button = document.querySelectorAll('button[name="workstation"]')[Number(event.key) - 1];
                if (button) button.click();
            });
        </script>
    @endpush
</x-layouts.app>
