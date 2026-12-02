<?php
declare(strict_types=1);

/** Manifeste de l'application installable (couleurs lues dans tokens.css). */
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/email_templates.php';

header('Content-Type: application/manifest+json; charset=utf-8');
echo json_encode([
    'name' => 'MusicSwipe', 'short_name' => 'MusicSwipe', 'description' => 'Swipe, découvre, crée ta playlist.', 'lang' => 'fr',
    'start_url' => 'accueil.php', 'scope' => './', 'display' => 'standalone',
    'background_color' => design_token('bg-main'), 'theme_color' => design_token('bg-main'),
    'icons' => array_map(static fn (int $size): array => [
        'src' => 'assets/img/icon-' . $size . '.png', 'sizes' => $size . 'x' . $size, 'type' => 'image/png', 'purpose' => 'any maskable',
    ], [192, 512]),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
