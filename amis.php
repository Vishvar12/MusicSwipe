<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/friends.php';
require_once __DIR__ . '/includes/wrapped.php';
require_once __DIR__ . '/includes/discover.php';

$userId = require_login();

// --- Actions : identité tirée de la session, appartenance vérifiée dans chaque requête ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    try {
        if ($action === 'request') {
            $tries = array_filter((array) ($_SESSION['friend_tries'] ?? []), static fn ($t): bool => $t > time() - 3600);
            if (count($tries) >= FRIEND_CODE_TRIES_PER_HOUR) {
                $result = [false, 'Trop de tentatives. Réessaie plus tard.'];
            } else {
                $tries[] = time();
                $_SESSION['friend_tries'] = array_values($tries);
                $result = request_friend($pdo, $userId, is_string($_POST['code'] ?? null) ? $_POST['code'] : '');
            }
        } else {
            $result = friend_action($pdo, $userId, positive_int($_POST['friendship_id'] ?? null), $action);
        }
    } catch (PDOException $e) {
        error_log('MusicSwipe amis : ' . $e->getMessage());
        $result = [false, 'Une erreur est survenue. Réessaie dans un instant.'];
    }
    $_SESSION['friend_flash'] = $result;
    redirect('amis.php');
}

[$flashOk, $flash] = $_SESSION['friend_flash'] ?? [true, null];
unset($_SESSION['friend_flash']);

$loadError = false;
$received = $sent = $friends = $blocked = [];
$compatibilities = [];
$code = $state = '';
try {
    $code = get_friend_code($pdo, $userId);
    $all = list_friendships($pdo, $userId);
    $state = friends_state($all);
    $compatibilities = friend_compatibilities($pdo, $userId);
    foreach ($all as $row) {
        if ($row['status'] === 'accepted') {
            $friends[] = $row;
        } elseif ($row['status'] === 'pending') {
            if ((int) $row['requested_by'] === $userId) {
                $sent[] = $row;
            } else {
                $received[] = $row;
            }
        } elseif ((int) $row['blocked_by'] === $userId) {
            $blocked[] = $row;
        }
    }
} catch (PDOException $e) {
    error_log('MusicSwipe amis (lecture) : ' . $e->getMessage());
    $loadError = true;
}

/** Bouton d'action (formulaire POST protégé par CSRF). */
$button = static function (int $id, string $action, string $label, string $class): string {
    return '<form method="post" action="amis.php">' . csrf_field()
        . '<input type="hidden" name="action" value="' . e($action) . '">'
        . '<input type="hidden" name="friendship_id" value="' . $id . '">'
        . '<button class="btn btn--sm ' . e($class) . '" type="submit">' . e($label) . '</button></form>';
};

$pageTitle = 'Amis';
$activeNav = 'amis';
$pageScripts = ['assets/js/amis.js', 'assets/js/forms.js'];
require __DIR__ . '/includes/header.php';
?>
<section class="friends" aria-labelledby="page-title" data-friends data-state="<?= e($state) ?>">
    <h1 id="page-title" class="eq" data-eq>Amis</h1>

    <?php if ($flash !== null): ?>
        <p class="alert alert--<?= $flashOk ? 'success' : 'error' ?>" role="<?= $flashOk ? 'status' : 'alert' ?>">
            <?= icon($flashOk ? 'check' : 'alert', 20) ?><span><?= e($flash) ?></span>
        </p>
    <?php endif; ?>

    <?php if ($loadError): ?>
        <div class="state-block" role="alert">
            <span class="state-block__icon state-block__icon--error"><?= icon('alert', 32) ?></span>
            <h2 class="subtitle">Impossible de charger tes amis</h2>
            <p class="text-secondary">Vérifie ta connexion puis réessaie.</p>
            <a class="btn btn--secondary" href="amis.php"><?= icon('refresh', 18) ?><span>Réessayer</span></a>
        </div>
    <?php else: ?>
        <div class="friends__add">
            <div class="friend-code" data-tilt>
                <p>Ton code ami</p>
                <p class="friend-code__value" data-friend-code><?= e($code) ?></p>
                <button class="btn btn--sm" type="button" data-copy hidden>Copier</button>
                <p class="visually-hidden" role="status" data-copy-status></p>
            </div>
            <form class="form" method="post" action="amis.php" data-loading-text="Envoi…">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="request">
                <?= form_field('code', "Code d'un ami", 'text', '', null,
                    'required maxlength="11" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="ex. VISH-7K2Q"') ?>
                <button class="btn btn--primary btn--block" type="submit">Ajouter</button>
            </form>
        </div>

        <?php if ($received): ?>
            <section class="friends__section" aria-labelledby="received-title">
                <h2 class="subtitle" id="received-title">Demandes reçues</h2>
                <ul class="friends__list">
                    <?php foreach ($received as $row): ?>
                        <li class="friend-row">
                            <span class="disc-avatar"><?= avatar_html($row['pseudo'], $row['avatar_url']) ?></span>
                            <p class="friend-row__name"><?= e($row['pseudo']) ?></p>
                            <div class="friend-row__actions">
                                <?= $button((int) $row['id'], 'accept', 'Accepter', 'btn--primary') ?>
                                <?= $button((int) $row['id'], 'decline', 'Refuser', 'btn--secondary') ?>
                                <?= $button((int) $row['id'], 'block', 'Bloquer', 'btn--ghost') ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>

        <?php $duos = array_filter($friends, static fn (array $row): bool => isset($compatibilities[(int) $row['id']])); ?>
        <?php if ($duos): ?>
            <section class="friends__section" aria-labelledby="duo-title">
                <h2 class="subtitle" id="duo-title">Mix à deux</h2>
                <ul class="mix-grid"><?php $color = 0; foreach ($duos as $row): ?><?= mix_card('duo.php?id=' . (int) $row['id'], 'Toi + ' . $row['pseudo'], 'Vos goûts mélangés', $color++) ?><?php endforeach; ?></ul>
            </section>
        <?php endif; ?>
        <section class="friends__section" aria-labelledby="friends-title">
            <h2 class="subtitle" id="friends-title">Mes amis</h2>
            <?php if (!$friends): ?>
                <div class="state-block">
                    <span class="state-block__icon"><?= icon('users', 32) ?></span>
                    <h3 class="subtitle">Pas encore d'amis ici</h3>
                    <p class="text-secondary">Partage ton code ou saisis celui d'un ami pour discuter.</p>
                </div>
            <?php else: ?>
                <ul class="friends__list">
                    <?php foreach ($friends as $row):
                        $unread = (int) $row['unread'];
                        $preview = $row['last_id'] === null ? 'Dites-vous bonjour !'
                            : ((int) $row['last_sender'] === $userId ? 'Toi : ' : '') . ($row['last_track'] !== null ? '♪ ' . $row['last_track'] : ($row['last_body'] ?? '♪ Son indisponible'));
                        $streak = streak_view($row['last_day'] === null && $row['low_day'] === null && $row['high_day'] === null ? null : $row,
                            (int) $row['user_low'] === $userId);
                        ?>
                        <li>
                            <a class="friend-row friend-row--link<?= $unread > 0 ? ' is-unread' : '' ?>" href="chat.php?id=<?= (int) $row['id'] ?>">
                                <span class="disc-avatar<?= $row['listening'] !== null ? ' is-spinning' : '' ?>"><?= avatar_html($row['pseudo'], $row['avatar_url']) ?></span>
                                <span class="friend-row__text">
                                    <span class="friend-row__name"><?= e($row['pseudo']) ?></span>
                                    <span class="friend-row__preview text-small"><?= e($preview) ?></span>
                                    <?php if ($row['listening'] !== null): ?><span class="listening text-small">♪ Écoute <?= e($row['listening']) ?></span><?php endif; ?>
                                    <?php if (isset($compatibilities[(int) $row['id']])): ?>
                                        <span class="compat text-small">♥ <?= $compatibilities[(int) $row['id']]['percent'] ?> % compatibles · <?= $compatibilities[(int) $row['id']]['common'] ?> en commun</span>
                                    <?php endif; ?>
                                    <?php if ($streak['danger']): ?>
                                        <span class="flame-hint flame-hint--danger text-small">⏳ Flamme en danger</span>
                                    <?php elseif ($streak['their_today'] && !$streak['mine_today']): ?>
                                        <span class="flame-hint text-small">♪ À toi d'envoyer un son !</span>
                                    <?php endif; ?>
                                </span>
                                <?php if ($streak['visible']): ?>
                                    <span class="flame<?= $streak['danger'] ? ' flame--danger' : '' ?>"><span aria-hidden="true"><?= $streak['danger'] ? '⏳' : '🔥' ?></span> <?= $streak['count'] ?><span class="visually-hidden"> jours de flamme</span></span>
                                <?php endif; ?>
                                <?php if ($unread > 0): ?>
                                    <span class="count-badge"><?= $unread > 99 ? '99+' : $unread ?><span class="visually-hidden"> non lus</span></span>
                                <?php endif; ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <?php if ($sent): ?>
            <section class="friends__section" aria-labelledby="sent-title">
                <h2 class="subtitle" id="sent-title">Demandes envoyées</h2>
                <ul class="friends__list">
                    <?php foreach ($sent as $row): ?>
                        <li class="friend-row">
                            <span class="disc-avatar"><?= avatar_html($row['pseudo'], null) ?></span>
                            <p class="friend-row__name"><?= e($row['pseudo']) ?></p>
                            <div class="friend-row__actions"><?= $button((int) $row['id'], 'cancel', 'Annuler', 'btn--secondary') ?></div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>

        <?php if ($blocked): ?>
            <section class="friends__section" aria-labelledby="blocked-title">
                <h2 class="subtitle" id="blocked-title">Comptes bloqués</h2>
                <ul class="friends__list">
                    <?php foreach ($blocked as $row): ?>
                        <li class="friend-row">
                            <span class="disc-avatar"><?= avatar_html($row['pseudo'], null) ?></span>
                            <p class="friend-row__name"><?= e($row['pseudo']) ?></p>
                            <div class="friend-row__actions"><?= $button((int) $row['id'], 'unblock', 'Débloquer', 'btn--secondary') ?></div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
