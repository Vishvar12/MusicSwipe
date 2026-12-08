<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/describe.php';

$userId = require_login();
$loadError = false;
$error = null;
$genres = $tracks = [];
$criteria = ['q' => '', 'genre' => 0, 'decade' => 0, 'known' => '', 'source' => '', 'size' => 20, 'unknown' => false];
$asked = isset($_GET['q']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); // avant tout calcul (revue T35)
}
try {
    $genres = get_choosable_genres($pdo);
    $criteria = describe_criteria($_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET, $genres);
    $asked = $asked || $_SERVER['REQUEST_METHOD'] === 'POST';
    $tracks = $asked && !$criteria['unknown'] ? describe_tracks($pdo, $userId, $criteria) : [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Playlist et titres enregistrés ensemble : rien de partiel en cas d'erreur (revue T35)
        $pdo->beginTransaction();
        $id = $tracks ? create_playlist($pdo, $userId, mb_substr(describe_label($criteria, $genres), 0, PLAYLIST_NAME_MAX)) : null;
        foreach ($id !== null ? $tracks : [] as $track) {
            add_to_playlist($pdo, $userId, $id, (int) $track['id']);
        }
        $pdo->commit();
        if ($id !== null) {
            $_SESSION['flash'] = 'Playlist enregistrée';
            redirect('playlist.php?id=' . $id);
        }
        $error = $tracks ? 'Tu as déjà ' . PLAYLISTS_MAX . ' playlists, le maximum.' : 'Aucun titre à enregistrer.';
    }
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('MusicSwipe decris : ' . $e->getMessage());
    $loadError = true;
}
$label = describe_label($criteria, $genres);
$options = static function (array $choices, string|int $selected): string {
    $html = '';
    foreach ($choices as $value => $text) {
        $html .= '<option value="' . e((string) $value) . '"' . ((string) $value === (string) $selected ? ' selected' : '') . '>' . e((string) $text) . '</option>';
    }
    return $html;
};
$fields = ['genre' => ['Genre', [0 => 'Tous les genres'] + array_column($genres, 'name', 'id')], 'decade' => ['Époque', [0 => 'Toutes'] + DECADES],
    'known' => ['Envie', DESCRIBE_KNOWN], 'source' => ['Piocher dans', DESCRIBE_SOURCES], 'size' => ['Nombre de titres', array_combine(DESCRIBE_SIZES, DESCRIBE_SIZES)]];

$pageTitle = 'Décris ta playlist';
$activeNav = 'accueil';
$pageScripts = MUSIC_SCRIPTS;
require __DIR__ . '/includes/header.php';
?>
<section class="feed" aria-labelledby="page-title" data-music>
    <h1 class="eq feed__title" id="page-title" data-eq>Décris ta playlist</h1>
    <?php if ($loadError): ?>
        <?= music_state('Impossible de créer ta playlist', 'Vérifie ta connexion puis réessaie.', 'decris.php', 'Réessayer', true) ?>
    <?php else: ?>
        <form class="describe" method="get" action="decris.php">
            <div class="describe__text">
                <label class="field__label" for="describe-q">Ton envie, en quelques mots</label>
                <input class="field__input" id="describe-q" name="q" type="text" maxlength="<?= DESCRIBE_MAX_LENGTH ?>" value="<?= e($criteria['q']) ?>" autocomplete="off" placeholder="ex. rap des années 2000, des pépites">
            </div>
            <?php foreach ($fields as $name => [$title, $choices]): ?>
                <div><label class="field__label" for="describe-<?= $name ?>"><?= e($title) ?></label>
                    <select class="field__input" id="describe-<?= $name ?>" name="<?= $name ?>"><?= $options($choices, $criteria[$name]) ?></select></div>
            <?php endforeach; ?>
            <button class="btn btn--primary" type="submit">Créer</button>
        </form>
        <p class="text-small text-secondary">Les mots reconnus remplissent les choix tout seuls. Change un choix puis relance.</p>
        <?php if ($error !== null): ?><p class="alert alert--error" role="alert"><?= icon('alert', 20) ?><span><?= e($error) ?></span></p><?php endif; ?>
        <?php if ($asked && $criteria['unknown']): ?>
            <?= music_state('On n\'a pas reconnu ton envie', 'Essaie un genre (rap, jazz…), une époque (années 80) ou le mot « pépites ».', 'decris.php', 'Recommencer') ?>
        <?php elseif ($asked && !$tracks): ?>
            <?= music_state('Aucun titre trouvé', 'Aucun morceau du catalogue ne correspond. Élargis tes choix.', 'decris.php', 'Recommencer') ?>
        <?php elseif ($tracks): ?>
            <div class="describe__result">
                <div><h2 class="subtitle"><?= e($label) ?></h2><p class="text-secondary"><?= count($tracks) ?> titre<?= count($tracks) > 1 ? 's' : '' ?></p></div>
                <div class="hero__actions">
                    <button class="btn btn--primary" type="button" data-play-first><?= icon('play', 18) ?><span>Écouter</span></button>
                    <form method="post" action="decris.php">
                        <?= csrf_field() ?>
                        <?php foreach (['q', 'genre', 'decade', 'known', 'source', 'size'] as $name): ?><input type="hidden" name="<?= $name ?>" value="<?= e((string) $criteria[$name]) ?>"><?php endforeach; ?>
                        <button class="btn btn--secondary" type="submit"><?= icon('plus', 18) ?><span>Enregistrer la playlist</span></button>
                    </form>
                </div>
            </div>
            <?= music_lines($tracks) ?>
        <?php endif; ?>
    <?php endif; ?>
    <?php require __DIR__ . '/includes/miniplayer.php'; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
