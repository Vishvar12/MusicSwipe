// Discussion : chargement, actualisation toutes les 3 s, envoi.
// Les textes reçus sont insérés avec textContent (jamais innerHTML).
(() => {
    const root = document.querySelector<HTMLElement>('[data-chat]');
    if (!root) {
        return;
    }
    const POLL_MS = 3000;
    const PAGE_SIZE = 50;
    const $ = <T extends HTMLElement = HTMLElement>(selector: string) => root.querySelector<T>(selector);
    const csrfToken = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
    const friendshipId = Number(root.dataset.friendship);
    const scroller = $('[data-messages]');
    const list = $('[data-list]');
    const older = $<HTMLButtonElement>('[data-older]');
    const form = $<HTMLFormElement>('[data-form]');
    const body = $<HTMLTextAreaElement>('[data-body]');
    const sendError = $('[data-send-error]');
    const ids = new Set();
    let firstId = 0;
    let lastId = 0;
    let loaded = false;
    let refreshing = null;

    // --- Écoute : un seul extrait à la fois, 30 s maximum ---------------------
    const MAX_SECONDS = 30;
    const audio = $<HTMLAudioElement>('[data-audio]');
    const cloneIcon = (name) => $<HTMLTemplateElement>(`[data-icon-${name}]`).content.cloneNode(true);
    let playing = null;

    const setPlayIcon = (button, isPlaying) => {
        button.replaceChildren(cloneIcon(isPlaying ? 'pause' : 'play'));
        button.classList.toggle('is-playing', isPlaying);
        button.setAttribute('aria-label', (isPlaying ? 'Mettre en pause ' : 'Écouter ') + button.dataset.title);
    };
    const stopAudio = () => {
        audio.pause();
        if (playing) {
            setPlayIcon(playing, false);
            playing.closest('.sound').querySelector('.sound__fill').style.width = '0';
            playing = null;
        }
    };
    const soundError = () => {
        if (playing) {
            stopAudio();
            showSendError('Extrait indisponible.');
        }
    };
    audio.addEventListener('timeupdate', () => {
        if (!playing) {
            return;
        }
        if (audio.currentTime >= MAX_SECONDS) {
            stopAudio();
            return;
        }
        playing.closest('.sound').querySelector('.sound__fill').style.width = (audio.currentTime / MAX_SECONDS) * 100 + '%';
    });
    audio.addEventListener('ended', stopAudio);
    audio.addEventListener('error', soundError);

    const togglePlay = (button, url) => {
        if (playing === button) {
            stopAudio();
            return;
        }
        stopAudio();
        playing = button;
        setPlayIcon(button, true);
        window.MusicSwipeLight?.cover(button.dataset.cover); // la pochette éclaire la page
        audio.src = url;
        audio.play().catch((error) => {
            if (error.name !== 'AbortError' && playing === button) {
                soundError();
            }
        });
    };

    const makeCover = (url) => {
        const cover = document.createElement('img');
        cover.alt = '';
        cover.width = 56;
        cover.height = 56;
        cover.addEventListener('error', () => { cover.hidden = true; });
        cover.src = url ?? '';
        return cover;
    };

    // --- Réactions aux sons : boutons chez la personne qui reçoit, pastille chez celle qui envoie ---
    let reactionBusy = false;
    const renderReactions = (messageId) => {
        const group = ($<HTMLTemplateElement>('[data-reactions]').content.cloneNode(true) as DocumentFragment).firstElementChild;
        group.addEventListener('click', async (event) => {
            const button = (event.target as HTMLElement).closest<HTMLElement>('[data-reaction]');
            if (!button || reactionBusy) {
                return;
            }
            reactionBusy = true;
            const reaction = button.getAttribute('aria-pressed') === 'true' ? '' : button.dataset.reaction;
            try {
                await api('api/react.php', { message_id: messageId, reaction });
                await refreshing?.catch(() => {}); // une réponse partie avant l'enregistrement serait périmée
                press(group, reaction);
            } catch (err) {
                showSendError((err as Error).message || "Ta réaction n'a pas pu être enregistrée.");
            }
            reactionBusy = false;
        });
        return group;
    };
    const press = (group, reaction) => group.querySelectorAll('[data-reaction]').forEach((button) => {
        button.setAttribute('aria-pressed', String(button.dataset.reaction === reaction));
    });
    const syncReactions = (reactions) => list.querySelectorAll<HTMLElement>('.message').forEach((item) => {
        const reaction = reactions[item.dataset.id] ?? '';
        const group = item.querySelector('.reactions');
        if (group) {
            if (!reactionBusy) {
                press(group, reaction);
            }
            return;
        }
        let badge = item.querySelector('.message__reaction');
        if (reaction === '') {
            badge?.remove();
            return;
        }
        if (!badge) {
            badge = document.createElement('span');
            badge.className = 'message__reaction';
            item.querySelector('.message__bubble').append(badge);
        }
        const choice = [...$<HTMLTemplateElement>('[data-reactions]').content.querySelectorAll<HTMLElement>('[data-reaction]')].find((button) => button.dataset.reaction === reaction);
        if (choice && badge.textContent !== choice.textContent) {
            badge.textContent = choice.textContent;
            badge.setAttribute('role', 'img');
            badge.setAttribute('aria-label', 'Réaction de ton ami : ' + choice.getAttribute('aria-label'));
        }
    });

    const renderSound = (message) => {
        const { track } = message;
        const box = document.createElement('div');
        box.className = 'sound';
        const info = document.createElement('div');
        info.className = 'sound__info';
        const title = document.createElement('strong');
        title.textContent = track.title;
        const artist = document.createElement('span');
        artist.className = 'text-small';
        artist.textContent = track.artist;
        const bar = document.createElement('span');
        bar.className = 'sound__bar';
        const fill = document.createElement('span');
        fill.className = 'sound__fill';
        bar.append(fill);
        info.append(title, artist, bar);

        const play = document.createElement('button');
        play.type = 'button';
        play.className = 'sound__play';
        play.dataset.title = track.title;
        play.dataset.cover = track.cover ?? '';
        setPlayIcon(play, false);
        play.addEventListener('click', () => togglePlay(play, track.preview));
        box.append(makeCover(track.cover), info, play);

        if (!message.mine) {
            const like = document.createElement('button');
            like.type = 'button';
            like.className = 'sound__like';
            const setLiked = () => {
                like.disabled = true;
                like.replaceChildren(cloneIcon('heart'), 'Dans tes likes');
            };
            like.append(cloneIcon('heart'), 'Ajouter à mes likes');
            if (track.liked) {
                setLiked();
            }
            like.addEventListener('click', async () => {
                like.disabled = true;
                try {
                    await api('api/add_like.php', { message_id: message.id });
                    setLiked();
                } catch (err) {
                    like.disabled = false;
                    showSendError((err as Error).message || "Le morceau n'a pas pu être ajouté.");
                }
            });
            box.append(like, renderReactions(message.id));
        }
        return box;
    };

    const api = async (url, data?) => {
        const options: RequestInit & { headers: Record<string, string> } = { credentials: 'same-origin', headers: { Accept: 'application/json' } };
        if (data) {
            options.method = 'POST';
            options.headers['Content-Type'] = 'application/json';
            options.headers['X-CSRF-Token'] = csrfToken;
            options.body = JSON.stringify(data);
        }
        let response;
        try {
            response = await fetch(url, options);
        } catch {
            throw new Error('');
        }
        if (response.status === 401) {
            window.location.href = 'login.php';
        }
        const payload = await response.json().catch(() => null);
        if (!response.ok || !payload?.ok) {
            if (response.status === 404 && url.includes('messages.php')) {
                window.location.href = 'amis.php'; // ami retiré ou bloqué
            }
            throw new Error(payload?.error || '');
        }
        return payload.data;
    };

    const dayLabel = (day) => (day === root.dataset.today
        ? "Aujourd'hui"
        : new Date(day + 'T12:00:00').toLocaleDateString('fr-FR', { day: 'numeric', month: 'long' }));

    const renderMessage = (message) => {
        const item = document.createElement('li');
        item.className = 'message' + (message.mine ? ' message--mine' : '');
        item.dataset.id = String(message.id);
        item.dataset.day = message.day;
        const bubble = document.createElement('div');
        bubble.className = 'message__bubble';
        const author = document.createElement('span');
        author.className = 'visually-hidden';
        author.textContent = message.mine ? 'Toi : ' : 'Ton ami : ';
        const text = document.createElement('p');
        text.textContent = message.body ?? 'Son indisponible';
        bubble.append(author, message.track ? renderSound(message) : text);
        const time = document.createElement('span');
        time.className = 'message__time';
        time.textContent = message.time;
        item.append(bubble, time);
        return item;
    };

    // Séparateurs de jour recalculés après chaque ajout
    const renderDays = () => {
        list.querySelectorAll('.chat__day').forEach((el) => el.remove());
        let current = '';
        [...(list.children as HTMLCollectionOf<HTMLElement>)].forEach((item) => {
            if (item.dataset.day !== current) {
                current = item.dataset.day;
                const separator = document.createElement('li');
                separator.className = 'chat__day';
                separator.textContent = dayLabel(current);
                item.before(separator);
            }
        });
    };

    const addMessages = (messages, prepend = false) => {
        const fresh = messages.filter((message) => !ids.has(message.id));
        if (fresh.length === 0) {
            return false;
        }
        const fragment = document.createDocumentFragment();
        fresh.forEach((message) => {
            ids.add(message.id);
            fragment.append(renderMessage(message));
            firstId = firstId === 0 ? message.id : Math.min(firstId, message.id);
            lastId = Math.max(lastId, message.id);
        });
        if (prepend) {
            list.prepend(fragment);
        } else {
            list.append(fragment);
        }
        renderDays();
        return true;
    };

    const nearBottom = () => scroller.scrollHeight - scroller.scrollTop - scroller.clientHeight < 120;
    const toBottom = () => { scroller.scrollTop = scroller.scrollHeight; };

    // --- Flammes : compteur venant du serveur, célébration quand il augmente ---
    let flame = null;
    let celebrateTimer = null;

    const celebrate = (streak) => {
        const box = $('[data-celebrate]');
        $('[data-celebrate-title]').textContent = streak.count === 1 ? "C'est parti !" : `${streak.count} jours !`;
        $('[data-celebrate-text]').textContent = streak.milestone
            ? 'Palier atteint, bravo à vous deux !'
            : 'Vous avez échangé vos sons du jour.';
        box.classList.toggle('celebrate--milestone', streak.milestone);
        box.hidden = false;
        window.MusicSwipeLight?.pulse(window.innerWidth / 2, window.innerHeight / 2, 1.4);
        window.MusicSwipeFx?.burst(window.innerWidth / 2, window.innerHeight / 2);
        clearTimeout(celebrateTimer);
        celebrateTimer = setTimeout(() => { box.hidden = true; }, 3500);
    };

    const renderStreak = (streak) => {
        if (flame !== null && streak.count > flame) {
            celebrate(streak);
        }
        flame = streak.count;
        $('[data-streak]').hidden = false;
        const badge = $('[data-flame]');
        badge.hidden = !streak.visible;
        badge.classList.toggle('flame--danger', streak.danger);
        $('[data-flame-icon]').textContent = streak.danger ? '⏳' : '🔥';
        $('[data-flame-count]').textContent = String(streak.count);
        $('[data-mine]').classList.toggle('is-done', streak.mine_today);
        $('[data-their]').classList.toggle('is-done', streak.their_today);

        let text = 'Envoyez-vous un son chaque jour pour allumer la flamme.';
        if (streak.mine_today && streak.their_today) {
            text = 'Sons du jour échangés. À demain !';
        } else if (streak.danger) {
            text = 'Flamme en danger ! ' + (streak.mine_today ? 'Ton ami doit envoyer un son avant minuit.' : 'Envoie un son avant minuit.');
        } else if (streak.mine_today) {
            text = 'Son du jour envoyé. En attente de ton ami.';
        } else if (streak.their_today) {
            text = "Ton ami a envoyé son son : à toi !";
        }
        const label = $('[data-streak-text]');
        if (label.textContent !== text) {
            label.textContent = text;
        }
        $('[data-streak]').classList.toggle('streak--danger', streak.danger);
        $('[data-streak-fill]').style.width = (streak.next ? (streak.count / streak.next) * 100 : 100) + '%';
        $('[data-streak-best]').textContent = (streak.next
            ? `${streak.count} / ${streak.next} jours avant le prochain palier`
            : `${streak.count} jours, tous les paliers atteints`) + (streak.best > 0 ? ` · record ${streak.best}` : '');
    };

    const load = async () => {
        const data = await api(`api/get_messages.php?friendship=${friendshipId}${lastId ? `&after=${lastId}&first=${firstId}` : ''}`);
        root.dataset.today = data.today;
        renderStreak(data.streak);
        const stick = !loaded || nearBottom();
        const added = addMessages(data.messages);
        syncReactions(data.reactions);
        $('[data-listening]').hidden = !data.listening;
        $('[data-listening] span').textContent = data.listening ? 'Écoute ' + data.listening : '';
        if (!loaded) {
            loaded = true;
            older.hidden = data.messages.length < PAGE_SIZE;
            $('[data-loading]').hidden = true;
        }
        $('[data-error]').hidden = true;
        $('[data-empty]').hidden = ids.size > 0;
        const lastMine = list.querySelector<HTMLElement>('.message:last-child.message--mine');
        $('[data-seen]').hidden = !lastMine || Number(lastMine.dataset.id) > data.seen;
        if (stick && added) {
            toBottom();
        }
    };

    // Une seule requête à la fois
    const refresh = () => {
        refreshing ??= load().finally(() => { refreshing = null; });
        return refreshing;
    };

    const firstLoad = () => refresh().catch(() => {
        if (!loaded) {
            $('[data-loading]').hidden = true;
            $('[data-error]').hidden = false;
        }
    });

    const schedule = () => setTimeout(async () => {
        if (!document.hidden && loaded) {
            await refresh().catch(() => {});
        }
        schedule();
    }, POLL_MS);

    const showSendError = (message) => {
        sendError.querySelector('span').textContent = message;
        sendError.hidden = false;
    };

    const send = async (payload) => {
        sendError.hidden = true;
        try {
            await api('api/send_message.php', { friendship_id: friendshipId, ...payload });
        } catch (err) {
            showSendError((err as Error).message || "Ton message n'a pas pu être envoyé. Vérifie ta connexion.");
            return false;
        }
        if (refreshing) {
            await refreshing.catch(() => {});
        }
        await refresh().catch(() => {});
        toBottom();
        return true;
    };

    let sending = false;
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const text = body.value.trim();
        if (text === '' || sending) {
            return;
        }
        sending = true;
        form.setAttribute('aria-busy', 'true');
        if (await send({ body: text })) {
            body.value = '';
        }
        sending = false;
        form.removeAttribute('aria-busy');
        body.focus();
    });

    body.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
            event.preventDefault();
            form.requestSubmit();
        }
    });

    older.addEventListener('click', async () => {
        older.disabled = true;
        try {
            const data = await api(`api/get_messages.php?friendship=${friendshipId}&before=${firstId}`);
            const height = scroller.scrollHeight;
            addMessages(data.messages, true);
            refresh().catch(() => {});
            scroller.scrollTop += scroller.scrollHeight - height;
            older.hidden = data.messages.length < PAGE_SIZE;
        } catch (err) {
            showSendError((err as Error).message || 'Impossible de charger les messages.');
        }
        older.disabled = false;
    });

    $('[data-retry]').addEventListener('click', () => {
        $('[data-error]').hidden = true;
        $('[data-loading]').hidden = false;
        firstLoad();
    });

    // --- Choix du son à envoyer ----------------------------------------------
    const picker = $<HTMLDialogElement>('[data-picker]');
    const pickerList = $('[data-picker-list]');
    const pickerState = $('[data-picker-state]');
    const pickerQuery = $<HTMLInputElement>('[data-picker-q]');
    const normalize = (text) => text.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();
    let tracks = [];

    const renderPicker = () => {
        const query = normalize(pickerQuery.value.trim());
        const found = tracks.filter((track) => normalize(`${track.title} ${track.artist}`).includes(query));
        pickerList.replaceChildren(...found.map((track) => {
            const item = document.createElement('li');
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'picker__item';
            const label = document.createElement('span');
            const title = document.createElement('strong');
            title.textContent = track.title;
            const artist = document.createElement('span');
            artist.className = 'text-small text-secondary';
            artist.textContent = track.artist;
            label.append(title, artist);
            button.append(makeCover(track.cover_url), label);
            button.addEventListener('click', async () => {
                pickerList.querySelectorAll('button').forEach((el) => { el.disabled = true; });
                await send({ track_id: Number(track.id) });
                picker.close();
            });
            item.append(button);
            return item;
        }));
        pickerState.textContent = tracks.length === 0 ? "Tu n'as pas encore de likes à envoyer."
            : (found.length === 0 ? 'Aucun morceau ne correspond.' : '');
        $('[data-picker-empty]').hidden = tracks.length > 0;
    };

    const openPicker = async () => {
        stopAudio();
        pickerQuery.value = '';
        pickerList.replaceChildren();
        pickerState.textContent = 'Chargement…';
        $('[data-picker-empty]').hidden = true;
        $('[data-picker-retry]').hidden = true;
        if (!picker.open) {
            picker.showModal();
        }
        try {
            tracks = (await api('api/share_tracks.php')).tracks;
            renderPicker();
        } catch {
            pickerState.textContent = 'Impossible de charger tes likes.';
            $('[data-picker-retry]').hidden = false;
        }
    };
    $('[data-sound]').addEventListener('click', openPicker);
    $('[data-picker-retry]').addEventListener('click', openPicker);
    $('[data-picker-close]').addEventListener('click', () => picker.close());
    pickerQuery.addEventListener('input', renderPicker);

    const dialog = $<HTMLDialogElement>('[data-dialog]');
    $('[data-options]').addEventListener('click', () => {
        dialog.showModal();
        dialog.querySelector<HTMLElement>('[data-dialog-close]').focus();
    });
    dialog.querySelector('[data-dialog-close]').addEventListener('click', () => dialog.close());

    document.addEventListener('visibilitychange', () => {
        if (!document.hidden && loaded) {
            refresh().catch(() => {});
        }
    });

    firstLoad();
    schedule();
})();
