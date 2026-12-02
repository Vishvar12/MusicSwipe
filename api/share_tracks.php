<?php
declare(strict_types=1);

/**
 * GET api/share_tracks.php — morceaux de « Mes likes » de l'utilisateur, à envoyer à un ami.
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

$userId = require_login();
session_write_close();

try {
    $stmt = $pdo->prepare(
        'SELECT t.id, t.title, t.artist, t.cover_url FROM playlist_tracks pt
         JOIN playlists p ON p.id = pt.playlist_id
         JOIN tracks t ON t.id = pt.track_id
         WHERE p.user_id = :uid
         ORDER BY pt.added_at DESC, t.id DESC LIMIT 200'
    );
    $stmt->execute(['uid' => $userId]);
    json_response(['ok' => true, 'data' => ['tracks' => $stmt->fetchAll()]]);
} catch (PDOException $e) {
    error_log('MusicSwipe share_tracks : ' . $e->getMessage());
    json_response(['ok' => false, 'error' => 'Impossible de charger tes likes.'], 500);
}
