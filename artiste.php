<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/music.php';

$userId = require_login();
$id = positive_int64($_GET['id'] ?? null);
$artist = $id > 0 ? deezer_cached($pdo, 'artist/' . $id, [], 86400) : null;
$notFound = $artist === null;
$title = $notFound ? 'Artiste introuvable' : (string) $artist['name'];
$picture = deezer_image($artist['picture_xl'] ?? '');
$subtitle = $notFound ? '' : number_format((int) ($artist['nb_fan'] ?? 0), 0, ',', ' ') . ' fans sur Deezer';
$retry = 'artiste.php?id=' . $id;
$tracks = $related = $albums = [];
if (!$notFound) {
    $tracks = mark_liked($pdo, $userId, deezer_tracks(deezer_cached($pdo, 'artist/' . $id . '/top', ['limit' => 15], 86400)));
    $related = deezer_artists(deezer_cached($pdo, 'artist/' . $id . '/related', ['limit' => 12], 604800));
    $albums = deezer_cached($pdo, 'artist/' . $id . '/albums', ['limit' => 20], 86400)['data'] ?? [];
}

if ($notFound) {
    http_response_code(404);
}

$pageTitle = $title;
$activeNav = 'accueil';
$pageScripts = ['assets/js/miniplayer.js'];
require __DIR__ . '/includes/header.php';
?>
<section class="feed" aria-labelledby="page-title" data-music>
    <?php if ($notFound): ?>
        <h1 id="page-title" class="visually-hidden"><?= e($title) ?></h1>
        <?= music_state('Artiste introuvable', 'Cet artiste est indisponible pour le moment.', 'accueil.php', "Retour à l'accueil", true) ?>
    <?php else: ?>
    <header class="banner">
        <?= cover_html($picture) ?>
        <div>
            <p class="text-small hero__label">ARTISTE</p>
            <h1 id="page-title"><?= e($title) ?></h1>
            <p class="text-secondary"><?= $subtitle ?></p>
            <?php if ($tracks): ?><button class="btn btn--primary" type="button" data-play-first><?= icon('play', 18) ?><span>Écouter</span></button><?php endif; ?>
        </div>
    </header>
    <?php if ($tracks): ?>
        <?= music_lines($tracks) ?>
    <?php else: ?>
        <?= music_state('Aucun morceau à écouter', 'Impossible de charger les extraits pour le moment.', $retry, 'Réessayer', true) ?>
    <?php endif; ?>
    <?php if ($albums): ?>
        <section class="row"><h2 class="subtitle">Albums et singles</h2><ul class="row__list" tabindex="0" aria-label="Albums et singles">
            <?php foreach ($albums as $album): ?>
                <li class="tile"><a class="album-tile" href="album.php?id=<?= (int) $album['id'] ?>"><?= cover_html(deezer_image($album['cover_big'] ?? '')) ?>
                    <span class="tile__title"><?= e((string) $album['title']) ?></span>
                    <span class="text-small text-secondary"><?= e(substr((string) ($album['release_date'] ?? ''), 0, 4)) ?></span></a></li>
            <?php endforeach; ?>
        </ul></section>
    <?php endif; ?>
    <?= music_row('Artistes similaires', implode('', array_map('artist_tile', $related))) ?>
    <?php endif; ?>
    <?php require __DIR__ . '/includes/miniplayer.php'; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
