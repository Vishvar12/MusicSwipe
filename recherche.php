<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/music.php';

$userId = require_login();
$q = is_string($_GET['q'] ?? null) && mb_check_encoding($_GET['q'], 'UTF-8') ? mb_substr(trim($_GET['q']), 0, 100) : '';
$title = 'Recherche';
$tracks = $artists = [];
$loadError = false;
if ($q !== '') {
    $response = deezer_cached($pdo, 'search', ['q' => $q, 'limit' => 30], 600);
    $loadError = $response === null;
    $tracks = mark_liked($pdo, $userId, deezer_tracks($response));
    $artists = deezer_artists(deezer_cached($pdo, 'search/artist', ['q' => $q, 'limit' => 8], 600));
}

$pageTitle = $title;
$activeNav = 'accueil';
$pageScripts = ['assets/js/miniplayer.js'];
require __DIR__ . '/includes/header.php';
?>
<section class="feed" aria-labelledby="page-title" data-music>
    <h1 id="page-title">Recherche</h1>
    <form class="feed__search" method="get" action="recherche.php" role="search">
        <label class="visually-hidden" for="f-q">Rechercher un titre, un artiste, un album</label>
        <input class="field__input" id="f-q" type="search" name="q" value="<?= e($q) ?>" maxlength="100" required placeholder="Titre, artiste, album…">
        <button class="btn btn--primary" type="submit" aria-label="Rechercher"><?= icon('search', 20) ?></button>
    </form>
    <?php if ($loadError): ?>
        <?= music_state('Recherche impossible', 'Vérifie ta connexion puis réessaie.', 'recherche.php?q=' . rawurlencode($q), 'Réessayer', true) ?>
    <?php elseif ($q === ''): ?>
        <?= music_state('Que veux-tu écouter ?', 'Cherche parmi des millions de titres.', 'accueil.php', "Retour à l'accueil") ?>
    <?php elseif (!$tracks && !$artists): ?>
        <?= music_state('Aucun résultat', 'Essaie un autre mot-clé.', 'recherche.php', 'Effacer la recherche') ?>
    <?php else: ?>
        <?= music_row('Artistes', implode('', array_map('artist_tile', $artists))) ?>
        <?php if ($tracks): ?><h2 class="subtitle">Titres</h2><?= music_lines($tracks) ?><?php endif; ?>
    <?php endif; ?>
    <?php require __DIR__ . '/includes/miniplayer.php'; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
