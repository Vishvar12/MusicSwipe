<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/library.php';

$userId = require_login();
$loadError = false;
$tracks = [];
$seconds = 0;
try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        clear_listens($pdo, $userId);
        $_SESSION['flash'] = 'Historique effacé';
        redirect('historique.php');
    }
    $tracks = recent_listens($pdo, $userId, 100);
    $seconds = listened_seconds($pdo, $userId, '2000-01-01', '2100-01-01');
} catch (PDOException $e) {
    error_log('MusicSwipe historique : ' . $e->getMessage());
    $loadError = true;
}
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$pageTitle = 'Écoutés récemment';
$activeNav = 'likes';
$pageScripts = [...MUSIC_SCRIPTS, 'assets/js/forms.js'];
require __DIR__ . '/includes/header.php';
?>
<section class="feed" aria-labelledby="page-title" data-music>
    <h1 class="eq feed__title" id="page-title" data-eq>Écoutés récemment</h1>
    <?= library_tabs('historique') ?>
    <?php if ($flash !== null): ?><p class="alert alert--success" role="status"><?= icon('check', 20) ?><span><?= e($flash) ?></span></p><?php endif; ?>
    <?php if ($loadError): ?>
        <?= music_state("Impossible de charger l'historique", 'Vérifie ta connexion puis réessaie.', 'historique.php', 'Réessayer', true) ?>
    <?php elseif (!$tracks): ?>
        <?= music_state('Rien pour le moment', "Les titres que tu écoutes s'affichent ici, pour toi seulement.", 'accueil.php', 'Écouter de la musique') ?>
    <?php else: ?>
        <p class="text-secondary"><?= e(listening_label($seconds)) ?> d'écoute au total. Visible par toi seulement.</p>
        <?= music_lines($tracks) ?>
        <details class="playlist-edit">
            <summary>Effacer mon historique</summary>
            <p class="text-secondary">Tes likes ne sont pas touchés. Cette suppression est définitive et remet à zéro tes minutes d'écoute.</p>
            <form method="post" action="historique.php" data-loading-text="Suppression…">
                <?= csrf_field() ?>
                <button class="btn btn--danger" type="submit">Tout effacer</button>
            </form>
        </details>
    <?php endif; ?>
    <?php require __DIR__ . '/includes/miniplayer.php'; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
