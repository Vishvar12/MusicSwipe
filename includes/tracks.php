<?php
declare(strict_types=1);

require_once __DIR__ . '/deezer.php';
require_once __DIR__ . '/taste.php';

/**
 * Morceaux, swipes et playlist « Mes likes ».
 * Toutes les requêtes sont filtrées par l'utilisateur connecté (passé par l'appelant depuis la session).
 */

/** Délai pendant lequel le dernier swipe peut être annulé (revue T35). */
const UNDO_SECONDS = 60;

function remember_swipe(int $trackId, string $action): void
{
    $_SESSION['last_swipe'] = ['track' => $trackId, 'action' => $action, 'at' => time()];
}

function has_undoable_swipe(): bool
{
    $last = $_SESSION['last_swipe'] ?? null;
    return is_array($last) && time() - (int) ($last['at'] ?? 0) <= UNDO_SECONDS;
}

/**
 * Oublie le swipe annulable de ce morceau : retiré de « Mes likes » puis remis autrement, il ne doit plus être annulé (revue T37).
 */
function forget_undoable_swipe(int $trackId): void
{
    $last = $_SESSION['last_swipe'] ?? null;
    if (is_array($last) && (int) ($last['track'] ?? 0) === $trackId) {
        unset($_SESSION['last_swipe']);
    }
}

/**
 * Dernier swipe ['track' => id, 'action' => like|dislike] s'il est encore annulable (null sinon).
 * Une seule annulation possible.
 */
function take_undoable_swipe(): ?array
{
    $last = has_undoable_swipe() ? $_SESSION['last_swipe'] : null;
    unset($_SESSION['last_swipe']);
    return $last !== null ? ['track' => (int) ($last['track'] ?? 0), 'action' => (string) ($last['action'] ?? '')] : null;
}

/**
 * Identifiant de la playlist « Mes likes » de l'utilisateur (créée si elle manque).
 */
function get_user_playlist_id(PDO $pdo, int $userId): int
{
    $stmt = $pdo->prepare('SELECT id FROM playlists WHERE user_id = :uid ORDER BY id LIMIT 1');
    $stmt->execute(['uid' => $userId]);
    $id = $stmt->fetchColumn();
    if ($id !== false) {
        return (int) $id;
    }

    $stmt = $pdo->prepare('INSERT INTO playlists (user_id, name) VALUES (:uid, :name)');
    $stmt->execute(['uid' => $userId, 'name' => 'Mes likes']);
    return (int) $pdo->lastInsertId();
}

/**
 * Nombre de morceaux que l'utilisateur n'a pas encore swipés.
 */
function count_remaining_tracks(PDO $pdo, int $userId): int
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM tracks t
         WHERE NOT EXISTS (SELECT 1 FROM swipes s WHERE s.track_id = t.id AND s.user_id = :uid)'
    );
    $stmt->execute(['uid' => $userId]);
    return (int) $stmt->fetchColumn();
}

/**
 * Nombre de morceaux jamais swipés dans les genres préférés.
 */
function count_preferred_remaining(PDO $pdo, int $userId): int
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM tracks t JOIN user_genres ug ON ug.genre_id = t.genre_id AND ug.user_id = :u1
         WHERE NOT EXISTS (SELECT 1 FROM swipes s WHERE s.track_id = t.id AND s.user_id = :u2)'
    );
    $stmt->execute(['u1' => $userId, 'u2' => $userId]);
    return (int) $stmt->fetchColumn();
}

/**
 * Prochains morceaux à proposer : jamais swipés, genres préférés puis meilleure compatibilité.
 * $only : un seul morceau précis (annulation du dernier swipe).
 */
function get_next_tracks(PDO $pdo, int $userId, int $limit = 10, int $only = 0): array
{
    $stmt = $pdo->prepare(
        'SELECT t.id, t.title, t.artist, t.cover_url, t.genre_id, t.album, t.artist_id, t.album_id, g.name AS genre,
                (ug.genre_id IS NOT NULL) AS preferred
         FROM tracks t
         JOIN genres g ON g.id = t.genre_id
         LEFT JOIN user_genres ug ON ug.genre_id = t.genre_id AND ug.user_id = :uid_pref
         WHERE NOT EXISTS (SELECT 1 FROM swipes s WHERE s.track_id = t.id AND s.user_id = :uid_swipe)
           AND (:only1 = 0 OR t.id = :only2)
         ORDER BY preferred DESC, RAND()
         LIMIT :lim'
    );
    $stmt->bindValue('uid_pref', $userId, PDO::PARAM_INT);
    $stmt->bindValue('uid_swipe', $userId, PDO::PARAM_INT);
    $stmt->bindValue('only1', $only, PDO::PARAM_INT);
    $stmt->bindValue('only2', $only, PDO::PARAM_INT);
    $stmt->bindValue('lim', $limit * 4, PDO::PARAM_INT);
    $stmt->execute();

    $taste = get_taste($pdo, $userId);
    $tracks = array_map(static fn (array $row): array => [
        'id'          => (int) $row['id'],
        'title'       => $row['title'],
        'artist'      => $row['artist'],
        'cover_url'   => $row['cover_url'],
        'preview_url' => preview_src($row),
        'album'       => $row['album'],
        'artist_id'   => (int) $row['artist_id'],
        'album_id'    => (int) $row['album_id'],
        'genre'       => $row['genre'],
        'preferred'   => (bool) $row['preferred'],
        'reason'      => track_reason($taste, $row),
        'score'       => track_score($taste, (int) $row['genre_id'], $row['artist']),
    ], $stmt->fetchAll());
    usort($tracks, static fn (array $a, array $b): int => [$b['preferred'], $b['score']] <=> [$a['preferred'], $a['score']]);
    return array_slice($tracks, 0, $limit);
}

/**
 * Ajoute un morceau à « Mes likes » ; un ancien « je passe » devient « j'aime ».
 */
function like_track(PDO $pdo, int $userId, int $trackId): void
{
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('INSERT IGNORE INTO playlist_tracks (playlist_id, track_id) VALUES (:pid, :tid)');
    $stmt->execute(['pid' => get_user_playlist_id($pdo, $userId), 'tid' => $trackId]);
    $stmt = $pdo->prepare(
        "INSERT INTO swipes (user_id, track_id, action) VALUES (:uid, :tid, 'like') ON DUPLICATE KEY UPDATE action = 'like'"
    );
    $stmt->execute(['uid' => $userId, 'tid' => $trackId]);
    $pdo->commit();
}
