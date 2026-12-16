<x-layouts.app title="Master Timbangan">
    <div class="mb-5 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Master Timbangan TMMIN</h1>
            <p class="text-sm text-muted">Standar berat per kode kanban untuk menu <b>TIMBANG TMMIN</b> (pengganti sheet Database Form Timbangan Ekport).</p>
        </div>
        <div class="flex gap-2">
            <form method="GET">
                <input name="search" value="{{ $search }}" class="input py-2" placeholder="Cari part no / kanban / nama…">
            </form>
            <a href="{{ route('weighing-parts.create') }}" class="btn-primary">+ Tambah Standar</a>
        </div>
    </div>

    <div class="panel overflow-hidden">
        <table class="table-grid">
            <thead>
                <tr>
                    <th class="w-20">Gambar</th>
                    <th>Kode Kanban</th>
                    <th>Part No</th>
                    <th>Part Name</th>
                    <th class="text-right">Qty/Box</th>
                    <th class="text-right">Standar (g)</th>
                    <th class="text-right">Min (g)</th>
                    <th class="text-right">Max (g)</th>
                    <th class="text-right">Berat/Pcs (g)</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($parts as $part)
                    <tr class="hover:bg-panel-2">
                        <td class="p-1">
                            @if ($part->imageUrl())
                                <img src="{{ $part->imageUrl() }}" alt="" loading="lazy" class="h-12 w-16 rounded bg-black object-contain">
                            @endif
                        </td>
                        <td class="font-mono text-xs">{{ $part->kanban_code }}</td>
                        <td class="font-mono font-bold">{{ $part->part_no }}</td>
                        <td>{{ $part->part_name }}</td>
                        <td class="text-right font-mono">{{ $part->qty_per_box }}</td>
                        <td class="text-right font-mono">{{ number_format($part->weight_per_box, 2, ',', '.') }}</td>
                        <td class="text-right font-mono text-sky-300">{{ number_format($part->weight_min, 2, ',', '.') }}</td>
                        <td class="text-right font-mono text-sky-300">{{ number_format($part->weight_max, 2, ',', '.') }}</td>
                        <td class="text-right font-mono text-xs">{{ $part->weight_per_pcs !== null ? number_format($part->weight_per_pcs, 3, ',', '.') : '—' }}</td>
                        <td><span @class(['badge', 'status-ok' => $part->is_active, 'status-mismatch' => ! $part->is_active])>{{ $part->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td><a href="{{ route('weighing-parts.edit', $part) }}" class="text-sm font-semibold text-scan hover:underline">Edit</a></td>
                    </tr>
                @empty
                    <tr><td colspan="11" class="py-10 text-center text-muted">Belum ada standar timbang.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-3">{{ $parts->links() }}</div>
    </div>
</x-layouts.app>
