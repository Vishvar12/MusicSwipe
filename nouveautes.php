<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/discover.php';

$userId = require_login();
$loadError = false;
$albums = $followed = [];
try {
    $albums = release_radar($pdo, $userId);
    $followed = list_followed($pdo, $userId);
} catch (PDOException $e) {
    error_log('MusicSwipe nouveautes : ' . $e->getMessage());
    $loadError = true;
}
$months = [];
foreach ($albums as $album) {
    $months[substr($album['date'], 0, 7)][] = $album;
}

$pageTitle = 'Radar des sorties';
$activeNav = 'accueil';
$pageScripts = MUSIC_SCRIPTS;
require __DIR__ . '/includes/header.php';
?>
<section class="feed" aria-labelledby="page-title" data-music>
    <h1 class="eq feed__title" id="page-title" data-eq>Radar des sorties</h1>
    <p class="text-secondary">Les nouveaux albums et singles de tes artistes suivis et likés, depuis 6 mois.</p>
    <?php if ($loadError): ?>
        <?= music_state('Impossible de charger les sorties', 'Vérifie ta connexion puis réessaie.', 'nouveautes.php', 'Réessayer', true) ?>
    <?php elseif (!$albums): ?>
        <?= music_state('Aucune sortie récente', 'Suis des artistes ou like des titres pour remplir ton radar.', 'accueil.php', 'Trouver des artistes') ?>
    <?php else: ?>
        <?php foreach ($months as $month => $items): ?>
            <h2 class="subtitle"><?= e(date('m/Y', strtotime($month . '-01'))) ?></h2>
            <ul class="tile-grid">
                <?php foreach ($items as $a): ?><?= album_tile('album.php?id=' . $a['id'], $a['title'], $a['cover'], $a['artist']) ?><?php endforeach; ?>
            </ul>
        <?php endforeach; ?>
    <?php endif; ?>
    <?= music_row('Artistes suivis', implode('', array_map('artist_tile', $followed))) ?>
    <?php require __DIR__ . '/includes/miniplayer.php'; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
