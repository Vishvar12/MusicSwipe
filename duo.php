<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/duo.php';

$userId = require_login();
$id = positive_int($_GET['id'] ?? null);
$friendship = null;
$allowed = $loadError = false;
$tracks = [];
try {
    $friendship = $id > 0 ? get_friendship($pdo, $userId, $id) : null;
    $friendship = $friendship !== null && $friendship['status'] === 'accepted' ? $friendship : null;
    $allowed = $friendship !== null && duo_allowed($pdo, $userId, $friendship);
    $tracks = $allowed ? duo_mix($pdo, $userId, $friendship) : [];
} catch (PDOException $e) {
    error_log('MusicSwipe duo : ' . $e->getMessage());
    $loadError = true;
}
if ($friendship === null && !$loadError) {
    http_response_code(404);
}

$pageTitle = 'Mix à deux';
$activeNav = 'amis';
$pageScripts = MUSIC_SCRIPTS;
require __DIR__ . '/includes/header.php';
?>
<section class="feed" aria-labelledby="page-title" data-music>
    <?php if ($loadError): ?>
        <h1 class="feed__title" id="page-title">Mix à deux</h1>
        <?= music_state('Impossible de charger le mix', 'Vérifie ta connexion puis réessaie.', 'duo.php?id=' . $id, 'Réessayer', true) ?>
    <?php elseif ($friendship === null): ?>
        <h1 class="feed__title" id="page-title">Mix à deux</h1>
        <?= music_state('Mix introuvable', 'Ce mix n\'existe pas.', 'amis.php', 'Retour aux amis', true) ?>
    <?php else: ?>
        <?php if (!$allowed || !$tracks): ?><h1 class="eq feed__title" id="page-title" data-eq>Mix à deux avec <?= e($friendship['pseudo']) ?></h1><?php endif; ?>
        <?php if (!$allowed): ?>
            <?= music_state('Mix verrouillé', 'Vous devez tous les deux activer « Partager mes goûts » dans votre profil.', 'profil.php', 'Ouvrir mon profil') ?>
        <?php elseif (!$tracks): ?>
            <?= music_state('Pas encore assez de goûts en commun', 'Likez chacun quelques titres des mêmes genres.', 'swipe.php', 'Découvrir des morceaux') ?>
        <?php else: ?>
            <header class="hero">
                <?= fan_html($tracks) ?>
                <div class="hero__text">
                    <h1 class="eq hero__title" id="page-title" data-eq>Mix à deux avec <?= e($friendship['pseudo']) ?></h1>
                    <p><?= count($tracks) ?> titres faits de vos goûts, le même mix pour vous deux. Nouveau chaque jour.</p>
                    <div class="hero__actions"><button class="btn btn--primary" type="button" data-play-first><?= icon('play', 18) ?><span>Écouter</span></button>
                        <a class="btn btn--secondary" href="chat.php?id=<?= $id ?>">Ouvrir la discussion</a></div>
                </div>
            </header>
            <?= music_lines($tracks) ?>
        <?php endif; ?>
    <?php endif; ?>
    <?php require __DIR__ . '/includes/miniplayer.php'; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
