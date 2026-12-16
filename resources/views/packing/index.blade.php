<x-layouts.app :title="'Packing '.$line->label()" main-class="h-[calc(100vh-3.5rem)] overflow-hidden p-3">
    @push('head')
        @vite('resources/js/packing.js')
    @endpush

    <div id="packing-app" class="grid h-full grid-cols-12 gap-3"
         data-line="{{ $line->value }}"
         data-scan-url="{{ route('packing.scan') }}"
         data-unlock-url="{{ route('packing.unlock') }}"
         data-locked='@json($lock ? ['part' => $lock->ekanban_part_no, 'label' => $lock->label_part_no, 'at' => $lock->created_at->format('d M Y H:i:s')] : null)'>

        {{-- KOLOM KIRI: scan + data part + keypoint --}}
        <section class="col-span-5 flex min-h-0 flex-col gap-3">
            <div class="panel px-4 pt-3 pb-2 short:pt-2 short:pb-1">
                @php($labelOnly = ! $line->requiresKanban())
                <div class="grid grid-cols-2 gap-3">
                    <div @class(['hidden' => $labelOnly])>
                        <label for="ekanban" class="field-label truncate"><span class="text-scan">1</span> · {{ $line->ekanbanCaption() }}</label>
                        <input id="ekanban" class="input font-mono text-lg short:py-1 short:text-base" autocomplete="off" @if (! $labelOnly) autofocus @endif placeholder="{{ $line === \App\Enums\PackingLine::Tmmin ? 'Scan QR Kanban TMMIN…' : 'Scan QR E-Kanban…' }}">
                        <p class="mt-1 h-4 font-mono text-xs text-muted short:hidden" data-preview="ekanban"></p>
                    </div>
                    <div @class(['col-span-2' => $labelOnly])>
                        <label for="label" class="field-label truncate">
                            @if ($labelOnly)
                                <span class="text-scan">1</span> · Scan QR Label Internal — Pembentukan Stok Export 7L (Timur Tengah)
                            @else
                                <span class="text-scan">2</span> · Part No Label (QR Internal)
                            @endif
                        </label>
                        <input id="label" class="input font-mono text-lg short:py-1 short:text-base" autocomplete="off" placeholder="Scan QR Label…" @if ($labelOnly) autofocus @endif>
                        <p class="mt-1 h-4 font-mono text-xs text-muted short:hidden" data-preview="label"></p>
                    </div>
                </div>
            </div>

            <div id="status-banner" class="flex items-center justify-between rounded-lg border border-line bg-panel-2 px-5 py-2 short:py-1" data-state="idle">
                <div class="min-w-0 flex-1">
                    <p class="text-[11px] font-semibold tracking-[0.2em] text-muted uppercase short:hidden">Status</p>
                    <p data-field="status" class="text-2xl font-black tracking-tight short:text-xl">SIAP SCAN</p>
                    <p data-field="message" class="truncate text-sm text-slate-300 short:text-xs">{{ $labelOnly ? 'Scan QR Label internal part export 7L.' : 'Scan QR E-Kanban lalu QR Label internal.' }}</p>
                </div>
                <div class="shrink-0 pl-4 text-right">
                    <p class="text-[11px] font-semibold tracking-[0.2em] text-muted uppercase">{{ $labelOnly ? 'Label 7L hari ini' : 'Box hari ini' }}</p>
                    <p data-field="today" class="font-mono text-4xl font-black text-scan short:text-3xl">{{ $todayCount }}</p>
                </div>
            </div>

            <div class="panel grid grid-cols-4 divide-x divide-y divide-line overflow-hidden text-sm short:grid-cols-12">
                @php($isTmmin = $line !== \App\Enums\PackingLine::Adm)
                @foreach ([
                    ['part_no', 'Part No', 'col-span-2 short:col-span-3'],
                    ['module_no', $isTmmin ? 'Kode Kanban' : 'Module', 'col-span-2 short:col-span-4'],
                    ['part_name', 'Part Name', 'col-span-4 short:col-span-5'],
                    ['adm_code', $isTmmin ? 'Dock' : 'ADM Code / Dock', 'short:col-span-3'],
                    ['qty', 'Qty / Kanban', 'short:col-span-3'],
                    ['box_type', 'Box Type', 'short:col-span-3'],
                    ['unique_step', 'Unique STEP', 'short:col-span-3'],
                ] as [$field, $caption, $span])
                    <div class="{{ $span }} min-w-0 px-3 py-2 short:py-1">
                        <p class="truncate text-[10px] font-semibold tracking-widest text-muted uppercase">{{ $caption }}</p>
                        <p data-field="{{ $field }}" class="truncate font-mono text-lg font-bold short:text-base">—</p>
                    </div>
                @endforeach
            </div>

            <div class="panel flex min-h-0 flex-1 flex-col">
                <div class="panel-title short:py-1">
                    <span>Keypoint Packing</span>
                    <span data-field="customer" class="text-slate-300"></span>
                </div>
                {{-- Tabel mengisi sisa tinggi panel; ukuran huruf ikut ukuran panel (container query) jadi tidak perlu scroll di zoom berapa pun --}}
                <div class="flex min-h-0 flex-1 flex-col gap-2 overflow-hidden p-3 short:gap-1 short:p-1.5">
                    <div class="min-h-0 flex-1 overflow-hidden [container-type:size]">
                        <table class="h-full w-full table-auto border-collapse bg-black text-[clamp(0.65rem,min(14cqh,3.6cqi),2.25rem)] leading-tight">
                            <thead>
                                <tr class="h-px text-left text-[0.6em] tracking-wider text-slate-300 uppercase">
                                    <th class="w-[1%] border-2 border-white/80 px-[0.8em] py-[0.5em] text-center">No</th>
                                    <th class="border-2 border-white/80 px-[0.8em] py-[0.5em]">Material Packing</th>
                                    <th class="border-2 border-white/80 px-[0.8em] py-[0.5em]">Jenis Packing</th>
                                    <th class="w-[1%] border-2 border-white/80 px-[0.8em] py-[0.5em] text-center">Qty</th>
                                </tr>
                            </thead>
                            <tbody id="keypoint-rows">
                                @for ($i = 1; $i <= 3; $i++)
                                    <tr><td class="border-2 border-white/80"></td><td class="border-2 border-white/80"></td><td class="border-2 border-white/80"></td><td class="border-2 border-white/80"></td></tr>
                                @endfor
                            </tbody>
                        </table>
                    </div>

                    <div id="oil-alert" class="hidden shrink-0 flex-wrap items-baseline justify-center gap-x-3 rounded-md border-2 border-red-500 bg-red-950/60 px-4 py-1 text-center short:py-0 [&:not(.hidden)]:flex">
                        <p class="animate-blink text-lg font-black text-red-400 short:text-sm">TAMBAHKAN OLI ANTI KARAT</p>
                        <p data-field="anti_rust_oil" class="text-lg font-black short:text-sm"></p>
                    </div>

                    {{-- Special packing (FormPacking: SPCIAL TAG / TAG COUNTER / Label Spcial). Label box baru tercetak setelah tag terakhir. --}}
                    <div id="special-panel" class="hidden shrink-0 grid-cols-[1fr_auto_auto_auto] items-stretch gap-2 rounded-md border-2 border-yellow-400 bg-yellow-950/30 p-1.5 short:p-1 [&:not(.hidden)]:grid">
                        <div class="flex flex-col justify-center px-2">
                            <p class="text-[11px] font-black tracking-widest text-yellow-300 short:text-[9px]">SPECIAL PACKING</p>
                            <p class="font-mono text-2xl leading-none font-black text-yellow-300 short:text-xl"><span data-field="special_qty"></span> PCS <span data-field="special_type" class="font-sans text-sm uppercase"></span></p>
                        </div>
                        <div class="grid min-w-18 place-content-center rounded bg-white px-2 py-0.5 text-center text-ink">
                            <p class="text-[9px] font-bold tracking-wider uppercase">Special Tag</p>
                            <p data-field="special_total" class="font-mono text-3xl leading-none font-black short:text-xl">0</p>
                        </div>
                        <div id="special-counter" class="grid min-w-18 place-content-center rounded bg-white px-2 py-0.5 text-center text-ink transition-colors">
                            <p class="text-[9px] font-bold tracking-wider uppercase">Tag Counter</p>
                            <p data-field="special_printed" class="font-mono text-3xl leading-none font-black short:text-xl">0</p>
                        </div>
                        <button id="special-button" class="btn bg-yellow-400 px-3 py-0 text-sm leading-tight font-black text-ink hover:bg-yellow-300">LABEL<br>SPECIAL</button>
                    </div>
                </div>
            </div>

            <x-pic-check :user="$user" />

            <div class="flex items-center gap-3">
                <button id="reset-button" class="btn-danger px-8 py-3 text-base short:py-2">RESET <kbd class="text-xs opacity-70">Esc</kbd></button>
                <button id="reprint-button" class="btn-ghost py-3 short:py-2" disabled>Cetak Ulang Label</button>
                @if ($line->buildsStock())
                    <button type="button" id="refill-button" @class(['btn py-3 short:py-2', 'bg-red-600 text-white hover:bg-red-500 animate-pulse' => $refillList->isNotEmpty(), 'btn-ghost' => $refillList->isEmpty()])>
                        Perintah Isi Stok ({{ $refillList->count() }})
                    </button>
                @endif
                <label class="ml-auto flex cursor-pointer items-center gap-2 text-sm text-slate-300 select-none">
                    <input id="auto-print" type="checkbox" class="size-4 accent-amber-400" checked>
                    Auto print label
                </label>
            </div>
        </section>

        {{-- KOLOM KANAN: ilustrasi & gambar keypoint --}}
        <section class="col-span-7 flex min-h-0 flex-col gap-3">
            <div class="panel relative flex min-h-0 flex-[3] flex-col overflow-hidden">
                <div class="panel-title">
                    <span>Ilustrasi Part</span>
                    <span data-field="scanned_at" class="font-mono normal-case tracking-normal text-slate-400"></span>
                </div>
                <div class="relative min-h-0 flex-1 bg-black">
                    <img data-image="illustration" alt="" class="absolute inset-0 hidden size-full object-contain">
                    <div data-empty="illustration" class="absolute inset-0 grid place-items-center text-center text-muted">
                        <div>
                            <svg class="mx-auto mb-2 size-14 opacity-40" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path d="M3.75 4.5h16.5v15H3.75zM3.75 15l4.5-4.5 4.5 4.5 3-3 4.5 4.5"/></svg>
                            <p class="text-sm tracking-widest uppercase">Menunggu scan</p>
                        </div>
                    </div>
                    <div id="countdown" class="absolute right-3 bottom-3 hidden w-64 overflow-hidden rounded-lg border border-scan/50 bg-ink/90 text-right shadow-xl">
                        <div class="px-4 py-2">
                            <p class="text-[10px] font-semibold tracking-widest text-muted uppercase">Cycle time cek · label tercetak dalam</p>
                            <p data-field="countdown" class="font-mono text-3xl font-black text-scan">00:00</p>
                        </div>
                        <div class="h-1.5 bg-panel-2"><div id="countdown-progress" class="h-full w-0 bg-scan transition-[width] duration-1000 ease-linear"></div></div>
                    </div>
                </div>
            </div>

            <div class="grid min-h-0 flex-[2] grid-cols-3 gap-3">
                @for ($i = 1; $i <= 3; $i++)
                    <div class="panel relative flex min-h-0 flex-col overflow-hidden">
                        <div class="flex items-center gap-2 border-b border-line px-3 py-1.5">
                            <span class="grid size-6 place-items-center rounded bg-scan text-xs font-black text-ink">{{ $i }}</span>
                            <span data-caption="{{ $i }}" class="truncate text-xs font-semibold text-slate-300">Keypoint {{ $i }}</span>
                        </div>
                        <div class="relative min-h-0 flex-1 bg-black">
                            <img data-image="keypoint-{{ $i }}" alt="" class="absolute inset-0 hidden size-full object-contain">
                        </div>
                    </div>
                @endfor
            </div>
        </section>
    </div>

    {{-- Overlay kunci (pengganti FrmLock) --}}
    <div id="lock-overlay" class="fixed inset-0 z-50 hidden place-items-center bg-red-950/95 p-6">
        <div class="w-full max-w-xl text-center">
            <p class="animate-blink text-5xl font-black tracking-tight text-white">⚠ ABNORMAL</p>
            <p class="mt-3 text-xl font-bold text-red-200">E-KANBAN DAN LABEL BERBEDA</p>
            <div class="mx-auto mt-5 grid max-w-md grid-cols-2 gap-3 font-mono">
                <div class="rounded-md bg-black/40 p-3"><p class="text-[10px] tracking-widest text-red-300 uppercase">E-Kanban</p><p data-lock="part" class="text-xl font-bold">—</p></div>
                <div class="rounded-md bg-black/40 p-3"><p class="text-[10px] tracking-widest text-red-300 uppercase">Label</p><p data-lock="label" class="text-xl font-bold">—</p></div>
            </div>
            <p class="mt-4 text-sm text-red-200">Cek kembali kesesuaian barang. Stasiun terkunci — Admin wajib membuka dengan NIK &amp; PIN.</p>

            <form id="unlock-form" class="mx-auto mt-6 grid max-w-md gap-3 rounded-lg bg-black/40 p-4 text-left" autocomplete="off">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="field-label text-red-200">NIK Admin</label>
                        <input name="nik" class="input" required>
                    </div>
                    <div>
                        <label class="field-label text-red-200">PIN</label>
                        <input name="pin" type="password" inputmode="numeric" class="input" required>
                    </div>
                </div>
                <div>
                    <label class="field-label text-red-200">Catatan penanganan</label>
                    <input name="note" class="input" placeholder="mis. salah ambil label, sudah diganti">
                </div>
                <p data-lock="error" class="hidden text-sm font-semibold text-yellow-300"></p>
                <button class="btn bg-white py-3 text-base text-red-700 hover:bg-red-100">BUKA KUNCI</button>
            </form>
        </div>
    </div>

    @if ($line->buildsStock())
        {{-- Perintah cek & isi stok 7L: part dengan saldo di bawah minimum --}}
        <div id="refill-modal" class="fixed inset-0 z-40 hidden place-items-center bg-black/80 p-6 [&:not(.hidden)]:grid">
            <div class="panel flex max-h-[85vh] w-full max-w-4xl flex-col overflow-hidden">
                <div class="panel-title">
                    <span>Perintah Cek &amp; Isi Stok 7L · {{ now()->format('d M Y H:i') }}</span>
                    <button type="button" data-close-refill class="text-slate-300 hover:text-white">Tutup ✕</button>
                </div>
                <div class="overflow-auto">
                    <table class="table-grid">
                        <thead><tr><th>Rak</th><th>Part No</th><th>Part Name</th><th class="text-right">Stok</th><th class="text-right">Min</th><th class="text-right">Max</th><th class="text-right">Isi</th></tr></thead>
                        <tbody>
                            @forelse ($refillList as $row)
                                <tr>
                                    <td class="font-mono text-lg font-black text-scan">{{ $row['rack'] ?? '—' }}</td>
                                    <td class="font-mono font-bold">{{ $row['part']->part_no }}</td>
                                    <td>{{ $row['part']->part_name }}</td>
                                    <td class="text-right font-mono font-black text-red-400">{{ $row['stock'] }}</td>
                                    <td class="text-right font-mono">{{ $row['min'] }}</td>
                                    <td class="text-right font-mono">{{ $row['max'] ?? '—' }}</td>
                                    <td class="text-right font-mono font-black text-green-400">+{{ $row['refill_labels'] }} label<br><span class="text-xs font-normal text-muted">{{ number_format($row['refill_qty']) }} pcs</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="py-8 text-center text-muted">Semua stok 7L di atas minimum.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <p class="border-t border-line px-4 py-2 text-xs text-muted">Cek fisik di rak dulu (stok sistem vs aktual), lalu packing part di atas sampai stok kembali ke maksimum. Daftar diperbarui saat halaman dibuka ulang.</p>
            </div>
        </div>
    @endif

    <iframe id="print-frame" class="hidden" title="print"></iframe>
</x-layouts.app>
