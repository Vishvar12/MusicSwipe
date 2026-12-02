// Mini-lecteur et lecteur plein écran : un seul extrait à la fois (durée : listen.js), file d'attente, aléatoire. Bouton « Liker ».
(() => {
    const root = document.querySelector('[data-music]');
    if (!root) {
        return;
    }
    const listen = window.MusicSwipeListen;
    const $ = (selector) => root.querySelector(selector);
    const $$ = (selector) => [...root.querySelectorAll(selector)];
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const audio = $('[data-mini-audio]');
    const mini = $('[data-mini]');
    const full = $('[data-full]');
    const toast = $('[data-music-toast]');
    let current = null;   // bouton du titre en cours
    let list = null;      // liste affichée d'où vient la lecture
    let queue = [];       // boutons, dans l'ordre d'écoute
    let shuffled = false;
    let toastTimer = null;
    let failures = 0;

    const showToast = (message) => {
        toast.textContent = message;
        toast.hidden = false;
        (full.open ? full : root).append(toast); // visible aussi par-dessus le lecteur plein écran
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => { toast.hidden = true; }, 2500);
    };

    const likeOf = (button) => button?.closest('li')?.querySelector('[data-like]');

    const renderQueue = () => {
        const upcoming = queue.slice(queue.indexOf(current) + 1, queue.indexOf(current) + 16);
        $('[data-full-queue]').replaceChildren(...upcoming.map((item) => {
            const row = document.createElement('li');
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'full__item';
            const title = document.createElement('strong');
            title.className = 'tile__title';
            title.textContent = item.dataset.title;
            const artist = document.createElement('span');
            artist.className = 'text-small text-secondary tile__title';
            artist.textContent = item.dataset.artist;
            button.append(title, artist);
            button.addEventListener('click', () => start(item));
            row.append(button);
            return row;
        }));
    };

    const render = () => {
        const playing = current !== null && (!audio.paused || clip.looping());
        $$('[data-play]').forEach((button) => {
            const active = button === current && playing;
            button.classList.toggle('is-playing', active);
            button.setAttribute('aria-label', (active ? 'Mettre en pause ' : 'Écouter ') + button.dataset.title);
        });
        [mini, full].forEach((element) => element.classList.toggle('is-playing', playing));
        $$('[data-mini-toggle]').forEach((button) => button.setAttribute('aria-label', playing ? 'Pause' : 'Écouter'));
        const heart = likeOf(current);
        $('[data-full-like]').hidden = !heart;
        $('[data-full-like]').disabled = Boolean(heart?.disabled);
    };

    const tick = (position, total) => {
        const percent = Math.min(100, (position / total) * 100) + '%';
        $('[data-mini-fill]').style.width = percent;
        $('[data-full-fill]').style.width = percent;
        $('[data-full-current]').textContent = listen.format(position);
        $('[data-full-total]').textContent = listen.format(total);
        $('[data-full-bar]').setAttribute('aria-valuemax', String(total));
        $('[data-full-bar]').setAttribute('aria-valuenow', String(Math.floor(position)));
    };

    const shuffle = (items) => {
        for (let i = items.length - 1; i > 0; i -= 1) {
            const j = Math.floor(Math.random() * (i + 1));
            [items[i], items[j]] = [items[j], items[i]];
        }
        return items;
    };

    const buildQueue = () => {
        const all = [...list.querySelectorAll('[data-play]')];
        queue = shuffled ? [current, ...shuffle(all.filter((item) => item !== current))] : all;
    };

    const start = (button) => {
        current = button;
        const source = button.closest('[data-tracklist]');
        if (source !== list || !queue.includes(button)) {
            list = source;
            buildQueue();
        }
        mini.hidden = false;
        document.body.classList.add('has-mini');
        $$('[data-mini-title], [data-full-title]').forEach((element) => { element.textContent = button.dataset.title; });
        $$('[data-mini-artist], [data-full-artist]').forEach((element) => { element.textContent = button.dataset.artist; });
        $('[data-mini-cover]').src = button.dataset.cover;
        $('[data-full-cover]').src = button.dataset.cover;
        $('[data-full-ambient]').src = button.dataset.cover;
        const key = likeOf(button)?.dataset ?? {};
        const add = $('[data-full-add]').dataset;
        delete add.track;
        delete add.deezer;
        if (key.track) {
            add.track = key.track;
        } else if (key.deezer) {
            add.deezer = key.deezer;
        }
        tick(0, listen.total());
        renderQueue();
        audio.src = button.dataset.src;
        audio.play().then(() => { failures = 0; }).catch((error) => {
            if (error.name === 'AbortError' || current !== button) {
                return;
            }
            showToast('Extrait indisponible');
            render();
            failures += 1;
            if (error.name === 'NotSupportedError' && failures < 3) {
                move(1); // extrait cassé : on passe au suivant
            }
        });
    };

    const toggle = (button) => {
        if (button !== current || audio.error) {
            start(button);
        } else if (audio.paused) {
            audio.play().catch(() => showToast('Extrait indisponible'));
        } else {
            audio.pause();
        }
    };

    const move = (step) => {
        if (!current) {
            return false;
        }
        const target = queue[queue.indexOf(current) + step];
        if (target) {
            start(target);
            return true;
        }
        const more = document.querySelector('[data-more]');
        if (step > 0 && root.hasAttribute('data-radio') && more) {
            document.addEventListener('music:more', () => { syncQueue(); move(1); }, { once: true });
            more.click(); // radio : la suite se charge toute seule
        }
        return false;
    };

    const syncQueue = () => {
        if (list) {
            const extra = [...list.querySelectorAll('[data-play]')].filter((item) => !queue.includes(item));
            queue.push(...(shuffled ? shuffle(extra) : extra));
            renderQueue();
        }
    };

    const clip = listen.attach(audio, {
        tick,
        end: () => {
            if (!move(1)) {
                render();
            }
        },
    });
    audio.addEventListener('play', render);
    audio.addEventListener('pause', render);
    document.addEventListener('music:more', syncQueue);
    $$('[data-mini-toggle]').forEach((button) => button.addEventListener('click', () => current && toggle(current)));
    $$('[data-mini-next]').forEach((button) => button.addEventListener('click', () => move(1)));
    $$('[data-mini-prev]').forEach((button) => button.addEventListener('click', () => move(-1)));
    $('[data-play-first]')?.addEventListener('click', () => {
        const first = $('[data-tracklist] [data-play]');
        if (first) {
            toggle(first);
        }
    });

    // --- Lecteur plein écran ---------------------------------------------------
    $('[data-full-open]').addEventListener('click', () => full.showModal());
    $('[data-full-close]').addEventListener('click', () => full.close());
    $('[data-full-shuffle]').addEventListener('click', (event) => {
        shuffled = !shuffled;
        event.currentTarget.setAttribute('aria-pressed', String(shuffled));
        if (list) {
            buildQueue();
            renderQueue();
        }
        showToast(shuffled ? 'Lecture aléatoire' : "Lecture dans l'ordre");
    });
    $('[data-full-like]').addEventListener('click', () => {
        const heart = likeOf(current);
        if (heart && !heart.disabled) {
            like(heart);
        }
    });
    const volume = $('[data-full-volume]');
    volume.value = String(Math.round(listen.volume() * 100));
    volume.addEventListener('input', () => listen.setVolume(Number(volume.value) / 100));
    const length = $('[data-full-length]');
    const renderLength = () => {
        length.textContent = listen.total() === 60 ? 'Durée : 1 min' : 'Durée : 30 s';
        length.setAttribute('aria-label', length.textContent + ' — changer');
    };
    length.addEventListener('click', () => {
        listen.setTotal(listen.total() === 60 ? 30 : 60);
        renderLength();
    });
    renderLength();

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
            showToast(payload.data.challenge ? 'Défi du jour réussi : +30 XP !' : 'Ajouté à Mes likes');
            render();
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
