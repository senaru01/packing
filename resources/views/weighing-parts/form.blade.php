<x-layouts.app :title="$part->exists ? 'Edit Standar '.$part->part_no : 'Tambah Standar Timbang'">
    <div class="mb-5 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold">{{ $part->exists ? 'Edit Standar Timbang '.$part->part_no : 'Tambah Standar Timbang' }}</h1>
            <p class="text-sm text-muted">Operator scan kanban ini di menu TIMBANG TMMIN. Berat di antara Min–Max = OK, di luar = hitung manual.</p>
        </div>
        <a href="{{ route('weighing-parts.index') }}" class="btn-ghost">Kembali</a>
    </div>

    @if ($errors->any())
        <div class="mb-4 rounded-md border border-ng/50 bg-ng/10 px-4 py-3 text-sm text-red-300">
            <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" enctype="multipart/form-data" action="{{ $part->exists ? route('weighing-parts.update', $part) : route('weighing-parts.store') }}" class="grid gap-5 lg:grid-cols-3">
        @csrf
        @if ($part->exists) @method('PUT') @endif

        <div class="panel space-y-4 p-5 lg:col-span-2">
            <div class="grid grid-cols-2 gap-4 md:grid-cols-3">
                @foreach ([
                    ['kanban_code', 'Kode Kanban (QR)', 'text', 'font-mono'],
                    ['part_no', 'Part No', 'text', 'font-mono'],
                    ['label_pattern', 'Part No di Label Internal', 'text', 'font-mono'],
                    ['part_name', 'Part Name', 'text', ''],
                    ['qty_per_box', 'Qty / Box', 'number', 'font-mono'],
                ] as [$name, $caption, $type, $class])
                    <div @class(['col-span-2' => $name === 'part_name'])>
                        <label class="field-label">{{ $caption }}</label>
                        <input type="{{ $type }}" name="{{ $name }}" value="{{ old($name, $part->$name) }}" class="input {{ $class }}">
                    </div>
                @endforeach
            </div>
            <p class="text-xs text-muted">Part No di Label kosong = sama dengan Part No. Boleh wildcard: <code class="text-scan">?</code> = 1 karakter, <code class="text-scan">*</code> = bebas.</p>

            <div class="border-t border-line pt-4">
                <p class="field-label mb-3">Standar Berat (gram)</p>
                <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                    @foreach ([['weight_per_box', 'Berat Standar / Box'], ['weight_min', 'Berat Min'], ['weight_max', 'Berat Max'], ['weight_per_pcs', 'Berat / Pcs']] as [$name, $caption])
                        <div>
                            <label class="field-label">{{ $caption }}</label>
                            <input type="number" step="any" min="0" name="{{ $name }}" value="{{ old($name, $part->$name) }}" class="input font-mono">
                        </div>
                    @endforeach
                </div>
                <p class="mt-2 text-xs text-muted">Berat / Pcs dipakai untuk estimasi isi box saat hasil timbang tidak standar.</p>
            </div>
        </div>

        <div class="space-y-5">
            <div class="panel p-5">
                <p class="field-label mb-3">Gambar Part</p>
                <div class="mb-3 grid aspect-video place-items-center overflow-hidden rounded bg-black">
                    @if ($part->imageUrl())
                        <img src="{{ $part->imageUrl() }}" alt="" class="size-full object-contain">
                    @else
                        <span class="text-sm text-muted">Belum ada gambar</span>
                    @endif
                </div>
                <input type="file" name="image_file" accept="image/*" class="w-full text-sm file:mr-2 file:rounded file:border-0 file:bg-panel-2 file:px-3 file:py-1.5 file:text-slate-200">
                @if ($part->image)
                    <label class="mt-2 flex items-center gap-1 text-xs text-muted"><input type="checkbox" name="remove_image" value="1"> hapus gambar</label>
                @endif
            </div>

            <div class="panel p-5">
                <label class="flex items-center gap-2 text-sm">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" class="size-4 accent-amber-400" @checked(old('is_active', $part->is_active))>
                    Aktif (bisa discan)
                </label>
                <button class="btn-primary mt-4 w-full py-3">Simpan</button>
            </div>
        </div>
    </form>
</x-layouts.app>
