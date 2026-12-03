<?php
declare(strict_types=1);

require_once __DIR__ . '/discover.php';
require_once __DIR__ . '/years.php';

/** Fiche d'un titre (T27) : informations Deezer, plus mes propres likes et écoutes. */
const RECORD_TYPES = ['album' => 'Albums', 'single' => 'Singles', 'ep' => 'EP', 'compile' => 'Compilations'];

/** Identifiant Deezer d'un morceau du catalogue, ou 0. */
function catalog_deezer_id(PDO $pdo, int $trackId): int
{
    $stmt = $pdo->prepare('SELECT deezer_id FROM tracks WHERE id = :id');
    $stmt->execute(['id' => $trackId]);
    return (int) $stmt->fetchColumn();
}

/** @return array{liked_at: ?string, listens: int} ce que l'utilisateur connecté a fait de ce titre */
function my_track_facts(PDO $pdo, int $userId, int $deezerId): array
{
    $stmt = $pdo->prepare(
        'SELECT (SELECT MIN(pt.added_at) FROM playlist_tracks pt JOIN playlists p ON p.id = pt.playlist_id WHERE pt.track_id = t.id AND p.user_id = :u1) AS liked_at,
                (SELECT COUNT(*) FROM listens l WHERE l.track_id = t.id AND l.user_id = :u2) AS listens
         FROM tracks t WHERE t.deezer_id = :did'
    );
    $stmt->execute(['u1' => $userId, 'u2' => $userId, 'did' => $deezerId]);
    $row = $stmt->fetch() ?: ['liked_at' => null, 'listens' => 0];
    return ['liked_at' => $row['liked_at'], 'listens' => (int) $row['listens']];
}

/** Titre sans les mentions entre parenthèses, pour comparer les versions. */
function base_title(string $title): string
{
    $base = trim((string) preg_replace('/\s*[(\[].*$|\s+-\s+.*$/u', '', $title));
    return mb_strtolower($base !== '' ? $base : $title);
}

/** Autres versions (remix, live, rééditions) et reprises : [versions, reprises]. */
function other_versions(PDO $pdo, int $userId, array $data): array
{
    $base = base_title((string) $data['title']);
    $query = str_replace('"', '', $base);
    $artist = str_replace('"', '', (string) $data['artist']['name']);
    $versions = $covers = [];
    $seen = [];
    foreach (['track:"' . $query . '" artist:"' . $artist . '"', 'track:"' . $query . '"'] as $search) {
        foreach (deezer_tracks(deezer_cached($pdo, 'search', ['q' => $search, 'limit' => 50], 604800)) as $track) {
            if ($track['deezer_id'] === (int) $data['id'] || isset($seen[$track['deezer_id']]) || base_title($track['title']) !== $base) {
                continue;
            }
            $seen[$track['deezer_id']] = true;
            if ($track['artist_id'] === (int) $data['artist']['id']) {
                $versions[] = $track;
            } else {
                $covers[] = $track;
            }
        }
    }
    return [mark_liked($pdo, $userId, array_slice($versions, 0, 10)), mark_liked($pdo, $userId, array_slice($covers, 0, 10))];
}

function duration_label(int $seconds): string
{
    return intdiv($seconds, 60) . ' min ' . str_pad((string) ($seconds % 60), 2, '0', STR_PAD_LEFT);
}

/** Date Deezer « 2013-05-20 » → « 20 mai 2013 », ou chaîne vide. */
function french_date(mixed $date): string
{
    if (!is_string($date) || !preg_match('/\A(\d{4})-(\d{2})-(\d{2})/', $date, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
        return '';
    }
    $months = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    return ((int) $m[3] === 1 ? '1er' : (int) $m[3]) . ' ' . $months[(int) $m[2] - 1] . ' ' . $m[1];
}

/** Discographie d'un artiste, la plus récente d'abord. */
function artist_discography(PDO $pdo, int $artistId): array
{
    $albums = [];
    foreach (deezer_cached($pdo, 'artist/' . $artistId . '/albums', ['limit' => 300], 86400)['data'] ?? [] as $row) {
        if (empty($row['id']) || empty($row['title'])) {
            continue;
        }
        $type = (string) ($row['record_type'] ?? 'album');
        $albums[(int) $row['id']] = ['id' => (int) $row['id'], 'title' => (string) $row['title'], 'cover' => deezer_image($row['cover_big'] ?? ''),
            'year' => (int) substr((string) ($row['release_date'] ?? ''), 0, 4), 'date' => (string) ($row['release_date'] ?? ''), 'type' => isset(RECORD_TYPES[$type]) ? $type : 'album'];
    }
    usort($albums, static fn (array $a, array $b): int => $b['date'] <=> $a['date']);
    return $albums;
}
