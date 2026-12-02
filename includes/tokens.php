<?php
declare(strict_types=1);

/**
 * Jetons à usage unique envoyés par email. Seul leur hash SHA-256 est stocké :
 * une fuite de la base ne permet pas d'utiliser les liens.
 */
const EMAIL_TOKEN_TTL = ['verify' => 86400, 'reset' => 3600]; // 24 h / 1 h
const EMAIL_TOKEN_COOLDOWN = 60;   // secondes entre deux envois au même compte
const EMAIL_TOKEN_MAX_PER_HOUR = 5;

/**
 * Crée un jeton et invalide les précédents. Retourne null si la limite d'envoi est atteinte.
 */
function create_email_token(PDO $pdo, int $userId, string $purpose): ?string
{
    $pdo->beginTransaction();
    try {
        // Verrou sur le compte : deux demandes simultanées ne contournent pas la limite
        $pdo->prepare('SELECT id FROM users WHERE id = :uid FOR UPDATE')->execute(['uid' => $userId]);

        $stmt = $pdo->prepare(
            'SELECT COUNT(*) AS total, COALESCE(SUM(created_at > NOW() - INTERVAL ' . EMAIL_TOKEN_COOLDOWN . ' SECOND), 0) AS recent
             FROM email_tokens
             WHERE user_id = :uid AND purpose = :purpose AND created_at > NOW() - INTERVAL 1 HOUR'
        );
        $stmt->execute(['uid' => $userId, 'purpose' => $purpose]);
        $sent = $stmt->fetch();
        if ((int) $sent['recent'] > 0 || (int) $sent['total'] >= EMAIL_TOKEN_MAX_PER_HOUR) {
            $pdo->rollBack();
            return null;
        }

        $stmt = $pdo->prepare('DELETE FROM email_tokens WHERE user_id = :uid AND expires_at < NOW() - INTERVAL 1 DAY');
        $stmt->execute(['uid' => $userId]);
        invalidate_email_tokens($pdo, $userId, $purpose);

        $token = bin2hex(random_bytes(32));
        $stmt = $pdo->prepare(
            'INSERT INTO email_tokens (user_id, purpose, token_hash, created_at, expires_at)
             VALUES (:uid, :purpose, :hash, NOW(), DATE_ADD(NOW(), INTERVAL :ttl SECOND))'
        );
        $stmt->execute([
            'uid'     => $userId,
            'purpose' => $purpose,
            'hash'    => hash('sha256', $token),
            'ttl'     => EMAIL_TOKEN_TTL[$purpose],
        ]);
        $pdo->commit();
        return $token;
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function invalidate_email_tokens(PDO $pdo, int $userId, string $purpose): void
{
    $stmt = $pdo->prepare('UPDATE email_tokens SET used_at = NOW() WHERE user_id = :uid AND purpose = :purpose AND used_at IS NULL');
    $stmt->execute(['uid' => $userId, 'purpose' => $purpose]);
}

/**
 * Supprime un jeton dont l'email n'est pas parti : un nouvel essai est possible tout de suite.
 */
function delete_email_token(PDO $pdo, string $token): void
{
    $stmt = $pdo->prepare('DELETE FROM email_tokens WHERE token_hash = :hash');
    $stmt->execute(['hash' => hash('sha256', $token)]);
}

function email_token_is_valid(PDO $pdo, string $token, string $purpose): bool
{
    $stmt = $pdo->prepare(
        'SELECT 1 FROM email_tokens WHERE token_hash = :hash AND purpose = :purpose AND used_at IS NULL AND expires_at > NOW()'
    );
    $stmt->execute(['hash' => hash('sha256', $token), 'purpose' => $purpose]);
    return (bool) $stmt->fetchColumn();
}

/**
 * Consomme un jeton (à appeler dans une transaction) et retourne l'id de son propriétaire, ou null.
 * L'UPDATE conditionnel garantit l'usage unique même en cas de double clic.
 */
function consume_email_token(PDO $pdo, string $token, string $purpose): ?int
{
    $hash = hash('sha256', $token);
    $stmt = $pdo->prepare(
        'UPDATE email_tokens SET used_at = NOW()
         WHERE token_hash = :hash AND purpose = :purpose AND used_at IS NULL AND expires_at > NOW()'
    );
    $stmt->execute(['hash' => $hash, 'purpose' => $purpose]);
    if ($stmt->rowCount() !== 1) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT user_id FROM email_tokens WHERE token_hash = :hash');
    $stmt->execute(['hash' => $hash]);
    return (int) $stmt->fetchColumn();
}

/**
 * Jeton reçu par l'URL ou le formulaire : 64 caractères hexadécimaux, sinon chaîne vide.
 */
function request_token(): string
{
    $token = $_POST['token'] ?? $_GET['token'] ?? '';
    return is_string($token) && preg_match('/\A[a-f0-9]{64}\z/', $token) ? $token : '';
}
