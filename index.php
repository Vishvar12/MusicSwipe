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
$pageScripts = ['assets/js/landing.js'];
$big = static fn (string $url): string => str_replace('/1000x1000-', '/500x500-', $url);
$steps = [
    ['Choisis tes genres', 'Pop, rap, électro… On part de ce que tu aimes déjà.'],
    ['Écoute et swipe', '30 secondes par titre. À droite tu likes, à gauche tu passes.'],
    ['Retrouve tout', 'Chaque coup de cœur arrive dans « Mes likes », prêt à être réécouté.'],
];
$features = [
    ['cards', 'Le swipe', 'Des titres choisis selon tes goûts, avec un pourcentage de compatibilité.'],
    ['shuffle', 'Des mix rien que pour toi', 'Mix du jour, mix par genre, découvertes de la semaine et radar des sorties.'],
    ['music', 'Un vrai lecteur', "File d'attente, fondu enchaîné, minuterie, et la musique continue d'une page à l'autre."],
    ['list', 'Ta bibliothèque', 'Likes, playlists privées, albums enregistrés et historique, au même endroit.'],
    ['users', 'Tes amis', 'Compare vos goûts, discute, envoie un titre et garde la flamme allumée.'],
    ['star', 'Défis et badges', 'Un défi par jour, des niveaux à passer et des badges à gagner.'],
];
$questions = [
    ["C'est gratuit ?", 'Oui. Pas de paiement, pas d\'abonnement.'],
    ['Pourquoi des extraits de 30 secondes ?', 'Les titres viennent de Deezer, qui fournit gratuitement des extraits. C\'est assez pour savoir si un morceau te plaît.'],
    ['Qui voit mes likes et mon historique ?', 'Ton historique, tes playlists et tes recherches ne sont visibles que par toi. Tes amis voient vos goûts en commun seulement si tu l\'as autorisé.'],
    ['Ça marche sur téléphone ?', 'Oui, MusicSwipe est pensé pour le téléphone et fonctionne aussi sur ordinateur.'],
];
require __DIR__ . '/includes/header.php';
?>
<?php if (count($wall) >= 12): ?>
    <div class="wall wall--top" aria-hidden="true">
        <?php foreach (array_chunk($wall, 12) as $row): ?>
            <div class="wall__row">
                <?php foreach (array_merge($row, $row) as $cover): ?>
                    <img src="<?= e(str_replace('/1000x1000-', '/250x250-', $cover)) ?>" alt="" width="160" height="160">
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<header class="landing-bar">
    <a class="logo" href="index.php">
        <span class="logo__mark"><?= icon('music', 20) ?></span>
        <span class="logo__text">MusicSwipe</span>
    </a>
    <nav class="landing-bar__nav" aria-label="Sections de la page">
        <a href="#fonctions">Découvrir</a>
        <a href="#wrapped">Wrapped</a>
        <a href="#equipe">Qui sommes-nous</a>
        <a href="#questions">Questions</a>
    </nav>
    <a class="btn btn--primary btn--sm" href="login.php">Se connecter</a>
</header>
<section class="home" aria-labelledby="home-title">

    <div class="home__intro">
        <h1 class="home__title" id="home-title">Et si tu découvrais ta prochaine musique préférée en un swipe ?</h1>
        <p class="text-secondary">
            Écoute 30 secondes, swipe à droite si tu aimes : tes coups de cœur arrivent
            automatiquement dans « Mes likes ».
        </p>
        <ul class="home__benefits">
            <li class="home__benefit">
                <span class="home__benefit-icon"><?= icon('play', 18) ?></span>
                <span>Des extraits de 30 s, un seul à la fois</span>
            </li>
            <li class="home__benefit">
                <span class="home__benefit-icon"><?= icon('heart', 18) ?></span>
                <span>J'aime ou je passe, en un geste</span>
            </li>
            <li class="home__benefit">
                <span class="home__benefit-icon"><?= icon('list', 18) ?></span>
                <span>Ta playlist triée, filtrée et annotée</span>
            </li>
        </ul>
    </div>

    <div class="home__actions">
        <a class="btn btn--primary btn--block" href="register.php">Commencer à swiper</a>
        <a class="btn btn--secondary btn--block" href="login.php">J'ai déjà un compte</a>
    </div>

    <?php if (count($demo) >= 3): ?>
        <div class="demo" data-demo role="group" aria-label="Essaie le swipe">
            <div class="demo__deck" data-demo-deck>
                <?php foreach ($demo as $track): ?>
                    <article class="demo__card" data-demo-card>
                        <span class="demo__icon"><?= icon('music', 56) ?></span>
                        <img src="<?= e($big((string) $track['cover_url'])) ?>" alt="" width="500" height="500" draggable="false">
                        <div class="demo__text">
                            <span class="badge"><?= e($track['genre']) ?></span>
                            <strong><?= e($track['title']) ?></strong>
                            <span><?= e($track['artist']) ?></span>
                        </div>
                    </article>
                <?php endforeach; ?>
                <div class="demo__end" data-demo-end hidden>
                    <p class="subtitle">Tu as tout compris !</p>
                    <a class="btn btn--primary" href="register.php">Continuer avec le son</a>
                    <button class="btn btn--ghost" type="button" data-demo-again>Recommencer</button>
                </div>
            </div>
            <div class="demo__actions">
                <button class="swipe-btn swipe-btn--dislike" type="button" data-demo-choice="pass" aria-label="Passer"><?= icon('x', 28) ?></button>
                <p class="text-secondary" data-demo-status role="status">À toi de jouer</p>
                <button class="swipe-btn swipe-btn--like" type="button" data-demo-choice="like" aria-label="J'aime"><?= icon('heart', 28) ?></button>
            </div>
        </div>
    <?php endif; ?>
</section>

<section class="land" aria-labelledby="steps-title" data-reveal>
    <h2 class="land__title" id="steps-title">Trois gestes, et c'est parti</h2>
    <ol class="steps">
        <?php foreach ($steps as $i => [$title, $text]): ?>
            <li class="steps__item"><span class="steps__number" aria-hidden="true"><?= $i + 1 ?></span><h3 class="subtitle"><?= e($title) ?></h3><p class="text-secondary"><?= e($text) ?></p></li>
        <?php endforeach; ?>
    </ol>
</section>

<section class="land" id="fonctions" aria-labelledby="features-title" data-reveal>
    <h2 class="land__title" id="features-title">Ce que tu vas trouver</h2>
    <ul class="features">
        <?php foreach ($features as $i => [$name, $title, $text]): ?>
            <li class="features__item genre-tile--<?= $i ?>"><span class="features__icon"><?= icon($name, 24) ?></span><h3 class="subtitle"><?= e($title) ?></h3><p><?= e($text) ?></p></li>
        <?php endforeach; ?>
    </ul>
    <?php if ($genres): ?>
        <ul class="tags" aria-label="Quelques genres à découvrir">
            <?php foreach ($genres as $genre): ?><li><?= e((string) $genre) ?></li><?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<section class="land promo" id="wrapped" aria-labelledby="wrapped-title" data-reveal>
    <div>
        <p class="text-small hero__label">TON WRAPPED</p>
        <h2 class="land__title" id="wrapped-title">Ton année musicale, en images</h2>
        <p>Tes artistes, tes genres, ta personnalité musicale et même un quiz sur tes propres likes. À regarder quand tu veux, chaque mois et chaque année, puis à partager en image.</p>
        <a class="btn btn--primary" href="register.php">Créer le mien</a>
    </div>
    <div class="promo__cards" aria-hidden="true">
        <?php foreach (['Top artiste', 'Mon genre n° 1', 'Mon année'] as $i => $label): ?>
            <div class="promo__card genre-tile--<?= $i ?>"><?php if (isset($demo[$i])): ?><img src="<?= e($big((string) $demo[$i]['cover_url'])) ?>" alt="" loading="lazy" width="200" height="200"><?php endif; ?><strong><?= e($label) ?></strong><span>2026</span></div>
        <?php endforeach; ?>
    </div>
</section>

<section class="land" id="equipe" aria-labelledby="team-title" data-reveal>
    <h2 class="land__title" id="team-title">Qui sommes-nous ?</h2>
    <p class="land__lead">On est quatre, et on en avait assez des catalogues infinis et des playlists qui tournent en rond. Alors on a créé MusicSwipe : un geste simple, 30 secondes, et une vraie découverte. C'est un projet étudiant, fait avec beaucoup de musique dans les oreilles.</p>
    <ul class="team">
        <?php foreach (TEAM as $i => $member): $photo = team_photo($member['file']); ?>
            <li class="team__member">
                <span class="team__photo genre-tile--<?= $i ?>"><?php if ($photo !== null): ?><img src="<?= e($photo) ?>" alt="Photo de <?= e($member['name']) ?>" loading="lazy" width="320" height="320"><?php else: ?><span aria-hidden="true"><?= e(mb_substr($member['name'], 0, 1)) ?></span><?php endif; ?></span>
                <h3 class="subtitle"><?= e($member['name']) ?></h3>
                <?php if ($member['role'] !== ''): ?><p class="team__role"><?= e($member['role']) ?></p><?php endif; ?>
                <?php if ($member['text'] !== ''): ?><p class="text-small text-secondary"><?= e($member['text']) ?></p><?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
</section>

<section class="land" id="questions" aria-labelledby="faq-title" data-reveal>
    <h2 class="land__title" id="faq-title">Tes questions</h2>
    <div class="faq">
        <?php foreach ($questions as [$question, $answer]): ?>
            <details class="faq__item"><summary><?= e($question) ?></summary><p class="text-secondary"><?= e($answer) ?></p></details>
        <?php endforeach; ?>
    </div>
</section>

<section class="land cta" aria-labelledby="cta-title" data-reveal>
    <h2 class="land__title" id="cta-title">Ton prochain coup de cœur t'attend</h2>
    <a class="btn btn--primary" href="register.php">Commencer à swiper</a>
</section>

<footer class="landing-foot">
    <span class="logo"><span class="logo__mark"><?= icon('music', 20) ?></span><span class="logo__text">MusicSwipe</span></span>
    <nav aria-label="Liens de bas de page">
        <a href="#fonctions">Découvrir</a><a href="#equipe">Qui sommes-nous</a><a href="#questions">Questions</a><a href="register.php">Créer un compte</a><a href="login.php">Se connecter</a>
    </nav>
    <p class="text-small text-secondary">Titres, images et extraits fournis par Deezer. Projet étudiant sans lien avec Deezer. © <?= date('Y') ?> MusicSwipe</p>
</footer>
<?php require __DIR__ . '/includes/footer.php'; ?>
