<x-layouts.app title="Delivery 7L" main-class="h-[calc(100vh-3.5rem)] overflow-hidden p-3">
    @push('head')
        @vite('resources/js/delivery.js')
    @endpush

    <div id="delivery-app" class="grid h-full grid-cols-12 gap-3"
         data-header-url="{{ route('delivery.header') }}"
         data-unlock-url="{{ route('delivery.unlock') }}"
         data-delivery='@json($delivery)'
         data-locked='@json($lock)'>

        {{-- KOLOM KIRI: header + scan kanban child vs label stok 7L --}}
        <section class="col-span-5 flex min-h-0 flex-col gap-3">
            <div class="panel px-4 pt-3 pb-3 short:pt-2 short:pb-2">
                <div id="header-input-group">
                    <label for="header" class="field-label"><span class="text-scan">1</span> · Scan QR Kanban Header (Customer) / Kanban Special</label>
                    <input id="header" class="input font-mono text-lg short:py-1 short:text-base" autocomplete="off" placeholder="Scan QR Kanban Header…" autofocus>
                </div>

                <div id="header-active" class="hidden items-center gap-3 [&:not(.hidden)]:flex">
                    <div class="min-w-0 flex-1">
                        <p data-field="header_caption" class="field-label">Kanban Header aktif</p>
                        <p data-field="header_code" class="truncate font-mono text-2xl font-black text-scan short:text-xl">—</p>
                        <p class="text-xs text-muted">Dibuka <span data-field="opened_at"></span></p>
                    </div>
                    <button id="complete-button" class="btn-primary py-3">SELESAI HEADER</button>
                    <button id="switch-button" class="btn-ghost py-3" title="Tutup tampilan header ini tanpa menyelesaikan (bisa dilanjutkan dengan scan ulang)">Ganti</button>
                </div>

                <div class="mt-3 grid grid-cols-2 gap-3">
                    <div>
                        <label for="kanban" class="field-label truncate"><span class="text-scan">2</span> · QR Kanban Child</label>
                        <input id="kanban" class="input font-mono text-lg short:py-1 short:text-base" autocomplete="off" placeholder="Scan kanban child…" disabled>
                    </div>
                    <div>
                        <label for="label" class="field-label truncate"><span class="text-scan">3</span> · QR Label Stok 7L</label>
                        <input id="label" class="input font-mono text-lg short:py-1 short:text-base" autocomplete="off" placeholder="Scan label stok 7L…" disabled>
                    </div>
                </div>
            </div>

            <div id="countdown" class="hidden overflow-hidden rounded-lg border border-scan/50 bg-ink/90">
                <div class="flex items-center justify-between px-5 py-2 short:py-1">
                    <div>
                        <p class="text-[10px] font-semibold tracking-widest text-muted uppercase">Cycle time cek · label konfirmasi tercetak dalam</p>
                        <p data-field="countdown_part" class="font-mono text-sm text-slate-300">—</p>
                    </div>
                    <p data-field="countdown" class="font-mono text-4xl font-black text-scan short:text-3xl">00:00</p>
                </div>
                <div class="h-1.5 bg-panel-2"><div id="countdown-progress" class="h-full w-0 bg-scan transition-[width] duration-1000 ease-linear"></div></div>
            </div>

            <div id="status-banner" class="flex items-center justify-between rounded-lg border border-line bg-panel-2 px-5 py-2 short:py-1">
                <div class="min-w-0 flex-1">
                    <p class="text-[11px] font-semibold tracking-[0.2em] text-muted uppercase short:hidden">Status</p>
                    <p data-field="status" class="text-2xl font-black tracking-tight short:text-xl">SIAP SCAN</p>
                    <p data-field="message" class="line-clamp-2 text-sm text-slate-300 short:text-xs">Scan QR Kanban Header untuk memulai delivery.</p>
                </div>
                <div class="shrink-0 pl-4 text-right">
                    <p class="text-[11px] font-semibold tracking-[0.2em] text-muted uppercase">Delivery hari ini</p>
                    <p data-field="today" class="font-mono text-4xl font-black text-scan short:text-3xl">{{ $todayCount }}</p>
                </div>
            </div>

            {{-- Perbandingan kanban child vs label stok --}}
            <div class="panel grid grid-cols-2 divide-x divide-line overflow-hidden">
                <div class="px-4 py-3 short:py-2">
                    <p class="text-[10px] font-semibold tracking-widest text-muted uppercase">Part No Kanban Child</p>
                    <p data-field="kanban_part_no" class="truncate font-mono text-3xl font-black short:text-2xl">—</p>
                </div>
                <div class="px-4 py-3 short:py-2">
                    <p class="text-[10px] font-semibold tracking-widest text-muted uppercase">Part No Label Stok 7L</p>
                    <p data-field="label_part_no" class="truncate font-mono text-3xl font-black short:text-2xl">—</p>
                </div>
                <div class="col-span-2 grid grid-cols-4 divide-x divide-line border-t border-line text-sm">
                    @foreach ([['part_name', 'Part Name', 'col-span-2'], ['tag', 'Label', ''], ['qty', 'Qty (pcs)', '']] as [$field, $caption, $span])
                        <div class="{{ $span }} min-w-0 px-3 py-2 short:py-1">
                            <p class="truncate text-[10px] font-semibold tracking-widest text-muted uppercase">{{ $caption }}</p>
                            <p data-field="{{ $field }}" class="truncate font-mono text-lg font-bold short:text-base">—</p>
                        </div>
                    @endforeach
                </div>
                <div class="col-span-2 border-t border-line px-3 py-1.5 text-xs text-muted">
                    Sisa stok part ini: <span data-field="stock" class="font-mono font-bold text-scan">—</span>
                </div>
            </div>

            <div id="flow-guide" class="panel min-h-0 flex-1 overflow-auto p-4 text-sm text-slate-300 short:p-2 short:text-xs">
                <p class="mb-2 text-[11px] font-semibold tracking-[0.18em] text-muted uppercase">Alur Delivery 7L</p>
                <ol class="list-decimal space-y-1 pl-5">
                    <li>Scan <b>Kanban Header</b> dari customer → isi part diambil dari <b>Master Header 7L</b> (box no di akhir barcode).</li>
                    <li>Part special tanpa header: scan <b>kanban child</b>-nya langsung di kolom 1, lalu cukup scan <b>Label Stok 7L</b>.</li>
                    <li>Scan <b>Kanban Child</b> → gambar part tampil, cocokkan barang, lalu scan <b>Label Stok 7L</b> (minimal {{ \App\Models\Setting::deliveryMinCheckSeconds() }} detik setelah kanban).</li>
                    <li>Part sama → item <span class="font-bold text-green-400">OK ✓</span> &amp; stok 7L berkurang 1 label, lanjut kanban child berikutnya.</li>
                    <li>Part berbeda / bukan isi header → <span class="font-bold text-red-400">ABNORMAL</span>, stasiun terkunci sampai dibuka Admin.</li>
                    <li>Semua part di Master Header OK → <b class="text-green-400">SUKSES · PACKING SELESAI</b>, label konfirmasi tercetak.</li>
                </ol>
            </div>

            <x-pic-check :user="$user" />

            <div class="flex items-center gap-3">
                <button id="reset-button" class="btn-danger px-8 py-3 text-base short:py-2">RESET <kbd class="text-xs opacity-70">Esc</kbd></button>
                <button id="reprint-button" class="btn-ghost py-3 short:py-2" disabled>Cetak Ulang Label</button>
                <label class="ml-auto flex cursor-pointer items-center gap-2 text-sm text-slate-300 select-none">
                    <input id="auto-print" type="checkbox" class="size-4 accent-amber-400" checked>
                    Auto print label
                </label>
            </div>
        </section>

        {{-- KOLOM KANAN: isi header --}}
        <section class="col-span-7 flex min-h-0 flex-col gap-3">
            <div class="grid grid-cols-3 gap-3">
                <div class="panel p-4 short:p-2">
                    <p class="field-label">Kanban child OK</p>
                    <p data-field="ok_count" class="font-mono text-4xl font-black text-green-400 short:text-3xl">0</p>
                </div>
                <div class="panel p-4 short:p-2">
                    <p class="field-label">Qty terkirim</p>
                    <p class="font-mono text-4xl font-black short:text-3xl"><span data-field="ok_qty">0</span> <span class="text-base text-muted">pcs</span></p>
                </div>
                <div class="panel p-4 short:p-2">
                    <p class="field-label">Scan NG</p>
                    <p data-field="ng_count" class="font-mono text-4xl font-black text-red-400 short:text-3xl">0</p>
                </div>
            </div>

            <div id="master-panel" class="panel overflow-hidden">
                <div class="panel-title">
                    <span>Isi Header (Master Header 7L) · <span data-field="master_caption" class="font-mono normal-case">—</span></span>
                    <span class="normal-case tracking-normal"><span data-field="master_rule">—</span> · <b data-field="master_progress" class="font-mono text-scan">0/0</b></span>
                </div>
                <div id="master-parts" class="flex flex-wrap gap-2 p-3 short:p-2">
                    <p class="text-sm text-muted">Scan kanban header untuk melihat isinya.</p>
                </div>
                <p data-field="master_note" class="hidden border-t border-line px-3 py-1.5 text-xs text-amber-300"></p>
            </div>

            {{-- Gambar part dari Master Part setelah kanban child discan: operator cek barang sebelum scan label stok. --}}
            <div id="illustration-panel" class="panel hidden min-h-0 flex-[5] flex-col overflow-hidden [&:not(.hidden)]:flex">
                <div class="panel-title">
                    <span>Cek Part Sesuai Ilustrasi · <span data-field="illustration_part" class="font-mono normal-case">—</span></span>
                    <span data-field="illustration_name" class="truncate normal-case tracking-normal"></span>
                </div>
                <div class="relative min-h-0 flex-1 bg-black">
                    <img id="illustration-image" alt="Ilustrasi part" class="absolute inset-0 size-full object-contain">
                    <p id="illustration-empty" class="absolute inset-0 hidden place-items-center text-sm text-muted [&:not(.hidden)]:grid">Belum ada gambar di Master Part</p>
                </div>
            </div>

            <div id="recap-panel" class="panel flex min-h-0 flex-[2] flex-col overflow-hidden">
                <div class="panel-title"><span>Rekap Part di Header Ini</span></div>
                <div class="min-h-0 flex-1 overflow-auto">
                    <table class="table-grid">
                        <thead><tr><th>Part No</th><th>Part Name</th><th class="text-right">Label</th><th class="text-right">Qty</th></tr></thead>
                        <tbody id="part-rows">
                            <tr><td colspan="4" class="py-6 text-center text-muted">Belum ada kanban child.</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div id="history-panel" class="panel flex min-h-0 flex-[3] flex-col overflow-hidden">
                <div class="panel-title"><span>Riwayat Scan Header Ini</span><span class="normal-case tracking-normal">50 terakhir</span></div>
                <div class="min-h-0 flex-1 overflow-auto">
                    <table class="table-grid">
                        <thead><tr><th>Jam</th><th>Status</th><th>Kanban Child</th><th>Label Stok</th><th class="text-center">Label</th><th class="text-right">Qty</th><th></th></tr></thead>
                        <tbody id="item-rows">
                            <tr><td colspan="7" class="py-6 text-center text-muted">Belum ada scan.</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>

    {{-- Overlay kunci abnormal --}}
    <div id="lock-overlay" class="fixed inset-0 z-50 hidden place-items-center bg-red-950/95 p-6">
        <div class="w-full max-w-xl text-center">
            <p class="animate-blink text-5xl font-black tracking-tight text-white">⚠ ABNORMAL</p>
            <p data-lock="title" class="mt-3 text-xl font-bold text-red-200">KANBAN CHILD DAN LABEL STOK 7L BERBEDA</p>
            <div class="mx-auto mt-5 grid max-w-md grid-cols-2 gap-3 font-mono">
                <div class="rounded-md bg-black/40 p-3"><p class="text-[10px] tracking-widest text-red-300 uppercase">Kanban Child</p><p data-lock="part" class="text-xl font-bold">—</p></div>
                <div class="rounded-md bg-black/40 p-3"><p class="text-[10px] tracking-widest text-red-300 uppercase">Label Stok</p><p data-lock="label" class="text-xl font-bold">—</p></div>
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
                    <input name="note" class="input" placeholder="mis. salah ambil kantong, sudah diganti">
                </div>
                <p data-lock="error" class="hidden text-sm font-semibold text-yellow-300"></p>
                <button class="btn bg-white py-3 text-base text-red-700 hover:bg-red-100">BUKA KUNCI</button>
            </form>
        </div>
    </div>

    <iframe id="print-frame" class="hidden" title="print"></iframe>
</x-layouts.app>
