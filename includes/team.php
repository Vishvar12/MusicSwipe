<?php
declare(strict_types=1);

/**
 * Équipe présentée sur la page publique.
 * - Rôle et phrase : à remplir ci-dessous (vide = rien n'est affiché).
 * - Photo : déposer assets/img/equipe/<fichier>.jpg (carrée, 600 px). Sans photo, l'initiale est affichée.
 */
const TEAM = [
    ['name' => 'Vish',      'file' => 'vish',      'role' => '', 'text' => ''],
    ['name' => 'Solenn',    'file' => 'solenn',    'role' => '', 'text' => ''],
    ['name' => 'Camille',   'file' => 'camille',   'role' => '', 'text' => ''],
    ['name' => 'Charlotte', 'file' => 'charlotte', 'role' => '', 'text' => ''],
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
