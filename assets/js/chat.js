// Discussion : chargement, actualisation toutes les 3 s, envoi.
// Les textes reçus sont insérés avec textContent (jamais innerHTML).
(() => {
    const root = document.querySelector('[data-chat]');
    if (!root) {
        return;
    }
    const POLL_MS = 3000;
    const PAGE_SIZE = 50;
    const $ = (selector) => root.querySelector(selector);
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const friendshipId = Number(root.dataset.friendship);
    const scroller = $('[data-messages]');
    const list = $('[data-list]');
    const older = $('[data-older]');
    const form = $('[data-form]');
    const body = $('[data-body]');
    const sendError = $('[data-send-error]');
    const ids = new Set();
    let firstId = 0;
    let lastId = 0;
    let loaded = false;
    let refreshing = null;

    const api = async (url, data) => {
        const options = { credentials: 'same-origin', headers: { Accept: 'application/json' } };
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
        text.textContent = message.body ?? '';
        bubble.append(author, text);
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
        [...list.children].forEach((item) => {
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

    const load = async () => {
        const data = await api(`api/get_messages.php?friendship=${friendshipId}${lastId ? `&after=${lastId}` : ''}`);
        const stick = !loaded || nearBottom();
        const added = addMessages(data.messages);
        if (!loaded) {
            loaded = true;
            older.hidden = data.messages.length < PAGE_SIZE;
            $('[data-loading]').hidden = true;
        }
        $('[data-error]').hidden = true;
        $('[data-empty]').hidden = ids.size > 0;
        const lastMine = list.querySelector('.message:last-child.message--mine');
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
            showSendError(err.message || "Ton message n'a pas pu être envoyé. Vérifie ta connexion.");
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
            scroller.scrollTop += scroller.scrollHeight - height;
            older.hidden = data.messages.length < PAGE_SIZE;
        } catch (err) {
            showSendError(err.message || 'Impossible de charger les messages.');
        }
        older.disabled = false;
    });

    $('[data-retry]').addEventListener('click', () => {
        $('[data-error]').hidden = true;
        $('[data-loading]').hidden = false;
        firstLoad();
    });

    const dialog = $('[data-dialog]');
    $('[data-options]').addEventListener('click', () => {
        dialog.showModal();
        dialog.querySelector('[data-dialog-close]').focus();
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
