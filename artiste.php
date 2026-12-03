<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/track_page.php';

$userId = require_login();
$id = positive_int64($_GET['id'] ?? null);
$artist = $id > 0 ? deezer_cached($pdo, 'artist/' . $id, [], 86400) : null;
$notFound = $artist === null;
$title = $notFound ? 'Artiste introuvable' : (string) $artist['name'];
$picture = deezer_image($artist['picture_xl'] ?? '');
$subtitle = $notFound ? '' : number_format((int) ($artist['nb_fan'] ?? 0), 0, ',', ' ') . ' fans sur Deezer';
$retry = 'artiste.php?id=' . $id;
$page = min(10, max(1, positive_int($_GET['page'] ?? null)));
$tracks = $related = $albums = [];
$following = false;
$error = null;
if (!$notFound) {
    try {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            if (($_POST['action'] ?? '') === 'unfollow') {
                unfollow_artist($pdo, $userId, $id);
                redirect($retry);
            } elseif (($_POST['action'] ?? '') === 'follow') {
                if (follow_artist($pdo, $userId, $artist)) {
                    redirect($retry);
                }
                $error = 'Tu suis déjà ' . FOLLOWS_MAX . ' artistes, le maximum.';
            }
        }
        $following = is_following($pdo, $userId, $id);
    } catch (PDOException $e) {
        error_log('MusicSwipe artiste : ' . $e->getMessage());
        $error = 'Une erreur est survenue. Réessaie dans un instant.';
    }
}
if (!$notFound) {
    $tracks = mark_liked($pdo, $userId, deezer_tracks(deezer_cached($pdo, 'artist/' . $id . '/top', ['limit' => 100], 86400)));
    $related = deezer_artists(deezer_cached($pdo, 'artist/' . $id . '/related', ['limit' => 12], 604800));
    $albums = artist_discography($pdo, $id);
    $released = array_filter(array_column($albums, 'year'));
    $count = count($albums);
    $subtitle .= $released ? ' · ' . $count . ' sortie' . ($count > 1 ? 's' : '') . ' depuis ' . min($released) : '';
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
        <?= music_state('Artiste introuvable', 'Cet artiste est indisponible pour le moment.', 'accueil.php', "Retour à l'accueil", true) ?>
    <?php else: ?>
    <header class="banner">
        <?= cover_html($picture) ?>
        <div>
            <p class="text-small hero__label">ARTISTE</p>
            <h1 id="page-title"><?= e($title) ?></h1>
            <p class="text-secondary"><?= $subtitle ?></p>
            <?php if ($tracks): ?><button class="btn btn--primary" type="button" data-play-first><?= icon('play', 18) ?><span>Écouter</span></button>
                <a class="btn btn--secondary" href="radio.php?artist=<?= $id ?>">Radio</a><?php endif; ?>
            <form method="post" action="<?= e($retry) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $following ? 'unfollow' : 'follow' ?>">
                <button class="btn btn--secondary" type="submit" aria-pressed="<?= $following ? 'true' : 'false' ?>"><?= icon($following ? 'check' : 'plus', 18) ?><span><?= $following ? 'Suivi' : 'Suivre' ?></span></button>
            </form>
            <?php if ($error !== null): ?><p class="alert alert--error" role="alert"><?= icon('alert', 20) ?><span><?= e($error) ?></span></p><?php endif; ?>
        </div>
    </header>
    <?php if ($tracks): ?>
        <?= music_lines(array_slice($tracks, ($page - 1) * 20, 20), ($page - 1) * 20) ?>
        <?php if (count($tracks) > $page * 20): ?><?= more_link('artiste.php', ['id' => $id], $page + 1) ?><?php endif; ?>
    <?php else: ?>
        <?= music_state('Aucun morceau à écouter', 'Impossible de charger les extraits pour le moment.', $retry, 'Réessayer', true) ?>
    <?php endif; ?>
    <?php foreach (RECORD_TYPES as $type => $name):
        $group = array_slice(array_filter($albums, static fn (array $album): bool => $album['type'] === $type), 0, 15); ?>
        <?= music_row($name, implode('', array_map(static fn (array $album): string => album_tile('album.php?id=' . $album['id'], $album['title'], $album['cover'], (string) ($album['year'] ?: '')), $group))) ?>
    <?php endforeach; ?>
    <?php if ($albums): ?><a class="btn btn--secondary" href="discographie.php?id=<?= $id ?>">Discographie par année</a><?php endif; ?>
    <?= music_row('Artistes similaires', implode('', array_map('artist_tile', $related))) ?>
    <?php endif; ?>
    <?php require __DIR__ . '/includes/miniplayer.php'; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
