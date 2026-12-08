<?php
declare(strict_types=1);

/**
 * GET  api/playlists.php — mes playlists
 * POST api/playlists.php — JSON { playlist_id } ou { name }, avec { track_id } ou { deezer_id } : ajoute un morceau.
 * L'utilisateur vient UNIQUEMENT de la session.
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/playlists.php';

$userId = require_login();

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        json_response(['ok' => true, 'data' => array_map(
            static fn (array $p): array => ['id' => $p['id'], 'name' => $p['name'], 'total' => $p['total']], list_playlists($pdo, $userId)
        )]);
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_response(['ok' => false, 'error' => 'Méthode non autorisée.'], 405);
    }
    csrf_check();
    session_write_close();
    $input = json_decode((string) file_get_contents('php://input'), true);
    $input = is_array($input) ? $input : [];

    $playlist = null;
    $playlistId = positive_int($input['playlist_id'] ?? null);
    $name = playlist_name($input['name'] ?? null);
    if ($playlistId > 0) {
        $playlist = get_playlist($pdo, $userId, $playlistId);
        if ($playlist === null) {
            json_response(['ok' => false, 'error' => 'Cette playlist est introuvable.'], 404);
        }
    } elseif ($name === null) {
        json_response(['ok' => false, 'error' => 'Le nom doit contenir entre 1 et ' . PLAYLIST_NAME_MAX . ' caractères.'], 400);
    }

    $trackId = positive_int($input['track_id'] ?? null);
    $deezerId = positive_int64($input['deezer_id'] ?? null);
    if ($trackId === 0 && $deezerId > 0) {
        $trackId = import_deezer_id($pdo, $deezerId) ?? 0;
    }
    $stmt = $pdo->prepare('SELECT 1 FROM tracks WHERE id = :id');
    $stmt->execute(['id' => $trackId]);
    if (!$stmt->fetchColumn()) {
        json_response(['ok' => false, 'error' => 'Ce morceau est introuvable.'], 404);
    }

    if ($playlist === null) {
        $playlistId = create_playlist($pdo, $userId, $name) ?? 0;
        if ($playlistId === 0) {
            json_response(['ok' => false, 'error' => 'Tu as atteint la limite de ' . PLAYLISTS_MAX . ' playlists.'], 400);
        }
        $playlist = ['name' => $name];
    }
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM custom_playlist_tracks WHERE playlist_id = :id');
    $stmt->execute(['id' => $playlistId]);
    if ((int) $stmt->fetchColumn() >= PLAYLIST_TRACKS_MAX) {
        json_response(['ok' => false, 'error' => 'Cette playlist est pleine (' . PLAYLIST_TRACKS_MAX . ' titres).'], 400);
    }
    json_response(['ok' => true, 'data' => ['name' => $playlist['name'], 'added' => add_to_playlist($pdo, $userId, $playlistId, $trackId)]]);
} catch (PDOException $e) {
    error_log('MusicSwipe playlists : ' . $e->getMessage());
    json_response(['ok' => false, 'error' => "La playlist n'a pas pu être modifiée."], 500);
}
