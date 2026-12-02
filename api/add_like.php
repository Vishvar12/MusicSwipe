<?php
declare(strict_types=1);

/**
 * POST api/add_like.php  (JSON { message_id }, en-tête X-CSRF-Token)
 * Ajoute à « Mes likes » un son reçu dans une conversation dont l'utilisateur est membre.
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/friends.php';
require_once __DIR__ . '/../includes/tracks.php';

$userId = require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Méthode non autorisée.'], 405);
}
csrf_check();
session_write_close();

$input = json_decode((string) file_get_contents('php://input'), true);
$messageId = positive_int(is_array($input) ? ($input['message_id'] ?? null) : null);

try {
    $stmt = $pdo->prepare(
        "SELECT m.track_id FROM messages m JOIN friendships f ON f.id = m.friendship_id
         WHERE m.id = :id AND m.track_id IS NOT NULL AND f.status = 'accepted' AND (f.user_low = :u1 OR f.user_high = :u2)"
    );
    $stmt->execute(['id' => $messageId, 'u1' => $userId, 'u2' => $userId]);
    $trackId = $stmt->fetchColumn();
    if ($trackId === false) {
        json_response(['ok' => false, 'error' => 'Ce morceau est introuvable.'], 404);
    }

    like_track($pdo, $userId, (int) $trackId);
    json_response(['ok' => true, 'data' => ['liked' => true]]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('MusicSwipe add_like : ' . $e->getMessage());
    json_response(['ok' => false, 'error' => "Le morceau n'a pas pu être ajouté."], 500);
}
