// Page Amis : copie du code et actualisation quand un message ou une demande arrive.
(() => {
    const root = document.querySelector<HTMLElement>('[data-friends]');
    if (!root) {
        return;
    }
    const code = root.querySelector('[data-friend-code]');
    const copy = root.querySelector<HTMLButtonElement>('[data-copy]');
    if (copy && navigator.clipboard) {
        copy.hidden = false;
        copy.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(code.textContent);
                copy.textContent = 'Copié !';
                root.querySelector('[data-copy-status]').textContent = 'Code copié';
                setTimeout(() => { copy.textContent = 'Copier'; }, 2000);
            } catch {
                copy.hidden = true;
            }
        });
    }

    const input = root.querySelector<HTMLInputElement>('#f-code');
    setInterval(async () => {
        // Jamais de rechargement pendant une saisie
        if (document.hidden || !root.dataset.state || (input && (input.value !== '' || document.activeElement === input))) {
            return;
        }
        try {
            const response = await fetch('api/friends_state.php', { headers: { Accept: 'application/json' } });
            if (response.status === 401) {
                window.location.href = 'login.php';
                return;
            }
            const payload = await response.json();
            if (payload.ok && payload.data.state !== root.dataset.state && input?.value === '') {
                window.location.replace('amis.php');
            }
        } catch {
            // Réseau coupé : nouvel essai au prochain passage
        }
    }, 8000);
})();
