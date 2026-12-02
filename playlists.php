<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/playlists.php';

$userId = require_login();
$error = null;
$name = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $valid = playlist_name($_POST['name'] ?? null);
    $name = is_string($_POST['name'] ?? null) ? $_POST['name'] : '';
    if ($valid === null) {
        $error = 'Le nom doit contenir entre 1 et ' . PLAYLIST_NAME_MAX . ' caractères.';
    } else {
        try {
            $id = create_playlist($pdo, $userId, $valid);
            if ($id !== null) {
                redirect('playlist.php?id=' . $id);
            }
            $error = 'Tu as atteint la limite de ' . PLAYLISTS_MAX . ' playlists.';
        } catch (PDOException $e) {
            error_log('MusicSwipe playlists : ' . $e->getMessage());
            $error = 'Une erreur est survenue. Réessaie dans un instant.';
        }
    }
}
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$loadError = false;
$playlists = [];
try {
    $playlists = list_playlists($pdo, $userId);
} catch (PDOException $e) {
    error_log('MusicSwipe playlists (lecture) : ' . $e->getMessage());
    $loadError = true;
}

$pageTitle = 'Mes playlists';
$activeNav = 'likes';
$pageScripts = ['assets/js/forms.js'];
require __DIR__ . '/includes/header.php';
?>
<section class="feed" aria-labelledby="page-title">
    <h1 id="page-title">Mes playlists</h1>
    <nav class="tabs" aria-label="Ma musique">
        <a class="tabs__item" href="likes.php">Mes likes</a>
        <a class="tabs__item" href="playlists.php" aria-current="page">Mes playlists</a>
    </nav>
    <?php if ($flash !== null): ?><p class="alert alert--success" role="status"><?= icon('check', 20) ?><span><?= e($flash) ?></span></p><?php endif; ?>
    <form class="form playlist-form" method="post" action="playlists.php" data-loading-text="Création…">
        <?= csrf_field() ?>
        <?= form_field('name', 'Nouvelle playlist', 'text', $name, $error, 'required maxlength="' . PLAYLIST_NAME_MAX . '" autocomplete="off" placeholder="ex. Soirée d\'été"') ?>
        <button class="btn btn--primary" type="submit">Créer</button>
    </form>
    <?php if ($loadError): ?>
        <?= music_state('Impossible de charger tes playlists', 'Vérifie ta connexion puis réessaie.', 'playlists.php', 'Réessayer', true) ?>
    <?php elseif (!$playlists): ?>
        <?= music_state('Aucune playlist', 'Crée ta première playlist, puis ajoute des titres avec le bouton +.', 'accueil.php', 'Trouver des titres') ?>
    <?php else: ?>
        <?= tile_grid(implode('', array_map('playlist_tile', $playlists))) ?>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
