<?php
declare(strict_types=1);

require_once __DIR__ . '/avatar.php';
require_once __DIR__ . '/streaks.php';
require_once __DIR__ . '/deezer.php';

/**
 * Amis et messages. $userId vient toujours de la session ; chaque requête vérifie
 * que l'utilisateur est l'un des deux membres de la relation.
 */
const MESSAGE_MAX_LENGTH = 500;
const MESSAGES_PER_MINUTE = 30;
const MESSAGES_PAGE = 50;
const FRIEND_PENDING_MAX = 20;
const FRIEND_CODE_TRIES_PER_HOUR = 20;
const LISTENING_MINUTES = 3; // au-delà, l'écoute n'est plus « en ce moment »
const REACTIONS = ['love' => '❤️', 'fire' => '🔥', 'dance' => '💃', 'wow' => '😮', 'laugh' => '😂', 'meh' => '👎'];

/**
 * Code ami de l'utilisateur (ex. VISH-7K2Q), créé à la première visite.
 */
function get_friend_code(PDO $pdo, int $userId): string
{
    $stmt = $pdo->prepare('SELECT pseudo, friend_code FROM users WHERE id = :uid');
    $stmt->execute(['uid' => $userId]);
    $user = $stmt->fetch();
    if ($user['friend_code'] !== null) {
        return $user['friend_code'];
    }

    $ascii = (string) @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $user['pseudo']);
    $prefix = substr((string) preg_replace('/[^A-Z]/', '', strtoupper($ascii)), 0, 6);
    $prefix = strlen($prefix) >= 2 ? $prefix : 'MUSIC';
    $alphabet = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ'; // sans 0/O ni 1/I

    for ($try = 0; $try < 5; $try++) {
        $suffix = '';
        for ($i = 0; $i < 4; $i++) {
            $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        try {
            $stmt = $pdo->prepare('UPDATE users SET friend_code = :code WHERE id = :uid AND friend_code IS NULL');
            $stmt->execute(['code' => $prefix . '-' . $suffix, 'uid' => $userId]);
            $stmt = $pdo->prepare('SELECT friend_code FROM users WHERE id = :uid');
            $stmt->execute(['uid' => $userId]);
            return (string) $stmt->fetchColumn();
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }
        }
    }
    throw new PDOException('code ami : trop de collisions');
}

/**
 * Relation dont l'utilisateur est membre, avec l'autre membre, ou null.
 */
function get_friendship(PDO $pdo, int $userId, int $friendshipId, bool $lock = false): ?array
{
    if ($lock) {
        $stmt = $pdo->prepare('SELECT id FROM friendships WHERE id = :id AND (user_low = :u1 OR user_high = :u2) FOR UPDATE');
        $stmt->execute(['id' => $friendshipId, 'u1' => $userId, 'u2' => $userId]);
        if ($stmt->fetchColumn() === false) {
            return null;
        }
        $stmt->closeCursor();
    }
    $stmt = $pdo->prepare(
        'SELECT f.*, u.id AS friend_id, u.pseudo, u.avatar_url
         FROM friendships f
         JOIN users u ON u.id = IF(f.user_low = :uid1, f.user_high, f.user_low)
         WHERE f.id = :id AND (f.user_low = :uid2 OR f.user_high = :uid3)'
    );
    $stmt->execute(['uid1' => $userId, 'id' => $friendshipId, 'uid2' => $userId, 'uid3' => $userId]);
    return $stmt->fetch() ?: null;
}

/**
 * Toutes les relations de l'utilisateur avec dernier message et non lus.
 */
function list_friendships(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare(
        'SELECT f.id, f.status, f.requested_by, f.blocked_by, f.created_at, f.user_low, u.pseudo, u.avatar_url,
                s.count, s.best, s.last_day, s.low_day, s.high_day, mt.title AS last_track,
                IF(f.status = \'accepted\' AND u.share_listening = 1 AND me.share_listening = 1, u.id, NULL) AS listener_id,
                m.body AS last_body, m.sender_id AS last_sender, m.created_at AS last_at, m.id AS last_id,
                (SELECT COUNT(*) FROM messages n
                 WHERE n.friendship_id = f.id AND n.sender_id <> :uid1 AND n.read_at IS NULL) AS unread
         FROM friendships f
         JOIN users u ON u.id = IF(f.user_low = :uid2, f.user_high, f.user_low)
         JOIN users me ON me.id = :uid5
         LEFT JOIN messages m ON m.id = (SELECT MAX(x.id) FROM messages x WHERE x.friendship_id = f.id)
         LEFT JOIN tracks mt ON mt.id = m.track_id
         LEFT JOIN streaks s ON s.friendship_id = f.id
         WHERE f.user_low = :uid3 OR f.user_high = :uid4
         ORDER BY COALESCE(m.created_at, f.created_at) DESC, f.id DESC'
    );
    $stmt->execute(['uid1' => $userId, 'uid2' => $userId, 'uid3' => $userId, 'uid4' => $userId, 'uid5' => $userId]);
    return array_map(static function (array $row) use ($pdo): array {
        $row['listening'] = $row['listener_id'] === null ? null : current_listen($pdo, (int) $row['listener_id']);
        return $row;
    }, $stmt->fetchAll());
}

/**
 * Titre écouté en ce moment, ou null. Accord des deux amis vérifié par l'appelant (listener_id ou friend_listening).
 */
function current_listen(PDO $pdo, int $friendId): ?string
{
    $stmt = $pdo->prepare('SELECT CONCAT(t.title, \' · \', t.artist) FROM listens l JOIN tracks t ON t.id = l.track_id
        WHERE l.user_id = :uid AND l.listened_at > NOW() - INTERVAL ' . LISTENING_MINUTES . ' MINUTE ORDER BY l.id DESC LIMIT 1');
    $stmt->execute(['uid' => $friendId]);
    return $stmt->fetchColumn() ?: null;
}

/** Écoute d'un ami accepté, seulement si les deux ont activé « Écoute en ce moment ». */
function friend_listening(PDO $pdo, int $userId, array $friendship): ?string
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE id IN (:me, :friend) AND share_listening = 1');
    $stmt->execute(['me' => $userId, 'friend' => $friendship['friend_id']]);
    return $friendship['status'] === 'accepted' && (int) $stmt->fetchColumn() === 2 ? current_listen($pdo, (int) $friendship['friend_id']) : null;
}

/** Réagir à un son reçu (ou retirer sa réaction). Faux si l'utilisateur n'en est pas le destinataire. */
function set_reaction(PDO $pdo, int $userId, int $messageId, string $reaction): bool
{
    $stmt = $pdo->prepare(
        "SELECT 1 FROM messages m JOIN friendships f ON f.id = m.friendship_id
         WHERE m.id = :id AND m.track_id IS NOT NULL AND m.sender_id <> :u1 AND f.status = 'accepted' AND (f.user_low = :u2 OR f.user_high = :u3)"
    );
    $stmt->execute(['id' => $messageId, 'u1' => $userId, 'u2' => $userId, 'u3' => $userId]);
    if (!$stmt->fetchColumn()) {
        return false;
    }
    if ($reaction === '') {
        $stmt = $pdo->prepare('DELETE FROM message_reactions WHERE message_id = :id AND user_id = :uid');
        $stmt->execute(['id' => $messageId, 'uid' => $userId]);
    } else {
        $stmt = $pdo->prepare('REPLACE INTO message_reactions (message_id, user_id, reaction) VALUES (:id, :uid, :r)');
        $stmt->execute(['id' => $messageId, 'uid' => $userId, 'r' => $reaction]);
    }
    return true;
}

/** Réactions d'une conversation à partir d'un message : identifiant => réaction (accès déjà vérifié par get_friendship). */
function list_reactions(PDO $pdo, int $friendshipId, int $from): array
{
    $stmt = $pdo->prepare('SELECT m.id, r.reaction FROM message_reactions r JOIN messages m ON m.id = r.message_id WHERE m.friendship_id = :fid AND m.id >= :from');
    $stmt->execute(['fid' => $friendshipId, 'from' => $from]);
    return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
}

/**
 * Pastille de navigation : messages non lus + demandes reçues.
 */
function count_friend_alerts(PDO $pdo, int $userId): int
{
    $stmt = $pdo->prepare(
        "SELECT (SELECT COUNT(*) FROM messages m JOIN friendships f ON f.id = m.friendship_id
                 WHERE (f.user_low = :u1 OR f.user_high = :u2) AND f.status = 'accepted'
                   AND m.sender_id <> :u3 AND m.read_at IS NULL)
              + (SELECT COUNT(*) FROM friendships f
                 WHERE (f.user_low = :u4 OR f.user_high = :u5) AND f.status = 'pending' AND f.requested_by <> :u6)"
    );
    $stmt->execute(['u1' => $userId, 'u2' => $userId, 'u3' => $userId, 'u4' => $userId, 'u5' => $userId, 'u6' => $userId]);
    return (int) $stmt->fetchColumn();
}

/**
 * Demande d'ami par code. Retourne [succès, message].
 * Même message pour un code inconnu et un blocage : on ne révèle pas qu'on a été bloqué.
 */
function request_friend(PDO $pdo, int $userId, string $code): array
{
    $code = strtoupper(trim($code));
    $notFound = [false, 'Aucun compte ne correspond à ce code.'];
    if (!preg_match('/\A[A-Z]{2,6}-[2-9A-HJ-NP-Z]{4}\z/', $code)) {
        return [false, 'Saisis un code du type VISH-7K2Q.'];
    }
    $stmt = $pdo->prepare('SELECT id, pseudo FROM users WHERE friend_code = :code');
    $stmt->execute(['code' => $code]);
    $friend = $stmt->fetch();
    if ($friend === false) {
        return $notFound;
    }
    $friendId = (int) $friend['id'];
    if ($friendId === $userId) {
        return [false, "C'est ton propre code : partage-le à un ami."];
    }
    $pair = ['low' => min($userId, $friendId), 'high' => max($userId, $friendId)];

    $stmt = $pdo->prepare('SELECT id, status, requested_by FROM friendships WHERE user_low = :low AND user_high = :high');
    $stmt->execute($pair);
    $existing = $stmt->fetch();
    if ($existing !== false) {
        if ($existing['status'] === 'accepted') {
            return [false, 'Vous êtes déjà amis.'];
        }
        if ($existing['status'] === 'blocked') {
            return $notFound;
        }
        if ((int) $existing['requested_by'] === $userId) {
            return [false, 'Ta demande est déjà envoyée.'];
        }
        // L'autre personne avait déjà demandé : on accepte
        return friend_action($pdo, $userId, (int) $existing['id'], 'accept');
    }

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM friendships WHERE requested_by = :uid AND status = 'pending'");
    $stmt->execute(['uid' => $userId]);
    if ((int) $stmt->fetchColumn() >= FRIEND_PENDING_MAX) {
        return [false, 'Tu as trop de demandes en attente.'];
    }
    try {
        $stmt = $pdo->prepare(
            "INSERT INTO friendships (user_low, user_high, requested_by, status, created_at)
             VALUES (:low, :high, :uid, 'pending', NOW())"
        );
        $stmt->execute($pair + ['uid' => $userId]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            return [false, 'Une demande existe déjà. Recharge la page.'];
        }
        throw $e;
    }
    return [true, 'Demande envoyée à ' . $friend['pseudo'] . '.'];
}

/**
 * Accepter, refuser, annuler, retirer, bloquer, débloquer. Retourne [succès, message].
 * La condition sur l'utilisateur est dans la requête : rowCount() = 0 signifie « pas autorisé ».
 */
function friend_action(PDO $pdo, int $userId, int $id, string $action): array
{
    $mine = '(user_low = :u1 OR user_high = :u2)';
    $queries = [
        'accept'  => ["UPDATE friendships SET status = 'accepted' WHERE id = :id AND $mine AND status = 'pending' AND requested_by <> :u3", 'Vous êtes maintenant amis !'],
        'decline' => ["DELETE FROM friendships WHERE id = :id AND $mine AND status = 'pending' AND requested_by <> :u3", 'Demande refusée.'],
        'cancel'  => ["DELETE FROM friendships WHERE id = :id AND $mine AND status = 'pending' AND requested_by = :u3", 'Demande annulée.'],
        'remove'  => ["DELETE FROM friendships WHERE id = :id AND $mine AND status = 'accepted'", 'Ami retiré et conversation supprimée.'],
        'block'   => ["UPDATE friendships SET status = 'blocked', blocked_by = :u3 WHERE id = :id AND $mine AND status <> 'blocked'", 'Compte bloqué.'],
        'unblock' => ["DELETE FROM friendships WHERE id = :id AND $mine AND status = 'blocked' AND blocked_by = :u3", 'Compte débloqué.'],
    ];
    if (!isset($queries[$action])) {
        return [false, 'Action inconnue.'];
    }
    [$sql, $message] = $queries[$action];
    $params = ['id' => $id, 'u1' => $userId, 'u2' => $userId];
    if (str_contains($sql, ':u3')) {
        $params['u3'] = $userId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount() === 1 ? [true, $message] : [false, "Cette action n'est plus possible."];
}

/**
 * Messages d'une conversation (accès déjà vérifié par get_friendship).
 * $after : seulement les nouveaux ; $before : page précédente ; sinon les derniers.
 */
function list_messages(PDO $pdo, int $userId, int $friendshipId, int $after = 0, int $before = 0): array
{
    $condition = $after > 0 ? 'AND m.id > :ref' : ($before > 0 ? 'AND m.id < :ref' : '');
    $order = $after > 0 ? 'ASC' : 'DESC';
    $stmt = $pdo->prepare(
        'SELECT m.id, m.sender_id, m.body, m.created_at, t.id AS track_id, t.title, t.artist, t.cover_url,
                EXISTS (SELECT 1 FROM playlist_tracks pt JOIN playlists p ON p.id = pt.playlist_id
                        WHERE p.user_id = :uid AND pt.track_id = m.track_id) AS liked
         FROM messages m
         LEFT JOIN tracks t ON t.id = m.track_id
         WHERE m.friendship_id = :fid ' . $condition . ' ORDER BY m.id ' . $order . ' LIMIT ' . MESSAGES_PAGE
    );
    $params = ['fid' => $friendshipId, 'uid' => $userId];
    if ($condition !== '') {
        $params['ref'] = $after > 0 ? $after : $before;
    }
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
    if ($order === 'DESC') {
        $rows = array_reverse($rows);
    }
    return array_map(static fn (array $row): array => [
        'id'   => (int) $row['id'],
        'mine' => (int) $row['sender_id'] === $userId,
        'body' => $row['body'],
        'track' => $row['title'] === null ? null : [
            'title'   => $row['title'],
            'artist'  => $row['artist'],
            'cover'   => $row['cover_url'],
            'preview' => preview_src(['id' => $row['track_id']]),
            'liked'   => (bool) $row['liked'],
        ],
        'time' => substr((string) $row['created_at'], 11, 5),
        'day'  => substr((string) $row['created_at'], 0, 10),
    ], $rows);
}

function mark_messages_read(PDO $pdo, int $userId, int $friendshipId): void
{
    $stmt = $pdo->prepare('UPDATE messages SET read_at = NOW() WHERE friendship_id = :fid AND sender_id <> :uid AND read_at IS NULL');
    $stmt->execute(['fid' => $friendshipId, 'uid' => $userId]);
}

/**
 * Dernier de mes messages lu par l'ami (« Vu »).
 */
function last_seen_message_id(PDO $pdo, int $userId, int $friendshipId): int
{
    $stmt = $pdo->prepare('SELECT COALESCE(MAX(id), 0) FROM messages WHERE friendship_id = :fid AND sender_id = :uid AND read_at IS NOT NULL');
    $stmt->execute(['fid' => $friendshipId, 'uid' => $userId]);
    return (int) $stmt->fetchColumn();
}

function message_limit_reached(PDO $pdo, int $userId): bool
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM messages WHERE sender_id = :uid AND created_at > NOW() - INTERVAL 1 MINUTE');
    $stmt->execute(['uid' => $userId]);
    return (int) $stmt->fetchColumn() >= MESSAGES_PER_MINUTE;
}

/**
 * Identifiant entier positif reçu du client, ou 0.
 */
function positive_int64(mixed $value): int
{
    return (int) (filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
}

function positive_int(mixed $value): int
{
    return (int) (filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]) ?: 0);
}

function friends_state(array $friendships): string
{
    return hash('sha256', (string) json_encode([$friendships, paris_now()->format('Y-m-d') . (paris_now()->format('G') >= STREAK_DANGER_HOUR ? 'soir' : '')]));
}
