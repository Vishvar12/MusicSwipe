<?php
declare(strict_types=1);

/**
 * GET api/friends_state.php — empreinte de la liste d'amis : amis.js recharge la page quand elle change.
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/friends.php';

$userId = require_login();
session_write_close();

try {
    json_response(['ok' => true, 'data' => ['state' => friends_state(list_friendships($pdo, $userId))]]);
} catch (PDOException $e) {
    error_log('MusicSwipe friends_state : ' . $e->getMessage());
    json_response(['ok' => false, 'error' => 'Impossible de charger tes amis.'], 500);
}
