<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/music.php';

/** Radio : lecture continue autour d'un artiste ; chaque page ajoute un artiste proche. */
$userId = require_login();
$id = positive_int64($_GET['artist'] ?? null);
$page = min(10, max(1, positive_int($_GET['page'] ?? null)));
$artist = $id > 0 ? deezer_cached($pdo, 'artist/' . $id, [], 86400) : null;
$notFound = $artist === null;
$title = $notFound ? 'Radio introuvable' : 'Radio ' . $artist['name'];
$related = $notFound ? [] : deezer_artists(deezer_cached($pdo, 'artist/' . $id . '/related', ['limit' => 12], 604800));
$source = $page === 1 ? $id : ($related[$page - 2]['id'] ?? 0);
$tracks = $source > 0 && !$notFound ? mark_liked($pdo, $userId, deezer_tracks(deezer_cached($pdo, 'artist/' . $source . '/radio', ['limit' => 25], 3600))) : [];
if ($notFound) {
    http_response_code(404);
}

$pageTitle = $title;
$activeNav = 'accueil';
$pageScripts = MUSIC_SCRIPTS;
require __DIR__ . '/includes/header.php';
?>
<section class="feed" aria-labelledby="page-title" data-music data-radio>
    <?php if ($notFound): ?>
        <h1 id="page-title" class="visually-hidden"><?= e($title) ?></h1>
        <?= music_state('Radio introuvable', 'Cette radio est indisponible pour le moment.', 'accueil.php', "Retour à l'accueil", true) ?>
    <?php else: ?>
        <header class="banner">
            <?= sleeve_html(cover_html(deezer_image($artist['picture_xl'] ?? '')), deezer_image($artist['picture_xl'] ?? ''), 'artist') ?>
            <div>
                <h1 class="eq" id="page-title" data-eq><?= e($title) ?></h1>
                <p class="text-secondary">Lecture continue : la suite se charge toute seule.</p>
                <?php if ($tracks): ?><button class="btn btn--primary" type="button" data-play-first><?= icon('play', 18) ?><span>Lancer la radio</span></button><?php endif; ?>
            </div>
        </header>
        <?= $tracks ? music_lines($tracks, ($page - 1) * 25) : music_state('Aucun morceau à écouter', 'Impossible de charger la radio pour le moment.', 'radio.php?artist=' . $id, 'Réessayer', true) ?>
        <?php if (isset($related[$page - 1]) && $page < 10): ?><?= more_link('radio.php', ['artist' => $id], $page + 1) ?><?php endif; ?>
    <?php endif; ?>
    <?php require __DIR__ . '/includes/miniplayer.php'; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
