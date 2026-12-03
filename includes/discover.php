<?php
declare(strict_types=1);

require_once __DIR__ . '/listens.php';

/**
 * Découverte : sélections personnelles, artistes suivis, recherches récentes. Tout est privé (user_id).
 */
const FOLLOWS_MAX = 200;
const SEARCHES_KEPT = 10;
/** Sélections de mix.php : titre, description. */
const MIXES = [
    'semaine'  => ['Découvertes de la semaine', 'Des artistes proches de tes goûts, jamais swipés. Renouvelées chaque lundi.'],
    'mois'     => ['Likés ce mois-ci', 'Tes coups de cœur du mois.'],
    'oublies'  => ['Les oubliés', "Likés il y a plus d'un mois et pas réécoutés depuis."],
    'supers'   => ['Mes super likes', 'Seulement tes plus grands coups de cœur.'],
    'ecoutes'  => ['Les plus écoutés', 'Tes titres préférés, au temps d\'écoute.'],
    'artistes' => ['Mix de tes artistes', 'Un titre après l\'autre, tes artistes likés. Nouveau chaque jour.'],
];
const GENRE_MIX_SIZE = 40;
/** Époques (mix.php?type=epoque&d=1980). */
const DECADES = [1960 => 'Années 60', 1970 => 'Années 70', 1980 => 'Années 80', 1990 => 'Années 90', 2000 => 'Années 2000', 2010 => 'Années 2010', 2020 => 'Années 2020'];
/** Sélections calculées à partir de mes likes (bibliothèque). */
const SMART_MIXES = ['mois', 'oublies', 'supers', 'ecoutes'];

/** @return array<int, array> morceaux d'une sélection */
function mix_tracks(PDO $pdo, int $userId, string $type): array
{
    if ($type === 'semaine') {
        return weekly_discoveries($pdo, $userId);
    }
    $likes = ' FROM playlist_tracks pt JOIN playlists p ON p.id = pt.playlist_id JOIN tracks t ON t.id = pt.track_id';
    [$sql, $params] = match ($type) {
        'mois'    => [$likes . ' WHERE p.user_id = :owner AND pt.added_at >= :from ORDER BY pt.added_at DESC, t.id DESC LIMIT 100', ['from' => date('Y-m-01')]],
        'oublies' => [$likes . ' WHERE p.user_id = :owner AND pt.added_at < NOW() - INTERVAL 30 DAY
                      AND NOT EXISTS (SELECT 1 FROM listens l WHERE l.user_id = p.user_id AND l.track_id = t.id AND l.listened_at > NOW() - INTERVAL 30 DAY)
                      ORDER BY pt.added_at LIMIT 100', []],
        'supers'  => [$likes . ' JOIN swipes s ON s.track_id = t.id AND s.user_id = p.user_id AND s.is_super = 1 WHERE p.user_id = :owner ORDER BY s.created_at DESC LIMIT 100', []],
        'ecoutes' => [' FROM listens l JOIN tracks t ON t.id = l.track_id WHERE l.user_id = :owner GROUP BY t.id ORDER BY SUM(l.seconds) DESC, t.id LIMIT 50', []],
        default   => [' FROM tracks t WHERE t.artist_id IN (SELECT t2.artist_id FROM playlist_tracks pt JOIN playlists p ON p.id = pt.playlist_id
                      JOIN tracks t2 ON t2.id = pt.track_id WHERE p.user_id = :owner) ORDER BY SHA2(CONCAT(t.id, :seed), 256) LIMIT 40', ['seed' => date('Y-m-d') . $userId]],
    };
    return fetch_tracks($pdo, $userId, 'SELECT ' . MUSIC_COLUMNS . $sql, $params + ['owner' => $userId]);
}

/** Mix d'un genre : mes likes et des titres populaires, sans mes dislikes. Le même toute la journée. */
function genre_mix(PDO $pdo, int $userId, int $genreId): array
{
    return fetch_tracks($pdo, $userId,
        'SELECT * FROM (SELECT ' . MUSIC_COLUMNS . " FROM tracks t LEFT JOIN swipes s ON s.track_id = t.id AND s.user_id = :owner
         WHERE t.genre_id = :gid AND (s.action IS NULL OR s.action = 'like') ORDER BY (s.action IS NOT NULL) DESC, t.popularity DESC LIMIT 120) best
         ORDER BY SHA2(CONCAT(best.id, :seed), 256) LIMIT " . GENRE_MIX_SIZE,
        ['owner' => $userId, 'gid' => $genreId, 'seed' => date('Y-m-d') . $userId]);
}

/** Voyage dans une époque, sans mes dislikes. Le même toute la journée. */
function decade_mix(PDO $pdo, int $userId, int $decade): array
{
    return fetch_tracks($pdo, $userId,
        'SELECT * FROM (SELECT ' . MUSIC_COLUMNS . " FROM tracks t LEFT JOIN swipes s ON s.track_id = t.id AND s.user_id = :owner
         WHERE t.release_year BETWEEN :from AND :to AND (s.action IS NULL OR s.action = 'like') ORDER BY t.popularity DESC LIMIT 120) best
         ORDER BY SHA2(CONCAT(best.id, :seed), 256) LIMIT " . GENRE_MIX_SIZE,
        ['owner' => $userId, 'from' => $decade, 'to' => $decade + 9, 'seed' => date('Y-m-d') . $userId]);
}

/** Époques assez remplies pour être proposées. */
function available_decades(PDO $pdo): array
{
    $counts = $pdo->query('SELECT FLOOR(release_year / 10) * 10 AS decade, COUNT(*) FROM tracks WHERE release_year >= 1960 GROUP BY decade HAVING COUNT(*) >= 5')->fetchAll(PDO::FETCH_KEY_PAIR);
    return array_intersect_key(DECADES, $counts);
}

/** Genres choisis par l'utilisateur : [id => nom]. */
function my_genres(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare('SELECT g.id, g.name FROM user_genres ug JOIN genres g ON g.id = ug.genre_id WHERE ug.user_id = :uid ORDER BY g.name');
    $stmt->execute(['uid' => $userId]);
    return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
}

/** 30 titres d'artistes proches de mes likes, les mêmes toute la semaine (appels Deezer gardés 7 jours). */
function weekly_discoveries(PDO $pdo, int $userId): array
{
    $week = date('o-W');
    $stmt = $pdo->prepare(
        'SELECT DISTINCT t.artist_id FROM playlist_tracks pt JOIN playlists p ON p.id = pt.playlist_id JOIN tracks t ON t.id = pt.track_id
         WHERE p.user_id = :uid AND t.artist_id IS NOT NULL AND pt.added_at < :monday ORDER BY SHA2(CONCAT(t.artist_id, :seed), 256) LIMIT 4'
    );
    $monday = date('Y-m-d', strtotime('monday this week'));
    $stmt->execute(['uid' => $userId, 'monday' => $monday, 'seed' => $week]);
    $seeds = $stmt->fetchAll(PDO::FETCH_COLUMN);
    if (!$seeds) { // compte tout neuf : likes de la semaine
        $stmt->execute(['uid' => $userId, 'monday' => '2100-01-01', 'seed' => $week]);
        $seeds = $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
    $stmt = $pdo->prepare('SELECT t.deezer_id FROM swipes s JOIN tracks t ON t.id = s.track_id WHERE s.user_id = :uid AND t.deezer_id IS NOT NULL');
    $stmt->execute(['uid' => $userId]);
    $known = array_flip($stmt->fetchAll(PDO::FETCH_COLUMN));
    $found = [];
    $names = [];
    foreach ($seeds as $seed) {
        $stmt = $pdo->prepare('SELECT artist FROM tracks WHERE artist_id = :aid LIMIT 1');
        $stmt->execute(['aid' => $seed]);
        $names[$seed] = (string) $stmt->fetchColumn();
        $related = deezer_artists(deezer_cached($pdo, 'artist/' . (int) $seed . '/related', ['limit' => 12], 604800));
        usort($related, static fn (array $a, array $b): int => md5($week . $a['id']) <=> md5($week . $b['id']));
        foreach (array_slice($related, 0, 3) as $artist) {
            foreach (array_slice(deezer_tracks(deezer_cached($pdo, 'artist/' . $artist['id'] . '/top', ['limit' => 5], 604800)), 0, 3) as $track) {
                if (!isset($known[$track['deezer_id']])) {
                    $track['reason'] = isset($names[$seed]) ? 'Artiste proche : ' . $names[$seed] : '';
                    $found[$track['deezer_id']] = $track;
                }
            }
        }
    }
    usort($found, static fn (array $a, array $b): int => md5($week . $a['deezer_id']) <=> md5($week . $b['deezer_id']));
    return mark_liked($pdo, $userId, array_slice($found, 0, 30));
}

/** Titres proches d'un morceau : radio Deezer de son artiste. */
function similar_tracks(PDO $pdo, int $userId, int $artistId, int $limit = 25): array
{
    return $artistId > 0 ? mark_liked($pdo, $userId, deezer_tracks(deezer_cached($pdo, 'artist/' . $artistId . '/radio', ['limit' => $limit], 3600))) : [];
}

/** Dernier titre liké et ses titres proches : [titre, morceaux] ou null. */
function because_track(PDO $pdo, int $userId): ?array
{
    $stmt = $pdo->prepare(
        'SELECT t.title, t.artist_id FROM playlist_tracks pt JOIN playlists p ON p.id = pt.playlist_id JOIN tracks t ON t.id = pt.track_id
         WHERE p.user_id = :uid AND t.artist_id IS NOT NULL ORDER BY pt.added_at DESC, t.id DESC LIMIT 1'
    );
    $stmt->execute(['uid' => $userId]);
    $seed = $stmt->fetch();
    $tracks = $seed === false ? [] : similar_tracks($pdo, $userId, (int) $seed['artist_id']);
    return $tracks ? [$seed['title'], array_slice($tracks, 0, 15)] : null;
}

// --- Artistes suivis -----------------------------------------------------------
function list_followed(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare('SELECT artist_id AS id, name, picture FROM followed_artists WHERE user_id = :uid ORDER BY created_at DESC, artist_id');
    $stmt->execute(['uid' => $userId]);
    return array_map(static fn (array $a): array => ['id' => (int) $a['id'], 'name' => $a['name'], 'picture' => deezer_image($a['picture'])], $stmt->fetchAll());
}

function is_following(PDO $pdo, int $userId, int $artistId): bool
{
    $stmt = $pdo->prepare('SELECT 1 FROM followed_artists WHERE user_id = :uid AND artist_id = :aid');
    $stmt->execute(['uid' => $userId, 'aid' => $artistId]);
    return (bool) $stmt->fetchColumn();
}

/** Faux si la limite est atteinte. Nom et photo viennent de Deezer, jamais du formulaire. */
function follow_artist(PDO $pdo, int $userId, array $artist): bool
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM followed_artists WHERE user_id = :uid');
    $stmt->execute(['uid' => $userId]);
    if ((int) $stmt->fetchColumn() >= FOLLOWS_MAX) {
        return false;
    }
    $stmt = $pdo->prepare('INSERT IGNORE INTO followed_artists (user_id, artist_id, name, picture) VALUES (:uid, :aid, :name, :picture)');
    $stmt->execute(['uid' => $userId, 'aid' => (int) $artist['id'], 'name' => mb_substr((string) $artist['name'], 0, 255), 'picture' => deezer_image($artist['picture_big'] ?? '')]);
    return true;
}

function unfollow_artist(PDO $pdo, int $userId, int $artistId): void
{
    $stmt = $pdo->prepare('DELETE FROM followed_artists WHERE user_id = :uid AND artist_id = :aid');
    $stmt->execute(['uid' => $userId, 'aid' => $artistId]);
}

/** Radar des sorties : 6 derniers mois, artistes suivis d'abord, puis artistes likés récemment. */
function release_radar(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare(
        'SELECT artist_id, MAX(name) AS name FROM (
            (SELECT artist_id, name, 0 AS rank_order, created_at AS moment FROM followed_artists WHERE user_id = :u1)
            UNION ALL
            (SELECT t.artist_id, t.artist, 1, pt.added_at FROM playlist_tracks pt JOIN playlists p ON p.id = pt.playlist_id
             JOIN tracks t ON t.id = pt.track_id WHERE p.user_id = :u2 AND t.artist_id IS NOT NULL)
         ) artists GROUP BY artist_id ORDER BY MIN(rank_order), MAX(moment) DESC LIMIT 15'
    );
    $stmt->execute(['u1' => $userId, 'u2' => $userId]);
    $since = date('Y-m-d', strtotime('-6 months'));
    $albums = [];
    foreach ($stmt->fetchAll() as $artist) {
        foreach (deezer_cached($pdo, 'artist/' . (int) $artist['artist_id'] . '/albums', ['limit' => 100], 86400)['data'] ?? [] as $album) {
            if (!empty($album['id']) && ($album['release_date'] ?? '') >= $since) {
                $albums[(int) $album['id']] = ['id' => (int) $album['id'], 'title' => (string) $album['title'], 'cover' => deezer_image($album['cover_big'] ?? ''),
                    'artist' => $artist['name'], 'date' => (string) $album['release_date']];
            }
        }
    }
    usort($albums, static fn (array $a, array $b): int => $b['date'] <=> $a['date']);
    return array_slice($albums, 0, 60);
}

// --- Recherches récentes ---------------------------------------------------------
function remember_search(PDO $pdo, int $userId, string $q): void
{
    $stmt = $pdo->prepare('REPLACE INTO search_history (user_id, q) VALUES (:uid, :q)');
    $stmt->execute(['uid' => $userId, 'q' => $q]);
    $stmt = $pdo->prepare('SELECT id FROM search_history WHERE user_id = :uid ORDER BY id DESC LIMIT 1 OFFSET ' . SEARCHES_KEPT);
    $stmt->execute(['uid' => $userId]);
    $old = $stmt->fetchColumn();
    if ($old !== false) {
        $stmt = $pdo->prepare('DELETE FROM search_history WHERE user_id = :uid AND id <= :id');
        $stmt->execute(['uid' => $userId, 'id' => $old]);
    }
}

/** @return string[] */
function recent_searches(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare('SELECT q FROM search_history WHERE user_id = :uid ORDER BY id DESC');
    $stmt->execute(['uid' => $userId]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function clear_searches(PDO $pdo, int $userId): void
{
    $stmt = $pdo->prepare('DELETE FROM search_history WHERE user_id = :uid');
    $stmt->execute(['uid' => $userId]);
}

/** Carte colorée vers une sélection (accueil, bibliothèque). */
function mix_card(string $href, string $title, string $text, int $color): string
{
    return '<li><a class="mix-card genre-tile--' . ($color % 6) . '" href="' . e($href) . '"><strong>' . e($title) . '</strong><span class="text-small">' . e($text) . '</span></a></li>';
}
