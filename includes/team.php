<?php
declare(strict_types=1);

/**
 * Équipe présentée sur la page publique.
 * - Rôle et phrase : à remplir ci-dessous (vide = rien n'est affiché).
 * - Photo : déposer assets/img/equipe/<fichier>.jpg (carrée, 600 px). Sans photo, l'initiale est affichée.
 */
const TEAM = [
    ['name' => 'Vish',      'file' => 'vish', 'role' => 'PDG & Lead développement', 'text' => 'Conçoit et code toute l\'application, du swipe au Wrapped.'],
    ['name' => 'Solenn',    'file' => 'solenn', 'role' => 'Direction artistique', 'text' => 'Imagine l\'identité visuelle et l\'ambiance de MusicSwipe.'],
    ['name' => 'Camille',   'file' => 'camille', 'role' => 'Lead design UX/UI', 'text' => 'Dessine les écrans et rend chaque geste évident.'],
    ['name' => 'Charlotte', 'file' => 'charlotte', 'role' => 'Direction marketing', 'text' => 'Fait connaître MusicSwipe et porte sa voix.'],
];

/** Chemin de la photo, ou null si elle n'a pas encore été déposée. */
function team_photo(string $file): ?string
{
    foreach (['jpg', 'png', 'webp'] as $extension) {
        $path = 'assets/img/equipe/' . $file . '.' . $extension;
        if (is_file(__DIR__ . '/../' . $path)) {
            return asset($path);
        }
    }
    return null;
}
