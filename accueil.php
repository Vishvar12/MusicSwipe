<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/genres.php';
require_once __DIR__ . '/includes/wrapped.php';
require_once __DIR__ . '/includes/challenge.php';
require_once __DIR__ . '/includes/playlists.php';
require_once __DIR__ . '/includes/discover.php';

$userId = require_login();
if (user_home($pdo, $userId) === 'onboarding.php') {
    redirect('onboarding.php');
}

$loadError = false;
$mix = $trending = $friends = $genres = [];
$because = $progress = $challenge = null;
$releases = $playlists = $recent = [];
$resume = $similar = null;
$myGenres = $decades = [];
try {
    $mix = daily_mix($pdo, $userId);
    $trending = trending_tracks($pdo, $userId);
    $because = because_you_liked($pdo, $userId);
    $friends = friends_likes($pdo, $userId);
    $genres = get_choosable_genres($pdo);
    $pictures = genre_pictures($pdo, $genres);
    $releases = new_releases($pdo, $userId);
    $playlists = list_playlists($pdo, $userId);
    $recent = recent_listens($pdo, $userId);
    $myGenres = my_genres($pdo, $userId);
    $decades = available_decades($pdo);
    $resume = resume_track($pdo, $userId);
    $similar = because_track($pdo, $userId);
    $challenge = get_challenge($pdo, $userId);
    $progress = get_progress($pdo, $userId);
} catch (PDOException $e) {
    error_log('MusicSwipe accueil : ' . $e->getMessage());
    $loadError = true;
}
$tiles = static fn (array $items, callable $render): string => implode('', array_map($render, $items));

$pageTitle = 'Accueil';
$activeNav = 'accueil';
$pageScripts = MUSIC_SCRIPTS;
require __DIR__ . '/includes/header.php';
?>
<section class="feed" aria-labelledby="page-title" data-music>
    <header class="feed__header">
        <h1 id="page-title"><?= e(greeting()) ?> <?= e((string) ($_SESSION['pseudo'] ?? '')) ?></h1>
        <?= search_form() ?>
    </header>

    <?php if ($loadError): ?>
        <?= music_state("Impossible de charger l'accueil", 'Vérifie ta connexion puis réessaie.', 'accueil.php', 'Réessayer', true) ?>
    <?php else: ?>
        <?php if ($mix): ?>
            <section class="hero" aria-labelledby="mix-title">
                <div class="hero__covers" aria-hidden="true">
                    <?php foreach (array_slice($mix, 0, 4) as $track): ?><?= cover_html(small_cover((string) $track['cover'])) ?><?php endforeach; ?>
                </div>
                <div class="hero__text">
                    <p class="text-small hero__label">FAIT POUR TOI</p>
                    <h2 id="mix-title" class="title">Mix du jour</h2>
                    <p class="text-secondary"><?= count($mix) ?> titres choisis dans tes genres. Nouveau mix demain.</p>
                    <div class="hero__actions">
                        <button class="btn btn--primary" type="button" data-play-first="Mix du jour"><?= icon('play', 18) ?><span>Écouter</span></button>
                        <a class="btn btn--secondary" href="swipe.php">Swiper</a>
                        <a class="btn btn--secondary" href="wrapped.php">Mon Wrapped</a>
                    </div>
                </div>
            </section>
        <?php else: ?>
            <?= music_state('Ton mix arrive', 'Choisis des genres pour remplir ton mix du jour.', 'profil.php', 'Choisir mes genres') ?>
        <?php endif; ?>

        <?= level_html($progress) ?>
        <?php if ($challenge): ?><?= challenge_html($challenge) ?><?php endif; ?>
        <section class="row" aria-labelledby="mixes-title">
            <h2 class="subtitle" id="mixes-title">Fait pour toi</h2>
            <ul class="mix-grid">
                <?= mix_card('mix.php?type=semaine', 'Découvertes de la semaine', 'Nouveau chaque lundi', 3) ?>
                <?= mix_card('nouveautes.php', 'Radar des sorties', 'Tes artistes', 1) ?>
                <?= mix_card('mix.php?type=artistes', 'Mix de tes artistes', 'Nouveau chaque jour', 2) ?>
                <?= mix_card('wrapped.php?mois=' . date('Y-m'), 'Mini-Wrapped', 'Ton mois en images', 0) ?>
                <?= mix_card('decris.php', 'Décris ta playlist', 'Quelques mots suffisent', 4) ?>
            </ul>
        </section>
        <?php if ($myGenres): ?>
            <section class="row" aria-labelledby="genre-mixes-title">
                <h2 class="subtitle" id="genre-mixes-title">Mix par genre</h2>
                <ul class="mix-grid">
                    <?php $color = 0; foreach ($myGenres as $gid => $name): ?><?= mix_card('mix.php?type=genre&genre=' . (int) $gid, 'Mix ' . $name, 'Nouveau chaque jour', $color++) ?><?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>
        <?php if ($decades): ?>
            <section class="row" aria-labelledby="decades-title">
                <h2 class="subtitle" id="decades-title">Voyage dans le temps</h2>
                <ul class="mix-grid">
                    <?php $color = 2; foreach ($decades as $decade => $name): ?><?= mix_card('mix.php?type=epoque&d=' . $decade, $name, 'Nouveau chaque jour', $color++) ?><?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>
        <?php if ($resume): ?>
            <section class="row" aria-labelledby="resume-title">
                <h2 class="subtitle" id="resume-title">Reprendre l'écoute</h2>
                <ul class="lines resume" data-tracklist><?= str_replace(' data-play ', ' data-play data-start="' . $resume[1] . '" ', track_line($resume[0], 1)) ?></ul>
            </section>
        <?php endif; ?>
        <?= music_row('Écoutés récemment', $tiles($recent, 'track_tile')) ?>
        <?php if ($recent): ?><a class="btn btn--secondary btn--sm more" href="historique.php">Tout mon historique</a><?php endif; ?>
        <?= music_row('Mes playlists', $tiles($playlists, 'playlist_tile')) ?>
        <?= music_row('Mix du jour', $tiles($mix, 'track_tile')) ?>
        <?= music_row('Tendances du moment', $tiles($trending, 'track_tile')) ?>
        <?php if ($similar): ?><?= music_row('Parce que tu as liké ' . $similar[0], $tiles($similar[1], 'track_tile')) ?><?php endif; ?>
        <?php if ($because): ?><?= music_row('Parce que tu as aimé ' . $because[0], $tiles($because[1], 'artist_tile')) ?><?php endif; ?>
        <?= music_row('Nouveautés de tes artistes', $tiles($releases, static fn (array $a): string => album_tile('album.php?id=' . $a['id'], $a['title'], $a['cover'], $a['artist']))) ?>
        <?= music_row('Ce que tes amis aiment', $tiles($friends, 'track_tile')) ?>

        <section class="row">
            <h2 class="subtitle">Explorer par genre</h2>
            <ul class="genre-grid">
                <?php foreach ($genres as $i => $genre): ?>
                    <li><a class="genre-tile genre-tile--<?= $i % 6 ?>" href="genre.php?id=<?= (int) $genre['id'] ?>"><span><?= e($genre['name']) ?></span><?php if ($pictures[(int) $genre['id']] !== ''): ?><img src="<?= e($pictures[(int) $genre['id']]) ?>" alt="" loading="lazy" width="96" height="96"><?php endif; ?></a></li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>
    <p class="text-small text-secondary">Titres, images et extraits fournis par Deezer.</p>
    <?php require __DIR__ . '/includes/miniplayer.php'; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
