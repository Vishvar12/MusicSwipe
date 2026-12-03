<?php
declare(strict_types=1);

require_once __DIR__ . '/discover.php';
require_once __DIR__ . '/playlists.php';
require_once __DIR__ . '/genres.php';

/**
 * « Décris ta playlist » : des mots reconnus (genres, époque, envie), sans intelligence artificielle.
 * Aucun texte n'entre dans le SQL : seulement des identifiants et des valeurs de listes blanches.
 */
const DESCRIBE_MAX_LENGTH = 120;
const DESCRIBE_SIZES = [10, 20, 40];
const DESCRIBE_KNOWN = ['' => 'Peu importe', 'connus' => 'Des titres connus', 'pepites' => 'Des pépites'];
const DESCRIBE_SOURCES = ['' => 'Tout le catalogue', 'nouveaux' => 'Jamais swipés', 'likes' => 'Mes likes'];
/** Autres façons d'écrire un genre (texte sans accents => nom du genre). */
const GENRE_WORDS = ['hip hop' => 'Rap', 'hip-hop' => 'Rap', 'rnb' => 'R&B', 'electro' => 'Électro', 'techno' => 'Électro', 'house' => 'Électro',
    'francais' => 'Chanson française', 'chanson' => 'Chanson française', 'afrobeat' => 'Afro', 'latino' => 'Reggaeton', 'kpop' => 'Musique asiatique', 'k-pop' => 'Musique asiatique',
    'bollywood' => 'Musique indienne', 'bresil' => 'Musique brésilienne', 'film' => 'Films & jeux vidéo', 'films' => 'Films & jeux vidéo', 'soul' => 'Soul & Funk', 'funk' => 'Soul & Funk'];

function describe_plain(string $text): string
{
    // Sans l'extension intl, absente de certains hébergeurs
    return strtr(mb_strtolower(trim($text)), ['à' => 'a', 'â' => 'a', 'ä' => 'a', 'ç' => 'c', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'œ' => 'oe']);
}

/**
 * Critères : les champs choisis, complétés par les mots reconnus dans le texte.
 *
 * @param array<int, array> $genres genres au choix
 * @return array{q: string, genre: int, decade: int, known: string, source: string, size: int, unknown: bool}
 */
function describe_criteria(array $input, array $genres): array
{
    $text = static fn (string $key): string => is_string($input[$key] ?? null) ? trim($input[$key]) : '';
    $q = mb_check_encoding($text('q'), 'UTF-8') ? mb_substr($text('q'), 0, DESCRIBE_MAX_LENGTH) : '';
    $ids = array_map(static fn (array $genre): int => (int) $genre['id'], $genres);
    $genre = in_array((int) $text('genre'), $ids, true) ? (int) $text('genre') : 0;
    $decade = isset(DECADES[(int) $text('decade')]) ? (int) $text('decade') : 0;
    $known = isset(DESCRIBE_KNOWN[$text('known')]) ? $text('known') : '';
    $source = isset(DESCRIBE_SOURCES[$text('source')]) ? $text('source') : '';
    $size = in_array((int) $text('size'), DESCRIBE_SIZES, true) ? (int) $text('size') : 20;

    $plain = ' ' . preg_replace('/[^a-z0-9&-]+/', ' ', describe_plain($q)) . ' ';
    $found = $genre + $decade > 0 || $known !== '' || $source !== '';
    if ($genre === 0) {
        $names = [];
        foreach ($genres as $row) {
            $names[describe_plain((string) $row['name'])] = (int) $row['id'];
        }
        foreach (GENRE_WORDS as $word => $name) {
            $names[$word] ??= $names[describe_plain($name)] ?? 0;
        }
        uksort($names, static fn ($a, $b): int => strlen((string) $b) <=> strlen((string) $a)); // « chanson française » avant « chanson »
        foreach ($names as $word => $id) {
            if ($id > 0 && str_contains($plain, ' ' . $word . ' ')) {
                $genre = $id;
                break;
            }
        }
    }
    if ($decade === 0 && preg_match('/ (?:(?:annees?|ans) (\d0)|((?:19|20)\d0)|([6-9]0)s?)s? /', $plain, $match)) {
        $year = (int) end($match); // « années 80 », « 1980 » ou « 80s »
        $year += $year >= 100 ? 0 : ($year >= 60 ? 1900 : 2000);
        $decade = isset(DECADES[$year]) ? $year : 0;
    }
    if ($known === '') {
        $known = preg_match('/ (pepites?|rares?|meconnus?|inconnus?) /', $plain) ? 'pepites' : (preg_match('/ (tubes?|hits?|connus?|classiques?) /', $plain) ? 'connus' : '');
    }
    if ($source === '') {
        $source = preg_match('/ (nouveaux?|nouveautes?|decouvertes?|decouvrir) /', $plain) ? 'nouveaux' : (preg_match('/ (likes?|mes titres) /', $plain) ? 'likes' : '');
    }
    return ['q' => $q, 'genre' => $genre, 'decade' => $decade, 'known' => $known, 'source' => $source, 'size' => $size,
        'unknown' => $q !== '' && !$found && $genre + $decade === 0 && $known . $source === ''];
}

/** Titres de la playlist décrite, les mêmes toute la journée. */
function describe_tracks(PDO $pdo, int $userId, array $criteria): array
{
    $where = ['t.deezer_id IS NOT NULL', "(s.action IS NULL OR s.action = 'like')"];
    $params = ['owner' => $userId, 'seed' => date('Y-m-d') . $userId];
    if ($criteria['genre'] > 0) {
        $where[] = 't.genre_id = :genre';
        $params['genre'] = $criteria['genre'];
    }
    if ($criteria['decade'] > 0) {
        $where[] = 't.release_year BETWEEN :from AND :to';
        $params += ['from' => $criteria['decade'], 'to' => $criteria['decade'] + 9];
    }
    if ($criteria['source'] !== '') {
        $where[] = $criteria['source'] === 'likes' ? "s.action = 'like'" : 's.action IS NULL';
    }
    $order = ['' => 'SHA2(CONCAT(t.id, :seed2), 256)', 'connus' => 't.popularity DESC', 'pepites' => 't.popularity'][$criteria['known']];
    if ($criteria['known'] === '') {
        $params['seed2'] = $params['seed'];
    }
    return fetch_tracks($pdo, $userId,
        'SELECT * FROM (SELECT ' . MUSIC_COLUMNS . ' FROM tracks t LEFT JOIN swipes s ON s.track_id = t.id AND s.user_id = :owner
         WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $order . ' LIMIT 100) best
         ORDER BY SHA2(CONCAT(best.id, :seed), 256) LIMIT ' . (int) $criteria['size'], $params);
}

/** Résumé lisible des critères, aussi utilisé comme nom de playlist. */
function describe_label(array $criteria, array $genres): string
{
    $parts = [];
    foreach ($genres as $genre) {
        if ((int) $genre['id'] === $criteria['genre']) {
            $parts[] = (string) $genre['name'];
        }
    }
    if ($criteria['decade'] > 0) {
        $parts[] = DECADES[$criteria['decade']];
    }
    if ($criteria['known'] !== '') {
        $parts[] = DESCRIBE_KNOWN[$criteria['known']];
    }
    if ($criteria['source'] !== '') {
        $parts[] = DESCRIBE_SOURCES[$criteria['source']];
    }
    return $parts ? implode(' · ', $parts) : 'Au hasard';
}
