<?php
declare(strict_types=1);

/**
 * POST api/send_message.php  (JSON { friendship_id, body }, en-tête X-CSRF-Token)
 * L'expéditeur vient UNIQUEMENT de la session.
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/friends.php';

$userId = require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Méthode non autorisée.'], 405);
}
csrf_check();
session_write_close();

$input = json_decode((string) file_get_contents('php://input'), true);
$input = is_array($input) ? $input : [];
$friendshipId = positive_int($input['friendship_id'] ?? null);
$body = is_string($input['body'] ?? null) ? trim($input['body']) : '';

if ($friendshipId === 0 || $body === '' || !mb_check_encoding($body, 'UTF-8') || mb_strlen($body) > MESSAGE_MAX_LENGTH) {
    json_response(['ok' => false, 'error' => 'Écris un message de ' . MESSAGE_MAX_LENGTH . ' caractères maximum.'], 400);
}

try {
    $pdo->beginTransaction();
    // Le verrou garde les messages dans l'ordre et bloque l'envoi pendant un retrait ou un blocage
    $friendship = get_friendship($pdo, $userId, $friendshipId, true);
    if ($friendship === null || $friendship['status'] !== 'accepted') {
        $pdo->rollBack();
        json_response(['ok' => false, 'error' => 'Conversation introuvable.'], 404);
    }
    if (message_limit_reached($pdo, $userId)) {
        $pdo->rollBack();
        json_response(['ok' => false, 'error' => 'Tu écris trop vite. Attends un instant.'], 429);
    }
    $stmt = $pdo->prepare('INSERT INTO messages (friendship_id, sender_id, body, created_at) VALUES (:fid, :uid, :body, NOW())');
    $stmt->execute(['fid' => $friendshipId, 'uid' => $userId, 'body' => $body]);
    $id = (int) $pdo->lastInsertId();
    $pdo->commit();
    json_response(['ok' => true, 'data' => ['id' => $id]]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('MusicSwipe send_message : ' . $e->getMessage());
    json_response(['ok' => false, 'error' => "Ton message n'a pas pu être envoyé."], 500);
}
