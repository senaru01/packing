<x-layouts.app title="Timbang TMMIN" main-class="h-[calc(100vh-3.5rem)] overflow-hidden p-3">
    @push('head')
        @vite('resources/js/weighing.js')
    @endpush

    <div id="weighing-app" class="grid h-full grid-cols-12 gap-3" data-scan-url="{{ route('weighing.scan') }}"
         data-unlock-url="{{ route('weighing.unlock') }}"
         data-locked='@json($lock)'>

        {{-- KOLOM KIRI: scan, standar & input timbangan --}}
        <section class="col-span-5 flex min-h-0 flex-col gap-3">
            <div class="panel px-4 pt-3 pb-2 short:pt-2 short:pb-1">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="kanban" class="field-label truncate"><span class="text-scan">1</span> · Kode Kanban TMMIN (QR Customer)</label>
                        <input id="kanban" class="input font-mono text-lg short:py-1 short:text-base" autocomplete="off" autofocus placeholder="Scan QR Kanban TMMIN…">
                    </div>
                    <div>
                        <label for="label" class="field-label truncate"><span class="text-scan">2</span> · Part No Label (QR Internal)</label>
                        <input id="label" class="input font-mono text-lg short:py-1 short:text-base" autocomplete="off" placeholder="Scan QR Label…">
                    </div>
                </div>
            </div>

            <div id="status-banner" class="flex items-center justify-between rounded-lg border border-line bg-panel-2 px-5 py-2 short:py-1">
                <div class="min-w-0 flex-1">
                    <p class="text-[11px] font-semibold tracking-[0.2em] text-muted uppercase short:hidden">Status</p>
                    <p data-field="status" class="text-2xl font-black tracking-tight short:text-xl">SIAP SCAN</p>
                    <p data-field="message" class="text-sm text-slate-300 short:text-xs">Scan QR Kanban lalu QR Label internal.</p>
                </div>
                <div class="shrink-0 pl-4 text-right">
                    <p class="text-[11px] font-semibold tracking-[0.2em] text-muted uppercase">Box OK hari ini</p>
                    <p data-field="today" class="font-mono text-4xl font-black text-scan short:text-3xl">{{ $todayCount }}</p>
                </div>
            </div>

            <div class="panel grid grid-cols-4 divide-x divide-y divide-line overflow-hidden text-sm">
                @foreach ([['part_no', 'Part No', 'col-span-2'], ['kanban_code', 'Kode Kanban', 'col-span-2'], ['part_name', 'Part Name', 'col-span-3'], ['qty', 'Qty / Box', '']] as [$field, $caption, $span])
                    <div class="{{ $span }} min-w-0 px-3 py-2 short:py-1">
                        <p class="truncate text-[10px] font-semibold tracking-widest text-muted uppercase">{{ $caption }}</p>
                        <p data-field="{{ $field }}" class="truncate font-mono text-lg font-bold short:text-base">—</p>
                    </div>
                @endforeach
            </div>

            {{-- Standar timbangan (Berat Perbox / Min / Max / Berat PCs di sheet Database) --}}
            <div id="weigh-panel" class="panel flex min-h-0 flex-1 flex-col gap-3 p-4 short:gap-2 short:p-2">
                <div class="grid grid-cols-4 gap-2 text-center">
                    @foreach ([['standard', 'Standar / Box', 'text-white'], ['min', 'Berat Min', 'text-sky-300'], ['max', 'Berat Max', 'text-sky-300'], ['per_pcs', 'Berat / Pcs', 'text-slate-300']] as [$field, $caption, $color])
                        <div class="rounded-md bg-panel-2 px-2 py-2 short:py-1">
                            <p class="text-[10px] font-semibold tracking-widest text-muted uppercase">{{ $caption }}</p>
                            <p class="font-mono text-2xl font-black {{ $color }} short:text-lg"><span data-field="{{ $field }}">—</span><span class="text-sm font-semibold text-muted"> g</span></p>
                        </div>
                    @endforeach
                </div>

                <form id="weigh-form" class="flex items-center gap-3" autocomplete="off">
                    <label for="weigh-input" class="w-44 shrink-0 text-base leading-tight font-bold text-sky-200 short:text-sm">3 · Hasil timbangan (gram)</label>
                    <input id="weigh-input" inputmode="decimal" disabled class="input flex-1 py-3 font-mono text-4xl font-black disabled:opacity-40 short:py-1 short:text-2xl" placeholder="0">
                    <button id="weigh-button" disabled class="btn bg-sky-400 px-6 py-4 text-base font-black text-ink hover:bg-sky-300 disabled:opacity-40 short:py-2">CEK</button>
                </form>

                <form id="manual-form" class="hidden items-center gap-3 rounded-md border-2 border-red-500 bg-red-950/60 p-2 [&:not(.hidden)]:flex" autocomplete="off">
                    <label for="manual-input" class="w-44 shrink-0 text-sm leading-tight font-black text-red-300">
                        <span class="animate-blink">HITUNG MANUAL</span> satu per satu (pcs)
                        <span data-field="estimate" class="mt-0.5 block text-[11px] font-semibold text-red-200"></span>
                    </label>
                    <input id="manual-input" type="number" min="0" inputmode="numeric" class="input flex-1 py-3 font-mono text-4xl font-black short:py-1 short:text-2xl" placeholder="0">
                    <button class="btn bg-white px-6 py-4 text-base font-black text-red-700 hover:bg-red-100 short:py-2">SIMPAN</button>
                </form>

                <div id="result-box" class="grid min-h-0 flex-1 place-items-center rounded-md border-2 border-line bg-black px-4 text-center">
                    <p data-field="result" class="text-3xl leading-tight font-black text-muted short:text-xl">MENUNGGU SCAN</p>
                </div>
            </div>

            <x-pic-check :user="$user" />

            <div class="flex items-center gap-3">
                <button id="reset-button" class="btn-danger px-8 py-3 text-base short:py-2">RESET <kbd class="text-xs opacity-70">Esc</kbd></button>
                <p class="text-xs text-muted">Box yang sudah OK tersimpan otomatis. Scan box berikutnya setelah hasil OK.</p>
            </div>
        </section>

        {{-- KOLOM KANAN: gambar part --}}
        <section class="col-span-7 flex min-h-0 flex-col">
            <div class="panel relative flex min-h-0 flex-1 flex-col overflow-hidden">
                <div class="panel-title">
                    <span>Gambar Part</span>
                    <span data-field="scanned_at" class="font-mono normal-case tracking-normal text-slate-400"></span>
                </div>
                <div class="relative min-h-0 flex-1 bg-black">
                    <img data-image alt="" class="absolute inset-0 hidden size-full object-contain">
                    <div data-empty class="absolute inset-0 grid place-items-center text-center text-muted">
                        <div>
                            <svg class="mx-auto mb-2 size-14 opacity-40" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path d="M3.75 4.5h16.5v15H3.75zM3.75 15l4.5-4.5 4.5 4.5 3-3 4.5 4.5"/></svg>
                            <p class="text-sm tracking-widest uppercase">Menunggu scan</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
    {{-- Kanban & label berbeda: stasiun terkunci sampai Admin membuka (sama seperti packing) --}}
    <div id="lock-overlay" class="fixed inset-0 z-50 hidden place-items-center bg-red-950/95 p-6">
        <div class="w-full max-w-xl text-center">
            <p class="animate-blink text-5xl font-black tracking-tight text-white">⚠ ABNORMAL</p>
            <p class="mt-3 text-xl font-bold text-red-200">KANBAN DAN LABEL BERBEDA</p>
            <div class="mx-auto mt-5 grid max-w-md grid-cols-2 gap-3 font-mono">
                <div class="rounded-md bg-black/40 p-3"><p class="text-[10px] tracking-widest text-red-300 uppercase">Kanban</p><p data-lock="kanban" class="text-xl font-bold">—</p></div>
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
</x-layouts.app>
