<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/wrapped.php';

$userId = require_login();
$year = (int) date('Y');
$loadError = false;
$wrapped = $progress = $best = null;
try {
    $wrapped = get_wrapped($pdo, $userId, $year);
    $progress = get_progress($pdo, $userId);
    $compatibilities = friend_compatibilities($pdo, $userId);
    foreach (list_friendships($pdo, $userId) as $friend) {
        $match = $compatibilities[(int) $friend['id']] ?? null;
        if ($match && ($best === null || $match['percent'] > $best['percent'])) {
            $best = $match + ['pseudo' => $friend['pseudo']];
        }
    }
} catch (PDOException $e) {
    error_log('MusicSwipe wrapped : ' . $e->getMessage());
    $loadError = true;
}

$pageTitle = 'Wrapped ' . $year;
$activeNav = $wrapped ? null : 'accueil'; // plein écran : sans navigation
$pageScripts = $wrapped ? ['assets/js/wrapped.js'] : [];
require __DIR__ . '/includes/header.php';
?>
<?php if ($loadError): ?>
    <h1 class="visually-hidden">Wrapped</h1>
    <?= music_state('Impossible de charger ton Wrapped', 'Vérifie ta connexion puis réessaie.', 'wrapped.php', 'Réessayer', true) ?>
<?php elseif (!$wrapped): ?>
    <h1 class="visually-hidden">Wrapped</h1>
    <?= music_state('Ton Wrapped se prépare', 'Like au moins ' . WRAPPED_MIN_LIKES . ' morceaux cette année pour le débloquer.', 'swipe.php', 'Commencer à swiper') ?>
<?php else: ?>
<?php
$topGenre = (string) array_key_first($wrapped['genres']);
[$emoji, $personality, $why] = $wrapped['personality'];
$stories = 5 + ($best ? 1 : 0) + 1;
?>
<section class="stories" data-stories aria-label="Wrapped <?= $year ?>"
         data-src="<?= e(preview_src($wrapped['tracks'][0])) ?>">
    <h1 class="visually-hidden">Mon Wrapped <?= $year ?></h1>
    <div class="stories__bars" aria-hidden="true"><?= str_repeat('<span><i></i></span>', $stories) ?></div>
    <div class="stories__top">
        <button class="icon-btn" type="button" data-story-sound aria-pressed="false" aria-label="Écouter mon titre n° 1"><?= icon('music', 20) ?></button>
        <a class="icon-btn" href="accueil.php" aria-label="Fermer"><?= icon('x', 20) ?></a>
    </div>

    <article class="story story--0" data-story>
        <p class="story__label">Wrapped <?= $year ?></p>
        <h2 class="story__huge"><?= e((string) ($_SESSION['pseudo'] ?? '')) ?>, voici ton année.</h2>
        <p><?= $wrapped['swipes'] ?> swipes · <?= $wrapped['days'] ?> jour<?= $wrapped['days'] > 1 ? 's' : '' ?> de découverte</p>
        <p class="story__number" data-count="<?= $wrapped['likes'] ?>"><?= $wrapped['likes'] ?></p>
        <p>morceaux likés</p>
    </article>
    <article class="story story--1" data-story hidden>
        <p class="story__label">Ton genre</p>
        <h2 class="story__huge"><?= e($topGenre) ?></h2>
        <ul class="story__genres">
            <?php foreach ($wrapped['genres'] as $name => $count): ?>
                <li><span><?= e((string) $name) ?></span><progress max="<?= reset($wrapped['genres']) ?>" value="<?= $count ?>" aria-label="<?= e((string) $name) ?>"></progress><span><?= $count ?></span></li>
            <?php endforeach; ?>
        </ul>
    </article>
    <article class="story story--2" data-story hidden>
        <p class="story__label">Ton artiste</p>
        <?= cover_html($wrapped['artist_picture']) ?>
        <h2 class="story__huge"><?= e($wrapped['artist']) ?></h2>
        <p><?= $wrapped['artist_likes'] ?> titre<?= $wrapped['artist_likes'] > 1 ? 's' : '' ?> dans tes likes</p>
    </article>
    <article class="story story--3" data-story hidden>
        <p class="story__label">Tes coups de cœur</p>
        <ol class="story__tracks">
            <?php foreach ($wrapped['tracks'] as $track): ?>
                <li><?= cover_html(small_cover((string) $track['cover'])) ?><span class="story__track"><strong class="tile__title"><?= e($track['title']) ?></strong><span class="text-small tile__title"><?= e($track['artist']) ?></span></span></li>
            <?php endforeach; ?>
        </ol>
    </article>
    <article class="story story--4" data-story hidden>
        <p class="story__label">Ta personnalité musicale</p>
        <p class="story__emoji" aria-hidden="true"><?= e($emoji) ?></p>
        <h2 class="story__huge"><?= e($personality) ?></h2>
        <p><?= e($why) ?></p>
    </article>
    <?php if ($best): ?>
        <article class="story story--0" data-story hidden>
            <p class="story__label">Ton âme sœur musicale</p>
            <p class="story__number" data-count="<?= $best['percent'] ?>" data-suffix=" %"><?= $best['percent'] ?> %</p>
            <h2 class="story__huge"><?= e($best['pseudo']) ?></h2>
            <p><?= $best['common'] ?> titre<?= $best['common'] > 1 ? 's' : '' ?> en commun</p>
        </article>
    <?php endif; ?>
    <article class="story story--1" data-story hidden>
        <p class="story__label">Ton année en un coup d'œil</p>
        <canvas class="story__canvas" data-story-canvas width="1080" height="1920" role="img" aria-label="Résumé de mon Wrapped"
            data-year="<?= $year ?>" data-likes="<?= $wrapped['likes'] ?>" data-swipes="<?= $wrapped['swipes'] ?>" data-genre="<?= e($topGenre) ?>"
            data-artist="<?= e($wrapped['artist']) ?>" data-emoji="<?= e($emoji) ?>" data-personality="<?= e($personality) ?>" data-level="<?= $progress['level'] ?>"></canvas>
        <button class="btn btn--primary" type="button" data-story-download>Télécharger l'image</button>
    </article>

    <button class="stories__zone stories__zone--prev" type="button" data-story-prev aria-label="Précédent"></button>
    <button class="stories__zone stories__zone--next" type="button" data-story-next aria-label="Suivant"></button>
    <p class="toast" role="status" data-story-toast hidden></p>
    <audio data-story-audio preload="none"></audio>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
