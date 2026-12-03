<?php
declare(strict_types=1);

require_once __DIR__ . '/discover.php';

/**
 * Mix à deux (T28) : seulement entre amis acceptés qui partagent tous deux leurs goûts.
 */
const DUO_SIZE = 40;

/** Les deux membres d'une amitié acceptée partagent-ils leurs goûts ? $userId vient de la session. */
function duo_allowed(PDO $pdo, int $userId, array $friendship): bool
{
    if ($friendship['status'] !== 'accepted') {
        return false;
    }
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE id IN (:me, :friend) AND share_taste = 1');
    $stmt->execute(['me' => $userId, 'friend' => $friendship['friend_id']]);
    return (int) $stmt->fetchColumn() === 2;
}

/** @return array<int, int> titres likés (identifiant => genre) */
function duo_likes(PDO $pdo, int $memberId): array
{
    $stmt = $pdo->prepare('SELECT t.id, t.genre_id FROM playlist_tracks pt JOIN playlists p ON p.id = pt.playlist_id JOIN tracks t ON t.id = pt.track_id WHERE p.user_id = :uid');
    $stmt->execute(['uid' => $memberId]);
    return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
}

/**
 * Le mix du jour, le même pour les deux amis : likes communs, likes de l'un dans un genre de l'autre,
 * puis nouveautés des genres communs. Aucun titre refusé par l'un des deux. Accès vérifié par duo_allowed().
 */
function duo_mix(PDO $pdo, int $userId, array $friendship): array
{
    $friendId = (int) $friendship['friend_id'];
    [$mine, $theirs] = [duo_likes($pdo, $userId), duo_likes($pdo, $friendId)];
    $stmt = $pdo->prepare('SELECT DISTINCT track_id FROM swipes WHERE user_id IN (:me, :friend) AND action = \'dislike\'');
    $stmt->execute(['me' => $userId, 'friend' => $friendId]);
    $refused = array_flip($stmt->fetchAll(PDO::FETCH_COLUMN));
    $genres = array_intersect_key(array_flip($mine), array_flip($theirs));

    $seed = date('Y-m-d') . '-' . $friendship['id'] . '-';
    $pick = static function (array $ids, int $size) use ($seed, $refused): array {
        $ids = array_filter($ids, static fn ($id): bool => !isset($refused[$id]));
        usort($ids, static fn ($a, $b): int => sha1($seed . $a) <=> sha1($seed . $b));
        return array_slice($ids, 0, $size);
    };
    $shared = array_keys(array_intersect_key($mine, $theirs));
    $inCommon = static fn (array $likes, array $other): array => array_keys(array_filter(array_diff_key($likes, $other), static fn ($genre): bool => isset($genres[$genre])));
    $reasons = [];
    foreach ([['Vous l\'aimez tous les deux', $pick($shared, 14)], ['Dans tes likes', $pick($inCommon($mine, $theirs), 8)], ['Dans les likes de ' . $friendship['pseudo'], $pick($inCommon($theirs, $mine), 8)]] as [$reason, $ids]) {
        $reasons += array_fill_keys($ids, $reason);
    }
    $rows = $pdo->query('SELECT id, genre_id FROM tracks WHERE deezer_id IS NOT NULL ORDER BY popularity DESC LIMIT 1500')->fetchAll(PDO::FETCH_KEY_PAIR);
    $fresh = array_keys(array_filter(array_diff_key($rows, $mine, $theirs), static fn ($genre): bool => isset($genres[$genre])));
    $reasons += array_fill_keys($pick(array_slice($fresh, 0, 150), DUO_SIZE - count($reasons)), 'À découvrir ensemble');
    if (!$reasons) {
        return [];
    }
    $ids = array_keys($reasons);
    $tracks = fetch_tracks($pdo, $userId, 'SELECT ' . MUSIC_COLUMNS . ' FROM tracks t WHERE t.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', $ids);
    usort($tracks, static fn (array $a, array $b): int => sha1($seed . 'o' . $a['id']) <=> sha1($seed . 'o' . $b['id']));
    return array_map(static fn (array $track): array => $track + ['reason' => $reasons[$track['id']]], $tracks);
}
