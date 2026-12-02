<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/library.php';

$userId = require_login();
$id = positive_int64($_GET['id'] ?? null);
$album = $id > 0 ? deezer_cached($pdo, 'album/' . $id, [], 86400) : null;
$notFound = $album === null;
$title = $notFound ? 'Album introuvable' : (string) $album['title'];
$picture = deezer_image($album['cover_xl'] ?? '');
$subtitle = '';
$retry = 'album.php?id=' . $id;
$tracks = [];
$saved = false;
$error = null;
if (!$notFound) {
    try {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            if (($_POST['action'] ?? '') === 'remove') {
                remove_album($pdo, $userId, $id);
                redirect($retry);
            } elseif (($_POST['action'] ?? '') === 'save') {
                if (save_album($pdo, $userId, $album)) {
                    redirect($retry);
                }
                $error = 'Tu as déjà ' . SAVED_ALBUMS_MAX . ' albums enregistrés, le maximum.';
            }
        }
        $saved = is_album_saved($pdo, $userId, $id);
    } catch (PDOException $e) {
        error_log('MusicSwipe album : ' . $e->getMessage());
        $error = 'Une erreur est survenue. Réessaie dans un instant.';
    }
    $subtitle = artist_link(['artist_id' => $album['artist']['id'] ?? 0, 'artist' => (string) ($album['artist']['name'] ?? '')])
        . ' · ' . e(substr((string) ($album['release_date'] ?? ''), 0, 4)) . ' · ' . (int) ($album['nb_tracks'] ?? 0) . ' titres';
    $tracks = mark_liked($pdo, $userId, deezer_tracks($album['tracks'] ?? null, $album));
}

if ($notFound) {
    http_response_code(404);
}

$pageTitle = $title;
$activeNav = 'accueil';
$pageScripts = MUSIC_SCRIPTS;
require __DIR__ . '/includes/header.php';
?>
<section class="feed" aria-labelledby="page-title" data-music>
    <?php if ($notFound): ?>
        <h1 id="page-title" class="visually-hidden"><?= e($title) ?></h1>
        <?= music_state('Album introuvable', 'Cet album est indisponible pour le moment.', 'accueil.php', "Retour à l'accueil", true) ?>
    <?php else: ?>
    <header class="banner">
        <?= cover_html($picture) ?>
        <div>
            <p class="text-small hero__label">ALBUM</p>
            <h1 id="page-title"><?= e($title) ?></h1>
            <p class="text-secondary"><?= $subtitle ?></p>
            <?php if ($tracks): ?><button class="btn btn--primary" type="button" data-play-first><?= icon('play', 18) ?><span>Écouter</span></button><?php endif; ?>
            <form method="post" action="<?= e($retry) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $saved ? 'remove' : 'save' ?>">
                <button class="btn btn--secondary" type="submit" aria-pressed="<?= $saved ? 'true' : 'false' ?>"><?= icon($saved ? 'check' : 'plus', 18) ?><span><?= $saved ? 'Enregistré' : 'Enregistrer' ?></span></button>
            </form>
            <?php if ($error !== null): ?><p class="alert alert--error" role="alert"><?= icon('alert', 20) ?><span><?= e($error) ?></span></p><?php endif; ?>
        </div>
    </header>
    <?php if ($tracks): ?>
        <?= music_lines($tracks) ?>
    <?php else: ?>
        <?= music_state('Aucun morceau à écouter', 'Impossible de charger les extraits pour le moment.', $retry, 'Réessayer', true) ?>
    <?php endif; ?>
    <?php endif; ?>
    <?php require __DIR__ . '/includes/miniplayer.php'; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
