<?php
declare(strict_types=1);

/**
 * GET api/share_friends.php — amis acceptés, pour envoyer un son depuis le swipe.
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/friends.php';

$userId = require_login();
session_write_close();

try {
    $friends = [];
    foreach (list_friendships($pdo, $userId) as $row) {
        if ($row['status'] === 'accepted') {
            $friends[] = [
                'id'     => (int) $row['id'],
                'pseudo' => $row['pseudo'],
                'avatar' => is_valid_avatar_url($row['avatar_url']) ? $row['avatar_url'] : null,
            ];
        }
    }
    json_response(['ok' => true, 'data' => ['friends' => $friends]]);
} catch (PDOException $e) {
    error_log('MusicSwipe share_friends : ' . $e->getMessage());
    json_response(['ok' => false, 'error' => 'Impossible de charger tes amis.'], 500);
}
