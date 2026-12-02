<?php
declare(strict_types=1);

/**
 * Import du catalogue Deezer, à lancer en ligne de commande : php scripts/import_deezer.php
 * Peut être relancé sans créer de doublon. Les likes, notes et swipes existants sont conservés.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/deezer.php';

const TRACKS_PER_ARTIST = 4;
const ARTISTS = [
    'Pop'       => ['The Weeknd', 'Dua Lipa', 'Billie Eilish', 'Taylor Swift', 'Harry Styles', 'Angèle', 'Ariana Grande', 'Sabrina Carpenter', 'Bruno Mars', 'Lady Gaga', 'Olivia Rodrigo'],
    'Rap'       => ['Kendrick Lamar', 'Drake', 'Travis Scott', 'Eminem', 'Nekfeu', 'Ninho', 'PNL', 'Damso', 'Orelsan', 'Jul', 'Tyler, The Creator'],
    'R&B'       => ['SZA', 'Frank Ocean', 'Rihanna', 'Beyoncé', 'Usher', 'Alicia Keys', 'Daniel Caesar', 'H.E.R.', 'Summer Walker', 'Giveon', 'Brent Faiyaz'],
    'Rock'      => ['Queen', 'Arctic Monkeys', 'Nirvana', 'Linkin Park', 'AC/DC', 'The Rolling Stones', 'Red Hot Chili Peppers', 'Muse', 'Foo Fighters', 'Måneskin', 'Coldplay'],
    'Électro'   => ['Daft Punk', 'Justice', 'Avicii', 'David Guetta', 'Calvin Harris', 'M83', 'Kavinsky', 'Fred again..', 'Disclosure', 'Flume', 'Kungs'],
    'Jazz'      => ['Miles Davis', 'Nina Simone', 'John Coltrane', 'Ella Fitzgerald', 'Louis Armstrong', 'Norah Jones', 'Chet Baker', 'Dave Brubeck', 'Billie Holiday', 'Kamasi Washington', 'Gregory Porter'],
    'Afro'      => ['Burna Boy', 'Wizkid', 'Tems', 'Rema', 'Aya Nakamura', 'Davido', 'Ayra Starr', 'Asake', 'CKay', 'Fally Ipupa', 'Tyla'],
    'Classique' => ['Ludovico Einaudi', 'Wolfgang Amadeus Mozart', 'Ludwig van Beethoven', 'Johann Sebastian Bach', 'Claude Debussy', 'Frédéric Chopin', 'Antonio Vivaldi', 'Erik Satie', 'Yiruma', 'Max Richter', 'Lang Lang'],
    'Indie'     => ['Tame Impala', 'Phoebe Bridgers', 'Mac DeMarco', 'The Strokes', 'Beach House', 'Clairo', 'Lana Del Rey', 'Vampire Weekend', 'The 1975', 'Bon Iver', 'L\'Impératrice'],
    'Reggaeton' => ['Bad Bunny', 'J Balvin', 'KAROL G', 'Daddy Yankee', 'Ozuna', 'Rauw Alejandro', 'Maluma', 'Feid', 'Shakira', 'Nicky Jam', 'Anuel AA'],
];

function pause_api(): void
{
    usleep(120_000); // Deezer limite à 50 appels par 5 secondes
}

function plain(string $text): string
{
    $text = preg_replace('/\(.*?\)|\[.*?\]/u', '', $text);
    return (string) preg_replace('/[^a-z0-9]/', '', strtolower((string) @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', (string) $text)));
}

// 1. Anciens morceaux de test : remplacés par leur vraie version, même identifiant
$replaced = 0;
$missing = [];
foreach ($pdo->query('SELECT id, title, artist FROM tracks WHERE deezer_id IS NULL')->fetchAll() as $old) {
    $result = deezer_get('search', ['q' => $old['artist'] . ' ' . $old['title'], 'limit' => 10]);
    pause_api();
    $found = null;
    foreach (deezer_tracks($result) as $track) {
        if (plain($track['artist']) === plain($old['artist']) && plain($track['title']) === plain($old['title']) && $track['cover'] !== '') {
            $found = $track;
            break;
        }
    }
    if ($found === null) {
        $missing[] = $old['artist'] . ' – ' . $old['title'];
        continue;
    }
    try {
        $stmt = $pdo->prepare(
            'UPDATE tracks SET title = :title, artist = :artist, cover_url = :cover, preview_url = \'\', deezer_id = :did,
                    artist_id = :aid, album = :album, album_id = :alid, popularity = :pop WHERE id = :id'
        );
        $stmt->execute(['title' => $found['title'], 'artist' => $found['artist'], 'cover' => $found['cover'], 'did' => $found['deezer_id'],
            'aid' => $found['artist_id'], 'album' => $found['album'], 'alid' => $found['album_id'], 'pop' => $found['popularity'], 'id' => $old['id']]);
        $replaced++;
    } catch (PDOException $e) {
        $missing[] = $old['artist'] . ' – ' . $old['title'] . ' (doublon)';
    }
}

// 2. Titres les plus écoutés des artistes choisis
$genres = array_flip($pdo->query('SELECT id, name FROM genres')->fetchAll(PDO::FETCH_KEY_PAIR));
$seen = [];
foreach ($pdo->query('SELECT title, artist FROM tracks')->fetchAll() as $row) {
    $seen[plain($row['title']) . '|' . plain($row['artist'])] = true;
}
$added = 0;
foreach (ARTISTS as $genre => $names) {
    foreach ($names as $name) {
        $artist = null;
        foreach (deezer_get('search/artist', ['q' => $name, 'limit' => 5])['data'] ?? [] as $candidate) {
            if (plain($candidate['name']) === plain($name)) {
                $artist = $candidate;
                break;
            }
        }
        pause_api();
        if ($artist === null) {
            $missing[] = 'artiste ' . $name;
            continue;
        }
        $kept = 0;
        foreach (deezer_tracks(deezer_get('artist/' . (int) $artist['id'] . '/top', ['limit' => 12])) as $track) {
            $key = plain($track['title']) . '|' . plain($track['artist']);
            if ($kept >= TRACKS_PER_ARTIST || isset($seen[$key]) || $track['cover'] === '') {
                continue;
            }
            store_deezer_track($pdo, $track, (int) $genres[$genre]);
            $seen[$key] = true;
            $kept++;
            $added++;
        }
        pause_api();
    }
    echo $genre, " OK\n";
}
echo "$replaced anciens morceaux remplacés, $added ajoutés.\n";
if ($missing) {
    echo 'Non trouvés : ', implode(' ; ', $missing), "\n";
}
