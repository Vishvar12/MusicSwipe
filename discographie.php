<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/track_page.php';

$userId = require_login();
$id = positive_int64($_GET['id'] ?? null);
$type = is_string($_GET['type'] ?? null) && isset(RECORD_TYPES[$_GET['type']]) ? $_GET['type'] : '';
$artist = null;
$years = $types = [];
try {
    $artist = $id > 0 ? deezer_cached($pdo, 'artist/' . $id, [], 86400) : null;
    $all = $artist === null ? [] : artist_discography($pdo, $id);
    $types = array_intersect_key(RECORD_TYPES, array_flip(array_column($all, 'type')));
    foreach ($all as $album) {
        if ($type === '' || $album['type'] === $type) {
            $years[$album['year'] ?: 'Date inconnue'][] = $album;
        }
    }
} catch (PDOException $e) {
    error_log('MusicSwipe discographie : ' . $e->getMessage());
    $artist = null;
}
if ($artist === null) {
    http_response_code(404);
}
$title = $artist === null ? 'Artiste introuvable' : 'Discographie de ' . $artist['name'];

$pageTitle = $title;
$activeNav = 'accueil';
$pageScripts = MUSIC_SCRIPTS;
require __DIR__ . '/includes/header.php';
?>
<section class="feed" aria-labelledby="page-title" data-music>
    <h1 class="eq feed__title" id="page-title" data-eq><?= e($title) ?></h1>
    <?php if ($artist === null): ?>
        <?= music_state('Artiste introuvable', 'Cet artiste est indisponible pour le moment.', 'accueil.php', "Retour à l'accueil", true) ?>
    <?php else: ?>
        <p><a href="artiste.php?id=<?= $id ?>">Retour à l'artiste</a></p>
        <nav class="tags" aria-label="Type de sortie">
            <?php foreach (['' => 'Tout'] + $types as $value => $name): ?><a class="btn btn--sm btn--<?= $value === $type ? 'primary' : 'secondary' ?>" href="discographie.php?<?= e(http_build_query(['id' => $id] + array_filter(['type' => $value]))) ?>"<?= $value === $type ? ' aria-current="page"' : '' ?>><?= e($name) ?></a> <?php endforeach; ?>
        </nav>
        <?php if (!$years): ?>
            <?= music_state('Aucune sortie', 'Aucune sortie trouvée pour le moment.', 'discographie.php?id=' . $id, 'Tout afficher') ?>
        <?php endif; ?>
        <?php foreach ($years as $year => $albums): ?>
            <section class="row"><h2 class="subtitle"><?= e((string) $year) ?></h2>
                <?= tile_grid(implode('', array_map(static fn (array $a): string => album_tile('album.php?id=' . $a['id'], $a['title'], $a['cover'], rtrim(RECORD_TYPES[$a['type']], 's')), $albums))) ?>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>
    <?php require __DIR__ . '/includes/miniplayer.php'; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
