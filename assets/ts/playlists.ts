// Playlists privées : ajouter un morceau (bouton +), confirmer une suppression. Textes insérés avec textContent.
(() => {
    const deleteDialog = document.querySelector<HTMLDialogElement>('[data-playlist-dialog]');
    document.querySelector('[data-playlist-delete]')?.addEventListener('click', () => deleteDialog.showModal());
    document.querySelector('[data-playlist-cancel]')?.addEventListener('click', () => deleteDialog.close());

    const dialog = document.querySelector<HTMLDialogElement>('[data-add-dialog]');
    if (!dialog) {
        return;
    }
    const csrfToken = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
    const $ = <T extends HTMLElement = HTMLElement>(selector: string) => dialog.querySelector<T>(selector);
    const state = $('[data-add-state]');
    const list = $('[data-add-list]');
    const form = $<HTMLFormElement>('[data-add-form]');
    let track = null;
    let busy = false;

    const api = async (body?) => {
        const options = body ? {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
            body: JSON.stringify(body),
        } : { headers: { Accept: 'application/json' } };
        let response;
        let payload;
        try {
            response = await fetch('api/playlists.php', options);
            if (response.status === 401) {
                window.location.href = 'login.php';
            }
            payload = await response.json();
        } catch {
            throw new Error('Vérifie ta connexion puis réessaie.');
        }
        if (!payload.ok) {
            throw new Error(payload.error);
        }
        return payload.data;
    };

    const add = async (target) => {
        if (busy) {
            return;
        }
        busy = true;
        state.textContent = 'Ajout…';
        try {
            const data = await api({ ...target, ...track });
            state.textContent = data.added ? `Ajouté à « ${data.name} »` : `Déjà dans « ${data.name} »`;
            form.reset();
            setTimeout(() => dialog.close(), 900);
        } catch (error) {
            state.textContent = (error as Error).message;
        }
        busy = false;
    };

    const open = async (button: HTMLElement) => {
        track = button.dataset.track ? { track_id: Number(button.dataset.track) } : { deezer_id: Number(button.dataset.deezer) };
        document.dispatchEvent(new CustomEvent('music:choose', { detail: button.closest('li')?.querySelector('[data-play]') ?? null }));
        $<HTMLAnchorElement>('[data-track-page]').href = 'titre.php?' + (track.track_id ? 'track=' + track.track_id : 'deezer=' + track.deezer_id);
        const artist = button.closest('li')?.querySelector<HTMLAnchorElement>('a[href^="artiste.php?id="]')?.href.split('id=')[1];
        $('[data-similar]').hidden = !artist;
        if (artist) {
            $<HTMLAnchorElement>('[data-similar]').href = 'mix.php?type=similaires&artist=' + encodeURIComponent(artist);
        }
        list.replaceChildren();
        state.textContent = 'Chargement…';
        dialog.showModal();
        try {
            const playlists = await api();
            state.textContent = playlists.length ? 'Choisis une playlist' : 'Crée ta première playlist';
            list.replaceChildren(...playlists.map((playlist) => {
                const item = document.createElement('li');
                const choice = document.createElement('button');
                choice.type = 'button';
                choice.className = 'picker__item';
                choice.textContent = `${playlist.name} (${playlist.total})`;
                choice.addEventListener('click', () => add({ playlist_id: playlist.id }));
                item.append(choice);
                return item;
            }));
        } catch (error) {
            state.textContent = (error as Error).message;
        }
    };

    document.addEventListener('click', (event) => {
        const button = (event.target as HTMLElement).closest<HTMLElement>('[data-add]');
        if (button) {
            open(button);
        }
    });
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        add({ name: (form.elements.namedItem('name') as HTMLInputElement).value.trim() });
    });
    $('[data-add-close]').addEventListener('click', () => dialog.close());
})();
