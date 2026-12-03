<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/tokens.php';

header('Referrer-Policy: no-referrer'); // le jeton de l'URL ne doit pas fuiter
send_no_cache_headers();

$token = request_token();
$errors = [];
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirm  = is_string($_POST['password_confirm'] ?? null) ? $_POST['password_confirm'] : '';
    $errors = new_password_errors($password, $confirm);

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            // L'utilisateur concerné vient du jeton, jamais du formulaire
            $userId = consume_email_token($pdo, $token, 'reset');
            if ($userId !== null) {
                // Le lien reçu prouve que l'adresse est bonne ; session_version déconnecte les autres appareils
                $stmt = $pdo->prepare(
                    'UPDATE users SET password_hash = :hash, session_version = session_version + 1,
                            email_verified_at = COALESCE(email_verified_at, NOW())
                     WHERE id = :uid'
                );
                $stmt->execute(['hash' => password_hash($password, PASSWORD_DEFAULT), 'uid' => $userId]);
                invalidate_email_tokens($pdo, $userId, 'reset');
                invalidate_email_tokens($pdo, $userId, 'verify');
                $pdo->commit();
                logout_user();
                session_start();
                session_regenerate_id(true);
                $_SESSION['flash'] = 'Mot de passe modifié. Connecte-toi avec le nouveau.';
                redirect('login.php');
            }
            $pdo->rollBack();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('MusicSwipe réinitialisation : ' . $e->getMessage());
            $error = 'Une erreur est survenue. Réessaie dans un instant.';
        }
    }
}

$valid = $token !== '' && email_token_is_valid($pdo, $token, 'reset');

$pageTitle = 'Nouveau mot de passe';
$pageScripts = ['assets/js/forms.js'];
require __DIR__ . '/includes/header.php';
?>
<?php require __DIR__ . '/includes/auth_aside.php'; ?>
<section class="auth" aria-labelledby="auth-title">
    <a class="logo" href="index.php">
        <span class="logo__mark"><?= icon('logo', 24) ?></span>
        <span class="logo__text">MusicSwipe</span>
    </a>

    <h1 class="eq" id="auth-title" data-eq>Nouveau mot de passe</h1>

    <?php if ($error !== null): ?>
        <p class="alert alert--error" role="alert"><?= icon('alert', 20) ?><span><?= e($error) ?></span></p>
    <?php endif; ?>

    <?php if ($valid): ?>
        <form class="form" method="post" action="reset_password.php" data-loading-text="Enregistrement…">
            <?= csrf_field() ?>
            <input type="hidden" name="token" value="<?= e($token) ?>">
            <?= form_field('password', 'Nouveau mot de passe', 'password', '', $errors['password'] ?? null,
                'required minlength="8" maxlength="72" autocomplete="new-password"', '8 caractères minimum.') ?>
            <?= form_field('password_confirm', 'Confirmation du mot de passe', 'password', '', $errors['password_confirm'] ?? null,
                'required minlength="8" maxlength="72" autocomplete="new-password"') ?>
            <button class="btn btn--primary btn--block" type="submit">Enregistrer</button>
        </form>
    <?php else: ?>
        <p class="alert alert--error" role="alert"><?= icon('alert', 20) ?><span>Ce lien n'est plus valable. Il a peut-être expiré ou déjà servi.</span></p>
        <a class="btn btn--primary btn--block" href="forgot_password.php">Recevoir un nouveau lien</a>
    <?php endif; ?>

    <p class="link-row text-small"><a href="login.php">Retour à la connexion</a></p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
