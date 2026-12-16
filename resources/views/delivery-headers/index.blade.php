<x-layouts.app title="Master Header 7L">
    <div class="mb-5 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Master Header 7L</h1>
            <p class="text-sm text-muted">Isi part tiap kanban header Delivery 7L. Barcode header <span class="font-mono">5007-1-811C-AR-C4-<b class="text-scan">108</b></span> dicari dari destination + case code + box no.</p>
        </div>
        <div class="flex gap-2">
            <form method="GET">
                <input name="search" value="{{ $search }}" class="input py-2" placeholder="Cari box no / destination / part no…">
            </form>
            <a href="{{ route('delivery-headers.create') }}" class="btn-primary">+ Tambah Header</a>
        </div>
    </div>

    <form method="POST" action="{{ route('delivery-headers.settings') }}" class="panel mb-4 flex flex-wrap items-center gap-3 px-4 py-3">
        @csrf
        @method('PUT')
        <div class="min-w-0 flex-1">
            <p class="font-semibold">Jeda cek ilustrasi (Delivery 7L)</p>
            <p class="text-xs text-muted">Setelah kanban child discan, gambar part tampil. Label stok baru boleh discan setelah jeda ini, supaya operator mencocokkan barang dengan ilustrasi. 0 = tanpa jeda.</p>
            @error('min_check_seconds')<p class="text-xs text-red-300">{{ $message }}</p>@enderror
        </div>
        <label class="flex items-center gap-2 text-sm">
            <input type="number" name="min_check_seconds" min="0" max="60" value="{{ old('min_check_seconds', $minCheckSeconds) }}" class="input w-24 py-2 text-right font-mono">
            detik
        </label>
        <button class="btn-primary">Simpan</button>
    </form>

    <div class="panel overflow-hidden">
        <table class="table-grid">
            <thead>
                <tr>
                    <th>Destination</th>
                    <th>Case</th>
                    <th>Box No</th>
                    <th>Rule</th>
                    <th class="text-center">Kanban</th>
                    <th>Part di Header</th>
                    <th>Catatan</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($headers as $header)
                    <tr class="hover:bg-panel-2">
                        <td class="font-mono">{{ $header->destination }}</td>
                        <td class="font-mono">{{ $header->case_code }}</td>
                        <td class="font-mono text-lg font-black text-scan">{{ $header->box_no }}</td>
                        <td>
                            <span @class(['badge', 'status-ok' => $header->match_rule === \App\Enums\HeaderMatchRule::All, 'status-duplicate' => $header->match_rule === \App\Enums\HeaderMatchRule::Any]) title="{{ $header->match_rule->label() }}">{{ $header->match_rule === \App\Enums\HeaderMatchRule::Any ? 'OR' : 'AND' }}</span>
                        </td>
                        <td class="text-center font-mono">{{ $header->requiredKanban() }}</td>
                        <td>
                            @foreach ($header->parts as $part)
                                <div class="whitespace-nowrap"><span class="font-mono font-bold">{{ $part->part_no }}</span> <span class="text-xs text-muted">{{ $part->part_name }}</span></div>
                            @endforeach
                        </td>
                        <td class="max-w-60 text-xs text-amber-300">{{ $header->note }}</td>
                        <td>
                            <span @class(['badge', 'status-ok' => $header->is_active, 'status-mismatch' => ! $header->is_active])>{{ $header->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                        </td>
                        <td><a href="{{ route('delivery-headers.edit', $header) }}" class="text-sm font-semibold text-scan hover:underline">Edit</a></td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="py-10 text-center text-muted">Master header belum ada.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-3">{{ $headers->links() }}</div>
    </div>
</x-layouts.app>
