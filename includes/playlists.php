<?php
declare(strict_types=1);

require_once __DIR__ . '/music.php';

/**
 * Playlists privées : chaque requête filtre par user_id.
 */
const PLAYLIST_NAME_MAX = 60;
const PLAYLISTS_MAX = 50;
const PLAYLIST_TRACKS_MAX = 300;

/** Nom valide, ou null. */
function playlist_name(mixed $value): ?string
{
    $name = is_string($value) && mb_check_encoding($value, 'UTF-8') ? trim($value) : '';
    return $name !== '' && mb_strlen($name) <= PLAYLIST_NAME_MAX ? $name : null;
}

function list_playlists(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare(
        'SELECT p.id, p.name, COUNT(pt.track_id) AS total FROM custom_playlists p
         LEFT JOIN custom_playlist_tracks pt ON pt.playlist_id = p.id
         WHERE p.user_id = :uid GROUP BY p.id, p.name ORDER BY p.id DESC'
    );
    $stmt->execute(['uid' => $userId]);
    $playlists = [];
    foreach ($stmt->fetchAll() as $row) {
        $playlists[(int) $row['id']] = ['id' => (int) $row['id'], 'name' => $row['name'], 'total' => (int) $row['total'], 'covers' => []];
    }
    // Mosaïque : les 4 dernières pochettes
    $stmt = $pdo->prepare(
        'SELECT pt.playlist_id, t.cover_url FROM custom_playlist_tracks pt
         JOIN custom_playlists p ON p.id = pt.playlist_id JOIN tracks t ON t.id = pt.track_id
         WHERE p.user_id = :uid ORDER BY pt.added_at DESC, t.id DESC'
    );
    $stmt->execute(['uid' => $userId]);
    foreach ($stmt->fetchAll() as $row) {
        $id = (int) $row['playlist_id'];
        if (count($playlists[$id]['covers']) < 4) {
            $playlists[$id]['covers'][] = small_cover($row['cover_url']);
        }
    }
    return array_values($playlists);
}

function get_playlist(PDO $pdo, int $userId, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT id, name FROM custom_playlists WHERE id = :id AND user_id = :uid');
    $stmt->execute(['id' => $id, 'uid' => $userId]);
    return $stmt->fetch() ?: null;
}

/** @return int|null identifiant créé, ou null si la limite est atteinte */
function create_playlist(PDO $pdo, int $userId, string $name): ?int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM custom_playlists WHERE user_id = :uid');
    $stmt->execute(['uid' => $userId]);
    if ((int) $stmt->fetchColumn() >= PLAYLISTS_MAX) {
        return null;
    }
    $stmt = $pdo->prepare('INSERT INTO custom_playlists (user_id, name) VALUES (:uid, :name)');
    $stmt->execute(['uid' => $userId, 'name' => $name]);
    return (int) $pdo->lastInsertId();
}

function rename_playlist(PDO $pdo, int $userId, int $id, string $name): void
{
    $stmt = $pdo->prepare('UPDATE custom_playlists SET name = :name WHERE id = :id AND user_id = :uid');
    $stmt->execute(['name' => $name, 'id' => $id, 'uid' => $userId]);
}

function delete_playlist(PDO $pdo, int $userId, int $id): int
{
    $stmt = $pdo->prepare('DELETE FROM custom_playlists WHERE id = :id AND user_id = :uid');
    $stmt->execute(['id' => $id, 'uid' => $userId]);
    return $stmt->rowCount();
}

function remove_from_playlist(PDO $pdo, int $userId, int $id, int $trackId): int
{
    $stmt = $pdo->prepare(
        'DELETE pt FROM custom_playlist_tracks pt JOIN custom_playlists p ON p.id = pt.playlist_id
         WHERE p.id = :id AND p.user_id = :uid AND pt.track_id = :tid'
    );
    $stmt->execute(['id' => $id, 'uid' => $userId, 'tid' => $trackId]);
    return $stmt->rowCount();
}

function add_to_playlist(PDO $pdo, int $playlistId, int $trackId): bool
{
    $stmt = $pdo->prepare('INSERT IGNORE INTO custom_playlist_tracks (playlist_id, track_id) VALUES (:pid, :tid)');
    $stmt->execute(['pid' => $playlistId, 'tid' => $trackId]);
    return $stmt->rowCount() > 0;
}

function playlist_tracks(PDO $pdo, int $userId, int $id): array
{
    return fetch_tracks($pdo, $userId,
        'SELECT ' . MUSIC_COLUMNS . ' FROM custom_playlist_tracks pt JOIN custom_playlists p ON p.id = pt.playlist_id
         JOIN tracks t ON t.id = pt.track_id WHERE p.id = :id AND p.user_id = :owner ORDER BY pt.added_at, t.id',
        ['id' => $id, 'owner' => $userId]);
}

function mosaic_html(array $covers): string
{
    if (count($covers) < 4) {
        return cover_html($covers[0] ?? '');
    }
    return '<span class="mosaic">' . implode('', array_map('cover_html', $covers)) . '</span>';
}

function playlist_tile(array $playlist): string
{
    return '<li class="tile"><a class="album-tile" href="playlist.php?id=' . $playlist['id'] . '">' . mosaic_html($playlist['covers'])
        . '<span class="tile__title">' . e($playlist['name']) . '</span><span class="text-small text-secondary">'
        . $playlist['total'] . ' titre' . ($playlist['total'] > 1 ? 's' : '') . '</span></a></li>';
}
