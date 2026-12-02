// Règles d'écoute communes : extrait de 30 s, ou 1 minute (l'extrait joué deux fois, en fondu). Volume et durée mémorisés.
(() => {
    const CLIP = 30;
    const FADE_IN = 0.6;
    const FADE_OUT = 1.2;
    const read = (key, fallback) => {
        try {
            return localStorage.getItem(key) ?? fallback;
        } catch {
            return fallback; // stockage bloqué : réglages par défaut
        }
    };
    const write = (key, value) => {
        try {
            localStorage.setItem(key, value);
        } catch { /* réglage gardé pour cette page seulement */ }
    };
    let total = read('ms-length', '60') === '30' ? 30 : 60;
    let volume = Math.min(1, Math.max(0, Number(read('ms-volume', '1')) || 0));
    const listeners = [];

    const attach = (audio, { tick = () => {}, end = () => {} }) => {
        let round = 0;
        let finishing = false;
        const clip = () => Math.min(CLIP, Number.isFinite(audio.duration) && audio.duration > 0 ? audio.duration : CLIP);
        const setVolume = () => {
            const left = clip() - audio.currentTime;
            const fade = audio.paused ? 1 : Math.min(1, Math.max(0.05, left / FADE_OUT), Math.max(0.05, audio.currentTime / FADE_IN));
            audio.volume = volume * fade;
        };
        const position = () => Math.min(total, round * clip() + Math.min(audio.currentTime || 0, clip()));
        const finish = () => {
            if (finishing) {
                return;
            }
            finishing = true;
            if (total === 60 && round === 0) {
                round = 1;
                audio.currentTime = 0;
                audio.play().catch(() => {}).finally(() => { finishing = false; });
                return;
            }
            round = 0;
            audio.pause();
            finishing = false;
            end();
        };
        audio.addEventListener('loadstart', () => { round = 0; finishing = false; });
        audio.addEventListener('ended', finish);
        audio.addEventListener('timeupdate', () => {
            setVolume();
            if (!audio.paused && audio.currentTime >= clip() - 0.05) {
                finish();
            }
            tick(position(), total);
        });
        listeners.push(() => {
            if (total === 30) {
                round = 0;
            }
            setVolume();
            tick(position(), total);
        });
        return { position, restart: () => { round = 0; }, looping: () => finishing };
    };
    const notify = () => listeners.forEach((listener) => listener());

    window.MusicSwipeListen = {
        attach,
        total: () => total,
        setTotal: (value) => {
            total = value === 30 ? 30 : 60;
            write('ms-length', String(total));
            notify();
        },
        volume: () => volume,
        setVolume: (value) => {
            volume = Math.min(1, Math.max(0, value));
            write('ms-volume', String(volume));
            notify();
        },
        format: (seconds) => Math.floor(seconds / 60) + ':' + String(Math.floor(seconds % 60)).padStart(2, '0'),
    };
})();
