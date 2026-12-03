<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/wrapped.php';
require_once __DIR__ . '/includes/avatar.php';

$userId = require_login();
$year = (int) date('Y');
$month = null;
// Mini-Wrapped : wrapped.php?mois=AAAA-MM (jamais dans le futur)
if (is_string($_GET['mois'] ?? null) && preg_match('/\A(20\d{2})-(0[1-9]|1[0-2])\z/', $_GET['mois'], $match) && $_GET['mois'] <= date('Y-m')) {
    [$year, $month] = [(int) $match[1], (int) $match[2]];
}
$period = $month === null ? (string) $year : MONTH_NAMES[$month] . ' ' . $year;
$url = 'wrapped.php' . ($month === null ? '' : sprintf('?mois=%04d-%02d', $year, $month));
$loadError = false;
$wrapped = $progress = $best = $myAvatar = null;
try {
    $wrapped = get_wrapped($pdo, $userId, $year, $month);
    $progress = get_progress($pdo, $userId);
    $myAvatar = get_avatar_url($pdo, $userId);
    $compatibilities = friend_compatibilities($pdo, $userId);
    foreach (list_friendships($pdo, $userId) as $friend) {
        $match = $compatibilities[(int) $friend['id']] ?? null;
        if ($match && ($best === null || $match['percent'] > $best['percent'])) {
            $best = $match + ['pseudo' => $friend['pseudo'], 'avatar' => $friend['avatar_url']];
        }
    }
} catch (PDOException $e) {
    error_log('MusicSwipe wrapped : ' . $e->getMessage());
    $loadError = true;
}

$pageTitle = 'Wrapped ' . $period;
$activeNav = $wrapped ? null : 'accueil'; // plein écran : sans navigation
$pageScripts = $wrapped ? ['assets/js/wrapped.js'] : [];
$lightMood = $wrapped ? 'vivid' : 'normal';
require __DIR__ . '/includes/header.php';
?>
<?php if ($loadError): ?>
    <h1 class="visually-hidden">Wrapped</h1>
    <?= music_state('Impossible de charger ton Wrapped', 'Vérifie ta connexion puis réessaie.', $url, 'Réessayer', true) ?>
<?php elseif (!$wrapped): ?>
    <h1 class="visually-hidden">Wrapped</h1>
    <?= music_state('Ton Wrapped se prépare', 'Like au moins ' . WRAPPED_MIN_LIKES . ' morceaux ' . ($month === null ? 'cette année' : 'en ' . $period) . ' pour le débloquer.', 'swipe.php', 'Commencer à swiper') ?>
<?php else: ?>
<?php
$topGenre = (string) array_key_first($wrapped['genres']);
$artist = $wrapped['artists'][0];
$first = $wrapped['tracks'][0];
$clock = $wrapped['clock'];
[$emoji, $personality, $why] = $wrapped['personality'];
$plural = static fn (int $n): string => $n > 1 ? 's' : '';
$src = static fn (array $track): string => ' data-src="' . e(preview_src($track)) . '"';
$glow = static fn (?string $cover): string => ' data-cover="' . e((string) $cover) . '"'; // pochette qui éclaire l'écran
$share = [
    'period' => $period, 'likes' => $wrapped['likes'], 'swipes' => $wrapped['swipes'], 'time' => listening_label($wrapped['seconds']), 'genre' => $topGenre,
    'artist' => $artist['name'], 'artistPicture' => $artist['picture'], 'personality' => $personality, 'level' => $progress['level'],
    'artists' => array_column($wrapped['artists'], 'name'),
    'tracks' => array_map(static fn (array $t): array => ['title' => $t['title'], 'artist' => $t['artist'], 'cover' => small_cover((string) $t['cover'])], $wrapped['tracks']),
];
?>
<section class="stories" data-stories aria-label="Wrapped <?= e($period) ?>">
    <h1 class="visually-hidden">Mon Wrapped <?= e($period) ?></h1>
    <div class="stories__bars" aria-hidden="true" data-story-bars></div>
    <div class="stories__top">
        <button class="icon-btn" type="button" data-story-sound aria-pressed="false" aria-label="Musique"><?= icon('volume', 20) ?></button>
        <button class="icon-btn" type="button" data-story-pause aria-pressed="false" aria-label="Mettre en pause"><?= icon('pause', 18) ?></button>
        <a class="icon-btn" href="accueil.php" aria-label="Fermer"><?= icon('x', 20) ?></a>
    </div>

    <article class="story story--intro" data-story data-hold<?= $src($first) ?><?= $glow($wrapped['covers'][0]) ?>>
        <div class="wall wall--story" aria-hidden="true">
            <?php for ($row = 0; $row < 6; $row++): ?>
                <div class="wall__row">
                    <?php for ($i = 0; $i < 16; $i++): ?><img src="<?= e($wrapped['covers'][($row * 3 + $i) % count($wrapped['covers'])]) ?>" alt="" width="160" height="160"><?php endfor; ?>
                </div>
            <?php endfor; ?>
        </div>
        <p class="story__label">Wrapped <?= e($period) ?></p>
        <h2 class="story__mega eq" data-eq><?= e((string) ($_SESSION['pseudo'] ?? '')) ?>, <?= $month === null ? 'voici ton année' : 'voici ton mois' ?></h2>
        <button class="btn btn--primary" type="button" data-story-begin><?= icon('play', 18) ?><span>C'est parti, avec le son</span></button>
    </article>

    <article class="story story--numbers" data-story<?= $glow($wrapped['covers'][1] ?? null) ?>>
        <p class="story__label">En chiffres</p>
        <p class="story__number" data-count="<?= $wrapped['likes'] ?>"><?= $wrapped['likes'] ?></p>
        <p class="story__big">morceau<?= $wrapped['likes'] > 1 ? 'x' : '' ?> liké<?= $plural($wrapped['likes']) ?></p>
        <?php if ($wrapped['since'] !== null): ?><p class="text-small">Écoute comptée depuis le <?= e($wrapped['since']) ?></p><?php endif; ?>
        <ul class="story__stats">
            <li><strong><?= e(listening_label($wrapped['seconds'])) ?></strong><span>d'écoute</span></li>
            <li><strong><?= $wrapped['swipes'] ?></strong><span>swipe<?= $plural($wrapped['swipes']) ?></span></li>
            <li><strong><?= $wrapped['days'] ?></strong><span>jour<?= $plural($wrapped['days']) ?> de découverte</span></li>
            <li><strong><?= $wrapped['genre_total'] ?></strong><span>genre<?= $plural($wrapped['genre_total']) ?></span></li>
        </ul>
    </article>

    <article class="story story--genres" data-story>
        <p class="story__label">Tes genres</p>
        <h2 class="story__huge eq" data-eq><?= e($topGenre) ?>, ton n° 1</h2>
        <ol class="podium">
            <?php foreach (array_slice($wrapped['genres'], 0, 3, true) as $name => $count): ?>
                <li><?= cover_html($wrapped['genre_pictures'][$name] ?? '') ?><strong><?= e((string) $name) ?></strong><span><?= $count ?> titre<?= $plural($count) ?></span></li>
            <?php endforeach; ?>
        </ol>
        <ul class="story__genres">
            <?php foreach ($wrapped['genres'] as $name => $count): ?>
                <li><span><?= e((string) $name) ?></span><progress max="<?= reset($wrapped['genres']) ?>" value="<?= $count ?>" aria-label="<?= e((string) $name) ?>"></progress><span><?= $count ?></span></li>
            <?php endforeach; ?>
        </ul>
    </article>

    <article class="story story--photo" data-story<?= $src($artist['track']) ?><?= $glow($artist['picture']) ?>>
        <img class="story__photo" src="<?= e($artist['picture']) ?>" alt="">
        <div class="story__bottom">
            <p class="story__label">Ton artiste n° 1</p>
            <h2 class="story__mega eq" data-eq><?= e($artist['name']) ?></h2>
            <p class="story__big"><?= $artist['likes'] ?> titre<?= $plural($artist['likes']) ?> dans tes likes</p>
        </div>
    </article>

    <?php if (count($wrapped['artists']) > 1): ?>
    <article class="story story--list" data-story<?= $glow($wrapped['artists'][1]['picture']) ?>>
        <p class="story__label">Ton top artistes</p>
        <ol class="story__tracks story__tracks--round">
            <?php foreach ($wrapped['artists'] as $i => $row): ?>
                <li><span class="story__rank"><?= $i + 1 ?></span><?= cover_html($row['picture']) ?><span class="story__track"><strong class="tile__title"><?= e($row['name']) ?></strong><span class="text-small"><?= $row['likes'] ?> titre<?= $plural($row['likes']) ?></span></span></li>
            <?php endforeach; ?>
        </ol>
    </article>
    <?php endif; ?>

    <article class="story story--quiz" data-story data-hold>
        <p class="story__label">À toi de jouer</p>
        <h2 class="story__huge eq" data-eq>Quel est ton titre n°&nbsp;1&nbsp;?</h2>
        <div class="quiz">
            <?php foreach ($wrapped['quiz'] as $track): ?>
                <button class="quiz__choice" type="button" data-quiz="<?= $track['id'] === $first['id'] ? '1' : '0' ?>"><?= cover_html(small_cover((string) $track['cover'])) ?><span class="tile__title"><?= e($track['title']) ?></span></button>
            <?php endforeach; ?>
        </div>
        <p class="story__big" role="status" data-quiz-result></p>
    </article>

    <article class="story story--record" data-story<?= $src($first) ?><?= $glow((string) $first['cover']) ?>>
        <p class="story__label">Ton titre n° 1</p>
        <div class="story__record" data-beat aria-hidden="true">
            <div class="full__sleeve"><img src="<?= e((string) $first['cover']) ?>" alt=""></div>
            <div class="vinyl"><img src="<?= e((string) $first['cover']) ?>" alt=""></div>
        </div>
        <h2 class="story__huge eq" data-eq><?= e($first['title']) ?></h2>
        <p class="story__big"><?= e($first['artist']) ?></p>
        <?php if ((int) $first['heard'] > 0): ?><p><?= e(listening_label((int) $first['heard'])) ?> d'écoute</p><?php elseif ($first['is_super']): ?><p>⭐ Super like</p><?php endif; ?>
    </article>

    <article class="story story--list" data-story<?= $glow((string) ($wrapped['tracks'][1]['cover'] ?? '')) ?>>
        <p class="story__label">Tes coups de cœur</p>
        <ol class="story__tracks story__tracks--reverse">
            <?php foreach ($wrapped['tracks'] as $i => $track): ?>
                <li><span class="story__rank"><?= $i + 1 ?></span><?= cover_html(small_cover((string) $track['cover'])) ?><span class="story__track"><strong class="tile__title"><?= e($track['title']) ?></strong><span class="text-small tile__title"><?= e($track['artist']) ?></span></span></li>
            <?php endforeach; ?>
        </ol>
    </article>

    <?php if ($month === null): ?>
    <article class="story story--months" data-story>
        <p class="story__label">Mois par mois</p>
        <h2 class="story__huge eq" data-eq>La bande-son de ton année</h2>
        <ul class="months">
            <?php foreach (MONTH_NAMES as $number => $name): $row = $wrapped['months'][$number] ?? null; ?>
                <li class="<?= $row ? '' : 'is-empty' ?>"><?= cover_html($row['cover'] ?? '') ?><span class="text-small"><?= e(MONTH_SHORT[$number]) ?><?= $row ? ' · ' . $row['likes'] : '' ?></span></li>
            <?php endforeach; ?>
        </ul>
    </article>
    <?php endif; ?>

    <?php if ($clock['total'] > 0): [$moment, $sentence] = day_moment($clock['hour']); ?>
    <article class="story story--clock" data-story<?= $glow($wrapped['covers'][2] ?? null) ?>>
        <p class="story__label">Ton moment</p>
        <h2 class="story__huge eq" data-eq><?= e($moment) ?></h2>
        <svg class="clock" viewBox="0 0 480 160" role="img" aria-label="Activité par heure, la plus forte à <?= $clock['hour'] ?> h">
            <?php foreach ($clock['hours'] as $hour => $n): $height = 6 + (int) round(140 * $n / max($clock['hours'])); ?>
                <rect class="clock__bar<?= $hour === $clock['hour'] ? ' clock__bar--top' : '' ?>" x="<?= $hour * 20 + 3 ?>" y="<?= 154 - $height ?>" width="14" height="<?= $height ?>" rx="7"/>
            <?php endforeach; ?>
        </svg>
        <p class="clock__legend text-small" aria-hidden="true"><span>0 h</span><span>6 h</span><span>12 h</span><span>18 h</span><span>23 h</span></p>
        <p class="story__big">Surtout le <?= e($clock['day']) ?>, vers <?= $clock['hour'] ?> h</p>
        <p><?= e($sentence) ?></p>
    </article>
    <?php endif; ?>

    <article class="story story--self" data-story>
        <p class="story__label">Ta personnalité musicale</p>
        <?= personality_art($emoji) ?>
        <h2 class="story__mega eq" data-eq><?= e($personality) ?></h2>
        <p class="story__big"><?= e($why) ?></p>
    </article>

    <?php if ($best): ?>
        <article class="story story--mate" data-story>
            <p class="story__label">Ton âme sœur musicale</p>
            <div class="soulmates"><span class="disc-avatar is-spinning"><?= avatar_html((string) ($_SESSION['pseudo'] ?? ''), $myAvatar) ?></span><span class="soulmates__heart" aria-hidden="true"><?= icon('heart', 40) ?></span><span class="disc-avatar is-spinning"><?= avatar_html($best['pseudo'], $best['avatar']) ?></span></div>
            <p class="story__number" data-count="<?= $best['percent'] ?>" data-suffix=" %"><?= $best['percent'] ?> %</p>
            <h2 class="story__huge eq" data-eq>Toi et <?= e($best['pseudo']) ?></h2>
            <p><?= $best['common'] ?> titre<?= $plural($best['common']) ?> en commun</p>
        </article>
    <?php endif; ?>

    <article class="story story--share" data-story data-hold<?= $glow((string) $first['cover']) ?>>
        <p class="story__label">À garder ou à partager</p>
        <canvas class="story__canvas" data-story-canvas width="1080" height="1920" role="img" aria-label="Image de mon Wrapped" data-share="<?= e(json_encode($share, JSON_UNESCAPED_UNICODE)) ?>"></canvas>
        <div class="story__choices" role="group" aria-label="Choisir l'image">
            <button class="tabs__item" type="button" data-card="summary" aria-pressed="true">Résumé</button>
            <button class="tabs__item" type="button" data-card="tracks" aria-pressed="false">Top titres</button>
            <button class="tabs__item" type="button" data-card="artist" aria-pressed="false">Artiste</button>
        </div>
        <div class="story__choices">
            <button class="btn btn--primary" type="button" data-story-download>Télécharger</button>
            <button class="btn btn--secondary" type="button" data-story-share hidden>Partager</button>
        </div>
    </article>

    <button class="stories__zone stories__zone--prev" type="button" tabindex="-1" data-story-prev aria-label="Précédent"></button>
    <button class="stories__zone stories__zone--next" type="button" tabindex="-1" data-story-next aria-label="Suivant"></button>
    <div class="confetti" data-confetti aria-hidden="true" hidden><?= str_repeat('<i></i>', 24) ?></div>
    <p class="toast" role="status" data-story-toast hidden></p>
    <audio data-story-audio preload="none"></audio>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
