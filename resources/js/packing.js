import { chime, play } from './chime';

/**
 * Halaman packing — pengganti FormPacking (VBA).
 * Alur: scan E-Kanban → scan Label → server validasi → tampil keypoint & gambar → (jeda CT) → print label.
 */
const app = document.getElementById('packing-app');

if (app) {
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const $ = (selector) => document.querySelector(selector);
    const field = (name) => app.querySelector(`[data-field="${name}"]`);

    const inputs = { ekanban: $('#ekanban'), label: $('#label') };
    const banner = $('#status-banner');
    const lockOverlay = $('#lock-overlay');
    const unlockForm = $('#unlock-form');
    const printFrame = $('#print-frame');
    const autoPrint = $('#auto-print');
    const reprintButton = $('#reprint-button');
    const specialButton = $('#special-button');

    const BANNER_STYLES = {
        idle: 'border-line bg-panel-2',
        busy: 'border-scan/50 bg-panel-2',
        ok: 'border-ok bg-ok/20',
        mismatch: 'border-ng bg-ng/25',
        unregistered: 'border-amber-500 bg-amber-500/15',
        duplicate: 'border-violet-500 bg-violet-500/15',
    };

    let state = 'idle';
    let current = null;
    let countdownTimer = null;
    let printQueue = Promise.resolve();

    try {
        autoPrint.checked = localStorage.getItem('packing.autoPrint') !== '0';
    } catch {
        // localStorage tidak tersedia: pakai default
    }

    /* ---------- Parsing preview (sumber kebenaran tetap di server: App\Services\QrParser) ---------- */

    const line = app.dataset.line || 'adm';
    // Export 7L: hanya scan QR label internal, setiap label special = stok 7L, tanpa label box.
    const labelOnly = line === 'export7l';
    const IDLE_MESSAGE = labelOnly ? 'Scan QR Label internal part export 7L.' : 'Scan QR E-Kanban lalu QR Label internal.';
    const focusPrimary = () => (labelOnly ? inputs.label : inputs.ekanban).focus();
    const stockText = (stock) => `STOK 7L ${stock.bags} label · ${stock.qty} pcs`;

    const parseEkanban = (raw) => {
        const value = raw.trim().toUpperCase();
        if (line === 'tmmin') {
            // Kanban TMMIN: kode saja (mis. 896670K1900052), part dicari di server dari master.
            const code = value.replace(/\s+/g, '');
            return code.length >= 10 ? `Kanban ${code.length < 14 ? `${code}SPR` : code.substring(0, 14)}` : '';
        }
        return value.includes('#') ? value.split('#')[1].substring(0, 11) : '';
    };

    const parseLabel = (raw) => {
        const value = raw.trim().toUpperCase();
        const dash = value.indexOf('-');
        return dash >= 5 ? value.substring(dash - 5, dash + 6) : '';
    };

    /* ---------- Tampilan ---------- */

    const setBanner = (variant, status, message) => {
        banner.className = `flex items-center justify-between rounded-lg border px-5 py-2 transition-colors ${BANNER_STYLES[variant]}`;
        field('status').textContent = status;
        field('message').textContent = message;
    };

    const setImage = (key, url) => {
        const image = app.querySelector(`[data-image="${key}"]`);
        const empty = app.querySelector(`[data-empty="${key}"]`);
        image.classList.toggle('hidden', !url);
        empty?.classList.toggle('hidden', !!url);
        if (url) image.src = url;
        else image.removeAttribute('src');
    };

    const renderKeypoints = (keypoints = []) => {
        // Hanya baris yang terisi yang ditampilkan, supaya tabel tetap lega saat panel oli / special muncul.
        const filled = [1, 2, 3].filter((sequence) =>
            keypoints.some((item) => item.sequence === sequence && (item.material || item.packing_type)),
        );
        const rows = (filled.length ? filled : [1, 2, 3]).map((sequence) => {
            const keypoint = keypoints.find((item) => item.sequence === sequence && (item.material || item.packing_type));
            const cell = 'border-2 border-white/80 px-[0.6em] py-[0.2em] break-words';
            if (!keypoint) {
                return `<tr><td class="${cell}"></td><td class="${cell}"></td><td class="${cell}"></td><td class="${cell}"></td></tr>`;
            }
            return `<tr class="font-bold">
                <td class="${cell} text-center font-mono text-scan">${sequence}</td>
                <td class="${cell}">${escapeHtml(keypoint.material ?? '')}</td>
                <td class="${cell}">${escapeHtml(keypoint.packing_type ?? '')}</td>
                <td class="${cell} text-center font-mono whitespace-nowrap">${keypoint.qty ?? ''}</td>
            </tr>`;
        });
        $('#keypoint-rows').innerHTML = rows.join('');

        [1, 2, 3].forEach((sequence) => {
            const keypoint = keypoints.find((item) => item.sequence === sequence);
            setImage(`keypoint-${sequence}`, keypoint?.image_url ?? null);
            app.querySelector(`[data-caption="${sequence}"]`).textContent = keypoint?.material || `Keypoint ${sequence}`;
        });
    };

    const escapeHtml = (text) =>
        String(text).replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[char]);

    const setText = (name, value) => {
        const element = field(name);
        if (element) element.textContent = value === null || value === undefined || value === '' ? '—' : value;
    };

    const clearResult = () => {
        stopCountdown();
        current = null;
        ['part_no', 'module_no', 'part_name', 'adm_code', 'qty', 'box_type', 'unique_step'].forEach((name) => setText(name, null));
        field('customer').textContent = '';
        field('scanned_at').textContent = '';
        renderKeypoints([]);
        setImage('illustration', null);
        $('#oil-alert').classList.add('hidden');
        $('#special-panel').classList.add('hidden');
        reprintButton.disabled = true;
        setBanner('idle', 'SIAP SCAN', IDLE_MESSAGE);
        state = 'idle';
    };

    const reset = () => {
        clearResult();
        inputs.ekanban.value = '';
        inputs.label.value = '';
        app.querySelectorAll('[data-preview]').forEach((element) => (element.textContent = ''));
        setInputsDisabled(false);
        focusPrimary();
    };

    const setInputsDisabled = (disabled) => {
        inputs.ekanban.disabled = disabled;
        inputs.label.disabled = disabled;
    };

    /**
     * Selama cycle time berjalan semua aksi dikunci (seperti Application.Wait di VBA),
     * supaya CT tidak bisa dilewati lewat Reset / Cetak Ulang.
     */
    const setCycleLock = (locked) => {
        setInputsDisabled(locked);
        $('#reset-button').disabled = locked;
        reprintButton.disabled = locked || !current?.label_url;
    };

    const formatSeconds = (seconds) =>
        `${String(Math.floor(seconds / 60)).padStart(2, '0')}:${String(seconds % 60).padStart(2, '0')}`;

    const render = (log, message) => {
        current = log;
        const part = log.part;

        setText('part_no', part?.part_no ?? log.ekanban_part_no);
        setText('module_no', log.module_no);
        setText('part_name', part?.part_name);
        setText('adm_code', part?.adm_code);
        setText('qty', log.qty);
        setText('box_type', part?.box_type);
        setText('unique_step', part?.unique_step);
        field('customer').textContent = part?.stock
            ? stockText(part.stock)
            : part
              ? `${part.customer} · CT ${formatSeconds(part.cycle_time_seconds)}`
              : '';
        field('scanned_at').textContent = log.scanned_at;

        const titles = { ok: 'OK', mismatch: 'NG · BERBEDA', unregistered: 'BELUM TERDAFTAR', duplicate: 'SCAN GANDA' };
        setBanner(log.status, titles[log.status] ?? log.status_label, message);

        if (log.status !== 'ok' || !part) {
            renderKeypoints([]);
            setImage('illustration', null);
            return;
        }

        renderKeypoints(part.keypoints);
        setImage('illustration', part.illustration_url);

        // Oli anti karat: SEBELUM packing (merah, dikerjakan dulu) / SESUDAH packing (kuning) / tidak pakai (disembunyikan).
        $('#oil-alert').classList.toggle('hidden', !part.anti_rust_oil);
        setText('anti_rust_oil', part.anti_rust_oil);
        const oilValue = field('anti_rust_oil');
        oilValue.classList.toggle('text-yellow-300', part.anti_rust_oil === 'SESUDAH PACKING');
        oilValue.classList.toggle('text-red-300', part.anti_rust_oil === 'SEBELUM PACKING');

        const special = part.special_packing;
        $('#special-panel').classList.toggle('hidden', !special);
        if (special) {
            setText('special_qty', special.qty);
            setText('special_type', special.type);
            setText('special_total', special.tag_count);
            updateSpecialCounter(log.special_tags_printed, special.tag_count);

            if (log.status === 'ok' && log.special_tags_printed < special.tag_count) {
                setBanner(
                    'ok',
                    'OK · SPECIAL PACKING',
                    `${log.qty} pcs → ${special.tag_count} ${special.type || 'kantong'} @ ${special.qty} pcs. Tekan LABEL SPECIAL tiap kantong selesai.`,
                );
            }
        }
    };

    /**
     * Warna TAG COUNTER seperti FormPacking: putih = belum, hijau = berjalan, merah = semua label special sudah keluar.
     */
    const updateSpecialCounter = (printed, total) => {
        const counter = $('#special-counter');
        const done = printed >= total;
        counter.classList.toggle('bg-white', printed === 0);
        counter.classList.toggle('text-ink', printed === 0);
        counter.classList.toggle('bg-ok', printed > 0 && !done);
        counter.classList.toggle('bg-ng', done);
        counter.classList.toggle('text-white', printed > 0);
        setText('special_printed', String(printed));
        specialButton.disabled = done;
    };

    /* ---------- Print (iframe tersembunyi, pengganti PrintOut sheet Report) ---------- */

    const printUrl = (url) => {
        printQueue = printQueue.then(
            () =>
                new Promise((resolve) => {
                    printFrame.onload = () => setTimeout(resolve, 1500);
                    printFrame.src = `${url}${url.includes('?') ? '&' : '?'}t=${Date.now()}`;
                }),
        );
        return printQueue;
    };

    const stopCountdown = () => {
        clearInterval(countdownTimer);
        countdownTimer = null;
        $('#countdown').classList.add('hidden');
    };

    /**
     * Pengganti Application.Wait (CT/box): label baru tercetak setelah jeda cycle time.
     */
    const printAfterCycleTime = (seconds, url) => {
        if (seconds <= 0) {
            printUrl(url);
            return;
        }

        let remaining = seconds;
        const display = field('countdown');
        const progress = $('#countdown-progress');
        const tick = () => {
            display.textContent = formatSeconds(remaining);
            progress.style.width = `${((seconds - remaining) / seconds) * 100}%`;
        };

        $('#countdown').classList.remove('hidden');
        setCycleLock(true);
        tick();

        countdownTimer = setInterval(() => {
            remaining -= 1;
            tick();
            if (remaining <= 0) {
                stopCountdown();
                setCycleLock(false);
                focusPrimary();
                printUrl(url);
            }
        }, 1000);
    };

    /* ---------- Lock ---------- */

    const showLock = (data) => {
        lockOverlay.querySelector('[data-lock="part"]').textContent = data?.part ?? '—';
        lockOverlay.querySelector('[data-lock="label"]').textContent = data?.label ?? '—';
        lockOverlay.classList.remove('hidden');
        lockOverlay.classList.add('grid');
        state = 'locked';
        unlockForm.elements.nik.focus();
    };

    const hideLock = () => {
        lockOverlay.classList.add('hidden');
        lockOverlay.classList.remove('grid');
        unlockForm.reset();
        lockOverlay.querySelector('[data-lock="error"]').classList.add('hidden');
        reset();
    };

    unlockForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const errorElement = lockOverlay.querySelector('[data-lock="error"]');
        const response = await postJson(app.dataset.unlockUrl, Object.fromEntries(new FormData(unlockForm)));
        const data = await response.json().catch(() => ({}));

        if (response.ok) {
            hideLock();
            setBanner('idle', 'SIAP SCAN', data.message);
            return;
        }

        errorElement.textContent = data.message ?? 'Gagal membuka kunci.';
        errorElement.classList.remove('hidden');
        unlockForm.elements.pin.value = '';
        unlockForm.elements.pin.focus();
    });

    /* ---------- Scan ---------- */

    const postJson = (url, body) =>
        fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify(body),
        });

    const submitScan = async () => {
        const ekanban = inputs.ekanban.value.trim();
        const label = inputs.label.value.trim();

        if (!ekanban && !labelOnly) {
            inputs.ekanban.focus();
            return;
        }

        state = 'busy';
        setInputsDisabled(true);
        setBanner('busy', 'MEMPROSES…', 'Validasi E-Kanban & Label.');

        try {
            const response = await postJson(app.dataset.scanUrl, { line, ekanban, label });
            const data = await response.json().catch(() => ({}));

            if (response.status === 423) {
                showLock({ part: data.log?.ekanban_part_no, label: data.log?.label_part_no });
                return;
            }

            if (!response.ok) {
                play('error');
                setBanner('mismatch', 'GAGAL', data.message ?? 'Terjadi kesalahan, coba lagi.');
                state = 'result';
                return;
            }

            render(data.log, data.message);
            state = 'result';

            // Label internal yang sama discan ulang karena label special-nya belum lengkap: lanjut cetak sisanya.
            if (data.resumed) {
                setBanner('ok', 'LANJUT LABEL SPECIAL', data.message);
            }

            if (data.log.status === 'ok') {
                play('ok');
                field('today').textContent = data.today_count;
                reprintButton.disabled = !data.log.label_url;

                const hasSpecial = !!data.log.part?.special_packing;
                if (autoPrint.checked && !hasSpecial) {
                    printAfterCycleTime(data.log.part.cycle_time_seconds, data.log.label_url);
                }
            } else {
                play('error');
            }

            if (data.locked) {
                showLock({ part: data.log.ekanban_part_no, label: data.log.label_part_no });
            }
        } catch {
            play('error');
            setBanner('mismatch', 'KONEKSI GAGAL', 'Tidak dapat terhubung ke server.');
            state = 'result';
        } finally {
            inputs.ekanban.value = '';
            inputs.label.value = '';
            if (!countdownTimer) {
                setInputsDisabled(false);
                if (state !== 'locked') focusPrimary();
            }
        }
    };

    inputs.ekanban.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        if (!inputs.ekanban.value.trim()) return;

        if (state === 'result') clearResult();
        app.querySelector('[data-preview="ekanban"]').textContent = parseEkanban(inputs.ekanban.value) || 'Format kanban tidak dikenali';
        app.querySelector('[data-preview="label"]').textContent = '';
        inputs.label.focus();
    });

    inputs.label.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter') return;
        event.preventDefault();

        if (labelOnly) {
            if (!inputs.label.value.trim()) return;
            // Label special belum lengkap: jangan sampai stok part sebelumnya tertinggal.
            if (current?.special_tag_url && current.special_tags_printed < current.part.special_packing.tag_count) {
                play('error');
                setBanner('unregistered', 'BELUM SELESAI', `Cetak dulu label special ${current.part.part_no} (${current.special_tags_printed}/${current.part.special_packing.tag_count}) atau tekan RESET.`);
                inputs.label.value = '';
                return;
            }
            if (state === 'result') clearResult();
        }
        app.querySelector('[data-preview="label"]').textContent = parseLabel(inputs.label.value) || 'Format label tidak dikenali';
        submitScan();
    });

    $('#reset-button').addEventListener('click', reset);
    reprintButton.addEventListener('click', () => current?.label_url && printUrl(current.label_url));
    autoPrint.addEventListener('change', () => {
        try {
            localStorage.setItem('packing.autoPrint', autoPrint.checked ? '1' : '0');
        } catch {
            // abaikan
        }
        focusPrimary();
    });

    specialButton.addEventListener('click', async () => {
        if (!current?.special_tag_url) return;
        specialButton.disabled = true;

        const response = await postJson(current.special_tag_url, {});
        const data = await response.json().catch(() => ({}));

        if (!response.ok) {
            play('error');
            setBanner('unregistered', 'TAG SPECIAL', data.message ?? 'Gagal mencetak tag.');
            return;
        }

        current.special_tags_printed = data.tag_no;
        updateSpecialCounter(data.tag_no, current.part.special_packing.tag_count);
        chime();
        printUrl(data.special_label_url);

        if (data.stock) {
            field('customer').textContent = stockText(data.stock);
            field('today').textContent = data.today_count;
        }

        if (data.main_label_url) {
            printUrl(data.main_label_url);
            setBanner('ok', 'SPECIAL LENGKAP', 'Semua label special tercetak, label box dicetak.');
        } else if (data.stock && data.completed) {
            setBanner('ok', 'STOK 7L LENGKAP', `+${data.stock.added_qty} pcs. ${stockText(data.stock)}. Siap scan label berikutnya…`);
            setTimeout(() => current?.special_tags_printed >= current?.part?.special_packing?.tag_count && reset(), 2500);
        } else if (data.stock) {
            setBanner('ok', `STOK 7L +1 · LABEL ${data.tag_no}/${current.part.special_packing.tag_count}`, `+${data.stock.added_qty} pcs masuk stok. Sisa ${data.remaining} label.`);
        } else {
            setBanner('ok', `LABEL SPECIAL ${data.tag_no}/${current.part.special_packing.tag_count}`, `Sisa ${data.remaining} kantong. Label box keluar setelah kantong terakhir.`);
        }
        focusPrimary();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && state !== 'locked' && !countdownTimer) reset();
    });

    // Scanner bekerja seperti keyboard: jaga fokus selalu di kolom scan.
    document.addEventListener('click', (event) => {
        if (state === 'locked' || event.target.closest('input, button, select, textarea, a, label, #refill-modal')) return;
        (labelOnly || document.activeElement === inputs.label ? inputs.label : inputs.ekanban).focus();
    });

    /* ---------- Perintah isi stok 7L ---------- */

    const refillModal = $('#refill-modal');
    if (refillModal) {
        const toggleRefill = (open) => {
            refillModal.classList.toggle('hidden', !open);
            if (!open) focusPrimary();
        };
        $('#refill-button').addEventListener('click', () => toggleRefill(true));
        refillModal.querySelector('[data-close-refill]').addEventListener('click', () => toggleRefill(false));
        refillModal.addEventListener('click', (event) => event.target === refillModal && toggleRefill(false));
    }

    const initialLock = JSON.parse(app.dataset.locked || 'null');
    if (initialLock) showLock(initialLock);
}
