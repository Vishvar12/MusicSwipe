// Lecteur d'extraits (US-04) : un seul élément <audio> pour toute la page,
// donc un seul extrait à la fois (30 s, voir listen.js).
// Expose window.MusicSwipePlayer = { load(url), stop(), toggle() } pour swipe.js.
(() => {
    const listen = window.MusicSwipeListen;
    const audio = document.querySelector<HTMLAudioElement>('[data-audio]');
    const root = document.querySelector<HTMLElement>('[data-player]');
    if (!audio || !root) {
        return;
    }

    const toggleButton = root.querySelector<HTMLButtonElement>('[data-player-toggle]');
    const fill = root.querySelector<HTMLElement>('[data-player-fill]');
    const bar = root.querySelector('[data-player-bar]');
    const current = root.querySelector('[data-player-current]');
    const errorMessage = root.querySelector<HTMLElement>('[data-player-error]');
    let source = null;

    // États : idle | loading | playing | paused | error
    const setState = (state) => {
        root.dataset.state = state;
        toggleButton.setAttribute('aria-label', state === 'playing' ? "Mettre l'extrait en pause" : "Écouter l'extrait");
        toggleButton.disabled = state === 'error';
        errorMessage.hidden = state !== 'error';
    };

    const render = () => {
        const time = clip.position();
        fill.style.width = (time / listen.total()) * 100 + '%';
        current.textContent = listen.format(time);
        bar.setAttribute('aria-valuemax', String(listen.total()));
        bar.setAttribute('aria-valuenow', String(Math.floor(time)));
    };

    const clip = listen.attach(audio, { tick: () => render(), end: () => setState('paused') });
    audio.addEventListener('waiting', () => setState('loading'));
    audio.addEventListener('playing', () => setState('playing'));
    audio.addEventListener('pause', () => {
        if (root.dataset.state !== 'error' && !audio.ended) { // la fin est gérée par listen.js
            setState('paused');
        }
    });
    audio.addEventListener('error', () => {
        if (audio.getAttribute('src')) {
            setState('error');
        }
    });

    const play = async () => {
        if (!source) {
            setState('error');
            return;
        }
        if (!audio.getAttribute('src')) {
            audio.src = source; // chargement seulement au premier appui (preload="none")
        }
        setState('loading');
        try {
            await audio.play();
        } catch (error) {
            if ((error as Error).name !== 'AbortError') {
                setState('error');
            }
        }
    };

    const stop = () => {
        audio.pause();
        if (audio.getAttribute('src')) {
            audio.currentTime = 0;
        }
        render();
    };

    const load = (url) => {
        stop();
        source = url || null;
        audio.removeAttribute('src');
        audio.load();
        setState('idle');
        render();
    };

    const toggle = () => {
        if (root.dataset.state === 'playing' || root.dataset.state === 'loading') {
            audio.pause();
            setState('paused');
        } else if (root.dataset.state !== 'error') {
            play();
        }
    };

    // Lecture automatique des cartes suivantes : seulement après un premier appui sur « écouter »
    let autoplay = false;
    const userToggle = () => {
        autoplay = root.dataset.state !== 'playing';
        toggle();
    };
    const autoPlay = () => {
        if (autoplay) {
            play();
        }
    };

    toggleButton.addEventListener('click', userToggle);
    window.MusicSwipePlayer = { load, stop, toggle: userToggle, autoPlay };
})();
