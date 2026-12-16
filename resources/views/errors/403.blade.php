<x-layouts.app title="Akses Ditolak" main-class="grid min-h-[calc(100vh-3.5rem)] place-items-center p-6">
    <div class="text-center">
        <p class="font-mono text-6xl font-black text-scan">403</p>
        <h1 class="mt-2 text-2xl font-bold">Akses Ditolak</h1>
        <p class="mt-1 text-sm text-muted">Menu ini tidak tersedia untuk level akses Anda.</p>
        <a href="{{ route('packing.index') }}" class="btn-primary mt-6">Kembali ke Packing</a>
    </div>
</x-layouts.app>
