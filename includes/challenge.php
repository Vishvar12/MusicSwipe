<?php
declare(strict_types=1);

/**
 * Défi du jour : liker 3 titres d'un genre préféré. Choix et validation côté serveur, un seul gain par jour.
 */
const CHALLENGE_TARGET = 3;

/** @return array{genre_id: int, genre: string, done: int, won: bool}|null */
function get_challenge(PDO $pdo, int $userId): ?array
{
    $stmt = $pdo->prepare(
        'SELECT g.id, g.name FROM user_genres ug JOIN genres g ON g.id = ug.genre_id
         WHERE ug.user_id = :uid ORDER BY SHA2(CONCAT(g.id, :seed), 256) LIMIT 1'
    );
    $stmt->execute(['uid' => $userId, 'seed' => '-' . $userId . '-' . date('Y-m-d')]);
    $genre = $stmt->fetch();
    if ($genre === false) {
        return null;
    }
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM swipes s JOIN tracks t ON t.id = s.track_id
         WHERE s.user_id = :uid AND s.action = 'like' AND t.genre_id = :gid AND s.created_at >= CURDATE()"
    );
    $stmt->execute(['uid' => $userId, 'gid' => $genre['id']]);
    $done = min(CHALLENGE_TARGET, (int) $stmt->fetchColumn());
    $stmt = $pdo->prepare('SELECT 1 FROM challenge_wins WHERE user_id = :uid AND day = CURDATE()');
    $stmt->execute(['uid' => $userId]);
    $won = (bool) $stmt->fetchColumn();
    if (!$won && $done >= CHALLENGE_TARGET) {
        $stmt = $pdo->prepare('INSERT IGNORE INTO challenge_wins (user_id, day) VALUES (:uid, CURDATE())');
        $stmt->execute(['uid' => $userId]);
        $won = true;
    }
    return ['genre_id' => (int) $genre['id'], 'genre' => $genre['name'], 'done' => $won ? CHALLENGE_TARGET : $done, 'won' => $won];
}

/** Vrai si ce like vient de terminer le défi (pour l'annoncer). */
function challenge_just_won(PDO $pdo, int $userId): bool
{
    $stmt = $pdo->prepare('SELECT 1 FROM challenge_wins WHERE user_id = :uid AND day = CURDATE()');
    $stmt->execute(['uid' => $userId]);
    return !$stmt->fetchColumn() && (get_challenge($pdo, $userId)['won'] ?? false);
}

function challenge_html(array $challenge): string
{
    return '<section class="challenge' . ($challenge['won'] ? ' challenge--won' : '') . '" aria-labelledby="challenge-title">'
        . '<span class="challenge__icon" aria-hidden="true">' . ($challenge['won'] ? '🏆' : '🎯') . '</span><div class="challenge__text">'
        . '<h2 class="subtitle" id="challenge-title">Défi du jour</h2><p>' . ($challenge['won'] ? 'Réussi ! +30 XP. Reviens demain.'
            : 'Like ' . CHALLENGE_TARGET . ' titres du genre <a href="genre.php?id=' . $challenge['genre_id'] . '">' . e($challenge['genre']) . '</a> : +30 XP') . '</p></div>'
        . '<strong>' . $challenge['done'] . '/' . CHALLENGE_TARGET . '</strong></section>';
}
