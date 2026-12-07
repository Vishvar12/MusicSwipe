// Mode hors ligne. Dans l'application installée, « Mes likes » et les playlists restent consultables sans connexion.
// Ces copies privées sont effacées dès qu'on arrive sur une page de connexion (déconnexion, session terminée).
(() => {
    if (!('serviceWorker' in navigator) || !window.caches) {
        return; // navigateur ancien ou site sans HTTPS : fonctionnement normal en ligne
    }
    const PRIVATE = 'ms-private';
    const MAX_PAGES = 40;
    const installed = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
    const name = location.pathname.split('/').pop();
    const signedOut = !document.body.classList.contains('has-nav');
    navigator.serviceWorker.register('sw.js').catch(() => { });
    const keep = async () => {
        const response = await fetch(location.href, { credentials: 'same-origin' });
        if (!response.ok || response.redirected) {
            return;
        }
        const cache = await caches.open(PRIVATE);
        await cache.put(location.href, response);
        const keys = await cache.keys();
        await Promise.all(keys.slice(0, Math.max(0, keys.length - MAX_PAGES)).map((key) => cache.delete(key)));
    };
    if (['login.php', 'register.php', 'reset_password.php'].includes(name) && signedOut && navigator.onLine) {
        caches.delete(PRIVATE).catch(() => { });
    }
    else if (installed && navigator.onLine && ['likes.php', 'playlists.php', 'playlist.php', 'bibliotheque.php'].includes(name) && !signedOut) {
        keep().catch(() => { });
    }
    // Déconnexion : effacement immédiat, sans attendre la page suivante
    document.querySelectorAll('form[action="logout.php"]').forEach((form) => {
        form.addEventListener('submit', () => { caches.delete(PRIVATE).catch(() => { }); });
    });
    const notice = document.createElement('p');
    notice.className = 'toast';
    notice.setAttribute('role', 'status');
    notice.textContent = 'Hors ligne : écoute indisponible';
    notice.hidden = navigator.onLine;
    document.body.append(notice);
    window.addEventListener('offline', () => { notice.hidden = false; });
    window.addEventListener('online', () => { notice.hidden = true; });
})();
