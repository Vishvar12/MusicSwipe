// Tout premier script (avant le premier affichage) : signale JavaScript et les pages ouvertes sous le lecteur d'une autre.
(() => {
    const html = document.documentElement;
    html.classList.add('js');
    try {
        if (window.parent !== window && window.parent.MusicSwipeHost) {
            html.classList.add('is-framed');
        }
    }
    catch { /* cadre d'un autre site : impossible ici (frame-ancestors 'self') */ }
})();
