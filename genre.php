<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/music.php';

$userId = require_login();
$id = positive_int($_GET['id'] ?? null);
$tracks = [];
$title = 'Genre introuvable';
$notFound = true;
$loadError = false;
try {
    $stmt = $pdo->prepare('SELECT name FROM genres WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $name = $stmt->fetchColumn();
    if ($name !== false) {
        $notFound = false;
        $title = (string) $name;
        $tracks = fetch_tracks($pdo, $userId, 'SELECT ' . MUSIC_COLUMNS . ' FROM tracks t WHERE t.genre_id = :gid ORDER BY t.popularity DESC LIMIT 50', ['gid' => $id]);
    }
} catch (PDOException $e) {
    error_log('MusicSwipe genre : ' . $e->getMessage());
    $loadError = true;
}

if ($notFound && !$loadError) {
    http_response_code(404);
}

$pageTitle = $title;
$activeNav = 'accueil';
$pageScripts = ['assets/js/miniplayer.js'];
require __DIR__ . '/includes/header.php';
?>
<section class="feed" aria-labelledby="page-title" data-music>
    <h1 id="page-title"><?= e($title) ?></h1>
    <?php if ($loadError): ?>
        <?= music_state('Impossible de charger ce genre', 'Vérifie ta connexion puis réessaie.', 'genre.php?id=' . $id, 'Réessayer', true) ?>
    <?php elseif (!$tracks): ?>
        <?= music_state('Rien à écouter ici', 'Ce genre ne contient pas encore de morceaux.', 'accueil.php', "Retour à l'accueil") ?>
    <?php else: ?>
        <p class="text-secondary">Les titres les plus populaires du catalogue</p>
        <?= music_lines($tracks) ?>
    <?php endif; ?>
    <?php require __DIR__ . '/includes/miniplayer.php'; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
