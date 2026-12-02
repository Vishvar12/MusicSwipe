<?php
declare(strict_types=1);

/**
 * POST api/send_message.php  (JSON { friendship_id, body } ou { friendship_id, track_id }, en-tête X-CSRF-Token)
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

$trackId = positive_int($input['track_id'] ?? null);

if ($friendshipId === 0 || ($trackId === 0 && $body === '') || !mb_check_encoding($body, 'UTF-8') || mb_strlen($body) > MESSAGE_MAX_LENGTH) {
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
    if ($trackId > 0) {
        // Un son vient obligatoirement de ses propres likes
        $stmt = $pdo->prepare(
            'SELECT 1 FROM playlist_tracks pt JOIN playlists p ON p.id = pt.playlist_id WHERE p.user_id = :uid AND pt.track_id = :tid'
        );
        $stmt->execute(['uid' => $userId, 'tid' => $trackId]);
        if ($stmt->fetchColumn() === false) {
            $pdo->rollBack();
            json_response(['ok' => false, 'error' => "Ce morceau n'est pas dans tes likes."], 404);
        }
    }
    $stmt = $pdo->prepare('INSERT INTO messages (friendship_id, sender_id, body, track_id, created_at) VALUES (:fid, :uid, :body, :tid, NOW())');
    $stmt->execute([
        'fid'  => $friendshipId,
        'uid'  => $userId,
        'body' => $trackId > 0 ? null : $body,
        'tid'  => $trackId > 0 ? $trackId : null,
    ]);
    $id = (int) $pdo->lastInsertId();
    if ($trackId > 0) {
        record_streak_sound($pdo, $friendship, $userId);
    }
    $pdo->commit();
    json_response(['ok' => true, 'data' => ['id' => $id]]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('MusicSwipe send_message : ' . $e->getMessage());
    json_response(['ok' => false, 'error' => "Ton message n'a pas pu être envoyé."], 500);
}
