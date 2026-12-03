<?php
declare(strict_types=1);

/**
 * GET api/get_messages.php?friendship=ID[&after=ID|&before=ID][&first=ID]
 * Réponse : { ok: true, data: { messages, streak, today, reactions, listening, seen } } — réservé aux deux membres de la conversation.
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/friends.php';

$userId = require_login();
session_write_close(); // les appels répétés ne bloquent pas les autres pages

$friendshipId = positive_int($_GET['friendship'] ?? null);
$before = positive_int($_GET['before'] ?? null);

try {
    $friendship = $friendshipId > 0 ? get_friendship($pdo, $userId, $friendshipId) : null;
    if ($friendship === null || $friendship['status'] !== 'accepted') {
        json_response(['ok' => false, 'error' => 'Conversation introuvable.'], 404);
    }
    $messages = list_messages($pdo, $userId, $friendshipId, positive_int($_GET['after'] ?? null), $before);
    if ($before === 0) {
        mark_messages_read($pdo, $userId, $friendshipId);
    }
    json_response(['ok' => true, 'data' => [
        'messages' => $messages,
        'streak'   => get_streak_view($pdo, $friendship, $userId),
        'today'    => date('Y-m-d'),
        'reactions' => (object) list_reactions($pdo, $friendshipId, max(0, positive_int($_GET['first'] ?? null))),
        'listening' => friend_listening($pdo, $userId, $friendship),
        'seen'     => last_seen_message_id($pdo, $userId, $friendshipId),
    ]]);
} catch (PDOException $e) {
    error_log('MusicSwipe get_messages : ' . $e->getMessage());
    json_response(['ok' => false, 'error' => 'Impossible de charger les messages.'], 500);
}
