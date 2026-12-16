<x-layouts.app title="Login" main-class="grid min-h-full place-items-center p-6">
    <div class="w-full max-w-sm">
        <div class="mb-8 text-center">
            <span class="mx-auto mb-4 grid size-14 place-items-center rounded-lg bg-scan text-xl font-black text-ink">PE</span>
            <h1 class="text-2xl font-bold tracking-tight">PACKING EXPORT</h1>
            <p class="mt-1 text-xs tracking-[0.2em] text-muted uppercase">ADM D40L · PT Sari Takagi Elok Produk</p>
        </div>

        <form method="POST" action="{{ route('login.store') }}" class="panel p-6" autocomplete="off">
            @csrf
            <label for="nik" class="field-label">Scan / Ketik NIK</label>
            <input id="nik" name="nik" value="{{ old('nik') }}" inputmode="numeric" autofocus required
                   class="input py-4 text-center font-mono text-3xl tracking-[0.3em]"
                   placeholder="••••">
            @error('nik')
                <p class="mt-2 text-sm text-red-400">{{ $message }}</p>
            @enderror

            <button class="btn-primary mt-4 w-full py-3 text-base">MASUK</button>
            <p class="mt-3 text-center text-xs text-muted">Tekan <kbd class="rounded border border-line px-1">Enter</kbd> setelah NIK. Nama Anda akan tercetak di label.</p>
        </form>
    </div>
</x-layouts.app>
