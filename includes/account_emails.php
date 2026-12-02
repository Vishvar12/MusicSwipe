<?php
declare(strict_types=1);

require_once __DIR__ . '/tokens.php';
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/email_templates.php';

/**
 * Envoie le lien de confirmation ('verify') ou de réinitialisation ('reset') au compte de cette adresse.
 * Le lien est construit avec APP_URL, jamais avec l'en-tête Host envoyé par le client.
 */
function send_account_email(PDO $pdo, string $purpose, string $email): bool
{
    try {
        $stmt = $pdo->prepare('SELECT id, email, pseudo, email_verified_at FROM users WHERE email = :email');
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();
        if ($user === false || ($purpose === 'verify' && $user['email_verified_at'] !== null)) {
            return false;
        }
        $token = create_email_token($pdo, (int) $user['id'], $purpose);
        if ($token === null) {
            return false; // limite d'envoi atteinte
        }
        $page = $purpose === 'verify' ? 'verify_email.php' : 'reset_password.php';
        $url = (defined('APP_URL') ? rtrim(APP_URL, '/') : '') . '/' . $page . '?token=' . $token;
        [$subject, $html, $text] = $purpose === 'verify'
            ? verify_email_template($user['pseudo'], $url)
            : reset_email_template($user['pseudo'], $url);

        // L'adresse vient de la base, pas du formulaire
        if (!send_email($user['email'], $subject, $html, $text)) {
            delete_email_token($pdo, $token);
            return false;
        }
        return true;
    } catch (PDOException $e) {
        error_log('MusicSwipe email compte : ' . $e->getMessage());
        return false;
    }
}
