<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/music.php';

$userId = require_login();
$id = positive_int($_GET['id'] ?? null);
$tracks = $chart = [];
$title = 'Genre introuvable';
$notFound = true;
$loadError = false;
try {
    $stmt = $pdo->prepare('SELECT name, deezer_genre_id FROM genres WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $genre = $stmt->fetch();
    if ($genre !== false) {
        $notFound = false;
        $title = (string) $genre['name'];
        $chart = genre_chart($pdo, $userId, (int) $genre['deezer_genre_id']);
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
$pageScripts = MUSIC_SCRIPTS;
require __DIR__ . '/includes/header.php';
?>
<section class="feed" aria-labelledby="page-title" data-music>
    <h1 class="eq feed__title" id="page-title" data-eq data-light-cover="<?= e((string) ($chart[0]['cover'] ?? $tracks[0]['cover'] ?? '')) ?>"><?= e($title) ?></h1>
    <?php if ($loadError): ?>
        <?= music_state('Impossible de charger ce genre', 'Vérifie ta connexion puis réessaie.', 'genre.php?id=' . $id, 'Réessayer', true) ?>
    <?php elseif (!$tracks && !$chart): ?>
        <?= music_state('Rien à écouter ici', 'Ce genre ne contient pas encore de morceaux.', 'accueil.php', "Retour à l'accueil") ?>
    <?php else: ?>
        <div class="hero__actions">
            <button class="btn btn--primary" type="button" data-play-first><?= icon('play', 18) ?><span>Écouter</span></button>
            <a class="btn btn--secondary" href="mix.php?type=genre&amp;genre=<?= $id ?>">Mix du jour</a>
        </div>
        <?php if ($chart): ?><h2 class="subtitle">Classement du moment</h2><?= music_lines($chart) ?><?php endif; ?>
        <?php if ($tracks): ?><h2 class="subtitle">Dans le catalogue</h2><?= music_lines($tracks) ?><?php endif; ?>
    <?php endif; ?>
    <?php require __DIR__ . '/includes/miniplayer.php'; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
