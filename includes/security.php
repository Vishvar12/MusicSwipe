<?php
declare(strict_types=1);

/**
 * En-têtes HTTP de sécurité, envoyés par toutes les pages (inclus par auth.php).
 *
 * Content-Security-Policy : le navigateur ne charge que les sources prévues.
 *  - scripts : uniquement nos fichiers (aucun script inline, aucun script externe)
 *  - styles / polices : nos fichiers + Google Fonts (Anybody, Instrument Sans)
 *  - images : nos fichiers + picsum (pochettes de test, redirigées vers fastly.picsum.photos)
 *  - audio : nos fichiers + SoundHelix (extraits de test) et Deezer (*.dzcdn.net : pochettes, photos, extraits)
 *  - fetch : notre API, et les extraits Deezer (sound.js lit leur forme d'onde) ; formulaires : uniquement vers notre site
 *  - frame-ancestors 'self' : aucun autre site ne peut nous afficher dans un cadre (anti-clickjacking) ;
 *    le nôtre le peut, pour garder la musique d'une page à l'autre (shell.js)
 */
if (!headers_sent()) {
    header_remove('X-Powered-By'); // ne pas révéler la version de PHP

    header("Content-Security-Policy: default-src 'self'; "
        . "script-src 'self'; "
        . "style-src 'self' https://fonts.googleapis.com; "
        . "font-src 'self' https://fonts.gstatic.com; "
        . "img-src 'self' data: https://picsum.photos https://fastly.picsum.photos https://*.dzcdn.net; "
        . "media-src 'self' https://www.soundhelix.com https://*.dzcdn.net; "
        . "connect-src 'self' https://*.dzcdn.net; "
        . "form-action 'self'; "
        . "frame-ancestors 'self'; "
        . "base-uri 'self'; "
        . "object-src 'none'");
    header('X-Frame-Options: SAMEORIGIN');                   // équivalent pour les anciens navigateurs
    header('X-Content-Type-Options: nosniff');               // pas de « devinette » du type de fichier
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}
