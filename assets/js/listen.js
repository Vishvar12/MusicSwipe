// Règles d'écoute communes : extrait de 30 s avec fondu. Volume mémorisé.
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
    let volume = Math.min(1, Math.max(0, Number(read('ms-volume', '1')) || 0));
    const listeners = [];

    const attach = (audio, { tick = () => {}, end = () => {} }) => {
        let finishing = false;
        const clip = () => Math.min(CLIP, Number.isFinite(audio.duration) && audio.duration > 0 ? audio.duration : CLIP);
        const setVolume = () => {
            const left = clip() - audio.currentTime;
            const fade = audio.paused ? 1 : Math.min(1, Math.max(0.05, left / FADE_OUT), Math.max(0.05, audio.currentTime / FADE_IN));
            audio.volume = volume * fade;
        };
        const position = () => Math.min(audio.currentTime || 0, clip());
        const finish = () => {
            if (finishing) {
                return;
            }
            finishing = true;
            audio.pause();
            audio.currentTime = 0; // prêt à être réécouté depuis le début
            finishing = false;
            end();
        };
        audio.addEventListener('loadstart', () => { finishing = false; });
        audio.addEventListener('ended', finish);
        audio.addEventListener('timeupdate', () => {
            setVolume();
            if (!audio.paused && audio.currentTime >= clip() - 0.05) {
                finish();
            }
            tick(position(), CLIP);
        });
        listeners.push(setVolume);
        return { position };
    };
    const notify = () => listeners.forEach((listener) => listener());

    window.MusicSwipeListen = {
        attach,
        total: () => CLIP,
        volume: () => volume,
        setVolume: (value) => {
            volume = Math.min(1, Math.max(0, value));
            write('ms-volume', String(volume));
            notify();
        },
        format: (seconds) => Math.floor(seconds / 60) + ':' + String(Math.floor(seconds % 60)).padStart(2, '0'),
    };
})();
