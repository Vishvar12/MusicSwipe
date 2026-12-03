<?php
declare(strict_types=1);

require_once __DIR__ . '/deezer.php';

/**
 * Année de sortie d'un morceau Deezer, ou null. La date d'un album peut être celle d'une réédition :
 * on garde la plus ancienne entre elle et celle de l'ISRC (identifiant international de l'enregistrement).
 */
function deezer_year(array $data): ?int
{
    $years = [];
    $now = (int) date('Y');
    if (preg_match('/\A(\d{4})-/', (string) ($data['release_date'] ?? ''), $match)) {
        $years[] = (int) $match[1];
    }
    if (preg_match('/\A[A-Z]{2}[A-Z0-9]{3}(\d{2})\d{5}\z/', strtoupper((string) ($data['isrc'] ?? '')), $match)) {
        $years[] = (int) $match[1] + ((int) $match[1] <= $now % 100 ? 2000 : 1900);
    }
    $years = array_filter($years, static fn (int $year): bool => $year >= 1920 && $year <= $now + 1);
    return $years ? min($years) : null;
}

/** Date quelques morceaux du catalogue. Retourne le nombre de morceaux traités (0 : terminé ou Deezer indisponible). */
function fill_years(PDO $pdo, int $limit, int $pause = 0): int
{
    $rows = $pdo->query('SELECT id, deezer_id FROM tracks WHERE deezer_id IS NOT NULL AND release_year IS NULL ORDER BY popularity DESC LIMIT ' . $limit)->fetchAll();
    $update = $pdo->prepare('UPDATE tracks SET release_year = :year WHERE id = :id');
    $done = 0;
    foreach ($rows as $row) {
        $data = deezer_get('track/' . (int) $row['deezer_id']);
        if ($data !== null) {
            $update->execute(['year' => deezer_year($data) ?? 0, 'id' => $row['id']]); // 0 : date inconnue, pas redemandée
            $done++;
        }
        usleep($pause);
    }
    return $done;
}
