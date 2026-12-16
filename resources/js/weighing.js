import { play } from './chime';

/**
 * Menu Timbang TMMIN — pengganti FrmTimbangan (Form Timbangan Ekport.xlsb).
 * Alur: scan kanban → scan label internal → server cek part → tampil gambar & standar → input berat →
 * OK (masuk range) / NG (hitung manual satu per satu, harus sama dengan qty kanban).
 */
const app = document.getElementById('weighing-app');

if (app) {
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const $ = (selector) => document.querySelector(selector);
    const field = (name) => app.querySelector(`[data-field="${name}"]`);

    const inputs = { kanban: $('#kanban'), label: $('#label') };
    const banner = $('#status-banner');
    const weighForm = $('#weigh-form');
    const weighInput = $('#weigh-input');
    const weighButton = $('#weigh-button');
    const manualForm = $('#manual-form');
    const manualInput = $('#manual-input');
    const resultBox = $('#result-box');
    const lockOverlay = $('#lock-overlay');
    const unlockForm = $('#unlock-form');

    const BANNER_STYLES = {
        idle: 'border-line bg-panel-2',
        busy: 'border-scan/50 bg-panel-2',
        ok: 'border-ok bg-ok/20',
        weigh: 'border-sky-400 bg-sky-500/15',
        mismatch: 'border-ng bg-ng/25',
        unregistered: 'border-amber-500 bg-amber-500/15',
    };
    const RESULT_STYLES = {
        idle: 'border-line bg-black text-muted',
        weigh: 'border-sky-400 bg-sky-950/40 text-sky-200',
        ok: 'border-green-400 bg-green-500 text-ink',
        ng: 'border-red-400 bg-red-600 text-white',
    };


    let current = null;
    let busy = false;
    let locked = false;

    const postJson = (url, body) =>
        fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify(body),
        });

    const formatWeight = (value) =>
        value === null || value === undefined ? '—' : Number(value).toLocaleString('id-ID', { maximumFractionDigits: 3 });

    const setText = (name, value) => {
        const element = field(name);
        if (element) element.textContent = value === null || value === undefined || value === '' ? '—' : value;
    };

    const setBanner = (variant, status, message) => {
        banner.className = `flex items-center justify-between rounded-lg border px-5 py-2 transition-colors ${BANNER_STYLES[variant]}`;
        field('status').textContent = status;
        field('message').textContent = message;
    };

    const setResult = (variant, text) => {
        resultBox.className = `grid min-h-0 flex-1 place-items-center rounded-md border-2 px-4 text-center transition-colors ${RESULT_STYLES[variant]}`;
        const element = field('result');
        element.className = 'text-3xl leading-tight font-black short:text-xl';
        element.textContent = text;
    };

    const setImage = (url) => {
        const image = app.querySelector('[data-image]');
        image.classList.toggle('hidden', !url);
        app.querySelector('[data-empty]').classList.toggle('hidden', !!url);
        if (url) image.src = url;
        else image.removeAttribute('src');
    };

    const awaitingWeight = () => !!current?.weigh_url;
    const focusCurrent = () => {
        if (!awaitingWeight()) return inputs.kanban.focus();
        (manualForm.classList.contains('hidden') ? weighInput : manualInput).focus();
    };

    const setWeighEnabled = (enabled) => {
        weighInput.disabled = !enabled;
        weighButton.disabled = !enabled;
    };

    const reset = () => {
        current = null;
        inputs.kanban.value = '';
        inputs.label.value = '';
        ['part_no', 'kanban_code', 'part_name', 'qty', 'standard', 'min', 'max', 'per_pcs'].forEach((name) => setText(name, null));
        field('scanned_at').textContent = '';
        setImage(null);
        weighInput.value = '';
        manualInput.value = '';
        manualForm.classList.add('hidden');
        setWeighEnabled(false);
        setResult('idle', 'MENUNGGU SCAN');
        setBanner('idle', 'SIAP SCAN', 'Scan QR Kanban lalu QR Label internal.');
        inputs.kanban.focus();
    };

    /* ---------- Kunci: kanban & label berbeda ---------- */

    const showLock = (lock) => {
        locked = true;
        lockOverlay.querySelector('[data-lock="kanban"]').textContent = lock?.kanban ?? '—';
        lockOverlay.querySelector('[data-lock="label"]').textContent = lock?.label ?? '—';
        lockOverlay.classList.remove('hidden');
        lockOverlay.classList.add('grid');
        unlockForm.elements.nik.focus();
    };

    const hideLock = () => {
        locked = false;
        lockOverlay.classList.add('hidden');
        lockOverlay.classList.remove('grid');
        unlockForm.reset();
        lockOverlay.querySelector('[data-lock="error"]').classList.add('hidden');
    };

    unlockForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const errorElement = lockOverlay.querySelector('[data-lock="error"]');

        try {
            const response = await postJson(app.dataset.unlockUrl, Object.fromEntries(new FormData(unlockForm)));
            const data = await response.json().catch(() => ({}));

            if (response.ok) {
                hideLock();
                reset();
                setBanner('ok', 'KUNCI DIBUKA', data.message);
                return;
            }
            errorElement.textContent = data.message ?? 'Gagal membuka kunci.';
        } catch {
            errorElement.textContent = 'Tidak dapat terhubung ke server.';
        }
        errorElement.classList.remove('hidden');
        unlockForm.elements.pin.value = '';
        unlockForm.elements.pin.focus();
    });

    /* ---------- Scan kanban + label ---------- */

    const submitScan = async () => {
        const kanban = inputs.kanban.value.trim();
        const label = inputs.label.value.trim();
        if (!kanban) return inputs.kanban.focus();

        busy = true;
        setBanner('busy', 'MEMPROSES…', 'Cek kanban & label.');

        try {
            const response = await postJson(app.dataset.scanUrl, { kanban, label });
            const data = await response.json().catch(() => ({}));

            if (response.status === 423) {
                play('error');
                setBanner('mismatch', 'TERKUNCI', data.message);
                showLock(data.lock);
                return;
            }

            if (!response.ok) {
                play('error');
                setBanner('mismatch', 'GAGAL', data.message ?? 'Terjadi kesalahan, coba lagi.');
                return;
            }

            const log = data.log;
            current = log;
            const part = log.part;
            setText('part_no', part?.part_no ?? log.label_part_no);
            setText('kanban_code', log.kanban_code);
            setText('part_name', part?.part_name);
            setText('qty', log.qty);
            setText('standard', formatWeight(part?.standard));
            setText('min', formatWeight(part?.min));
            setText('max', formatWeight(part?.max));
            setText('per_pcs', formatWeight(part?.per_pcs));
            field('scanned_at').textContent = log.scanned_at;

            if (log.status !== 'ok') {
                play('error');
                setImage(null);
                setBanner(log.status === 'mismatch' ? 'mismatch' : 'unregistered', log.status === 'mismatch' ? 'NG · BERBEDA' : 'BELUM TERDAFTAR', data.message);
                setResult('ng', log.status === 'mismatch' ? 'KANBAN & LABEL BERBEDA' : 'KANBAN BELUM TERDAFTAR — SCAN ULANG');
                current = null;
                if (data.locked) showLock(data.lock);
                return;
            }

            play('ok');
            setImage(part.image_url);
            setBanner('weigh', 'OK · TIMBANG BOX', data.message);
            setResult('weigh', `TIMBANG BOX · ${formatWeight(part.min)} – ${formatWeight(part.max)} g`);
            setWeighEnabled(true);
        } catch {
            play('error');
            setBanner('mismatch', 'KONEKSI GAGAL', 'Tidak dapat terhubung ke server.');
        } finally {
            busy = false;
            inputs.kanban.value = '';
            inputs.label.value = '';
            if (!locked) focusCurrent();
        }
    };

    inputs.kanban.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        if (!inputs.kanban.value.trim()) return;

        if (awaitingWeight()) {
            play('error');
            setBanner('unregistered', 'BELUM DITIMBANG', `Timbang dulu box ${current.part.part_no} atau tekan RESET.`);
            inputs.kanban.value = '';
            focusCurrent();
            return;
        }
        inputs.label.focus();
    });

    inputs.label.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        if (!busy && inputs.label.value.trim()) submitScan();
    });

    /* ---------- Timbang & hitung manual ---------- */

    const submitAttempt = async (url, body) => {
        busy = true;
        try {
            const response = await postJson(url, body);
            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                play('error');
                setBanner('mismatch', 'GAGAL', data.message ?? 'Gagal menyimpan hasil timbang.');
                return;
            }

            field('today').textContent = data.today_count;

            if (data.passed) {
                play('ok');
                current.weigh_url = null;
                weighInput.value = '';
                setWeighEnabled(false);
                manualForm.classList.add('hidden');
                setBanner('ok', data.result === 'ok' ? 'TIMBANG OK' : 'OK · HITUNG MANUAL', 'Tersimpan. Scan kanban box berikutnya.');
                setResult('ok', data.message);
                return;
            }

            play('error');
            if (data.result === 'ng') {
                setBanner('mismatch', 'TIDAK STANDAR', 'Hitung isi box satu per satu, lalu masukkan jumlahnya.');
                setResult('ng', data.message);
                field('estimate').textContent =
                    data.estimate_qty === null ? '' : `estimasi timbangan ±${data.estimate_qty} pcs (standar ${current.qty} pcs)`;
                manualForm.classList.remove('hidden');
                manualInput.value = '';
                return;
            }

            // Hitung manual tidak sama dengan qty kanban: perbaiki isi box lalu timbang ulang.
            setBanner('mismatch', 'QTY TIDAK SESUAI', data.message);
            setResult('ng', data.message);
            manualForm.classList.add('hidden');
            weighInput.value = '';
        } catch {
            play('error');
            setBanner('mismatch', 'KONEKSI GAGAL', 'Tidak dapat terhubung ke server.');
        } finally {
            busy = false;
            focusCurrent();
        }
    };

    weighForm.addEventListener('submit', (event) => {
        event.preventDefault();
        // Koma = desimal (format Indonesia, titik = ribuan); tanpa koma, titik dianggap desimal.
        const typed = weighInput.value.trim().replace(/\s/g, '');
        const weight = typed.includes(',') ? typed.replace(/\./g, '').replace(',', '.') : typed;
        if (busy || !awaitingWeight() || weight === '' || Number.isNaN(Number(weight))) {
            weighInput.select();
            return;
        }
        submitAttempt(current.weigh_url, { weight: Number(weight) });
    });

    manualForm.addEventListener('submit', (event) => {
        event.preventDefault();
        if (busy || !awaitingWeight() || manualInput.value.trim() === '') {
            manualInput.focus();
            return;
        }
        submitAttempt(current.manual_url, { qty: Number(manualInput.value) });
    });

    $('#reset-button').addEventListener('click', reset);
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !locked) reset();
    });

    // Scanner bekerja seperti keyboard: jaga fokus selalu di kolom yang sedang aktif.
    document.addEventListener('click', (event) => {
        if (locked || event.target.closest('input, button, select, textarea, a, label')) return;
        if (!awaitingWeight() && document.activeElement === inputs.label) return inputs.label.focus();
        focusCurrent();
    });

    const initialLock = JSON.parse(app.dataset.locked || 'null');
    if (initialLock) showLock(initialLock);
}
