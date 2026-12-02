// Mini-lecteur : un seul extrait à la fois, 30 s, suivant / précédent dans la liste écoutée. Bouton « Liker ».
(() => {
    const root = document.querySelector('[data-music]');
    if (!root) {
        return;
    }
    const MAX_SECONDS = 30;
    const $ = (selector) => root.querySelector(selector);
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const audio = $('[data-mini-audio]');
    const mini = $('[data-mini]');
    const toast = $('[data-music-toast]');
    let current = null;
    let toastTimer = null;

    const showToast = (message) => {
        toast.textContent = message;
        toast.hidden = false;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => { toast.hidden = true; }, 2500);
    };

    const render = () => {
        const playing = current !== null && !audio.paused;
        root.querySelectorAll('[data-play]').forEach((button) => {
            const active = button === current && playing;
            button.classList.toggle('is-playing', active);
            button.setAttribute('aria-label', (active ? 'Mettre en pause ' : 'Écouter ') + button.dataset.title);
        });
        mini.classList.toggle('is-playing', playing);
        $('[data-mini-toggle]').setAttribute('aria-label', playing ? 'Pause' : 'Écouter');
    };

    const start = (button) => {
        current = button;
        mini.hidden = false;
        document.body.classList.add('has-mini');
        $('[data-mini-title]').textContent = button.dataset.title;
        $('[data-mini-artist]').textContent = button.dataset.artist;
        $('[data-mini-cover]').src = button.dataset.cover;
        $('[data-mini-fill]').style.width = '0';
        audio.src = button.dataset.src;
        audio.play().catch((error) => {
            if (error.name !== 'AbortError' && current === button) {
                showToast('Extrait indisponible');
                render();
            }
        });
    };

    const toggle = (button) => {
        if (button !== current) {
            start(button);
        } else if (audio.paused) {
            if (audio.currentTime >= MAX_SECONDS || audio.ended || audio.error) {
                start(button);
            } else {
                audio.play().catch(() => showToast('Extrait indisponible'));
            }
        } else {
            audio.pause();
        }
    };

    const move = (step) => {
        if (!current) {
            return false;
        }
        const list = [...current.closest('[data-tracklist]').querySelectorAll('[data-play]')];
        const target = list[list.indexOf(current) + step];
        if (target) {
            start(target);
        }
        return Boolean(target);
    };

    const finish = () => {
        audio.pause();
        if (!move(1)) {
            render();
        }
    };

    audio.addEventListener('play', render);
    audio.addEventListener('pause', render);
    audio.addEventListener('ended', finish);
    audio.addEventListener('timeupdate', () => {
        $('[data-mini-fill]').style.width = Math.min(100, (audio.currentTime / MAX_SECONDS) * 100) + '%';
        if (audio.currentTime >= MAX_SECONDS && !audio.paused) {
            finish();
        }
    });
    $('[data-mini-toggle]').addEventListener('click', () => current && toggle(current));
    $('[data-mini-next]').addEventListener('click', () => move(1));
    $('[data-mini-prev]').addEventListener('click', () => move(-1));
    $('[data-play-first]')?.addEventListener('click', () => {
        const first = $('[data-tracklist] [data-play]');
        if (first) {
            toggle(first);
        }
    });

    const like = async (button) => {
        button.disabled = true;
        const body = button.dataset.track ? { track_id: Number(button.dataset.track) } : { deezer_id: Number(button.dataset.deezer) };
        try {
            const response = await fetch('api/like_track.php', {
                method: 'POST',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
                body: JSON.stringify(body),
            });
            if (response.status === 401) {
                window.location.href = 'login.php';
                return;
            }
            const payload = await response.json();
            if (!payload.ok) {
                throw new Error(payload.error);
            }
            showToast('Ajouté à Mes likes');
        } catch (error) {
            button.disabled = false;
            showToast(error instanceof TypeError || error instanceof SyntaxError ? 'Ajout impossible. Vérifie ta connexion.' : error.message);
        }
    };

    root.addEventListener('click', (event) => {
        const play = event.target.closest('[data-play]');
        const heart = event.target.closest('[data-like]');
        if (play) {
            toggle(play);
        } else if (heart) {
            like(heart);
        }
    });

    root.querySelectorAll('.cover img').forEach((img) => {
        const hide = () => { img.hidden = true; };
        if (img.complete && img.naturalWidth === 0 && img.loading !== 'lazy') {
            hide();
        }
        img.addEventListener('error', hide);
    });
})();
