<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/account_emails.php';

require_guest($pdo);

$email = (string) ($_SESSION['verify_email'] ?? '');
$status = $_SESSION['verify_status'] ?? null;
$fieldError = null;
unset($_SESSION['verify_status']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $status = null;
    $email = is_string($_POST['email'] ?? null) ? mb_strtolower(trim($_POST['email'])) : '';
    if ($email === '' || mb_strlen($email) > 255 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $fieldError = 'Saisis une adresse email valide.';
    } else {
        // Même réponse que le compte existe ou non, et envoi après la réponse
        $_SESSION['verify_email'] = $email;
        $_SESSION['verify_status'] = 'resent';
        redirect_then('resend_verification.php', fn () => send_account_email($pdo, 'verify', $email));
    }
}

$pageTitle = 'Confirme ton email';
$pageScripts = ['assets/js/forms.js'];
require __DIR__ . '/includes/header.php';
?>
<?php require __DIR__ . '/includes/auth_aside.php'; ?>
<section class="auth" aria-labelledby="auth-title">
    <a class="logo" href="index.php">
        <span class="logo__mark"><?= icon('logo', 24) ?></span>
        <span class="logo__text">MusicSwipe</span>
    </a>

    <div class="auth__intro">
        <h1 class="eq" id="auth-title" data-eq><?= $status === 'created' ? 'Merci de nous avoir choisis !' : 'Confirme ton email' ?></h1>
        <p class="text-secondary">Ouvre l'email de bienvenue et clique sur le bouton pour activer ton compte.</p>
    </div>

    <?php if ($status === 'created'): ?>
        <p class="alert alert--success" role="status"><?= icon('check', 20) ?><span>Email envoyé à <?= e($email) ?>. Pense à regarder dans tes spams.</span></p>
    <?php elseif ($status === 'resent'): ?>
        <p class="alert alert--success" role="status"><?= icon('check', 20) ?><span>Si un compte attend une confirmation, un email vient d'être envoyé. Attends une minute entre deux demandes.</span></p>
    <?php elseif ($status === 'failed'): ?>
        <p class="alert alert--error" role="alert"><?= icon('alert', 20) ?><span>Ton compte est créé, mais l'email n'a pas pu être envoyé. Réessaie dans un instant.</span></p>
    <?php endif; ?>

    <form class="form" method="post" action="resend_verification.php" data-loading-text="Envoi…">
        <?= csrf_field() ?>
        <?= form_field('email', 'Email', 'email', $email, $fieldError,
            'required maxlength="255" autocomplete="email" placeholder="ex. camelia@mail.fr"') ?>
        <button class="btn btn--secondary btn--block" type="submit"><?= $status === 'failed' ? 'Réessayer' : "Renvoyer l'email" ?></button>
    </form>

    <p class="link-row text-small"><a href="login.php">Retour à la connexion</a></p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
