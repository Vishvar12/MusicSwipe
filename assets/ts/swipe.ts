// Découverte par swipe (US-04).
// Chargement des morceaux via api/get_tracks.php, décision via api/swipe_action.php.
// Les textes venant de la base sont insérés avec textContent (jamais innerHTML) : pas d'injection HTML.
(() => {
    const root = document.querySelector<HTMLElement>('[data-swipe]');
    const player = window.MusicSwipePlayer;
    if (!root || !player) {
        return;
    }

    const SWIPE_THRESHOLD = 100; // px à parcourir pour valider un glissement
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const csrfToken = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';

    const $ = <T extends HTMLElement = HTMLElement>(selector: string) => root.querySelector<T>(selector);
    const card = $('[data-card]');
    const views = root.querySelectorAll<HTMLElement>('[data-view]');
    const controls = root.querySelectorAll<HTMLElement>('[data-swipe-controls]');
    const likeButton = $<HTMLButtonElement>('[data-swipe-like]');
    const dislikeButton = $<HTMLButtonElement>('[data-swipe-dislike]');
    const remainingText = $('[data-remaining]');
    const announcer = $('[data-announce]');
    const cover = $<HTMLImageElement>('[data-track-cover]');
    const swipeError = $('[data-swipe-error]');
    const swipeErrorText = $('[data-swipe-error-text]');
    const toast = $('[data-toast]');
    const superButton = $<HTMLButtonElement>('[data-swipe-super]');
    const undoButton = $<HTMLButtonElement>('[data-swipe-undo]');
    const sendButton = $<HTMLButtonElement>('[data-swipe-send]');
    const peeks = root.querySelectorAll<HTMLElement>('[data-peek]');
    let superAvailable = false;
    let canUndo = false;

    let queue = [];
    let current = null;
    let remaining = 0;
    let busy = false;
    let pendingAction = null;
    let toastTimer = null;

    // --- Affichage -----------------------------------------------------------
    const showView = (name) => {
        views.forEach((view) => { view.hidden = view.dataset.view !== name; });
        controls.forEach((el) => { el.hidden = name === 'error'; });
        setButtons(name === 'ready' && !busy);
    };

    const setButtons = (enabled) => {
        likeButton.disabled = !enabled;
        dislikeButton.disabled = !enabled;
        superButton.disabled = !enabled || !superAvailable;
        sendButton.disabled = !enabled;
        undoButton.disabled = busy || !canUndo;
    };

    const setRemaining = (count) => {
        remaining = count;
        remainingText.textContent = count + (count > 1 ? ' morceaux restants' : ' morceau restant');
    };

    const showToast = (message) => {
        $('[data-toast-text]').textContent = message;
        toast.hidden = false;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => { toast.hidden = true; }, 2500);
    };

    const resetCardPosition = () => {
        const leaving = card.classList.contains('is-leaving');
        card.classList.remove('is-dragging', 'is-leaving');
        window.MusicSwipeLight?.lean(0);
        pull(0, 0);
        // Nouvelle carte : déjà en place sous la pile, sans revenir depuis le bord
        card.style.transition = leaving ? 'none' : '';
        card.style.transform = '';
        if (leaving) {
            void card.offsetWidth;
            card.style.transition = '';
        }
        delete card.dataset.intent;
    };

    // Les boutons et le reflet de la carte répondent au geste
    const pull = (x, up) => {
        root.style.setProperty('--like', Math.max(0, Math.min(1, x / 160)).toFixed(2));
        root.style.setProperty('--pass', Math.max(0, Math.min(1, -x / 160)).toFixed(2));
        root.style.setProperty('--super', Math.max(0, Math.min(1, -up / 160)).toFixed(2));
        card.style.setProperty('--mx', (50 + x / 4).toFixed(1) + '%');
        card.style.setProperty('--my', (20 - up / 5).toFixed(1) + '%');
    };

    const renderCard = (track) => {
        resetCardPosition();
        $('[data-track-title]').textContent = track.title;
        $('[data-track-artist]').textContent = track.artist;
        $('[data-track-genre]').textContent = track.genre;
        cover.hidden = true;
        cover.alt = `Pochette de ${track.title} – ${track.artist}`;
        cover.onload = () => { cover.hidden = false; };
        cover.onerror = () => { cover.hidden = true; }; // l'icône de remplacement reste visible
        cover.src = track.cover_url;
        likeButton.setAttribute('aria-label', `J'aime : ${track.title}`);
        dislikeButton.setAttribute('aria-label', `Je passe : ${track.title}`);
        swipeError.hidden = true;
        announcer.textContent = `Nouveau morceau : ${track.title}, de ${track.artist}`;
        $('[data-track-album]').textContent = track.album ?? '';
        $('[data-track-reason]').textContent = track.reason;
        $('[data-track-score]').textContent = track.score + ' % compatible';
        player.load(track.preview_url);
        player.autoPlay();

        // La pochette éclaire la page, son titre s'affiche en grand derrière la carte
        window.MusicSwipeLight?.cover(track.cover_url);
        window.MusicSwipeFx?.title($('[data-swipe-title]'), track.title.replace(/\s*[([-].*$/, '') || track.title);
        [queue[1], queue[0]].forEach((upcoming, index) => {
            peeks[index].hidden = !upcoming;
            if (upcoming) {
                peeks[index].querySelector('img').src = upcoming.cover_url;
            }
        });
    };

    // --- Appels serveur ------------------------------------------------------
    const api = async (url, { method = 'GET', body }: { method?: string; body?: object } = {}) => {
        const headers = { Accept: 'application/json' };
        if (body !== undefined) {
            headers['Content-Type'] = 'application/json';
            headers['X-CSRF-Token'] = csrfToken;
        }
        let response;
        try {
            response = await fetch(url, {
                method,
                headers,
                credentials: 'same-origin',
                body: body === undefined ? undefined : JSON.stringify(body),
            });
        } catch {
            // Réseau coupé : pas de message technique du navigateur, l'appelant affiche un texte clair
            throw new Error('');
        }
        if (response.status === 401) {
            window.location.href = 'login.php';
            throw new Error('Session expirée.');
        }
        let payload = null;
        try {
            payload = await response.json();
        } catch {
            payload = null;
        }
        if (!response.ok || !payload || !payload.ok) {
            throw new Error(payload?.error || '');
        }
        return payload.data;
    };

    const loadTracks = async () => {
        showView('loading');
        remainingText.textContent = 'Chargement…';
        try {
            const data = await api(root.dataset.apiTracks);
            queue = data.tracks;
            superAvailable = data.super;
            canUndo = data.can_undo;
            setRemaining(data.remaining);
            next();
        } catch {
            remainingText.textContent = '';
            showView('error');
        }
    };

    const next = () => {
        current = queue.shift() ?? null;
        if (current) {
            renderCard(current);
            showView('ready');
        } else if (remaining > 0) {
            loadTracks(); // la file locale est vide mais il reste des morceaux côté serveur
        } else {
            player.stop();
            setRemaining(0);
            peeks.forEach((peek) => { peek.hidden = true; });
            window.MusicSwipeLight?.theme();
            window.MusicSwipeFx?.title($('[data-swipe-title]'), '');
            showView('empty');
        }
    };

    const leaveAnimation = (action) => new Promise<void>((resolve) => {
        if (reducedMotion) {
            resolve();
            return;
        }
        card.classList.add('is-leaving');
        const box = card.getBoundingClientRect();
        window.MusicSwipeLight?.pulse(box.left + box.width / 2, box.top + box.height / 2, action === 'dislike' ? 0.35 : 1.1);
        if (action !== 'dislike') {
            window.MusicSwipeFx?.burst(box.left + box.width / 2, box.top + box.height / 2, action === 'super' ? 70 : 40);
        }
        if (action === 'super') {
            card.style.transform = 'translateY(-130%) scale(0.9)';
            setTimeout(resolve, 250);
            return;
        }
        const direction = action === 'like' ? 1 : -1;
        card.style.transform = `translateX(${direction * 120}%) rotate(${direction * 18}deg)`;
        setTimeout(resolve, 250);
    });

    const decide = async (action) => {
        if (!current || busy || (action === 'super' && !superAvailable)) {
            return false;
        }
        busy = true;
        navigator.vibrate?.(action === 'super' ? [20, 40, 20] : 15);
        pendingAction = action;
        setButtons(false);
        player.stop(); // l'audio s'arrête à chaque swipe
        swipeError.hidden = true;
        card.dataset.intent = action;

        try {
            const data = await api(root.dataset.apiSwipe, {
                method: 'POST',
                body: { track_id: current.id, action },
            });
            setRemaining(data.remaining);
            superAvailable = data.super;
            canUndo = true;
            if (data.challenge) {
                showToast('Défi du jour réussi : +30 XP !');
                rain();
            } else if (action === 'like') {
                showToast('Ajouté à Mes likes');
            } else if (action === 'super') {
                showToast('Super like !');
                rain();
            }
            await leaveAnimation(action);
            busy = false;
            pendingAction = null;
            const title = current.title;
            next();
            if (data.matches.length > 0) {
                showMatch(data.matches, title);
            }
            return true;
        } catch (error) {
            busy = false;
            resetCardPosition();
            swipeErrorText.textContent = (error as Error).message || "Ton choix n'a pas pu être enregistré. Vérifie ta connexion.";
            swipeError.hidden = false;
            setButtons(true);
            return false;
        }
    };

    // --- Effets ----------------------------------------------------------------
    const rain = () => {
        if (reducedMotion) {
            return;
        }
        const box = $('[data-confetti]');
        for (let i = 0; i < 36; i += 1) {
            const heart = document.createElement('span');
            heart.textContent = ['♥', '★', '♪'][i % 3];
            heart.style.left = Math.random() * 100 + '%';
            heart.style.animationDelay = Math.random() * 600 + 'ms';
            heart.style.fontSize = 18 + Math.random() * 28 + 'px';
            heart.addEventListener('animationend', () => heart.remove());
            box.append(heart);
        }
    };

    const matchDialog = $<HTMLDialogElement>('[data-match]');
    const showMatch = (matches, title) => {
        const names = matches.map((match) => match.pseudo).join(', ');
        $('[data-match-text]').textContent = `${names} ${matches.length > 1 ? 'aiment' : 'aime'} aussi « ${title} ».`;
        $<HTMLAnchorElement>('[data-match-chat]').href = `chat.php?id=${matches[0].friendship_id}`;
        player.stop();
        rain();
        matchDialog.showModal();
    };
    $('[data-match-close]').addEventListener('click', () => matchDialog.close());

    // --- Annuler le dernier swipe ------------------------------------------------
    const undo = async () => {
        if (busy || !canUndo) {
            return;
        }
        busy = true;
        setButtons(false);
        try {
            const data = await api('api/undo_swipe.php', { method: 'POST', body: {} });
            busy = false;
            canUndo = false;
            superAvailable = data.super;
            setRemaining(data.remaining);
            if (data.track) {
                player.stop();
                if (current) {
                    queue.unshift(current);
                }
                current = data.track;
                renderCard(current);
                showView('ready');
                showToast('Swipe annulé');
            }
        } catch (error) {
            busy = false;
            canUndo = false;
            showToast((error as Error).message || "Le swipe n'a pas pu être annulé.");
        }
        setButtons(!card.hidden);
    };

    // --- Envoyer à un ami (le morceau est liké puis envoyé) ------------------------
    const sendDialog = $<HTMLDialogElement>('[data-send-dialog]');
    const sendList = $('[data-send-list]');
    const openSend = async () => {
        if (!current || busy) {
            return;
        }
        const track = current;
        sendList.replaceChildren();
        $('[data-send-empty]').hidden = true;
        $('[data-send-state]').textContent = 'Chargement…';
        sendDialog.showModal();
        try {
            const { friends } = await api('api/share_friends.php');
            $('[data-send-state]').textContent = friends.length ? `« ${track.title} » sera aussi ajouté à tes likes.` : "Tu n'as pas encore d'amis ici.";
            $('[data-send-empty]').hidden = friends.length > 0;
            sendList.replaceChildren(...friends.map((friend) => {
                const item = document.createElement('li');
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'picker__item';
                button.textContent = friend.pseudo;
                button.addEventListener('click', async () => {
                    sendDialog.close();
                    if (current !== track || !(await decide('like'))) {
                        return;
                    }
                    try {
                        await api('api/send_message.php', { method: 'POST', body: { friendship_id: friend.id, track_id: track.id } });
                        showToast(`Envoyé à ${friend.pseudo}`);
                    } catch (error) {
                        showToast((error as Error).message || "Le son n'a pas pu être envoyé.");
                    }
                });
                item.append(button);
                return item;
            }));
        } catch {
            $('[data-send-state]').textContent = 'Impossible de charger tes amis. Ferme puis réessaie.';
        }
    };
    $('[data-send-close]').addEventListener('click', () => sendDialog.close());

    // --- Glisser à la souris ou au doigt -------------------------------------
    let startX = null;
    let startY = 0;
    let deltaX = 0;
    let deltaY = 0;

    card.addEventListener('pointerdown', (event) => {
        if (busy || event.button !== 0 || (event.target as HTMLElement).closest('button')) {
            return;
        }
        startX = event.clientX;
        startY = event.clientY;
        deltaX = 0;
        deltaY = 0;
        card.setPointerCapture(event.pointerId);
        card.classList.add('is-dragging');
    });

    card.addEventListener('pointermove', (event) => {
        if (startX === null) {
            return;
        }
        deltaX = event.clientX - startX;
        deltaY = event.clientY - startY;
        const up = Math.min(0, deltaY);
        // Inclinaison 3D qui suit le doigt
        card.style.transform = `perspective(900px) translate(${deltaX}px, ${up}px) rotate(${deltaX / 20}deg) rotateY(${Math.max(-18, Math.min(18, deltaX / 10))}deg) rotateX(${Math.max(-12, up / 20)}deg)`;
        window.MusicSwipeLight?.lean(deltaX / 260);
        pull(deltaX, superAvailable && Math.abs(deltaY) > Math.abs(deltaX) ? up : 0);
        if (superAvailable && deltaY < -60 && Math.abs(deltaY) > Math.abs(deltaX)) {
            card.dataset.intent = 'super';
        } else if (deltaX > 40) {
            card.dataset.intent = 'like';
        } else if (deltaX < -40) {
            card.dataset.intent = 'dislike';
        } else {
            delete card.dataset.intent;
        }
    });

    const endDrag = () => {
        if (startX === null) {
            return;
        }
        startX = null;
        card.classList.remove('is-dragging');
        if (superAvailable && deltaY < -SWIPE_THRESHOLD && Math.abs(deltaY) > Math.abs(deltaX)) {
            decide('super');
        } else if (deltaX > SWIPE_THRESHOLD) {
            decide('like');
        } else if (deltaX < -SWIPE_THRESHOLD) {
            decide('dislike');
        } else {
            resetCardPosition();
        }
    };
    card.addEventListener('pointerup', endDrag);
    card.addEventListener('pointercancel', endDrag);

    // --- Boutons et clavier --------------------------------------------------
    likeButton.addEventListener('click', () => decide('like'));
    dislikeButton.addEventListener('click', () => decide('dislike'));
    superButton.addEventListener('click', () => decide('super'));
    undoButton.addEventListener('click', undo);
    sendButton.addEventListener('click', openSend);
    $('[data-swipe-retry]').addEventListener('click', () => decide(pendingAction));
    $('[data-reload]').addEventListener('click', loadTracks);

    document.addEventListener('keydown', (event) => {
        if (document.querySelector('dialog[open]')) {
            return;
        }
        if (event.key.toLowerCase() === 'z' && !event.ctrlKey && !event.metaKey) {
            undo();
            return;
        }
        if (card.hidden || event.altKey || event.ctrlKey || event.metaKey
            || (event.target as HTMLElement).closest('input, textarea, select')) {
            return;
        }
        if (event.key === 'ArrowRight') {
            event.preventDefault();
            decide('like');
        } else if (event.key === 'ArrowLeft') {
            event.preventDefault();
            decide('dislike');
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            decide('super');
        } else if (event.key === ' ' && !(event.target as HTMLElement).closest('a, button')) {
            // Sur un bouton ou un lien, Espace garde son comportement natif (activer l'élément)
            event.preventDefault();
            player.toggle();
        }
    });

    loadTracks();
})();
