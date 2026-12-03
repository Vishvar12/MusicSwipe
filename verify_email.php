<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/tokens.php';

header('Referrer-Policy: no-referrer'); // le jeton de l'URL ne doit pas fuiter
send_no_cache_headers();

$token = request_token();
$error = null;

// La confirmation se fait en POST : un antivirus de messagerie qui ouvre le lien ne consomme pas le jeton
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        $pdo->beginTransaction();
        $userId = consume_email_token($pdo, $token, 'verify');
        if ($userId !== null) {
            $stmt = $pdo->prepare('UPDATE users SET email_verified_at = COALESCE(email_verified_at, NOW()) WHERE id = :uid');
            $stmt->execute(['uid' => $userId]);
            $pdo->commit();
            $_SESSION['flash'] = 'Email confirmé, merci ! Tu peux te connecter.';
            unset($_SESSION['verify_email']);
            redirect('login.php');
        }
        $pdo->rollBack();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('MusicSwipe confirmation : ' . $e->getMessage());
        $error = 'Une erreur est survenue. Réessaie dans un instant.';
    }
}

$valid = $token !== '' && email_token_is_valid($pdo, $token, 'verify');

$pageTitle = 'Confirmer mon email';
$pageScripts = ['assets/js/forms.js'];
require __DIR__ . '/includes/header.php';
?>
<?php require __DIR__ . '/includes/auth_aside.php'; ?>
<section class="auth" aria-labelledby="auth-title">
    <a class="logo" href="index.php">
        <span class="logo__mark"><?= icon('logo', 24) ?></span>
        <span class="logo__text">MusicSwipe</span>
    </a>

    <h1 class="eq" id="auth-title" data-eq>Confirme ton email</h1>

    <?php if ($error !== null): ?>
        <p class="alert alert--error" role="alert"><?= icon('alert', 20) ?><span><?= e($error) ?></span></p>
    <?php endif; ?>

    <?php if ($valid): ?>
        <p class="text-secondary">Plus qu'un clic pour activer ton compte MusicSwipe.</p>
        <form class="form" method="post" action="verify_email.php" data-loading-text="Confirmation…">
            <?= csrf_field() ?>
            <input type="hidden" name="token" value="<?= e($token) ?>">
            <button class="btn btn--primary btn--block" type="submit">Confirmer mon email</button>
        </form>
    <?php else: ?>
        <p class="alert alert--error" role="alert"><?= icon('alert', 20) ?><span>Ce lien n'est plus valable. Il a peut-être expiré ou déjà servi.</span></p>
        <a class="btn btn--primary btn--block" href="resend_verification.php">Recevoir un nouveau lien</a>
    <?php endif; ?>

    <p class="link-row text-small"><a href="login.php">Retour à la connexion</a></p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
