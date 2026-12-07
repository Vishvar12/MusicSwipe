// Règles d'écoute communes : extrait de 30 s avec fondu. Volume mémorisé. Note les écoutes dans l'historique privé.
(() => {
    const CLIP = 30;
    try { // page ouverte dans le cadre d'une page qui joue déjà (shell.js)
        window.MusicSwipeFramed = window.parent !== window && Boolean(window.parent.MusicSwipeHost);
    } catch {
        window.MusicSwipeFramed = false;
    }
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

    // Historique : une écoute par morceau, secondes réellement entendues
    const csrfToken = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
    const watch = (audio) => {
        let key = null;
        let heard = 0;
        let last = null;
        const flush = () => {
            const seconds = Math.min(CLIP, Math.round(heard));
            if (key && seconds >= 3) {
                fetch('api/listen.php', {
                    method: 'POST',
                    keepalive: true, // envoyé même si on quitte la page
                    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
                    body: JSON.stringify({ ...key, seconds }),
                }).catch(() => {}); // l'écoute continue même si la note échoue
            }
            heard = 0;
            last = null;
        };
        audio.addEventListener('emptied', flush);
        audio.addEventListener('loadstart', () => {
            const match = /[?&](track|deezer)=(\d+)/.exec(audio.getAttribute('src') ?? '');
            key = match ? { [match[1] + '_id']: Number(match[2]) } : null;
        });
        audio.addEventListener('timeupdate', () => {
            const step = last === null ? 0 : audio.currentTime - last;
            if (!audio.paused && step > 0 && step < 1.5) {
                heard += step;
            }
            last = audio.currentTime;
        });
        window.addEventListener('pagehide', flush);
        return flush;
    };

    const attach = (audio: HTMLAudioElement, { tick = () => {}, end = () => {}, fades = () => [FADE_IN, FADE_OUT] }: Parameters<MusicSwipeListenApi['attach']>[1]) => {
        let finishing = false;
        const flush = watch(audio);
        const clip = () => Math.min(CLIP, Number.isFinite(audio.duration) && audio.duration > 0 ? audio.duration : CLIP);
        const setVolume = () => {
            const left = clip() - audio.currentTime;
            const [fadeIn, fadeOut] = fades();
            const fade = audio.paused ? 1 : Math.min(1, Math.max(0.05, left / fadeOut), Math.max(0.05, audio.currentTime / fadeIn));
            audio.volume = volume * Math.sin(fade * Math.PI / 2); // volume perçu constant
        };
        const position = () => Math.min(audio.currentTime || 0, clip());
        const finish = () => {
            if (finishing) {
                return;
            }
            finishing = true;
            flush();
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
        return { position, left: () => clip() - audio.currentTime };
    };
    const notify = () => listeners.forEach((listener) => listener());

    window.MusicSwipeListen = {
        attach,
        total: () => CLIP,
        volume: () => volume,
        refresh: notify,
        read,
        write,
        setVolume: (value) => {
            volume = Math.min(1, Math.max(0, value));
            write('ms-volume', String(volume));
            notify();
        },
        format: (seconds) => Math.floor(seconds / 60) + ':' + String(Math.floor(seconds % 60)).padStart(2, '0'),
    };
})();
