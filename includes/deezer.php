<?php
declare(strict_types=1);

/**
 * Client Deezer (gratuit, sans clé) : titres, albums, photos et extraits de 30 s.
 * Les appels partent du serveur et ne contiennent aucune donnée sur l'utilisateur.
 */
require_once __DIR__ . '/years.php';

const DEEZER_TIMEOUT = 6;
/** Imports de nouveaux titres Deezer par session : au plus DEEZER_IMPORTS_MAX par fenêtre (revue T35). */
const DEEZER_IMPORTS_MAX = 60;
const DEEZER_IMPORTS_WINDOW = 600;

/**
 * Appelle Deezer. Retourne null en cas d'échec (journalisé) : la page reste utilisable.
 */
function deezer_get(string $path, array $query = []): ?array
{
    $curl = curl_init('https://api.deezer.com/' . $path . ($query ? '?' . http_build_query($query) : ''));
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => DEEZER_TIMEOUT,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_PROTOCOLS      => CURLPROTO_HTTPS,
        CURLOPT_HTTPHEADER     => ['Accept: application/json'],
    ]);
    $body = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $data = is_string($body) ? json_decode($body, true) : null;
    if ($status !== 200 || !is_array($data) || isset($data['error'])) {
        error_log('MusicSwipe deezer : échec ' . strtok($path, '?') . ' (HTTP ' . $status . ')');
        return null;
    }
    return $data;
}

/**
 * Même appel, gardé en base pendant $ttl secondes.
 */
function deezer_cached(PDO $pdo, string $path, array $query, int $ttl): ?array
{
    $key = hash('sha256', $path . '?' . http_build_query($query));
    $stmt = $pdo->prepare('SELECT payload FROM api_cache WHERE cache_key = :k AND expires_at > NOW()');
    $stmt->execute(['k' => $key]);
    $payload = $stmt->fetchColumn();
    if (is_string($payload)) {
        return json_decode($payload, true);
    }
    $data = deezer_get($path, $query);
    if ($data !== null) {
        if (random_int(1, 50) === 1) {
            $pdo->exec('DELETE FROM api_cache WHERE expires_at < NOW()');
        }
        $stmt = $pdo->prepare(
            'REPLACE INTO api_cache (cache_key, payload, expires_at) VALUES (:k, :p, DATE_ADD(NOW(), INTERVAL :ttl SECOND))'
        );
        $stmt->execute(['k' => $key, 'p' => json_encode($data, JSON_UNESCAPED_UNICODE), 'ttl' => $ttl]);
    }
    return $data;
}

/**
 * Adresse d'image Deezer sûre, ou chaîne vide.
 */
function deezer_image(mixed $url): string
{
    return is_string($url) && preg_match('#\Ahttps://[a-z0-9-]+\.dzcdn\.net/[^\s"<>]+\z#', $url) && strlen($url) <= 500 ? $url : '';
}

/**
 * Morceau Deezer → forme commune du site, ou null s'il n'a pas d'extrait.
 * $album complète les morceaux d'une page album (Deezer n'y répète pas l'album).
 */
function deezer_track(array $row, array $album = []): ?array
{
    if (empty($row['id']) || empty($row['preview']) || !isset($row['title'], $row['artist']['name'])) {
        return null;
    }
    $album = ($row['album'] ?? []) + $album;
    return [
        'deezer_id'  => (int) $row['id'],
        'title'      => mb_substr((string) $row['title'], 0, 255),
        'artist'     => mb_substr((string) $row['artist']['name'], 0, 255),
        'artist_id'  => (int) ($row['artist']['id'] ?? 0),
        'album'      => mb_substr((string) ($album['title'] ?? ''), 0, 255),
        'album_id'   => (int) ($album['id'] ?? 0),
        'cover'      => deezer_image($album['cover_xl'] ?? $album['cover_big'] ?? ''),
        'popularity' => (int) ($row['rank'] ?? 0),
    ];
}

/**
 * @return array<int, array> morceaux lisibles d'une réponse Deezer
 */
function deezer_tracks(?array $response, array $album = []): array
{
    return array_values(array_filter(array_map(
        static fn (array $row): ?array => deezer_track($row, $album),
        $response['data'] ?? []
    )));
}

/**
 * Ajoute un morceau au catalogue (ou retrouve le sien). Retourne son identifiant.
 */
function store_deezer_track(PDO $pdo, array $track, int $genreId): int
{
    $stmt = $pdo->prepare(
        'INSERT INTO tracks (title, artist, cover_url, preview_url, genre_id, deezer_id, artist_id, album, album_id, popularity)
         VALUES (:title, :artist, :cover, \'\', :genre, :did, :aid, :album, :alid, :pop)
         ON DUPLICATE KEY UPDATE popularity = VALUES(popularity)'
    );
    $stmt->execute([
        'title' => $track['title'], 'artist' => $track['artist'], 'cover' => $track['cover'], 'genre' => $genreId,
        'did' => $track['deezer_id'], 'aid' => $track['artist_id'] ?: null, 'album' => $track['album'] ?: null,
        'alid' => $track['album_id'] ?: null, 'pop' => $track['popularity'],
    ]);
    $stmt = $pdo->prepare('SELECT id FROM tracks WHERE deezer_id = :did');
    $stmt->execute(['did' => $track['deezer_id']]);
    return (int) $stmt->fetchColumn();
}

/**
 * Réserve un import Deezer pour la session courante ; false si la limite est atteinte.
 * Empêche un compte de remplir le catalogue ou d'enchaîner les appels à Deezer avec des identifiants au hasard.
 */
function take_deezer_import_slot(): bool
{
    // Les API ferment la session tôt pour ne pas bloquer les autres requêtes : on la rouvre le temps de compter
    $reopen = session_status() !== PHP_SESSION_ACTIVE && session_id() !== '' && !headers_sent();
    if ($reopen) {
        session_start();
    }
    $now = time();
    $recent = array_values(array_filter(
        (array) ($_SESSION['deezer_imports'] ?? []),
        static fn ($at): bool => is_int($at) && $now - $at < DEEZER_IMPORTS_WINDOW
    ));
    $allowed = count($recent) < DEEZER_IMPORTS_MAX;
    if ($allowed) {
        $recent[] = $now;
    }
    $_SESSION['deezer_imports'] = $recent;
    if ($reopen) {
        session_write_close();
    }
    return $allowed;
}

/**
 * Ajoute un morceau connu seulement par son identifiant Deezer (like depuis la recherche, un album…).
 */
function import_deezer_id(PDO $pdo, int $deezerId): ?int
{
    $stmt = $pdo->prepare('SELECT id FROM tracks WHERE deezer_id = :did');
    $stmt->execute(['did' => $deezerId]);
    $id = $stmt->fetchColumn();
    if ($id !== false) {
        return (int) $id;
    }
    if (!take_deezer_import_slot()) {
        error_log('MusicSwipe deezer : limite d\'imports atteinte pour la session');
        return null;
    }
    $data = deezer_get('track/' . $deezerId);
    $track = $data === null ? null : deezer_track($data);
    if ($track === null) {
        return null;
    }
    $id = store_deezer_track($pdo, $track, guess_genre_id($pdo, $track));
    $stmt = $pdo->prepare('UPDATE tracks SET release_year = :year WHERE id = :id');
    $stmt->execute(['year' => deezer_year($data) ?? 0, 'id' => $id]);
    return $id;
}

/**
 * Genre d'un morceau : celui de l'artiste s'il est déjà au catalogue, sinon celui de l'album Deezer, sinon « Autre ».
 */
function guess_genre_id(PDO $pdo, array $track): int
{
    $stmt = $pdo->prepare('SELECT genre_id FROM tracks WHERE artist_id = :aid GROUP BY genre_id ORDER BY COUNT(*) DESC LIMIT 1');
    $stmt->execute(['aid' => $track['artist_id']]);
    $genre = $stmt->fetchColumn();
    if ($genre !== false) {
        return (int) $genre;
    }
    $album = $track['album_id'] > 0 ? deezer_cached($pdo, 'album/' . $track['album_id'], [], 86400) : null;
    $stmt = $pdo->prepare("SELECT id FROM genres WHERE deezer_genre_id = :did OR name = 'Autre' ORDER BY (name = 'Autre') LIMIT 1");
    $stmt->execute(['did' => (int) ($album['genre_id'] ?? 0)]);
    $id = $stmt->fetchColumn();
    if ($id === false) {
        throw new PDOException('genre Autre absent');
    }
    return (int) $id;
}

/**
 * Adresse d'écoute : api/preview.php redirige vers un extrait frais (les liens Deezer expirent en 15 minutes).
 */
function preview_src(array $track): string
{
    return !empty($track['id']) ? 'api/preview.php?track=' . (int) $track['id'] : 'api/preview.php?deezer=' . (int) ($track['deezer_id'] ?? 0);
}

/**
 * Extrait frais d'un morceau Deezer, ou null.
 */
function fresh_preview(PDO $pdo, int $deezerId): ?string
{
    $data = deezer_cached($pdo, 'track/' . $deezerId, [], 600);
    $url = $data['preview'] ?? '';
    return is_string($url) && preg_match('#\Ahttps://[a-z0-9-]+\.dzcdn\.net/#', $url) ? $url : null;
}

/**
 * Recharge la pile quand elle se vide : titres d'artistes proches de ceux des genres préférés.
 * Au maximum une fois toutes les 10 minutes et par utilisateur.
 */
function refill_catalog(PDO $pdo, int $userId): void
{
    $stmt = $pdo->prepare('INSERT IGNORE INTO api_cache (cache_key, payload, expires_at) VALUES (:k, \'1\', NOW() + INTERVAL 1 DAY)');
    $stmt->execute(['k' => hash('sha256', 'refill:' . $userId . ':' . substr(date('YmdHi'), 0, 11))]);
    if ($stmt->rowCount() === 0) {
        return;
    }
    $stmt = $pdo->prepare(
        "SELECT t.artist_id, t.genre_id FROM tracks t
         JOIN user_genres ug ON ug.genre_id = t.genre_id AND ug.user_id = :uid
         LEFT JOIN swipes s ON s.track_id = t.id AND s.user_id = :uid2 AND s.action = 'like'
         WHERE t.artist_id IS NOT NULL GROUP BY t.artist_id, t.genre_id ORDER BY (COUNT(s.id) > 0) DESC, RAND() LIMIT 4"
    );
    $stmt->execute(['uid' => $userId, 'uid2' => $userId]);
    foreach ($stmt->fetchAll() as $seed) {
        $related = deezer_cached($pdo, 'artist/' . (int) $seed['artist_id'] . '/related', ['limit' => 10], 604800);
        $artists = $related['data'] ?? [];
        shuffle($artists);
        foreach (array_slice($artists, 0, 2) as $artist) {
            foreach (deezer_tracks(deezer_get('artist/' . (int) $artist['id'] . '/top', ['limit' => 5])) as $track) {
                store_deezer_track($pdo, $track, (int) $seed['genre_id']);
            }
        }
    }
    fill_years($pdo, 8);
}
