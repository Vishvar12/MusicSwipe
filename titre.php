<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/track_page.php';

$userId = require_login();
$trackId = positive_int($_GET['track'] ?? null);
$deezerId = positive_int64($_GET['deezer'] ?? null);
$loadError = false;
$data = $track = $album = null;
$facts = $versions = $covers = $similar = [];
try {
    $deezerId = $trackId > 0 ? catalog_deezer_id($pdo, $trackId) : $deezerId;
    $data = $deezerId > 0 ? deezer_cached($pdo, 'track/' . $deezerId, [], 600) : null;
    $track = $data === null ? null : deezer_track($data);
    if ($track !== null) {
        $track = mark_liked($pdo, $userId, [$track])[0];
        $album = $track['album_id'] > 0 ? deezer_cached($pdo, 'album/' . $track['album_id'], [], 86400) : null;
        $mine = my_track_facts($pdo, $userId, $deezerId);
        [$versions, $covers] = other_versions($pdo, $userId, $data);
        $similar = $track['artist_id'] > 0 ? array_slice(similar_tracks($pdo, $userId, $track['artist_id'], 12), 0, 12) : [];
        $facts = array_filter([
            'Album'         => $track['album'],
            'Sortie'        => french_date($data['release_date'] ?? ''),
            'Durée'         => (int) ($data['duration'] ?? 0) > 0 ? duration_label((int) $data['duration']) . ' (extrait de 30 s ici)' : '',
            'Genre'         => implode(', ', array_column($album['genres']['data'] ?? [], 'name')),
            'Artistes'      => implode(', ', array_column($data['contributors'] ?? [], 'name')),
            'Label'         => (string) ($album['label'] ?? ''),
            'Position'      => (int) ($data['track_position'] ?? 0) > 0 ? 'Piste ' . (int) $data['track_position'] : '',
            'Paroles'       => !empty($data['explicit_lyrics']) ? 'Explicites' : '',
            'Dans tes likes' => $mine['liked_at'] !== null ? 'Depuis le ' . french_date($mine['liked_at']) : '',
            'Tes écoutes'   => $mine['listens'] > 0 ? (string) $mine['listens'] : '',
        ]);
    }
} catch (PDOException $e) {
    error_log('MusicSwipe titre : ' . $e->getMessage());
    $loadError = true;
}
$title = $track['title'] ?? 'Titre introuvable';
if ($track === null || $loadError) {
    http_response_code($loadError ? 500 : 404);
}

$pageTitle = $title;
$activeNav = 'accueil';
$pageScripts = MUSIC_SCRIPTS;
require __DIR__ . '/includes/header.php';
?>
<section class="feed" aria-labelledby="page-title" data-music>
    <?php if ($track === null || $loadError): ?>
        <h1 id="page-title" class="visually-hidden"><?= e($title) ?></h1>
        <?= music_state('Titre introuvable', 'Ce titre est indisponible pour le moment.', 'accueil.php', "Retour à l'accueil", true) ?>
    <?php else: ?>
        <header class="banner">
            <?= cover_html($track['cover']) ?>
            <div>
                <p class="text-small hero__label">TITRE</p>
                <h1 id="page-title"><?= e($track['title']) ?></h1>
                <p class="text-secondary"><?= artist_link($track) ?><?= $track['album_id'] > 0 ? ' · <a href="album.php?id=' . $track['album_id'] . '">' . e($track['album']) . '</a>' : '' ?></p>
                <button class="btn btn--primary" type="button" data-play-first><?= icon('play', 18) ?><span>Écouter</span></button>
                <?php if ($track['artist_id'] > 0): ?><a class="btn btn--secondary" href="radio.php?artist=<?= $track['artist_id'] ?>">Radio</a><?php endif; ?>
                <a class="btn btn--secondary" href="https://www.deezer.com/track/<?= $track['deezer_id'] ?>" target="_blank" rel="noopener noreferrer">Titre entier sur Deezer</a>
            </div>
        </header>
        <?= music_lines([$track]) ?>
        <section class="row" aria-labelledby="facts-title">
            <h2 class="subtitle" id="facts-title">Infos</h2>
            <dl class="facts"><?php foreach ($facts as $name => $value): ?><div><dt><?= e($name) ?></dt><dd><?= e((string) $value) ?></dd></div><?php endforeach; ?></dl>
        </section>
        <?= music_row('Autres versions', implode('', array_map('track_tile', $versions))) ?>
        <?= music_row('Même titre, autres artistes', implode('', array_map('track_tile', $covers))) ?>
        <?= music_row('Titres similaires', implode('', array_map('track_tile', $similar))) ?>
    <?php endif; ?>
    <?php require __DIR__ . '/includes/miniplayer.php'; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
