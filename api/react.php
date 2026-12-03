<?php
declare(strict_types=1);

/**
 * POST api/react.php  (JSON { message_id, reaction }, en-tête X-CSRF-Token)
 * Réagit à un son reçu ; réaction vide pour la retirer. Réservé à la personne qui a reçu le son.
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
$messageId = positive_int(is_array($input) ? ($input['message_id'] ?? null) : null);
$reaction = is_array($input) ? ($input['reaction'] ?? null) : null;
if (!is_string($reaction) || ($reaction !== '' && !isset(REACTIONS[$reaction]))) {
    json_response(['ok' => false, 'error' => 'Réaction inconnue.'], 400);
}

try {
    if (!set_reaction($pdo, $userId, $messageId, $reaction)) {
        json_response(['ok' => false, 'error' => 'Ce son est introuvable.'], 404);
    }
    json_response(['ok' => true, 'data' => ['reaction' => $reaction]]);
} catch (PDOException $e) {
    error_log('MusicSwipe react : ' . $e->getMessage());
    json_response(['ok' => false, 'error' => "Ta réaction n'a pas pu être enregistrée."], 500);
}
