<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/friends.php';

$userId = require_login();
$friendshipId = positive_int($_GET['id'] ?? null);

$friendship = null;
try {
    $friendship = $friendshipId > 0 ? get_friendship($pdo, $userId, $friendshipId) : null;
} catch (PDOException $e) {
    error_log('MusicSwipe chat : ' . $e->getMessage());
}
if ($friendship === null || $friendship['status'] !== 'accepted') {
    // Conversation d'un autre, inexistante ou bloquée : même réponse
    $_SESSION['friend_flash'] = [false, 'Conversation introuvable.'];
    redirect('amis.php');
}

$pageTitle = 'Discussion avec ' . $friendship['pseudo'];
$activeNav = 'amis';
$pageScripts = ['assets/js/chat.js'];
require __DIR__ . '/includes/header.php';
?>
<section class="chat" aria-labelledby="page-title" data-chat data-friendship="<?= $friendshipId ?>" data-today="<?= e(date('Y-m-d')) ?>">
    <header class="chat__header">
        <a class="icon-btn" href="amis.php" aria-label="Retour aux amis"><?= icon('chevronLeft', 24) ?></a>
        <?= avatar_html($friendship['pseudo'], $friendship['avatar_url']) ?>
        <h1 id="page-title" class="subtitle chat__name"><?= e($friendship['pseudo']) ?></h1>
        <button class="icon-btn" type="button" data-options aria-label="Options"><?= icon('more', 24) ?></button>
    </header>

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
        <label class="visually-hidden" for="chat-body">Message</label>
        <textarea class="field__input chat__input" id="chat-body" rows="1" maxlength="<?= MESSAGE_MAX_LENGTH ?>" placeholder="Message…" required data-body></textarea>
        <button class="chat__send" type="submit" aria-label="Envoyer"><?= icon('send', 20) ?></button>
    </form>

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
