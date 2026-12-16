<x-layouts.app title="Master Part">
    <div class="mb-5 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Master Part</h1>
            <p class="text-sm text-muted">Data part, keypoint packing &amp; gambar ilustrasi.</p>
        </div>
        <div class="flex gap-2">
            <form method="GET">
                <input type="hidden" name="line" value="{{ $line->value }}">
                <input name="search" value="{{ $search }}" class="input py-2" placeholder="Cari part no / kanban / nama / unique…">
            </form>
            <a href="{{ route('parts.create', ['line' => $line]) }}" class="btn-primary">+ Registrasi Part {{ $line->label() }}</a>
        </div>
    </div>

    <div class="mb-3 flex gap-1">
        @foreach (\App\Enums\PackingLine::masterLines() as $option)
            <a href="{{ route('parts.index', ['line' => $option]) }}"
               @class(['rounded-md px-4 py-2 text-sm font-semibold', 'bg-scan text-ink' => $option === $line, 'bg-panel-2 text-slate-300 hover:text-white' => $option !== $line])>
                {{ $option->label() }} <span class="ml-1 font-mono text-xs opacity-70">{{ $lineCounts[$option->value] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    <div class="panel overflow-hidden">
        <table class="table-grid">
            <thead>
                <tr>
                    <th class="w-20">Gambar</th>
                    <th>Part No</th>
                    @if ($line === \App\Enums\PackingLine::Tmmin)
                        <th>Kode Kanban</th>
                        <th>Dock</th>
                    @endif
                    <th>Part Name</th>
                    <th>Label Pattern</th>
                    <th class="text-right">Qty/Box</th>
                    <th>Box</th>
                    <th>Unique</th>
                    <th class="text-right">CT</th>
                    <th class="text-center">Keypoint</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($parts as $part)
                    <tr class="hover:bg-panel-2">
                        <td class="p-1">
                            @if ($part->illustrationUrl())
                                <img src="{{ $part->illustrationUrl() }}" alt="" loading="lazy" class="h-12 w-16 rounded bg-black object-contain">
                            @endif
                        </td>
                        <td class="font-mono font-bold">{{ $part->part_no }}</td>
                        @if ($line === \App\Enums\PackingLine::Tmmin)
                            <td class="font-mono text-xs">{{ $part->kanban_code ?? '—' }}</td>
                            <td class="font-mono text-xs">{{ $part->dock }}</td>
                        @endif
                        <td>{{ $part->part_name }}</td>
                        <td class="font-mono text-xs text-muted">{{ $part->label_pattern }}</td>
                        <td class="text-right font-mono">{{ $part->qty_per_box }}</td>
                        <td>{{ $part->box_type }}</td>
                        <td class="font-mono text-xs">{{ $part->unique_step }}</td>
                        <td class="text-right font-mono text-xs">{{ gmdate('i:s', $part->cycle_time_seconds) }}</td>
                        <td class="text-center">{{ $part->keypoints_count }}</td>
                        <td>
                            <span @class(['badge', 'status-ok' => $part->is_active, 'status-mismatch' => ! $part->is_active])>{{ $part->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                        </td>
                        <td><a href="{{ route('parts.edit', $part) }}" class="text-sm font-semibold text-scan hover:underline">Edit</a></td>
                    </tr>
                @empty
                    <tr><td colspan="13" class="py-10 text-center text-muted">Part tidak ditemukan.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-3">{{ $parts->links() }}</div>
    </div>
</x-layouts.app>
