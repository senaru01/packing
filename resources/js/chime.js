/**
 * Satu-satunya suara aplikasi: nada "ting-tong" (dua nada lonceng) saat scan berhasil.
 * Dibuat langsung dengan Web Audio, tanpa file suara. Suara lama dari VBA (spr / finish / label .wav) tidak dipakai lagi.
 */
let audioContext = null;

export const chime = () => {
    try {
        audioContext ??= new (window.AudioContext || window.webkitAudioContext)();
        const start = audioContext.currentTime;
        [
            [1318.5, 0],
            [1046.5, 0.28],
        ].forEach(([frequency, delay]) => {
            const oscillator = audioContext.createOscillator();
            const gain = audioContext.createGain();
            oscillator.type = 'sine';
            oscillator.frequency.value = frequency;
            gain.gain.setValueAtTime(0.0001, start + delay);
            gain.gain.exponentialRampToValueAtTime(0.5, start + delay + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.0001, start + delay + 0.9);
            oscillator.connect(gain).connect(audioContext.destination);
            oscillator.start(start + delay);
            oscillator.stop(start + delay + 0.95);
        });
    } catch {
        // Browser tanpa Web Audio: tanpa suara.
    }
};

/**
 * Pengganti pemutar suara lama: hanya 'ok' (scan berhasil) yang berbunyi, suara error / label dimatikan.
 */
export const play = (name) => {
    if (name === 'ok') chime();
};
