<?php
declare(strict_types=1);

// Page publique : un utilisateur déjà connecté est renvoyé vers son espace.
require_once __DIR__ . '/includes/auth.php';
if (current_user_id() !== null) {
    redirect(user_home($pdo, current_user_id())); // $pdo est fourni par auth.php
}

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/team.php';

$wall = $demo = $genres = [];
try {
    $wall = $pdo->query("SELECT cover_url FROM tracks WHERE deezer_id IS NOT NULL AND cover_url <> '' ORDER BY RAND() LIMIT 36")->fetchAll(PDO::FETCH_COLUMN);
    $demo = $pdo->query("SELECT t.title, t.artist, t.cover_url, g.name AS genre FROM tracks t JOIN genres g ON g.id = t.genre_id
                         WHERE t.cover_url <> '' ORDER BY (t.deezer_id IS NULL), t.popularity DESC, t.id LIMIT 40")->fetchAll();
    shuffle($demo);
    $demo = array_slice($demo, 0, 6);
    $genres = $pdo->query('SELECT g.name FROM genres g JOIN tracks t ON t.genre_id = g.id GROUP BY g.id, g.name ORDER BY SUM(t.popularity) DESC, g.name LIMIT 12')->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    error_log('MusicSwipe index : ' . $e->getMessage());
}

$pageTitle = 'Accueil';
$activeNav = null;
$lightMood = 'vivid';
$pageScripts = ['assets/js/landing.js'];
$big = static fn (string $url): string => str_replace('/1000x1000-', '/500x500-', $url);
$small = static fn (string $url): string => str_replace('/1000x1000-', '/250x250-', $url);
$sleeve = static fn (int $i): string => isset($wall[$i]) ? '<span class="cover"><img src="' . e($small((string) $wall[$i])) . '" alt="" loading="lazy" width="250" height="250"></span>' : '<span class="cover">' . icon('music', 32) . '</span>';
$steps = [
    ['0:00', 'Choisis tes genres', 'Pop, rap, électro… On part de ce que tu aimes déjà.'],
    ['0:12', 'Écoute et swipe', '30 secondes par titre. À droite tu likes, à gauche tu passes.'],
    ['0:30', 'Retrouve tout', 'Chaque coup de cœur arrive dans « Mes likes », prêt à être réécouté.'],
];
$questions = [
    ["C'est gratuit ?", 'Oui. Pas de paiement, pas d\'abonnement.'],
    ['Pourquoi des extraits de 30 secondes ?', 'Les titres viennent de Deezer, qui fournit gratuitement des extraits. C\'est assez pour savoir si un morceau te plaît.'],
    ['Qui voit mes likes et mon historique ?', 'Ton historique, tes playlists et tes recherches ne sont visibles que par toi. Tes amis voient vos goûts en commun seulement si tu l\'as autorisé.'],
    ['Ça marche sur téléphone ?', 'Oui, MusicSwipe est pensé pour le téléphone et fonctionne aussi sur ordinateur.'],
];
require __DIR__ . '/includes/header.php';
?>
<header class="landing-bar">
    <a class="logo" href="index.php">
        <span class="logo__mark"><?= icon('logo', 24) ?></span>
        <span class="logo__text">MusicSwipe</span>
    </a>
    <nav class="landing-bar__nav" aria-label="Sections de la page">
        <a href="#fonctions">Découvrir</a>
        <a href="#wrapped">Wrapped</a>
        <a href="#equipe">Qui sommes-nous</a>
        <a href="#questions">Questions</a>
    </nav>
    <a class="btn btn--secondary btn--sm" href="login.php">Se connecter</a>
</header>

<section class="opening" aria-labelledby="home-title">
    <div class="opening__text">
        <h1 class="eq opening__title" id="home-title" data-eq>Ta prochaine<br>musique<br>préférée<br>en un swipe</h1>
        <p class="opening__lead">Écoute 30 secondes, swipe à droite si tu aimes : tes coups de cœur arrivent automatiquement dans « Mes likes ».</p>
        <div class="opening__actions">
            <a class="btn btn--primary" href="register.php">Commencer à swiper</a>
            <a class="btn btn--secondary" href="login.php">J'ai déjà un compte</a>
        </div>
    </div>

    <?php if (count($demo) >= 3): ?>
        <div class="demo" data-demo role="group" aria-label="Essaie le swipe">
            <div class="demo__deck" data-demo-deck data-tilt>
                <?php foreach ($demo as $track): ?>
                    <article class="demo__card" data-demo-card data-cover="<?= e($big((string) $track['cover_url'])) ?>">
                        <span class="demo__icon"><?= icon('music', 56) ?></span>
                        <img src="<?= e($big((string) $track['cover_url'])) ?>" alt="" width="500" height="500" draggable="false">
                        <span class="holo" aria-hidden="true"></span>
                        <div class="demo__text">
                            <strong><?= e($track['title']) ?></strong>
                            <span><?= e($track['artist']) ?></span>
                            <span class="badge"><?= e($track['genre']) ?></span>
                        </div>
                    </article>
                <?php endforeach; ?>
                <div class="demo__end" data-demo-end hidden>
                    <p class="heading">Tu as tout compris !</p>
                    <a class="btn btn--primary" href="register.php">Continuer avec le son</a>
                    <button class="btn btn--ghost" type="button" data-demo-again>Recommencer</button>
                </div>
            </div>
            <div class="demo__actions">
                <button class="swipe-btn swipe-btn--dislike" type="button" data-demo-choice="pass" aria-label="Passer"><?= icon('x', 28) ?></button>
                <p data-demo-status role="status">À toi de jouer</p>
                <button class="swipe-btn swipe-btn--like" type="button" data-demo-choice="like" aria-label="J'aime"><?= icon('heart', 28) ?></button>
            </div>
        </div>
    <?php endif; ?>
</section>

<?php if ($genres): ?>
    <div class="band" role="img" aria-label="<?= e('Quelques genres à découvrir : ' . implode(', ', $genres)) ?>">
        <?php foreach (array_chunk($genres, (int) ceil(count($genres) / 2)) as $half): ?>
            <div class="band__row" data-marquee aria-hidden="true">
                <?php foreach (array_merge($half, $half, $half, $half) as $genre): ?><span><?= e((string) $genre) ?></span><?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<section class="clip" aria-labelledby="steps-title" data-clip>
    <div class="clip__inner">
        <h2 class="land__title" id="steps-title">Trente secondes suffisent</h2>
        <canvas class="clip__wave" data-clip-wave aria-hidden="true"></canvas>
        <ol class="clip__steps">
            <?php foreach ($steps as [$time, $title, $text]): ?>
                <li class="clip__step" data-clip-step><span class="clip__time"><?= e($time) ?></span><h3 class="heading"><?= e($title) ?></h3><p><?= e($text) ?></p></li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>

<section class="land" id="fonctions" aria-labelledby="features-title">
    <h2 class="land__title" id="features-title">Ce que tu vas trouver</h2>
    <ul class="bento">
        <li class="bento__item bento__item--swipe" data-glow>
            <div class="bento__fan" aria-hidden="true"><?= $sleeve(0) ?><?= $sleeve(1) ?><?= $sleeve(2) ?></div>
            <div><h3 class="heading">Le swipe</h3><p>Des titres choisis selon tes goûts, avec un pourcentage de compatibilité.</p></div>
        </li>
        <li class="bento__item bento__item--mix" data-glow>
            <div class="bento__discs" aria-hidden="true"><span class="disc"></span><span class="disc"></span><span class="disc"></span></div>
            <div><h3 class="heading">Des mix rien que pour toi</h3><p>Mix du jour, mix par genre, découvertes de la semaine et radar des sorties.</p></div>
        </li>
        <li class="bento__item bento__item--player" data-glow>
            <canvas class="bento__wave" data-clip-wave="loop" aria-hidden="true"></canvas>
            <div><h3 class="heading">Un vrai lecteur</h3><p>File d'attente, fondu enchaîné, minuterie, et la musique continue d'une page à l'autre.</p></div>
        </li>
        <li class="bento__item bento__item--library" data-glow>
            <div class="bento__shelf" aria-hidden="true"><?php for ($i = 3; $i < 10; $i++): ?><?= $sleeve($i) ?><?php endfor; ?></div>
            <div><h3 class="heading">Ta bibliothèque</h3><p>Likes, playlists privées, albums enregistrés et historique, au même endroit.</p></div>
        </li>
        <li class="bento__item bento__item--friends" data-glow>
            <div class="bento__match" aria-hidden="true"><span class="bento__bubble">C</span><strong>87 %</strong><span class="bento__bubble">Y</span></div>
            <div><h3 class="heading">Tes amis</h3><p>Compare vos goûts, discute, envoie un titre et garde la flamme allumée.</p></div>
        </li>
        <li class="bento__item bento__item--badges" data-glow>
            <div class="bento__gold" aria-hidden="true"><span class="gold"></span><span class="gold"></span><span class="gold gold--locked"></span></div>
            <div><h3 class="heading">Défis et badges</h3><p>Un défi par jour, des niveaux à passer et des badges à gagner.</p></div>
        </li>
    </ul>
</section>

<section class="land promo" id="wrapped" aria-labelledby="wrapped-title">
    <div class="promo__text">
        <h2 class="land__title" id="wrapped-title">Ton année musicale, en images</h2>
        <p>Tes artistes, tes genres, ta personnalité musicale et même un quiz sur tes propres likes. À regarder quand tu veux, chaque mois et chaque année, puis à partager en image.</p>
        <a class="btn btn--primary" href="register.php">Créer le mien</a>
    </div>
    <div class="promo__cards" aria-hidden="true" data-glow>
        <?php foreach (['Top artiste', 'Mon genre n° 1', 'Mon année', 'Mon top 5'] as $i => $label): ?>
            <div class="promo__card genre-tile--<?= $i ?>" data-tilt><?php if (isset($demo[$i])): ?><img src="<?= e($big((string) $demo[$i]['cover_url'])) ?>" alt="" loading="lazy" width="200" height="200"><?php endif; ?><strong><?= e($label) ?></strong><span><?= date('Y') ?></span></div>
        <?php endforeach; ?>
    </div>
</section>

<section class="land" id="equipe" aria-labelledby="team-title">
    <div class="land__split">
        <h2 class="land__title" id="team-title">Qui sommes-nous ?</h2>
        <p class="land__lead">On est quatre, et on en avait assez des catalogues infinis et des playlists qui tournent en rond. Alors on a créé MusicSwipe : un geste simple, 30 secondes, et une vraie découverte. C'est un projet étudiant, fait avec beaucoup de musique dans les oreilles.</p>
    </div>
    <ul class="team">
        <?php foreach (TEAM as $i => $member): $photo = team_photo($member['file']); ?>
            <li class="team__member">
                <span class="team__photo team__photo--<?= $i ?>"><?php if ($photo !== null): ?><img src="<?= e($photo) ?>" alt="Photo de <?= e($member['name']) ?>" loading="lazy" width="320" height="320"><?php else: ?><span aria-hidden="true"><?= e(mb_substr($member['name'], 0, 1)) ?></span><?php endif; ?></span>
                <h3 class="heading"><?= e($member['name']) ?></h3>
                <?php if ($member['role'] !== ''): ?><p class="team__role"><?= e($member['role']) ?></p><?php endif; ?>
                <?php if ($member['text'] !== ''): ?><p class="text-small"><?= e($member['text']) ?></p><?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
</section>

<section class="land land__split" id="questions" aria-labelledby="faq-title">
    <h2 class="land__title" id="faq-title">Tes questions</h2>
    <div class="faq">
        <?php foreach ($questions as [$question, $answer]): ?>
            <details class="faq__item"><summary><?= e($question) ?></summary><p><?= e($answer) ?></p></details>
        <?php endforeach; ?>
    </div>
</section>

<section class="cta" aria-labelledby="cta-title">
    <?php if (count($wall) >= 12): ?>
        <div class="wall wall--cta" aria-hidden="true">
            <?php foreach (array_chunk($wall, 12) as $row): ?>
                <div class="wall__row" data-marquee>
                    <?php foreach (array_merge($row, $row) as $cover): ?>
                        <img src="<?= e($small((string) $cover)) ?>" alt="" loading="lazy" width="160" height="160">
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <h2 class="eq cta__title" id="cta-title" data-eq>Ton prochain coup de cœur t'attend</h2>
    <a class="btn btn--primary" href="register.php">Commencer à swiper</a>
</section>

<footer class="landing-foot">
    <nav aria-label="Liens de bas de page">
        <a href="#fonctions">Découvrir</a><a href="#equipe">Qui sommes-nous</a><a href="#questions">Questions</a><a href="register.php">Créer un compte</a><a href="login.php">Se connecter</a>
    </nav>
    <p class="text-small">Titres, images et extraits fournis par Deezer. Projet étudiant sans lien avec Deezer. © <?= date('Y') ?> MusicSwipe</p>
    <p class="eq landing-foot__name" data-eq>MusicSwipe</p>
</footer>
<?php require __DIR__ . '/includes/footer.php'; ?>
