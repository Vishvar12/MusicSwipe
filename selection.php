<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/music.php';

/** Playlist publique de Deezer (lecture seule). */
$userId = require_login();
$id = positive_int64($_GET['id'] ?? null);
$selection = $id > 0 ? deezer_cached($pdo, 'playlist/' . $id, ['limit' => 1], 21600) : null;
$notFound = $selection === null;
$title = $notFound ? 'Playlist introuvable' : (string) $selection['title'];
$picture = deezer_image($selection['picture_xl'] ?? '');
$subtitle = $notFound ? '' : (int) ($selection['nb_tracks'] ?? 0) . ' titres · playlist Deezer';
$retry = 'selection.php?id=' . $id;
$tracks = $notFound ? [] : mark_liked($pdo, $userId, deezer_tracks(deezer_cached($pdo, 'playlist/' . $id . '/tracks', ['limit' => 100], 21600)));
if ($notFound) {
    http_response_code(404);
}

$pageTitle = $title;
$activeNav = 'accueil';
$pageScripts = MUSIC_SCRIPTS;
require __DIR__ . '/includes/header.php';
?>
<section class="feed" aria-labelledby="page-title" data-music>
    <?php if ($notFound): ?>
        <h1 id="page-title" class="visually-hidden"><?= e($title) ?></h1>
        <?= music_state('Playlist introuvable', 'Cette playlist est indisponible pour le moment.', 'accueil.php', "Retour à l'accueil", true) ?>
    <?php else: ?>
        <header class="banner">
            <?= cover_html($picture) ?>
            <div>
                <p class="text-small hero__label">PLAYLIST</p>
                <h1 id="page-title"><?= e($title) ?></h1>
                <p class="text-secondary"><?= e($subtitle) ?></p>
                <?php if ($tracks): ?><button class="btn btn--primary" type="button" data-play-first><?= icon('play', 18) ?><span>Écouter</span></button><?php endif; ?>
            </div>
        </header>
        <?= $tracks ? music_lines($tracks) : music_state('Aucun morceau à écouter', 'Impossible de charger les extraits pour le moment.', $retry, 'Réessayer', true) ?>
    <?php endif; ?>
    <?php require __DIR__ . '/includes/miniplayer.php'; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
