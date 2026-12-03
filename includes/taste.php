<?php
declare(strict_types=1);

/**
 * Goûts : compatibilité d'un morceau et « matchs » entre amis qui ont accepté de partager leurs goûts.
 */

/**
 * Historique résumé de l'utilisateur : swipes par genre et par artiste, genres préférés.
 */
function get_taste(PDO $pdo, int $userId): array
{
    $taste = ['genres' => [], 'artists' => [], 'preferred' => []];
    foreach (['genre_id' => 'genres', 'artist' => 'artists'] as $column => $key) {
        $stmt = $pdo->prepare(
            "SELECT t.$column AS k, SUM(s.action = 'like') AS likes, COUNT(*) AS total
             FROM swipes s JOIN tracks t ON t.id = s.track_id WHERE s.user_id = :uid GROUP BY t.$column"
        );
        $stmt->execute(['uid' => $userId]);
        foreach ($stmt->fetchAll() as $row) {
            $taste[$key][$row['k']] = [(int) $row['likes'], (int) $row['total']];
        }
    }
    $stmt = $pdo->prepare('SELECT genre_id FROM user_genres WHERE user_id = :uid');
    $stmt->execute(['uid' => $userId]);
    $taste['preferred'] = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    return $taste;
}

/**
 * Compatibilité de 1 à 99 %, calculée sur les vrais swipes :
 * part de likes dans le genre (lissée), bonus genre préféré, avis sur l'artiste.
 */
function track_score(array $taste, int $genreId, string $artist): int
{
    [$likes, $total] = $taste['genres'][$genreId] ?? [0, 0];
    $score = ($likes + 1) / ($total + 2);
    $score += in_array($genreId, $taste['preferred'], true) ? 0.15 : -0.05;
    if (isset($taste['artists'][$artist])) {
        [$likes, $total] = $taste['artists'][$artist];
        $score += 0.3 * (2 * $likes - $total) / $total;
    }
    return max(1, min(99, (int) round($score * 100)));
}

/** Pourquoi ce morceau est proposé, d'après les vrais swipes de l'utilisateur. */
function track_reason(array $taste, array $row): string
{
    [$likes, $total] = $taste['artists'][$row['artist']] ?? [0, 0];
    if ($likes > 0 && 2 * $likes >= $total) {
        return 'Tu as déjà liké ' . $row['artist'];
    }
    [$likes, $total] = $taste['genres'][(int) $row['genre_id']] ?? [0, 0];
    if ($likes >= 3 && 2 * $likes >= $total) {
        return 'Tu aimes ' . $likes . ' titres sur ' . $total . ' en ' . $row['genre'];
    }
    return in_array((int) $row['genre_id'], $taste['preferred'], true) ? $row['genre'] . ' fait partie de tes genres' : 'Pour sortir de tes habitudes';
}

/**
 * Amis qui ont liké ce morceau. Les DEUX personnes doivent avoir activé « Partager mes goûts ».
 */
function get_track_matches(PDO $pdo, int $userId, int $trackId): array
{
    $stmt = $pdo->prepare(
        "SELECT f.id AS friendship_id, u.pseudo, u.avatar_url
         FROM friendships f
         JOIN users me ON me.id = :u1 AND me.share_taste = 1
         JOIN users u ON u.id = IF(f.user_low = :u2, f.user_high, f.user_low) AND u.share_taste = 1
         JOIN playlists p ON p.user_id = u.id
         JOIN playlist_tracks pt ON pt.playlist_id = p.id AND pt.track_id = :tid
         WHERE f.status = 'accepted' AND (f.user_low = :u3 OR f.user_high = :u4)
         LIMIT 3"
    );
    $stmt->execute(['u1' => $userId, 'u2' => $userId, 'tid' => $trackId, 'u3' => $userId, 'u4' => $userId]);
    return array_map(static fn (array $row): array => [
        'friendship_id' => (int) $row['friendship_id'],
        'pseudo'        => $row['pseudo'],
        'avatar'        => is_valid_avatar_url($row['avatar_url']) ? $row['avatar_url'] : null,
    ], $stmt->fetchAll());
}

function super_like_available(PDO $pdo, int $userId): bool
{
    $stmt = $pdo->prepare('SELECT 1 FROM swipes WHERE user_id = :uid AND is_super = 1 AND created_at >= CURDATE() LIMIT 1');
    $stmt->execute(['uid' => $userId]);
    return $stmt->fetchColumn() === false;
}
