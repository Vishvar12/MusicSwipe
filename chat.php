<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/friends.php';
require_once __DIR__ . '/includes/music.php';

$userId = require_login();
$friendshipId = positive_int($_GET['id'] ?? null);

$friendship = null;
$loadError = false;
try {
    $friendship = $friendshipId > 0 ? get_friendship($pdo, $userId, $friendshipId) : null;
} catch (PDOException $e) {
    error_log('MusicSwipe chat : ' . $e->getMessage());
    $loadError = true;
}
if ($friendship === null || $friendship['status'] !== 'accepted') {
    // Conversation d'un autre, inexistante ou bloquée : même réponse 404 (US-11), comme duo.php
    http_response_code($loadError ? 500 : 404);
    $pageTitle = 'Conversation introuvable';
    $activeNav = 'amis';
    require __DIR__ . '/includes/header.php';
    echo '<section class="feed" aria-labelledby="page-title"><h1 class="feed__title" id="page-title">Discussion</h1>',
        $loadError
            ? music_state('Impossible de charger la conversation', 'Vérifie ta connexion puis réessaie.', 'chat.php?id=' . $friendshipId, 'Réessayer', true)
            : music_state('Conversation introuvable', "Cette conversation n'existe pas ou n'est plus disponible.", 'amis.php', 'Retour aux amis', true),
        '</section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

try {
    mark_messages_read($pdo, $userId, $friendshipId); // avant la navigation : la pastille est à jour
} catch (PDOException $e) {
    error_log('MusicSwipe chat (lu) : ' . $e->getMessage());
}

$pageTitle = 'Discussion avec ' . $friendship['pseudo'];
$activeNav = 'amis';
$pageScripts = ['assets/js/chat.js'];
require __DIR__ . '/includes/header.php';
?>
<section class="chat" aria-labelledby="page-title" data-chat data-friendship="<?= $friendshipId ?>" data-today="<?= e(date('Y-m-d')) ?>">
    <header class="chat__header">
        <a class="icon-btn" href="amis.php" aria-label="Retour aux amis"><?= icon('chevronLeft', 24) ?></a>
        <span class="disc-avatar" data-beat><?= avatar_html($friendship['pseudo'], $friendship['avatar_url']) ?></span>
        <h1 id="page-title" class="chat__name"><?= e($friendship['pseudo']) ?></h1>
        <a class="btn btn--secondary btn--sm" href="duo.php?id=<?= $friendshipId ?>">Mix à deux</a>
        <span class="flame flame--big" data-flame hidden><span data-flame-icon aria-hidden="true">🔥</span> <span data-flame-count></span><span class="visually-hidden"> jours de flamme</span></span>
        <button class="icon-btn" type="button" data-options aria-label="Options"><?= icon('more', 24) ?></button>
    </header>
    <p class="text-small listening" data-listening hidden>♪ <span></span></p>

    <div class="streak" data-streak hidden>
        <div class="streak__today">
            <span class="streak__dot" data-mine>Toi</span>
            <span class="streak__dot" data-their><?= e($friendship['pseudo']) ?></span>
        </div>
        <p class="streak__text text-small" data-streak-text aria-live="polite"></p>
        <div class="streak__bar" aria-hidden="true"><span data-streak-fill></span></div>
        <p class="text-small text-secondary" data-streak-best></p>
    </div>

    <div class="chat__messages" data-messages tabindex="0" role="log" aria-label="Messages" aria-live="polite">
        <button class="btn btn--ghost btn--sm chat__older" type="button" data-older hidden>Messages précédents</button>
        <div class="chat__state" data-loading><span class="skeleton skeleton--line"></span><span class="skeleton skeleton--line-short"></span></div>
        <div class="chat__state" data-empty hidden>
            <span class="state-block__icon"><?= icon('users', 32) ?></span>
            <p class="text-secondary">Envoie le premier message !</p>
        </div>
        <div class="chat__state" data-error role="alert" hidden>
            <p>Impossible de charger les messages.</p>
            <button class="btn btn--secondary btn--sm" type="button" data-retry><?= icon('refresh', 18) ?><span>Réessayer</span></button>
        </div>
        <ol class="chat__list" data-list></ol>
        <p class="text-small text-secondary chat__seen" data-seen hidden>Vu</p>
    </div>

    <p class="field__error chat__error" data-send-error role="alert" hidden><?= icon('alert', 16) ?><span></span></p>
    <form class="chat__form" data-form>
        <button class="chat__sound" type="button" data-sound aria-label="Envoyer un son"><?= icon('music', 22) ?></button>
        <label class="visually-hidden" for="chat-body">Message</label>
        <textarea class="field__input chat__input" id="chat-body" rows="1" maxlength="<?= MESSAGE_MAX_LENGTH ?>" placeholder="Message…" required data-body></textarea>
        <button class="chat__send" type="submit" aria-label="Envoyer"><?= icon('send', 20) ?></button>
    </form>

    <dialog class="modal picker" data-picker aria-labelledby="picker-title">
        <h2 class="subtitle" id="picker-title">Envoie le son du jour</h2>
        <label class="visually-hidden" for="picker-q">Rechercher dans tes likes</label>
        <input class="field__input" id="picker-q" type="search" maxlength="100" placeholder="Rechercher dans tes likes" data-picker-q>
        <p class="text-secondary" data-picker-state role="status"></p>
        <a class="btn btn--primary" href="swipe.php" data-picker-empty hidden>Découvrir des morceaux</a>
        <button class="btn btn--secondary btn--sm" type="button" data-picker-retry hidden>Réessayer</button>
        <ul class="picker__list" data-picker-list></ul>
        <div class="modal__actions"><button class="btn btn--secondary" type="button" data-picker-close>Fermer</button></div>
    </dialog>

    <div class="celebrate" data-celebrate role="status" hidden>
        <span class="celebrate__flame" aria-hidden="true">🔥</span>
        <p class="celebrate__title" data-celebrate-title></p>
        <p data-celebrate-text></p>
    </div>

    <template data-reactions>
        <div class="reactions" role="group" aria-label="Réagir à ce son">
            <?php foreach (REACTIONS as $key => $emoji): ?><button class="reactions__btn" type="button" data-reaction="<?= e($key) ?>" aria-pressed="false" aria-label="<?= e(['love' => "J'adore", 'fire' => 'Ça chauffe', 'dance' => 'Ça donne envie de danser', 'wow' => 'Surprenant', 'laugh' => 'Drôle', 'meh' => 'Pas mon style'][$key]) ?>"><?= $emoji ?></button><?php endforeach; ?>
        </div>
    </template>
    <template data-icon-play><?= icon('play', 18) ?></template>
    <template data-icon-pause><?= icon('pause', 18) ?></template>
    <template data-icon-heart><?= icon('heart', 18) ?></template>
    <audio data-audio preload="none"></audio>

    <dialog class="modal" data-dialog aria-labelledby="options-title">
        <h2 class="subtitle" id="options-title"><?= e($friendship['pseudo']) ?></h2>
        <p class="text-secondary">Retirer cet ami supprime définitivement la conversation pour vous deux. Bloquer empêche aussi toute nouvelle demande.</p>
        <div class="modal__actions">
            <button class="btn btn--secondary" type="button" data-dialog-close>Annuler</button>
            <form method="post" action="amis.php">
                <?= csrf_field() ?>
                <input type="hidden" name="friendship_id" value="<?= $friendshipId ?>">
                <button class="btn btn--danger btn--block" type="submit" name="action" value="remove">Retirer</button>
            </form>
            <form method="post" action="amis.php">
                <?= csrf_field() ?>
                <input type="hidden" name="friendship_id" value="<?= $friendshipId ?>">
                <button class="btn btn--danger btn--block" type="submit" name="action" value="block">Bloquer</button>
            </form>
        </div>
    </dialog>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
