<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/music.php';

$userId = require_login();
$q = is_string($_GET['q'] ?? null) && mb_check_encoding($_GET['q'], 'UTF-8') ? mb_substr(trim($_GET['q']), 0, 100) : '';
$title = 'Recherche';
$type = is_string($_GET['type'] ?? null) && isset(SEARCH_TYPES[$_GET['type']]) ? $_GET['type'] : 'titres';
$page = min(6, max(1, positive_int($_GET['page'] ?? null))); // Deezer donne 300 résultats au plus
$offset = ($page - 1) * PAGE_SIZE;
$rows = $artists = [];
$loadError = $hasMore = false;
if ($q !== '') {
    $path = ['titres' => 'search', 'artistes' => 'search/artist', 'albums' => 'search/album', 'playlists' => 'search/playlist'][$type];
    $response = deezer_cached($pdo, $path, ['q' => $q, 'limit' => PAGE_SIZE, 'index' => $offset], 600);
    $loadError = $response === null;
    $hasMore = isset($response['next']) && $page < 6;
    if ($type === 'titres') {
        $rows = mark_liked($pdo, $userId, deezer_tracks($response));
        if ($page === 1) {
            $artists = deezer_artists(deezer_cached($pdo, 'search/artist', ['q' => $q, 'limit' => 8], 600));
        }
    } elseif ($type === 'artistes') {
        $rows = deezer_artists($response);
    } else {
        $rows = array_values(array_filter($response['data'] ?? [], static fn (array $row): bool => !empty($row['id']) && isset($row['title'])));
    }
}

$pageTitle = $title;
$activeNav = 'accueil';
$pageScripts = MUSIC_SCRIPTS;
require __DIR__ . '/includes/header.php';
?>
<section class="feed" aria-labelledby="page-title" data-music>
    <h1 id="page-title">Recherche</h1>
    <?= search_form($q) ?>
    <?php if ($q !== ''): ?>
        <nav class="tabs" aria-label="Type de résultats">
            <?php foreach (SEARCH_TYPES as $key => $label): ?>
                <a class="tabs__item" href="recherche.php?<?= e(http_build_query(['q' => $q, 'type' => $key])) ?>" <?= $key === $type ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
    <?php if ($loadError): ?>
        <div data-load-error></div>
        <?= music_state('Recherche impossible', 'Vérifie ta connexion puis réessaie.', 'recherche.php?' . http_build_query(['q' => $q, 'type' => $type]), 'Réessayer', true) ?>
    <?php elseif ($q === ''): ?>
        <?= music_state('Que veux-tu écouter ?', 'Cherche parmi des millions de titres.', 'accueil.php', "Retour à l'accueil") ?>
    <?php elseif (!$rows && !$artists): ?>
        <?= music_state('Aucun résultat', 'Essaie un autre mot-clé.', 'recherche.php', 'Effacer la recherche') ?>
    <?php else: ?>
        <?php if ($type === 'titres'): ?>
            <?= music_row('Artistes', implode('', array_map('artist_tile', $artists))) ?>
            <?php if ($rows): ?><h2 class="subtitle">Titres</h2><?= music_lines($rows, $offset) ?><?php endif; ?>
        <?php elseif ($type === 'artistes'): ?>
            <?= tile_grid(implode('', array_map('artist_tile', $rows))) ?>
        <?php elseif ($type === 'albums'): ?>
            <?= tile_grid(implode('', array_map(static fn (array $row): string => album_tile('album.php?id=' . (int) $row['id'], (string) $row['title'],
                deezer_image($row['cover_big'] ?? ''), (string) ($row['artist']['name'] ?? '')), $rows))) ?>
        <?php else: ?>
            <?= tile_grid(implode('', array_map(static fn (array $row): string => album_tile('selection.php?id=' . (int) $row['id'], (string) $row['title'],
                deezer_image($row['picture_big'] ?? ''), (int) ($row['nb_tracks'] ?? 0) . ' titres'), $rows))) ?>
        <?php endif; ?>
        <?php if ($hasMore): ?><?= more_link('recherche.php', ['q' => $q, 'type' => $type], $page + 1) ?><?php endif; ?>
    <?php endif; ?>
    <?php require __DIR__ . '/includes/miniplayer.php'; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
