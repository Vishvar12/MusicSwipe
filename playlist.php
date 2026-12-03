<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/playlists.php';

$userId = require_login();
$id = positive_int($_GET['id'] ?? null);
$error = null;
$loadError = false;
$playlist = null;
$tracks = [];
try {
    $playlist = get_playlist($pdo, $userId, $id); // la mienne, ou rien
    if ($playlist !== null && $_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $action = $_POST['action'] ?? '';
        if ($action === 'delete' && delete_playlist($pdo, $userId, $id) > 0) {
            $_SESSION['flash'] = 'Playlist supprimée';
            redirect('playlists.php');
        }
        if ($action === 'remove' && remove_from_playlist($pdo, $userId, $id, positive_int($_POST['track_id'] ?? null)) > 0) {
            $_SESSION['flash'] = 'Titre retiré';
            redirect('playlist.php?id=' . $id);
        }
        $edit = 'playlist.php?id=' . $id . '&modifier=1';
        if (($action === 'up' || $action === 'down') && move_in_playlist($pdo, $userId, $id, positive_int($_POST['track_id'] ?? null), $action === 'up' ? -1 : 1)) {
            redirect($edit . '#titre-' . positive_int($_POST['track_id'] ?? null));
        }
        if ($action === 'cover' && set_playlist_cover($pdo, $userId, $id, positive_int($_POST['track_id'] ?? null))) {
            $_SESSION['flash'] = 'Couverture modifiée';
            redirect($edit);
        }
        if ($action === 'rename') {
            $name = playlist_name($_POST['name'] ?? null);
            $description = playlist_description($_POST['description'] ?? '');
            if ($name !== null && $description !== null) {
                rename_playlist($pdo, $userId, $id, $name, $description);
                $_SESSION['flash'] = 'Playlist enregistrée';
                redirect('playlist.php?id=' . $id);
            }
            $error = 'Le nom doit contenir entre 1 et ' . PLAYLIST_NAME_MAX . ' caractères, la description ' . PLAYLIST_DESCRIPTION_MAX . ' au plus.';
        } else {
            http_response_code(404);
            $error = 'Cette action est impossible.';
        }
    }
    $tracks = $playlist === null ? [] : playlist_tracks($pdo, $userId, $id);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('MusicSwipe playlist : ' . $e->getMessage());
    $loadError = true;
}
if ($playlist === null && !$loadError) {
    http_response_code(404);
}
$editing = ($_GET['modifier'] ?? '') === '1';
$cover = array_values(array_filter($tracks, static fn (array $t): bool => (int) $t['id'] === (int) ($playlist['cover_track_id'] ?? 0)))[0] ?? null;
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$pageTitle = $playlist['name'] ?? 'Playlist introuvable';
$activeNav = 'likes';
$pageScripts = [...MUSIC_SCRIPTS, 'assets/js/forms.js'];
require __DIR__ . '/includes/header.php';
?>
<section class="feed" aria-labelledby="page-title" data-music>
    <?php if ($loadError || $playlist === null): ?>
        <h1 id="page-title" class="visually-hidden">Playlist</h1>
        <?= $loadError ? music_state('Impossible de charger la playlist', 'Vérifie ta connexion puis réessaie.', 'playlist.php?id=' . $id, 'Réessayer', true)
            : music_state('Playlist introuvable', "Elle n'existe pas ou n'est pas à toi.", 'playlists.php', 'Mes playlists', true) ?>
    <?php else: ?>
        <header class="banner">
            <?= sleeve_html($cover !== null ? cover_html((string) $cover['cover']) : mosaic_html(array_map(static fn (array $t): string => small_cover((string) $t['cover']), array_slice(array_reverse($tracks), 0, 4))), (string) ($cover['cover'] ?? $tracks[0]['cover'] ?? '')) ?>
            <div>
                <h1 class="eq" id="page-title" data-eq><?= e($playlist['name']) ?></h1>
                <?php if ($playlist['description'] !== ''): ?><p><?= e($playlist['description']) ?></p><?php endif; ?>
                <p class="text-secondary">Playlist privée, <?= count($tracks) ?> titre<?= count($tracks) > 1 ? 's' : '' ?></p>
                <?php if ($tracks): ?><button class="btn btn--primary" type="button" data-play-first><?= icon('play', 18) ?><span>Écouter</span></button>
                    <a class="btn btn--secondary" href="playlist.php?id=<?= $id ?><?= $editing ? '' : '&amp;modifier=1' ?>"><?= $editing ? 'Terminer' : 'Réorganiser' ?></a><?php endif; ?>
            </div>
        </header>
        <?php if ($flash !== null): ?><p class="alert alert--success" role="status"><?= icon('check', 20) ?><span><?= e($flash) ?></span></p><?php endif; ?>
        <?php if ($tracks && $editing): ?>
            <ol class="reorder">
                <?php foreach ($tracks as $i => $track): $tid = (int) $track['id']; ?>
                    <li id="titre-<?= $tid ?>"><?= cover_html(small_cover((string) $track['cover'])) ?>
                        <div class="line__text"><p class="tile__title"><?= e($track['title']) ?></p><p class="text-small text-secondary tile__title"><?= e($track['artist']) ?></p></div>
                        <form class="reorder__actions" method="post" action="playlist.php?id=<?= $id ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="track_id" value="<?= $tid ?>">
                            <button class="like-btn" type="submit" name="action" value="up" <?= $i === 0 ? 'disabled' : '' ?> aria-label="Monter <?= e($track['title']) ?>"><?= icon('up', 20) ?></button>
                            <button class="like-btn" type="submit" name="action" value="down" <?= $i === count($tracks) - 1 ? 'disabled' : '' ?> aria-label="Descendre <?= e($track['title']) ?>"><?= icon('down', 20) ?></button>
                            <button class="like-btn" type="submit" name="action" value="cover" <?= $cover !== null && (int) $cover['id'] === $tid ? 'disabled' : '' ?> aria-label="Choisir comme couverture : <?= e($track['title']) ?>"><?= icon('camera', 20) ?></button>
                        </form></li>
                <?php endforeach; ?>
            </ol>
            <?php if ($cover !== null): ?>
                <form method="post" action="playlist.php?id=<?= $id ?>"><?= csrf_field() ?><input type="hidden" name="track_id" value="0"><button class="btn btn--ghost" type="submit" name="action" value="cover">Revenir à la mosaïque automatique</button></form>
            <?php endif; ?>
        <?php elseif ($tracks): ?>
            <ul class="lines" data-tracklist>
                <?php foreach ($tracks as $i => $track): ?>
                    <?= track_line($track, $i + 1, '<form method="post" action="playlist.php?id=' . $id . '">' . csrf_field()
                        . '<input type="hidden" name="action" value="remove"><input type="hidden" name="track_id" value="' . (int) $track['id'] . '">'
                        . '<button class="like-btn" type="submit" aria-label="Retirer ' . e($track['title']) . '">' . icon('trash', 20) . '</button></form>') ?>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <?= music_state('Playlist vide', 'Ajoute des titres avec le bouton + de la recherche, des albums et des artistes.', 'recherche.php', 'Chercher des titres') ?>
        <?php endif; ?>
        <details class="playlist-edit" <?= $error !== null ? 'open' : '' ?>>
            <summary>Modifier ou supprimer</summary>
            <form class="form playlist-form" method="post" action="playlist.php?id=<?= $id ?>" data-loading-text="Enregistrement…">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="rename">
                <?= form_field('name', 'Nom', 'text', $playlist['name'], $error, 'required maxlength="' . PLAYLIST_NAME_MAX . '" autocomplete="off"') ?>
                <?= form_field('description', 'Description (facultative)', 'text', $playlist['description'], null, 'maxlength="' . PLAYLIST_DESCRIPTION_MAX . '" autocomplete="off"') ?>
                <button class="btn btn--primary" type="submit">Enregistrer</button>
            </form>
            <button class="btn btn--ghost" type="button" data-playlist-delete><?= icon('trash', 18) ?><span>Supprimer la playlist</span></button>
        </details>
        <dialog class="modal" data-playlist-dialog aria-labelledby="delete-title">
            <h2 class="subtitle" id="delete-title">Supprimer « <?= e($playlist['name']) ?> » ?</h2>
            <p class="text-secondary">Tes likes ne sont pas touchés. Cette suppression est définitive.</p>
            <form class="modal__actions" method="post" action="playlist.php?id=<?= $id ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <button class="btn btn--secondary" type="button" data-playlist-cancel>Annuler</button>
                <button class="btn btn--danger" type="submit">Supprimer</button>
            </form>
        </dialog>
    <?php endif; ?>
    <?php require __DIR__ . '/includes/miniplayer.php'; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
