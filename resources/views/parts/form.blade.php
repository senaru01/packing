<x-layouts.app :title="$part->exists ? 'Edit '.$part->part_no : 'Registrasi Part'">
    <div class="mb-5 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold">{{ $part->exists ? 'Edit Part '.$part->part_no : 'Registrasi Part Baru' }}</h1>
            <p class="text-sm text-muted">Gambar otomatis diperkecil &amp; dikompres saat upload.</p>
        </div>
        <a href="{{ route('parts.index') }}" class="btn-ghost">Kembali</a>
    </div>

    @if ($errors->any())
        <div class="mb-4 rounded-md border border-ng/50 bg-ng/10 px-4 py-3 text-sm text-red-300">
            <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" enctype="multipart/form-data"
          action="{{ $part->exists ? route('parts.update', $part) : route('parts.store') }}" class="grid gap-5 lg:grid-cols-3">
        @csrf
        @if ($part->exists) @method('PUT') @endif

        @php($formLine = \App\Enums\PackingLine::tryFrom((string) old('line', $part->line?->value)) ?? \App\Enums\PackingLine::Adm)
        <div class="panel space-y-4 p-5 lg:col-span-2">
            <div>
                <label class="field-label">Aplikasi / Customer</label>
                <div class="flex gap-2">
                    @foreach (\App\Enums\PackingLine::masterLines() as $option)
                        <label class="flex cursor-pointer items-center gap-2 rounded-md border border-line bg-panel-2 px-4 py-2 text-sm has-checked:border-scan has-checked:text-scan">
                            <input type="radio" name="line" value="{{ $option->value }}" class="accent-amber-400" @checked($formLine === $option)>
                            {{ $option->label() }}
                        </label>
                    @endforeach
                </div>
            </div>
            <div class="grid grid-cols-2 gap-4 md:grid-cols-3">
                @foreach ([
                    ['part_no', 'Part No', 'text', 'font-mono'],
                    ['kanban_code', 'Kode Kanban TMMIN (QR)', 'text', 'font-mono'],
                    ['dock', 'Dock (TMMIN)', 'text', 'font-mono'],
                    ['label_pattern', 'Part No di Label Internal', 'text', 'font-mono'],
                    ['adm_code', 'ADM Code', 'text', 'font-mono'],
                    ['part_name', 'Part Name', 'text', ''],
                    ['customer', 'Customer', 'text', ''],
                    ['unique_no', 'Unique No', 'text', ''],
                    ['unique_step', 'Unique STEP', 'text', 'font-mono'],
                    ['qty_per_box', 'Qty / Box', 'number', 'font-mono'],
                    ['box_type', 'Box Type', 'text', ''],
                    ['cycle_time_seconds', 'Cycle Time per cek (detik)', 'number', 'font-mono'],
                ] as [$name, $caption, $type, $class])
                    <div @class(['col-span-2' => $name === 'part_name'])>
                        <label class="field-label">{{ $caption }}</label>
                        <input type="{{ $type }}" name="{{ $name }}" value="{{ old($name, $part->$name) }}" class="input {{ $class }}">
                    </div>
                @endforeach
            </div>
            <p class="text-xs text-muted">
                <b>ADM</b>: part dicari dari Part No di QR E-Kanban. <b>TMMIN</b>: part dicari dari <b>Kode Kanban</b> (part no boleh kembar, kode &lt; 14 karakter diberi akhiran SPR seperti di Excel).
                <b>Part No di Label</b> boleh pakai wildcard: <code class="text-scan">?</code> = 1 karakter, <code class="text-scan">*</code> = bebas.
                Contoh <code class="text-scan">77350-0K0??</code> cocok dengan label 77350-0K080 / 0K081. <b>Cycle Time</b> = jeda sebelum label tercetak (0 = langsung).
            </p>

            <div class="border-t border-line pt-4">
                <p class="field-label mb-3">Packing Special &amp; Oli</p>
                <datalist id="special-types"><option value="Perplastik"><option value="Perwire"></datalist>
                <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                    <div>
                        <label class="field-label">Qty Special (pcs per kantong)</label>
                        <input type="number" name="special_packing_qty" value="{{ old('special_packing_qty', $part->special_packing_qty) }}" class="input font-mono">
                    </div>
                    <div>
                        <label class="field-label">Jenis Special</label>
                        <input name="special_packing_type" list="special-types" placeholder="Perplastik / Perwire" value="{{ old('special_packing_type', $part->special_packing_type) }}" class="input">
                    </div>
                    <div>
                        <label class="field-label">Jumlah Label Special</label>
                        <input type="number" name="tag_count" value="{{ old('tag_count', $part->tag_count) }}" class="input font-mono read-only:opacity-60" @readonly($formLine === \App\Enums\PackingLine::Tmmin)>
                        @if ($formLine === \App\Enums\PackingLine::Tmmin)
                            <p class="mt-1 text-[11px] text-muted">TMMIN: otomatis = Qty/Box ÷ Qty Special</p>
                        @endif
                    </div>
                    <div>
                        <label class="field-label">Oli Anti Karat</label>
                        <select name="anti_rust_oil" class="input">
                            <option value="">Tidak perlu</option>
                            @foreach (['SEBELUM PACKING', 'SESUDAH PACKING'] as $option)
                                <option @selected(old('anti_rust_oil', $part->anti_rust_oil) === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="border-t border-line pt-4">
                <p class="field-label mb-1">Stok Export 7L</p>
                <p class="mb-3 text-xs text-muted">Untuk part dock 7L. Stok di bawah minimum masuk daftar <b>Perintah Cek &amp; Isi Stok</b> (Stok 7L &amp; layar Packing Export 7L). Satuan = label stok.</p>
                <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                    <div>
                        <label class="field-label">Alamat Rak</label>
                        <input name="rack_address" value="{{ old('rack_address', $part->rack_address) }}" placeholder="mis. R7L-A-01" class="input font-mono uppercase">
                    </div>
                    <div>
                        <label class="field-label">Stok Min (label)</label>
                        <input type="number" min="0" name="stock_min" value="{{ old('stock_min', $part->stock_min) }}" class="input font-mono">
                    </div>
                    <div>
                        <label class="field-label">Stok Max (label)</label>
                        <input type="number" min="0" name="stock_max" value="{{ old('stock_max', $part->stock_max) }}" class="input font-mono">
                    </div>
                </div>
            </div>

            <div class="border-t border-line pt-4">
                <p class="field-label mb-3">Keypoint Packing</p>
                <table class="table-grid">
                    <thead><tr><th class="w-10">No</th><th>Material Packing</th><th>Jenis Packing</th><th class="w-24">Qty</th><th class="w-64">Gambar</th></tr></thead>
                    <tbody>
                        @for ($i = 0; $i < \App\Http\Requests\PartRequest::MAX_KEYPOINTS; $i++)
                            @php($keypoint = $part->keypoints->firstWhere('sequence', $i + 1))
                            <tr>
                                <td class="text-center font-mono font-bold text-scan">{{ $i + 1 }}</td>
                                <td><input name="keypoints[{{ $i }}][material]" value="{{ old("keypoints.$i.material", $keypoint?->material) }}" class="input py-1.5"></td>
                                <td><input name="keypoints[{{ $i }}][packing_type]" value="{{ old("keypoints.$i.packing_type", $keypoint?->packing_type) }}" class="input py-1.5"></td>
                                <td><input type="number" name="keypoints[{{ $i }}][qty]" value="{{ old("keypoints.$i.qty", $keypoint?->qty) }}" class="input py-1.5 font-mono"></td>
                                <td>
                                    <div class="flex items-center gap-2">
                                        @if ($keypoint?->imageUrl())
                                            <img src="{{ $keypoint->imageUrl() }}" alt="" class="h-10 w-14 rounded bg-black object-contain">
                                        @endif
                                        <input type="file" accept="image/*" name="keypoints[{{ $i }}][image_file]" class="w-full text-xs file:mr-2 file:rounded file:border-0 file:bg-panel-2 file:px-2 file:py-1 file:text-slate-200">
                                    </div>
                                    @if ($keypoint?->image)
                                        <label class="mt-1 flex items-center gap-1 text-xs text-muted"><input type="checkbox" name="keypoints[{{ $i }}][remove_image]" value="1"> hapus gambar</label>
                                    @endif
                                </td>
                            </tr>
                        @endfor
                    </tbody>
                </table>
                <p class="mt-2 text-xs text-muted">Halaman packing menampilkan keypoint 1–3 (sesuai tampilan FormPacking).</p>
            </div>
        </div>

        <div class="space-y-5">
            <div class="panel p-5">
                <p class="field-label mb-3">Gambar Ilustrasi Part</p>
                <div class="mb-3 grid aspect-video place-items-center overflow-hidden rounded bg-black">
                    @if ($part->illustrationUrl())
                        <img src="{{ $part->illustrationUrl() }}" alt="" class="size-full object-contain">
                    @else
                        <span class="text-sm text-muted">Belum ada gambar</span>
                    @endif
                </div>
                <input type="file" name="illustration_file" accept="image/*" class="w-full text-sm file:mr-2 file:rounded file:border-0 file:bg-panel-2 file:px-3 file:py-1.5 file:text-slate-200">
            </div>

            <div class="panel p-5">
                <label class="flex items-center gap-2 text-sm">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" class="size-4 accent-amber-400" @checked(old('is_active', $part->is_active))>
                    Part aktif (bisa discan)
                </label>
                <label class="mt-3 flex items-start gap-2 text-sm">
                    <input type="hidden" name="ships_without_header" value="0">
                    <input type="checkbox" name="ships_without_header" value="1" class="mt-0.5 size-4 accent-amber-400" @checked(old('ships_without_header', $part->ships_without_header))>
                    <span>Delivery 7L tanpa kanban header<br><span class="text-xs text-muted">Part special: kanban child langsung discan di kolom header, lalu konfirmasi dengan label stok 7L.</span></span>
                </label>
                <button class="btn-primary mt-4 w-full py-3">Simpan</button>
            </div>
        </div>
    </form>
</x-layouts.app>
