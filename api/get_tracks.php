<?php
declare(strict_types=1);

/**
 * GET api/get_tracks.php
 * Réponse : { ok: true, data: { tracks: [...], remaining: int } }
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/tracks.php';

$userId = require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(['ok' => false, 'error' => 'Méthode non autorisée.'], 405);
}

try {
    session_write_close();
    if (count_preferred_remaining($pdo, $userId) < 30) {
        refill_catalog($pdo, $userId); // de nouveaux morceaux avant que la pile soit vide
    }
    json_response([
        'ok'   => true,
        'data' => [
            'tracks'    => get_next_tracks($pdo, $userId),
            'super'     => super_like_available($pdo, $userId),
            'can_undo'  => isset($_SESSION['last_swipe']),
            'remaining' => count_remaining_tracks($pdo, $userId),
        ],
    ]);
} catch (PDOException $e) {
    error_log('MusicSwipe get_tracks : ' . $e->getMessage());
    json_response(['ok' => false, 'error' => 'Impossible de charger les morceaux.'], 500);
}
