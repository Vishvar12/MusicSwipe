<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/library.php';

$userId = require_login();
$loadError = false;
$playlists = $albums = $artists = $recent = [];
$seconds = 0;
try {
    $playlists = list_playlists($pdo, $userId);
    $albums = list_saved_albums($pdo, $userId);
    $artists = list_followed($pdo, $userId);
    $recent = recent_listens($pdo, $userId);
    $seconds = listened_seconds($pdo, $userId, date('Y-01-01'), '2100-01-01');
} catch (PDOException $e) {
    error_log('MusicSwipe bibliotheque : ' . $e->getMessage());
    $loadError = true;
}

$pageTitle = 'Bibliothèque';
$activeNav = 'likes';
$pageScripts = MUSIC_SCRIPTS;
require __DIR__ . '/includes/header.php';
?>
<section class="feed" aria-labelledby="page-title" data-music>
    <h1 class="eq feed__title" id="page-title" data-eq>Bibliothèque</h1>
    <?= library_tabs('bibliotheque') ?>
    <?php if ($loadError): ?>
        <?= music_state('Impossible de charger ta bibliothèque', 'Vérifie ta connexion puis réessaie.', 'bibliotheque.php', 'Réessayer', true) ?>
    <?php else: ?>
        <p class="text-secondary"><?= e(listening_label($seconds)) ?> d'écoute cette année · <?= count($playlists) ?> playlist<?= count($playlists) > 1 ? 's' : '' ?> · <?= count($albums) ?> album<?= count($albums) > 1 ? 's' : '' ?> · <?= count($artists) ?> artiste<?= count($artists) > 1 ? 's' : '' ?> suivi<?= count($artists) > 1 ? 's' : '' ?></p>
        <section class="row" aria-labelledby="smart-title">
            <h2 class="subtitle" id="smart-title">Playlists intelligentes</h2>
            <ul class="mix-grid">
                <?php foreach (SMART_MIXES as $i => $type): ?><?= mix_card('mix.php?type=' . $type, MIXES[$type][0], MIXES[$type][1], $i) ?><?php endforeach; ?>
            </ul>
        </section>
        <?= music_row('Mes playlists', implode('', array_map('playlist_tile', $playlists))) ?>
        <?= music_row('Albums enregistrés', implode('', array_map(static fn (array $a): string => album_tile('album.php?id=' . (int) $a['album_id'], $a['title'], deezer_image($a['cover']), $a['artist']), $albums))) ?>
        <?= music_row('Artistes suivis', implode('', array_map('artist_tile', $artists))) ?>
        <?= music_row('Écoutés récemment', implode('', array_map('track_tile', $recent))) ?>
        <?php if (!$playlists && !$albums && !$artists): ?>
            <?= music_state('Ta bibliothèque est vide', 'Crée une playlist, enregistre un album ou suis un artiste.', 'recherche.php', 'Chercher de la musique') ?>
        <?php endif; ?>
    <?php endif; ?>
    <?php require __DIR__ . '/includes/miniplayer.php'; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
