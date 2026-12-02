<?php
declare(strict_types=1);

/**
 * POST api/like_track.php  (JSON { track_id } ou { deezer_id }, en-tête X-CSRF-Token)
 * Ajoute un morceau à « Mes likes ». L'utilisateur vient UNIQUEMENT de la session.
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/deezer.php';
require_once __DIR__ . '/../includes/friends.php';
require_once __DIR__ . '/../includes/tracks.php';
require_once __DIR__ . '/../includes/challenge.php';

$userId = require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Méthode non autorisée.'], 405);
}
csrf_check();
session_write_close();

$input = json_decode((string) file_get_contents('php://input'), true);
$input = is_array($input) ? $input : [];

try {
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
    like_track($pdo, $userId, $trackId);
    json_response(['ok' => true, 'data' => ['track_id' => $trackId, 'liked' => true, 'challenge' => challenge_just_won($pdo, $userId)]]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('MusicSwipe like_track : ' . $e->getMessage());
    json_response(['ok' => false, 'error' => "Le morceau n'a pas pu être ajouté."], 500);
}
