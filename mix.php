<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/discover.php';

/** Sélections : mix.php?type=semaine|mois|oublies|supers|ecoutes|artistes, mix.php?type=similaires&artist=ID, mix.php?type=genre&genre=ID ou mix.php?type=epoque&d=1980 */
$userId = require_login();
$type = is_string($_GET['type'] ?? null) ? $_GET['type'] : '';
$artistId = positive_int64($_GET['artist'] ?? null);
$similar = $type === 'similaires' && $artistId > 0;
$genreId = $type === 'genre' ? positive_int($_GET['genre'] ?? null) : 0;
$decade = $type === 'epoque' && is_string($_GET['d'] ?? null) && isset(DECADES[(int) $_GET['d']]) ? (int) $_GET['d'] : 0;
$notFound = !$similar && $genreId + $decade === 0 && !isset(MIXES[$type]);
[$title, $text] = $similar ? ['Titres similaires', 'Dans le même esprit que le morceau choisi.'] : (MIXES[$type] ?? ['Sélection introuvable', '']);
$loadError = false;
$tracks = [];
if (!$notFound) {
    try {
        if ($genreId > 0) {
            $stmt = $pdo->prepare('SELECT name FROM genres WHERE id = :id');
            $stmt->execute(['id' => $genreId]);
            $name = $stmt->fetchColumn();
            $notFound = $name === false;
            [$title, $text] = $notFound ? [$title, ''] : ['Mix ' . $name, 'Tes likes et les titres à découvrir du genre. Nouveau chaque jour.'];
        }
        if ($decade > 0) {
            [$title, $text] = [DECADES[$decade], 'Les titres marquants de cette époque. Nouvelle sélection chaque jour.'];
        }
        $tracks = match (true) {
            $notFound    => [],
            $genreId > 0 => genre_mix($pdo, $userId, $genreId),
            $decade > 0  => decade_mix($pdo, $userId, $decade),
            $similar     => similar_tracks($pdo, $userId, $artistId, 40),
            default      => mix_tracks($pdo, $userId, $type),
        };
    } catch (PDOException $e) {
        error_log('MusicSwipe mix : ' . $e->getMessage());
        $loadError = true;
    }
}
if ($notFound) {
    http_response_code(404);
}

$pageTitle = $title;
$activeNav = in_array($type, SMART_MIXES, true) ? 'likes' : 'accueil';
$pageScripts = MUSIC_SCRIPTS;
require __DIR__ . '/includes/header.php';
?>
<section class="feed" aria-labelledby="page-title" data-music>
    <?php if ($notFound || $loadError): ?>
        <h1 id="page-title" class="visually-hidden"><?= e($title) ?></h1>
        <?= $loadError ? music_state('Impossible de charger cette sélection', 'Vérifie ta connexion puis réessaie.', 'mix.php?' . http_build_query(['type' => $type] + array_filter(['genre' => $genreId, 'd' => $decade])), 'Réessayer', true)
            : music_state('Sélection introuvable', "Cette page n'existe pas.", 'accueil.php', "Retour à l'accueil", true) ?>
    <?php else: ?>
        <header class="hero">
            <?php if ($tracks): ?><div class="hero__covers" aria-hidden="true">
                <?php foreach (array_slice($tracks, 0, 4) as $track): ?><?= cover_html(small_cover((string) $track['cover'])) ?><?php endforeach; ?>
            </div><?php endif; ?>
            <div class="hero__text">
                <p class="text-small hero__label">POUR TOI</p>
                <h1 id="page-title"><?= e($title) ?></h1>
                <p class="text-secondary"><?= e($text) ?></p>
                <?php if ($tracks): ?><div class="hero__actions"><button class="btn btn--primary" type="button" data-play-first><?= icon('play', 18) ?><span>Écouter</span></button></div><?php endif; ?>
            </div>
        </header>
        <?= $tracks ? music_lines($tracks) : music_state('Rien ici pour le moment', 'Like et écoute des titres : cette sélection se remplira toute seule.', 'swipe.php', 'Découvrir des titres') ?>
    <?php endif; ?>
    <?php require __DIR__ . '/includes/miniplayer.php'; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
