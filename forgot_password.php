<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/account_emails.php';

require_guest($pdo);

$email = '';
$fieldError = null;
$sent = !empty($_SESSION['reset_requested']);
unset($_SESSION['reset_requested']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = is_string($_POST['email'] ?? null) ? mb_strtolower(trim($_POST['email'])) : '';
    if ($email === '' || mb_strlen($email) > 255 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $fieldError = 'Saisis une adresse email valide.';
    } else {
        // Même réponse que le compte existe ou non, et envoi après la réponse
        $_SESSION['reset_requested'] = true;
        redirect_then('forgot_password.php', fn () => send_account_email($pdo, 'reset', $email));
    }
}

$pageTitle = 'Mot de passe oublié';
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
        <h1 class="eq" id="auth-title" data-eq>Mot de passe oublié ?</h1>
        <p class="text-secondary">Saisis ton email : on t'envoie un lien pour en choisir un nouveau.</p>
    </div>

    <?php if ($sent): ?>
        <p class="alert alert--success" role="status"><?= icon('check', 20) ?><span>Si un compte existe avec cet email, un lien vient d'être envoyé. Pense à regarder dans tes spams.</span></p>
    <?php endif; ?>

    <form class="form" method="post" action="forgot_password.php" data-loading-text="Envoi…">
        <?= csrf_field() ?>
        <?= form_field('email', 'Email', 'email', $email, $fieldError,
            'required maxlength="255" autocomplete="email" placeholder="ex. camelia@mail.fr"') ?>
        <button class="btn btn--primary btn--block" type="submit">Recevoir le lien</button>
    </form>

    <p class="link-row text-small"><a href="login.php">Retour à la connexion</a></p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
