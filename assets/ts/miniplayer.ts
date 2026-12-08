// Mini-lecteur et lecteur plein écran : un seul extrait à la fois (durée : listen.js), file d'attente, aléatoire. Bouton « Liker ».
(() => {
    const root = document.querySelector<HTMLElement>('[data-music]');
    if (!root || window.MusicSwipeFramed) {
        return; // page ouverte sous le lecteur d'une autre : c'est lui qui joue (shell.js)
    }
    const listen = window.MusicSwipeListen;
    const $ = <T extends HTMLElement = HTMLElement>(selector: string) => root.querySelector<T>(selector);
    const $$ = <T extends HTMLElement = HTMLElement>(selector: string) => [...root.querySelectorAll<T>(selector)];
    const csrfToken = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
    const players = $$<HTMLAudioElement>('[data-mini-audio]'); // deux éléments, pour le fondu enchaîné
    let audio = players[0];
    let outgoing = null;  // extrait qui se termine pendant que le suivant démarre
    let incoming = null;
    let fading = null;
    let page = root;      // contenu affiché : celui-ci, ou celui du cadre (shell.js)
    const mini = $('[data-mini]');
    const full = $<HTMLDialogElement>('[data-full]');
    const toast = $('[data-music-toast]');
    let current = null;   // bouton du titre en cours
    let list = null;      // liste affichée d'où vient la lecture
    let queue = [];       // boutons, dans l'ordre d'écoute
    let shuffled = false;
    let repeat = 'off';   // off | all | one
    const removed = new Set();
    let sleepAt = 0;      // heure d'arrêt (ms), ou -1 : fin du titre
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

    const icons = { up: '↑', down: '↓', remove: '×' };
    // Position affichée sur l'écran verrouillé
    const showPosition = () => {
        if (!('mediaSession' in navigator)) {
            return;
        }
        navigator.mediaSession.playbackState = audio.paused ? 'paused' : 'playing';
        const duration = Math.min(listen.total(), audio.duration || listen.total());
        navigator.mediaSession.setPositionState?.({ duration, playbackRate: 1, position: Math.min(audio.currentTime, duration) });
    };
    const queueButton = (kind, label, action) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'full__move';
        button.textContent = icons[kind];
        button.setAttribute('aria-label', label);
        button.addEventListener('click', action);
        return button;
    };
    const shift = (item, step) => {
        const from = queue.indexOf(item);
        const to = from + step;
        if (to > queue.indexOf(current) && to < queue.length) {
            [queue[from], queue[to]] = [queue[to], queue[from]];
            renderQueue();
        }
    };
    const enqueue = (item, next) => {
        if (!current || item === current) {
            start(item);
            return;
        }
        removed.delete(item);
        queue = queue.filter((other) => other !== item);
        queue.splice(next ? queue.indexOf(current) + 1 : queue.length, 0, item);
        renderQueue();
        showToast(next ? 'À écouter ensuite' : 'Ajouté à la file');
    };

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
            button.addEventListener('click', () => start(item, true));
            const label = item.dataset.title;
            row.className = 'full__row';
            row.append(button,
                queueButton('up', 'Monter ' + label, () => shift(item, -1)),
                queueButton('down', 'Descendre ' + label, () => shift(item, 1)),
                queueButton('remove', 'Retirer ' + label, () => {
                    removed.add(item);
                    queue = queue.filter((other) => other !== item);
                    renderQueue();
                }));
            return row;
        }));
    };

    const sameTrack = (button) => button === current
        || (button.ownerDocument !== current?.ownerDocument && button.dataset.src === current?.dataset.src);
    const render = () => {
        const playing = current !== null && !audio.paused;
        [...new Set([...$$('[data-play]'), ...page.querySelectorAll<HTMLElement>('[data-play]')])].forEach((button) => {
            const active = playing && sameTrack(button);
            button.classList.toggle('is-playing', active);
            button.setAttribute('aria-label', (active ? 'Mettre en pause ' : 'Écouter ') + button.dataset.title);
        });
        [mini, full].forEach((element) => element.classList.toggle('is-playing', playing));
        $$('[data-mini-toggle]').forEach((button) => button.setAttribute('aria-label', playing ? 'Pause' : 'Écouter'));
        const heart = likeOf(current);
        $('[data-full-like]').hidden = !heart;
        $<HTMLButtonElement>('[data-full-like]').disabled =Boolean(heart?.disabled);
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
        removed.clear();
        queue = shuffled ? [current, ...shuffle(all.filter((item) => item !== current))] : all;
    };

    // Le grand titre remplit sa ligne : il n'est mis en forme que lecteur ouvert (il lui faut une largeur)
    const fullTitle = () => {
        const element = $('[data-full-title]');
        if (full.open && window.MusicSwipeFx) {
            window.MusicSwipeFx.title(element, current?.dataset.title ?? '');
        } else if (!window.MusicSwipeFx) {
            element.textContent = current?.dataset.title ?? '';
        }
    };

    const start = (button, fromQueue = false, crossing = false) => {
        current = button;
        const source = button.closest('[data-tracklist]');
        if (!fromQueue && (source !== list || !queue.includes(button))) {
            list = source;
            buildQueue();
        }
        mini.hidden = false;
        [document, page.ownerDocument].forEach((shown) => shown.body.classList.add('has-mini'));
        $('[data-mini-title]').textContent = button.dataset.title;
        fullTitle();
        window.MusicSwipeLight?.cover(button.dataset.cover); // la pochette éclaire la page
        $$('[data-mini-artist], [data-full-artist]').forEach((element) => { element.textContent = button.dataset.artist; });
        $<HTMLImageElement>('[data-mini-cover]').src = button.dataset.cover;
        $$<HTMLImageElement>('[data-full-cover]').forEach((image) => { image.src = button.dataset.cover; });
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
        if (crossing) {
            outgoing = audio;
            audio = players.find((other) => other !== outgoing);
            incoming = audio;
            clearInterval(fading);
            fading = setInterval(listen.refresh, 50); // volume sans à-coups
        } else {
            stopFade();
        }
        if (audio.getAttribute('src') !== button.dataset.src || audio.error) {
            audio.src = button.dataset.src; // sinon déjà préchargé
        } else {
            audio.currentTime = 0;
        }
        const from = Number(button.dataset.start) || 0;
        if (from > 0) {
            delete button.dataset.start; // « Reprendre » : une seule fois
            audio.addEventListener('loadedmetadata', () => { audio.currentTime = Math.min(from, 27); }, { once: true });
        }
        if ('mediaSession' in navigator) {
            navigator.mediaSession.metadata = new MediaMetadata({
                title: button.dataset.title, artist: button.dataset.artist, album: 'MusicSwipe',
                artwork: button.dataset.cover ? [{ src: button.dataset.cover }] : [],
            });
        }
        if (!crossing) {
            preload();
        }
        const player = audio;
        player.play().then(() => { failures = 0; }).catch((error) => {
            if (error.name === 'AbortError' || current !== button || player !== audio) {
                return;
            }
            if (crossing && error.name === 'NotAllowedError') { // second lecteur refusé : enchaînement simple
                canCross = false;
                audio = outgoing;
                start(button, true);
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
        if (!current || !sameTrack(button) || audio.error) {
            start(button);
        } else if (audio.paused) {
            audio.play().catch(() => showToast('Extrait indisponible'));
        } else {
            pause();
        }
    };

    const move = (step) => {
        if (!current) {
            return false;
        }
        const target = queue[queue.indexOf(current) + step] ?? (repeat === 'all' && step > 0 ? queue[0] : undefined);
        if (target) {
            start(target, true);
            return true;
        }
        const home = list?.ownerDocument; // la radio continue tant que sa page existe
        const more = home?.defaultView ? home.querySelector('[data-radio] [data-more]') : null;
        if (step > 0 && more) {
            home.addEventListener('music:more', () => { syncQueue(); move(1); }, { once: true });
            more.click(); // radio : la suite se charge toute seule
        }
        return false;
    };

    const syncQueue = () => {
        if (list) {
            const extra = [...list.querySelectorAll('[data-play]')].filter((item) => !queue.includes(item) && !removed.has(item));
            queue.push(...(shuffled ? shuffle(extra) : extra));
            renderQueue();
        }
    };

    // Fondu enchaîné : les deux extraits se superposent quelques secondes, jamais plus (30 s chacun, listen.js)
    const following = () => queue[queue.indexOf(current) + 1] ?? (repeat === 'all' ? queue[0] : undefined);
    let cross = Math.min(5, Math.max(0, Number(listen.read('ms-cross', '3')) || 0));
    players[0].volume = 0.5;
    const canFade = players[0].volume === 0.5;
    players[0].volume = listen.volume();
    let canCross = canFade; // iPhone : volume réservé aux boutons, donc pas de superposition
    const preload = () => { // le titre suivant est prêt dans l'autre lecteur
        const idle = players.find((other) => other !== audio);
        const next = following();
        if (next && next !== current && idle.getAttribute('src') !== next.dataset.src) {
            idle.preload = 'auto';
            idle.src = next.dataset.src;
        }
    };
    const stopFade = () => {
        clearInterval(fading);
        if (outgoing && outgoing !== audio) {
            outgoing.pause();
        }
        outgoing = null;
        incoming = null;
    };
    const pause = () => {
        stopFade();
        audio.pause();
    };
    // Arrêter d'écouter : le mini-lecteur disparaît, la lumière de la page revient
    const stop = () => {
        const home = page.ownerDocument;
        const cover = current?.dataset.cover;
        pause();
        audio.currentTime = 0;
        current = null;
        list = null;
        queue = [];
        sleepAt = 0;
        $<HTMLSelectElement>('[data-full-sleep]').value = '0';
        if (full.open) {
            full.close();
        }
        mini.hidden = true;
        [document, home].forEach((shown) => shown.body.classList.remove('has-mini'));
        if ('mediaSession' in navigator) {
            navigator.mediaSession.metadata = null;
            navigator.mediaSession.playbackState = 'none';
        }
        render();
        renderQueue();
        window.MusicSwipeLight?.rest(home, cover);
    };
    const sleepReached = () => sleepAt !== 0 && (sleepAt === -1 || Date.now() >= sleepAt);
    const sleepNow = () => {
        sleepAt = 0;
        $<HTMLSelectElement>('[data-full-sleep]').value = '0';
        pause();
        render();
        showToast('Minuterie terminée. Bonne nuit !');
    };

    players.forEach((player) => {
        const clip = listen.attach(player, {
            fades: () => [player === incoming ? cross : 0.6, player === outgoing ? cross : 1.2],
            tick: (position, total) => {
                if (player !== audio) {
                    return;
                }
                tick(position, total);
                if (sleepAt > 0 && sleepReached()) {
                    sleepNow();
                } else if (cross > 0 && canCross && !outgoing && !player.paused && clip.left() <= cross && sleepAt !== -1 && repeat !== 'one') {
                    const next = following();
                    if (next && next !== current) {
                        start(next, true, true);
                    }
                }
            },
            end: () => {
                if (player !== audio) { // fin du fondu
                    stopFade();
                    preload();
                    showPosition(); // Safari : la fin de l'ancien extrait ne veut pas dire « pause »
                    return;
                }
                if (sleepReached()) {
                    sleepNow();
                    return;
                }
                if (repeat === 'one') {
                    audio.play().catch(() => showToast('Extrait indisponible'));
                    return;
                }
                if (!move(1)) {
                    render();
                }
            },
        });
        ['play', 'playing', 'pause'].forEach((name) => player.addEventListener(name, () => {
            if (player === audio) {
                render();
                showPosition();
            }
        }));
    });
    $$('[data-mini-toggle]').forEach((button) => button.addEventListener('click', () => current && toggle(current)));
    $$('[data-mini-next]').forEach((button) => button.addEventListener('click', () => move(1)));
    $$('[data-mini-prev]').forEach((button) => button.addEventListener('click', () => move(-1)));
    $('[data-mini-stop]').addEventListener('click', stop);
    const crossSelect = $<HTMLSelectElement>('[data-full-cross]');
    crossSelect.value = String(cross);
    crossSelect.closest('label').hidden = !canCross;
    crossSelect.addEventListener('change', () => {
        cross = Number(crossSelect.value);
        listen.write('ms-cross', String(cross));
        showToast(cross > 0 ? 'Fondu enchaîné réglé' : 'Fondu enchaîné désactivé');
    });

    // --- Lecteur plein écran ---------------------------------------------------
    $('[data-full-open]').addEventListener('click', () => {
        full.showModal();
        fullTitle();
        window.MusicSwipeLight?.mood('vivid');
    });
    full.addEventListener('close', () => window.MusicSwipeLight?.mood((page.ownerDocument ?? document).documentElement.dataset.light));
    $('[data-full-close]').addEventListener('click', () => full.close());
    $('[data-full-shuffle]').addEventListener('click', (event) => {
        shuffled = !shuffled;
        (event.currentTarget as HTMLElement).setAttribute('aria-pressed', String(shuffled));
        if (list) {
            buildQueue();
            renderQueue();
        }
        showToast(shuffled ? 'Lecture aléatoire' : "Lecture dans l'ordre");
    });
    const repeatModes = { off: 'Répétition désactivée', all: 'Répéter toute la liste', one: 'Répéter ce titre' };
    $('[data-full-repeat]').addEventListener('click', (event) => {
        const modes = Object.keys(repeatModes);
        repeat = modes[(modes.indexOf(repeat) + 1) % modes.length];
        (event.currentTarget as HTMLElement).dataset.mode = repeat;
        (event.currentTarget as HTMLElement).setAttribute('aria-label', repeatModes[repeat]);
        showToast(repeatModes[repeat]);
    });
    $('[data-full-sleep]').addEventListener('change', (event) => {
        const value = (event.target as HTMLSelectElement).value;
        sleepAt = value === 'end' ? -1 : (Number(value) > 0 ? Date.now() + Number(value) * 60000 : 0);
        showToast(sleepAt === 0 ? 'Minuterie désactivée' : 'Minuterie réglée');
    });
    // Écran verrouillé, casque, clavier multimédia
    if ('mediaSession' in navigator) {
        const actions = {
            play: () => audio.play().catch(() => {}),
            pause,
            previoustrack: () => move(-1),
            nexttrack: () => move(1),
            seekto: (details) => { audio.currentTime = Math.min(details.seekTime, listen.total() - 1); showPosition(); },
        };
        Object.entries(actions).forEach(([name, action]) => {
            try {
                navigator.mediaSession.setActionHandler(name as MediaSessionAction, action);
            } catch { /* commande inconnue de ce navigateur */ }
        });
    }
    $('[data-full-like]').addEventListener('click', () => {
        const heart = likeOf(current);
        if (heart && !heart.disabled) {
            like(heart);
        }
    });
    const volume = $<HTMLInputElement>('[data-full-volume]');
    volume.closest('label').hidden = !canFade; // iPhone : boutons de l'appareil
    volume.value = String(Math.round(listen.volume() * 100));
    volume.addEventListener('input', () => listen.setVolume(Number(volume.value) / 100));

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
            showToast(error instanceof TypeError || error instanceof SyntaxError ? 'Ajout impossible. Vérifie ta connexion.' : (error as Error).message);
        }
    };

    // Une page de musique : celle-ci, puis celles ouvertes dans le cadre
    const bind = (content) => {
        const home = content.ownerDocument;
        content.addEventListener('click', (event) => {
            const play = (event.target as HTMLElement).closest('[data-play]');
            const heart = (event.target as HTMLElement).closest('[data-like]');
            const first = (event.target as HTMLElement).closest<HTMLElement>('[data-play-first]');
            if (play) {
                toggle(play);
            } else if (heart) {
                like(heart);
            } else if (first) {
                const name = first.dataset.playFirst; // liste précise, sinon la première de la page
                const track = content.querySelector(`[data-tracklist]${name ? `[aria-label="${name}"]` : ''} [data-play]`);
                if (track) {
                    toggle(track);
                }
            }
        });
        home.addEventListener('music:more', () => { syncQueue(); render(); });
        home.addEventListener('music:removed', (event) => {
            queue = queue.filter((item) => item !== event.detail);
            if (current && sameTrack(event.detail)) {
                stop();
            } else {
                renderQueue();
            }
        });
        let chosen = null; // titre visé par « Lire ensuite »
        home.addEventListener('music:choose', (event) => {
            chosen = event.detail;
            content.querySelector('[data-queue-actions]').hidden = !chosen;
        });
        [['[data-queue-next]', true], ['[data-queue-last]', false]].forEach(([selector, next]) => content.querySelector(selector).addEventListener('click', () => {
            content.querySelector('[data-add-dialog]').close();
            enqueue(chosen, next);
        }));
        content.querySelectorAll('.cover img').forEach((img) => {
            const hide = () => { img.hidden = true; };
            if (img.complete && img.naturalWidth === 0 && img.loading !== 'lazy') {
                hide();
            }
            img.addEventListener('error', hide);
        });
    };
    bind(root);

    window.MusicSwipeHost = {
        active: () => current !== null,
        pause,
        players,
        keep: [mini, full, $('[data-add-dialog]'), toast, ...players],
        show: (content) => { // content : racine [data-music] du cadre, ou rien pour revenir à cette page
            page = content ?? root;
            if (content) {
                bind(content);
            }
            if (current) {
                render();
            }
        },
    };
})();
