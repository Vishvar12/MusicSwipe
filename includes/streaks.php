<?php
declare(strict_types=1);

/**
 * Flammes : +1 quand les DEUX amis s'envoient un son le même jour (heure de Paris).
 * Tout est calculé par le serveur ; le client ne fournit ni compteur ni date.
 */
const STREAK_VISIBLE_FROM = 3;
const STREAK_MILESTONES = [3, 7, 30, 100];
const STREAK_DANGER_HOUR = 18;

function paris_now(): DateTimeImmutable
{
    return new DateTimeImmutable('now', new DateTimeZone('Europe/Paris'));
}

/**
 * Enregistre l'envoi d'un son (dans la transaction de l'envoi, relation déjà verrouillée).
 */
function record_streak_sound(PDO $pdo, array $friendship, int $userId, ?DateTimeImmutable $now = null): void
{
    $now ??= paris_now();
    $today = $now->format('Y-m-d');
    $yesterday = $now->modify('-1 day')->format('Y-m-d');

    $stmt = $pdo->prepare('INSERT IGNORE INTO streaks (friendship_id) VALUES (:fid)');
    $stmt->execute(['fid' => $friendship['id']]);
    $stmt = $pdo->prepare('SELECT * FROM streaks WHERE friendship_id = :fid FOR UPDATE');
    $stmt->execute(['fid' => $friendship['id']]);
    $streak = $stmt->fetch();

    $isLow = (int) $friendship['user_low'] === $userId;
    $streak[$isLow ? 'low_day' : 'high_day'] = $today;
    if ($streak['low_day'] === $today && $streak['high_day'] === $today && $streak['last_day'] !== $today) {
        $streak['count'] = $streak['last_day'] === $yesterday ? (int) $streak['count'] + 1 : 1;
        $streak['best'] = max((int) $streak['best'], $streak['count']);
        $streak['last_day'] = $today;
    }

    $stmt = $pdo->prepare(
        'UPDATE streaks SET count = :count, best = :best, last_day = :last, low_day = :low, high_day = :high WHERE friendship_id = :fid'
    );
    $stmt->execute([
        'count' => $streak['count'], 'best' => $streak['best'], 'last' => $streak['last_day'],
        'low'   => $streak['low_day'], 'high' => $streak['high_day'], 'fid' => $friendship['id'],
    ]);
}

/**
 * État affiché d'une flamme. $row : ligne de streaks (ou null) ; $isLow : l'utilisateur est user_low.
 */
function streak_view(?array $row, bool $isLow, ?DateTimeImmutable $now = null): array
{
    $now ??= paris_now();
    $today = $now->format('Y-m-d');
    $yesterday = $now->modify('-1 day')->format('Y-m-d');
    $last = $row['last_day'] ?? null;
    $alive = $last === $today || $last === $yesterday; // un jour manqué : la flamme s'éteint
    $count = $alive ? (int) $row['count'] : 0;
    $next = null;
    foreach (STREAK_MILESTONES as $milestone) {
        if ($milestone > $count) {
            $next = $milestone;
            break;
        }
    }
    return [
        'count'       => $count,
        'best'        => (int) ($row['best'] ?? 0),
        'visible'     => $count >= STREAK_VISIBLE_FROM,
        'danger'      => $count > 0 && $last !== $today && (int) $now->format('G') >= STREAK_DANGER_HOUR,
        'mine_today'  => ($row[$isLow ? 'low_day' : 'high_day'] ?? null) === $today,
        'their_today' => ($row[$isLow ? 'high_day' : 'low_day'] ?? null) === $today,
        'next'        => $next,
        'milestone'   => in_array($count, STREAK_MILESTONES, true),
    ];
}

function get_streak_view(PDO $pdo, array $friendship, int $userId): array
{
    $stmt = $pdo->prepare('SELECT * FROM streaks WHERE friendship_id = :fid');
    $stmt->execute(['fid' => $friendship['id']]);
    return streak_view($stmt->fetch() ?: null, (int) $friendship['user_low'] === $userId);
}
