<?php
declare(strict_types=1);

/**
 * POST api/undo_swipe.php — annule le dernier swipe de la session (un seul, une seule fois, dans la minute).
 * Le morceau vient de la session, jamais du client.
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/friends.php';
require_once __DIR__ . '/../includes/tracks.php';
require_once __DIR__ . '/../includes/taste.php';

$userId = require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Méthode non autorisée.'], 405);
}
csrf_check();

$last = take_undoable_swipe();
if ($last === null) {
    json_response(['ok' => false, 'error' => 'Rien à annuler.'], 404);
}
$trackId = $last['track'];

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT action FROM swipes WHERE user_id = :uid AND track_id = :tid FOR UPDATE');
    $stmt->execute(['uid' => $userId, 'tid' => $trackId]);
    $action = $stmt->fetchColumn();
    // Le swipe doit être resté tel quel : un titre ajouté aux likes depuis un dislike n'est pas annulé (revue T35)
    if ($action === false || $action !== $last['action']) {
        $pdo->rollBack();
        json_response(['ok' => false, 'error' => 'Rien à annuler.'], 404);
    }
    $stmt = $pdo->prepare('DELETE FROM swipes WHERE user_id = :uid AND track_id = :tid');
    $stmt->execute(['uid' => $userId, 'tid' => $trackId]);
    if ($action === 'like') {
        $stmt = $pdo->prepare(
            'DELETE pt FROM playlist_tracks pt JOIN playlists p ON p.id = pt.playlist_id WHERE p.user_id = :uid AND pt.track_id = :tid'
        );
        $stmt->execute(['uid' => $userId, 'tid' => $trackId]);
    }
    $pdo->commit();
    json_response(['ok' => true, 'data' => [
        'track'     => get_next_tracks($pdo, $userId, 1, $trackId)[0] ?? null,
        'remaining' => count_remaining_tracks($pdo, $userId),
        'super'     => super_like_available($pdo, $userId),
    ]]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('MusicSwipe undo_swipe : ' . $e->getMessage());
    json_response(['ok' => false, 'error' => "Le swipe n'a pas pu être annulé."], 500);
}
