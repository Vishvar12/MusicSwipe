<?php
declare(strict_types=1);

/**
 * POST api/listen.php  (JSON { track_id } ou { deezer_id }, { seconds }, en-tête X-CSRF-Token)
 * Note une écoute dans l'historique privé. L'utilisateur vient UNIQUEMENT de la session.
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/listens.php';

$userId = require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Méthode non autorisée.'], 405);
}
csrf_check();
session_write_close();

$input = json_decode((string) file_get_contents('php://input'), true);
$input = is_array($input) ? $input : [];
$seconds = positive_int($input['seconds'] ?? null);
if ($seconds < LISTEN_MIN_SECONDS) {
    json_response(['ok' => false, 'error' => 'Écoute trop courte.'], 400);
}

try {
    if (listen_limit_reached($pdo, $userId)) {
        json_response(['ok' => false, 'error' => 'Trop d\'écoutes à la suite.'], 429);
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
    add_listen($pdo, $userId, $trackId, $seconds);
    json_response(['ok' => true, 'data' => ['track_id' => $trackId]]);
} catch (PDOException $e) {
    error_log('MusicSwipe listen : ' . $e->getMessage());
    json_response(['ok' => false, 'error' => "L'écoute n'a pas pu être notée."], 500);
}
