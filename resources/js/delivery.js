import { play } from './chime';

/**
 * Halaman Pengiriman Export 7L.
 * Alur: scan kanban header → (scan kanban child → scan label stok 7L) berulang → selesai header.
 * Part kanban child = part label stok → label konfirmasi OK tercetak & stok 7L berkurang 1 label.
 */
const app = document.getElementById('delivery-app');

if (app) {
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const $ = (selector) => document.querySelector(selector);
    const field = (name) => document.querySelector(`[data-field="${name}"]`);

    const inputs = { header: $('#header'), kanban: $('#kanban'), label: $('#label') };
    const banner = $('#status-banner');
    const lockOverlay = $('#lock-overlay');
    const unlockForm = $('#unlock-form');
    const printFrame = $('#print-frame');
    const autoPrint = $('#auto-print');
    const reprintButton = $('#reprint-button');
    const completeButton = $('#complete-button');

    const BANNER_STYLES = {
        idle: 'border-line bg-panel-2',
        busy: 'border-scan/50 bg-panel-2',
        ok: 'border-ok bg-ok/20',
        mismatch: 'border-ng bg-ng/25',
        unregistered: 'border-amber-500 bg-amber-500/15',
        unknown_label: 'border-amber-500 bg-amber-500/15',
        shipped: 'border-violet-500 bg-violet-500/15',
        not_in_header: 'border-ng bg-ng/25',
        header_part_done: 'border-violet-500 bg-violet-500/15',
    };
    const TITLES = {
        ok: 'OK · KONFIRMASI',
        mismatch: 'NG · BERBEDA',
        unregistered: 'BUKAN PART 7L',
        unknown_label: 'LABEL TIDAK DIKENAL',
        shipped: 'SUDAH DIKIRIM',
        not_in_header: 'NG · BUKAN ISI HEADER',
        header_part_done: 'PART SUDAH READY',
    };
    const BADGES = {
        ok: 'status-ok',
        mismatch: 'status-mismatch',
        unregistered: 'status-unregistered',
        unknown_label: 'status-unregistered',
        shipped: 'status-duplicate',
        not_in_header: 'status-mismatch',
        header_part_done: 'status-duplicate',
    };
    const LOCK_TITLES = {
        not_in_header: 'PART KANBAN CHILD BUKAN ISI HEADER INI',
    };

    let delivery = null;
    let lastItem = null;
    let locked = false;
    let busy = false;
    let printQueue = Promise.resolve();

    try {
        autoPrint.checked = localStorage.getItem('delivery.autoPrint') !== '0';
    } catch {
        // localStorage tidak tersedia: pakai default
    }

    const escapeHtml = (text) =>
        String(text ?? '').replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[char]);

    const setText = (name, value) => {
        const element = field(name);
        if (element) element.textContent = value === null || value === undefined || value === '' ? '—' : value;
    };

    const setBanner = (variant, status, message) => {
        banner.className = `flex items-center justify-between rounded-lg border px-5 py-2 transition-colors ${BANNER_STYLES[variant] ?? BANNER_STYLES.idle}`;
        field('status').textContent = status;
        field('message').textContent = message;
    };

    const postJson = (url, body) =>
        fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify(body),
        });

    const errorMessage = (data, fallback) => data.message ?? Object.values(data.errors ?? {})[0]?.[0] ?? fallback;

    const printUrl = (url) => {
        printQueue = printQueue.then(
            () =>
                new Promise((resolve) => {
                    printFrame.onload = () => setTimeout(resolve, 1500);
                    printFrame.src = `${url}${url.includes('?') ? '&' : '?'}t=${Date.now()}`;
                }),
        );
    };

    const formatSeconds = (seconds) =>
        `${String(Math.floor(seconds / 60)).padStart(2, '0')}:${String(seconds % 60).padStart(2, '0')}`;

    let counting = false;

    /**
     * Sama seperti CT di packing: label konfirmasi 7L baru tercetak setelah cycle time part (Master Part) habis.
     * Selama hitung mundur semua kolom scan & tombol dikunci supaya CT tidak bisa dilewati.
     */
    const countdown = (seconds, caption) =>
        new Promise((resolve) => {
            if (seconds <= 0) {
                resolve();
                return;
            }

            const panel = $('#countdown');
            const progress = $('#countdown-progress');
            let remaining = seconds;
            const tick = () => {
                field('countdown').textContent = formatSeconds(remaining);
                progress.style.width = `${((seconds - remaining) / seconds) * 100}%`;
            };

            field('countdown_part').textContent = caption;
            panel.classList.remove('hidden');
            tick();
            const timer = setInterval(() => {
                remaining -= 1;
                tick();
                if (remaining <= 0) {
                    clearInterval(timer);
                    panel.classList.add('hidden');
                    resolve();
                }
            }, 1000);
        });

    const setCycleLock = (lock) => {
        counting = lock;
        Object.values(inputs).forEach((input) => (input.disabled = lock || (input !== inputs.header && !delivery)));
        $('#reset-button').disabled = lock;
        reprintButton.disabled = lock || !lastItem?.label_url;
        completeButton.disabled = lock;
    };

    /**
     * Header lengkap: 1 label konfirmasi gabungan (semua kanban child) untuk ditempel di kanban header,
     * dicetak setelah CT terbesar dari part di header itu.
     */
    const printConfirmation = async (finished) => {
        setCycleLock(true);
        try {
            await countdown(finished.cycle_time ?? 0, `${finished.header_code} · ${finished.ok_count} kanban child`);
            printUrl(finished.label_url);
        } finally {
            setCycleLock(false);
            focusPrimary();
        }
    };

    /* ---------- Ilustrasi part & jeda cek ---------- */

    let kanbanScannedAt = 0;
    let minCheckSeconds = 0;

    const showIllustration = (part) => {
        const hasPart = !!part;
        $('#illustration-panel').classList.toggle('hidden', !hasPart);
        $('#recap-panel').classList.toggle('hidden', hasPart);
        $('#history-panel').classList.toggle('hidden', hasPart);
        if (!hasPart) return;

        setText('illustration_part', part.part_no);
        setText('illustration_name', part.part_name);
        const image = $('#illustration-image');
        image.classList.toggle('hidden', !part.illustration_url);
        $('#illustration-empty').classList.toggle('hidden', !!part.illustration_url);
        if (part.illustration_url) image.src = part.illustration_url;
    };

    const startCheckTimer = (seconds) => {
        kanbanScannedAt = Date.now();
        minCheckSeconds = seconds ?? 0;
    };

    /** Sisa detik sebelum label stok boleh discan (0 = boleh). */
    const remainingCheck = () => Math.max(0, Math.ceil(minCheckSeconds - (Date.now() - kanbanScannedAt) / 1000));

    const focusPrimary = () => {
        if (locked || counting) return;
        (delivery ? (inputs.kanban.value.trim() ? inputs.label : inputs.kanban) : inputs.header).focus();
    };

    /* ---------- Tampilan ---------- */

    const renderItem = (item) => {
        lastItem = item;
        setText('kanban_part_no', item?.kanban_part_no);
        setText('label_part_no', item?.label_part_no);
        setText('part_name', item?.part_name);
        setText('tag', item?.tag);
        setText('qty', item?.qty);
        setText('stock', item?.stock ? `${item.stock.bags} label · ${item.stock.qty} pcs` : null);

        const same = item && item.kanban_part_no && item.kanban_part_no === item.label_part_no;
        ['kanban_part_no', 'label_part_no'].forEach((name) => {
            field(name).classList.toggle('text-green-400', !!item && item.status === 'ok');
            field(name).classList.toggle('text-red-400', !!item && item.status !== 'ok' && !same);
        });
        reprintButton.disabled = !item?.label_url;
    };

    const renderDelivery = (data) => {
        delivery = data;
        $('#header-input-group').classList.toggle('hidden', !!data);
        $('#header-active').classList.toggle('hidden', !data);
        inputs.kanban.disabled = !data;
        inputs.label.disabled = !data;
        // Part special tanpa header: kanban child = QR yang discan di kolom header, operator tinggal scan label stok.
        inputs.kanban.readOnly = !!data?.standalone_kanban;
        inputs.kanban.value = data?.standalone_kanban ?? '';

        setText('header_caption', data?.without_header ? 'Kanban special (tanpa header)' : 'Kanban Header aktif');
        setText('header_code', data?.header_code);
        setText('opened_at', data?.opened_at);
        field('ok_count').textContent = data?.ok_count ?? 0;
        field('ok_qty').textContent = data?.ok_qty ?? 0;
        field('ng_count').textContent = data?.ng_count ?? 0;

        const master = data?.master ?? null;
        setText('master_caption', master?.caption);
        setText('master_rule', master?.rule_label);
        setText('master_progress', master ? `${master.done}/${master.required}` : null);
        const note = field('master_note');
        note.textContent = master?.note ?? '';
        note.classList.toggle('hidden', !master?.note);
        $('#master-parts').innerHTML = master
            ? master.parts
                  .map(
                      (part, index) => `${index && master.rule === 'any' ? '<span class="self-center text-xs font-bold text-amber-300">ATAU</span>' : ''}
                    <div class="min-w-0 rounded-md border px-3 py-1.5 ${part.done ? 'border-ok bg-ok/15' : 'border-line bg-panel-2'}">
                        <p class="font-mono text-base font-black ${part.done ? 'text-green-400' : ''}">${part.done ? '✓' : '○'} ${escapeHtml(part.part_no)}</p>
                        <p class="truncate text-[11px] text-muted">${escapeHtml(part.part_name)}</p>
                    </div>`,
                  )
                  .join('')
            : '<p class="text-sm text-muted">Scan kanban header untuk melihat isinya.</p>';

        const parts = data?.parts ?? [];
        $('#part-rows').innerHTML = parts.length
            ? parts
                  .map(
                      (part) => `<tr>
                        <td class="font-mono font-bold whitespace-nowrap">${escapeHtml(part.part_no)}</td>
                        <td>${escapeHtml(part.part_name)}</td>
                        <td class="text-right font-mono text-lg font-black text-green-400">${part.labels}</td>
                        <td class="text-right font-mono">${part.qty}</td>
                    </tr>`,
                  )
                  .join('')
            : '<tr><td colspan="4" class="py-6 text-center text-muted">Belum ada kanban child.</td></tr>';

        const items = data?.items ?? [];
        $('#item-rows').innerHTML = items.length
            ? items
                  .map(
                      (item) => `<tr>
                        <td class="font-mono text-xs">${escapeHtml(item.scanned_at)}</td>
                        <td><span class="badge ${BADGES[item.status] ?? ''}">${escapeHtml(item.status_label)}</span></td>
                        <td class="font-mono">${escapeHtml(item.kanban_part_no)}</td>
                        <td class="font-mono">${escapeHtml(item.label_part_no)}</td>
                        <td class="text-center font-mono text-xs">${escapeHtml(item.tag ?? '')}</td>
                        <td class="text-right font-mono">${item.qty ?? ''}</td>
                        <td class="text-center">${item.label_url ? `<button type="button" class="text-xs text-scan hover:underline" data-print="${escapeHtml(item.label_url)}">Cetak</button>` : ''}</td>
                    </tr>`,
                  )
                  .join('')
            : '<tr><td colspan="7" class="py-6 text-center text-muted">Belum ada scan.</td></tr>';
    };

    /**
     * Header selesai: isi header terakhir tetap tampil (semua ✓), kolom kembali ke scan kanban header.
     */
    const closeDelivery = () => {
        delivery = null;
        $('#header-input-group').classList.remove('hidden');
        $('#header-active').classList.add('hidden');
        inputs.kanban.readOnly = false;
        inputs.kanban.value = '';
        inputs.kanban.disabled = true;
        inputs.label.disabled = true;
    };

    const reset = () => {
        showIllustration(delivery?.standalone_part ?? null);
        inputs.kanban.value = delivery?.standalone_kanban ?? '';
        inputs.label.value = '';
        renderItem(null);
        setBanner(
            'idle',
            'SIAP SCAN',
            delivery?.without_header
                ? 'Kanban special tanpa header: scan label stok 7L untuk konfirmasi.'
                : delivery
                  ? `Header ${delivery.header_code}: scan kanban child lalu label stok 7L.`
                  : 'Scan QR Kanban Header untuk memulai delivery.',
        );
        focusPrimary();
    };

    /* ---------- Lock ---------- */

    const showLock = (item) => {
        lockOverlay.querySelector('[data-lock="title"]').textContent = LOCK_TITLES[item?.status] ?? 'KANBAN CHILD DAN LABEL STOK 7L BERBEDA';
        lockOverlay.querySelector('[data-lock="part"]').textContent = item?.kanban_part_no ?? '—';
        lockOverlay.querySelector('[data-lock="label"]').textContent = item?.label_part_no ?? '—';
        lockOverlay.classList.remove('hidden');
        lockOverlay.classList.add('grid');
        locked = true;
        unlockForm.elements.nik.focus();
    };

    unlockForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const errorElement = lockOverlay.querySelector('[data-lock="error"]');
        const response = await postJson(app.dataset.unlockUrl, Object.fromEntries(new FormData(unlockForm)));
        const data = await response.json().catch(() => ({}));

        if (!response.ok) {
            errorElement.textContent = data.message ?? 'Gagal membuka kunci.';
            errorElement.classList.remove('hidden');
            unlockForm.elements.pin.value = '';
            unlockForm.elements.pin.focus();
            return;
        }

        lockOverlay.classList.add('hidden');
        lockOverlay.classList.remove('grid');
        unlockForm.reset();
        errorElement.classList.add('hidden');
        locked = false;
        reset();
        setBanner('idle', 'SIAP SCAN', data.message);
    });

    /* ---------- Header ---------- */

    inputs.header.addEventListener('keydown', async (event) => {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        const header = inputs.header.value.trim();
        if (!header || busy) return;

        busy = true;
        setBanner('busy', 'MEMPROSES…', 'Membuka kanban header.');
        try {
            const response = await postJson(app.dataset.headerUrl, { header });
            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                play('error');
                setBanner('mismatch', 'HEADER DITOLAK', errorMessage(data, 'Gagal membuka header.'));
                return;
            }

            renderDelivery(data.delivery);
            renderItem(null);
            showIllustration(data.delivery.standalone_part);
            if (data.delivery.standalone_part) startCheckTimer(data.delivery.min_check_seconds);
            setBanner('ok', data.delivery.without_header ? 'KANBAN SPECIAL' : `HEADER ${data.delivery.header_code}`, data.message);
            play('ok');
        } catch {
            play('error');
            setBanner('mismatch', 'KONEKSI GAGAL', 'Tidak dapat terhubung ke server.');
        } finally {
            busy = false;
            inputs.header.value = '';
            focusPrimary();
        }
    });

    completeButton.addEventListener('click', async () => {
        if (!delivery || busy) return;
        if (!window.confirm(`Selesaikan header ${delivery.header_code}? (${delivery.ok_count} kanban child OK)`)) return;

        busy = true;
        try {
            const response = await postJson(delivery.complete_url, {});
            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                play('error');
                setBanner('unregistered', 'BELUM BISA SELESAI', errorMessage(data, 'Gagal menyelesaikan header.'));
                return;
            }

            renderDelivery(null);
            reset();
            setBanner('ok', 'HEADER SELESAI', data.message);
            play('ok');
        } finally {
            busy = false;
            focusPrimary();
        }
    });

    $('#switch-button').addEventListener('click', () => {
        renderDelivery(null);
        reset();
    });

    /* ---------- Scan kanban child + label stok ---------- */

    const submitScan = async () => {
        const kanban = inputs.kanban.value.trim();
        const label = inputs.label.value.trim();
        if (!delivery || busy) return;
        if (!kanban) {
            inputs.kanban.focus();
            return;
        }

        busy = true;
        let keepKanban = '';
        inputs.kanban.disabled = true;
        inputs.label.disabled = true;
        setBanner('busy', 'MEMPROSES…', 'Mencocokkan kanban child & label stok 7L.');

        try {
            const response = await postJson(delivery.scan_url, { kanban, label });
            const data = await response.json().catch(() => ({}));

            if (response.status === 423) {
                showLock(data.item);
                return;
            }

            if (data.too_fast) {
                keepKanban = kanban;
                setBanner('unregistered', 'CEK ILUSTRASI DULU', data.message);
                return;
            }

            if (!response.ok) {
                play('error');
                setBanner('mismatch', 'GAGAL', errorMessage(data, 'Terjadi kesalahan, coba lagi.'));
                return;
            }

            if (!data.delivery?.without_header) showIllustration(null);

            renderItem(data.item);
            renderDelivery(data.delivery);

            if (data.completed) {
                // Semua kanban child di header OK: baru sukses, label konfirmasi dicetak, lalu siap header berikutnya.
                setBanner('ok', 'SUKSES · PACKING SELESAI', data.message);
                play('ok');
                closeDelivery();
                if (autoPrint.checked) {
                    printConfirmation(data.delivery);
                }
            } else if (data.item.status === 'ok') {
                // 1 kanban child + 1 label OK: baru mengisi status item, header lanjut ke kanban child berikutnya.
                play('ok');
                const master = data.delivery.master;
                const remaining = (master?.parts ?? []).filter((part) => !part.done).map((part) => part.part_no);
                setBanner(
                    'busy',
                    master ? `ITEM OK · ${master.done}/${master.required}` : 'ITEM OK',
                    `${data.item.kanban_part_no} OK.${remaining.length ? ` Lanjut kanban child berikutnya: ${remaining.join(', ')}.` : ''}`,
                );
            } else {
                setBanner(data.item.status, TITLES[data.item.status] ?? data.item.status_label, data.message);
                play('error');
            }

            if (data.item.status === 'ok') field('today').textContent = data.today_count;

            if (data.locked) showLock(data.item);
        } catch {
            play('error');
            setBanner('mismatch', 'KONEKSI GAGAL', 'Tidak dapat terhubung ke server.');
        } finally {
            busy = false;
            inputs.kanban.value = keepKanban || (delivery?.standalone_kanban ?? '');
            inputs.label.value = '';
            inputs.kanban.disabled = !delivery || counting;
            inputs.label.disabled = !delivery || counting;
            if (counting) inputs.header.disabled = true;
            focusPrimary();
        }
    };

    inputs.kanban.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        if (inputs.kanban.readOnly) {
            inputs.label.focus();
            return;
        }
        if (!inputs.kanban.value.trim()) return;

        checkKanban(inputs.kanban.value.trim());
    });

    /**
     * Kanban child discan: server mengembalikan gambar part (Master Part) & status terhadap isi header.
     * Part sudah ready → langsung diberi tahu; selain itu gambar tampil dan jeda cek ilustrasi dimulai.
     */
    const checkKanban = async (kanban) => {
        if (!delivery || busy) return;
        busy = true;
        renderItem(null);
        setBanner('busy', 'MEMPROSES…', 'Membaca kanban child.');
        try {
            const response = await postJson(delivery.kanban_url, { kanban });
            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                setBanner('mismatch', 'GAGAL', errorMessage(data, 'Gagal membaca kanban child.'));
                inputs.kanban.value = '';
                return;
            }

            if (data.status === 'header_part_done') {
                showIllustration(null);
                setBanner('header_part_done', 'PART SUDAH READY', data.message);
                inputs.kanban.value = '';
                return;
            }

            showIllustration(data.part);
            startCheckTimer(data.min_check_seconds);
            setBanner(
                data.status === 'ok' ? 'busy' : data.status,
                data.status === 'ok' ? 'CEK PART SESUAI ILUSTRASI' : (TITLES[data.status] ?? 'PERIKSA KANBAN'),
                data.message,
            );
            inputs.label.focus();
        } catch {
            setBanner('mismatch', 'KONEKSI GAGAL', 'Tidak dapat terhubung ke server.');
        } finally {
            busy = false;
            if (!inputs.kanban.value) inputs.kanban.focus();
        }
    };

    inputs.label.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        if (!inputs.label.value.trim()) return;

        const wait = remainingCheck();
        if (wait > 0) {
            setBanner('unregistered', 'CEK ILUSTRASI DULU', `Pastikan cek part sesuai ilustrasi sebelum scan label. Tunggu ${wait} detik lagi.`);
            inputs.label.value = '';
            return;
        }
        submitScan();
    });

    $('#item-rows').addEventListener('click', (event) => {
        const button = event.target.closest('[data-print]');
        if (button) printUrl(button.dataset.print);
    });

    $('#reset-button').addEventListener('click', reset);
    reprintButton.addEventListener('click', () => lastItem?.label_url && printUrl(lastItem.label_url));
    autoPrint.addEventListener('change', () => {
        try {
            localStorage.setItem('delivery.autoPrint', autoPrint.checked ? '1' : '0');
        } catch {
            // abaikan
        }
        focusPrimary();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !locked && !counting) reset();
    });

    // Scanner bekerja seperti keyboard: jaga fokus selalu di kolom scan.
    document.addEventListener('click', (event) => {
        if (locked || event.target.closest('input, button, select, textarea, a, label')) return;
        focusPrimary();
    });

    renderDelivery(JSON.parse(app.dataset.delivery || 'null'));
    reset();
    const initialLock = JSON.parse(app.dataset.locked || 'null');
    if (initialLock) showLock(initialLock);
}
