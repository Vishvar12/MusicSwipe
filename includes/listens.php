<?php
declare(strict_types=1);

require_once __DIR__ . '/music.php';

/**
 * Historique d'écoute : privé, chaque requête filtre par user_id.
 */
const LISTEN_MIN_SECONDS = 3;   // en dessous, l'extrait n'a pas vraiment été écouté
const LISTEN_MAX_SECONDS = 30;
const LISTENS_PER_MINUTE = 20;

function listen_limit_reached(PDO $pdo, int $userId): bool
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM listens WHERE user_id = :uid AND listened_at > NOW() - INTERVAL 1 MINUTE');
    $stmt->execute(['uid' => $userId]);
    return (int) $stmt->fetchColumn() >= LISTENS_PER_MINUTE;
}

function add_listen(PDO $pdo, int $userId, int $trackId, int $seconds): void
{
    $stmt = $pdo->prepare('INSERT INTO listens (user_id, track_id, seconds) VALUES (:uid, :tid, :s)');
    $stmt->execute(['uid' => $userId, 'tid' => $trackId, 's' => min(LISTEN_MAX_SECONDS, $seconds)]);
}

/** Derniers titres écoutés, un seul exemplaire de chacun. */
function recent_listens(PDO $pdo, int $userId, int $limit = 15): array
{
    return fetch_tracks($pdo, $userId,
        'SELECT ' . MUSIC_COLUMNS . ' FROM listens l JOIN tracks t ON t.id = l.track_id
         WHERE l.user_id = :owner GROUP BY t.id ORDER BY MAX(l.id) DESC LIMIT ' . max(1, min(200, $limit)),
        ['owner' => $userId]);
}

/** Dernier titre laissé en cours de route : [morceau, seconde], ou null. */
function resume_track(PDO $pdo, int $userId): ?array
{
    $stmt = $pdo->prepare('SELECT track_id, seconds FROM listens WHERE user_id = :uid ORDER BY id DESC LIMIT 1');
    $stmt->execute(['uid' => $userId]);
    $last = $stmt->fetch();
    if ($last === false || (int) $last['seconds'] >= 26) {
        return null;
    }
    $tracks = fetch_tracks($pdo, $userId, 'SELECT ' . MUSIC_COLUMNS . ' FROM tracks t WHERE t.id = :id', ['id' => $last['track_id']]);
    return $tracks ? [$tracks[0], (int) $last['seconds']] : null;
}

/** Secondes écoutées sur une période. */
function listened_seconds(PDO $pdo, int $userId, string $from, string $to): int
{
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(seconds), 0) FROM listens WHERE user_id = :uid AND listened_at >= :from AND listened_at < :to');
    $stmt->execute(['uid' => $userId, 'from' => $from, 'to' => $to]);
    return (int) $stmt->fetchColumn();
}

/** Date de la première écoute (jj/mm/aaaa) si elle est après le début de la période, sinon null. */
function listening_since(PDO $pdo, int $userId, string $from): ?string
{
    $stmt = $pdo->prepare('SELECT MIN(listened_at) FROM listens WHERE user_id = :uid');
    $stmt->execute(['uid' => $userId]);
    $first = $stmt->fetchColumn();
    return $first && strtotime((string) $first) >= strtotime($from . ' +1 day') ? date('d/m/Y', strtotime((string) $first)) : null;
}

function clear_listens(PDO $pdo, int $userId): void
{
    $stmt = $pdo->prepare('DELETE FROM listens WHERE user_id = :uid');
    $stmt->execute(['uid' => $userId]);
}

/** Durée lisible : 45 s, 12 min, 2 h 05. */
function listening_label(int $seconds): string
{
    if ($seconds < 60) {
        return $seconds . ' s';
    }
    $minutes = intdiv($seconds, 60);
    return $minutes < 60 ? $minutes . ' min' : intdiv($minutes, 60) . ' h ' . str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT);
}
