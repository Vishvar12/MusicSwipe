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
    'Alternative'       => ['Radiohead', 'Gorillaz', 'Imagine Dragons', 'Twenty One Pilots', 'Placebo', 'The Cure', 'Depeche Mode', 'Paramore', 'Florence + The Machine', 'Hozier', 'Cage The Elephant', 'Blur'],
    'Blues'             => ['B.B. King', 'Muddy Waters', 'John Lee Hooker', 'Robert Johnson', 'Etta James', 'Buddy Guy', 'Joe Bonamassa', 'Gary Clark Jr.', 'Stevie Ray Vaughan', 'Howlin\' Wolf', 'Eric Clapton', 'Beth Hart'],
    'Chanson française' => ['Edith Piaf', 'Charles Aznavour', 'Jacques Brel', 'Stromae', 'Francis Cabrel', 'Jean-Jacques Goldman', 'Clara Luciani', 'Vianney', 'Zaz', 'Serge Gainsbourg', 'Pomme', 'Françoise Hardy'],
    'Country'           => ['Luke Combs', 'Morgan Wallen', 'Johnny Cash', 'Dolly Parton', 'Chris Stapleton', 'Kacey Musgraves', 'Zach Bryan', 'Shania Twain', 'Willie Nelson', 'Carrie Underwood', 'Kenny Rogers', 'Lainey Wilson'],
    'Dance'             => ['Tiësto', 'Martin Garrix', 'Robin Schulz', 'Kygo', 'Swedish House Mafia', 'Alan Walker', 'Joel Corry', 'Marshmello', 'Bob Sinclar', 'Alok', 'Galantis', 'Purple Disco Machine'],
    'Films & jeux vidéo' => ['Hans Zimmer', 'John Williams', 'Ennio Morricone', 'Howard Shore', 'Joe Hisaishi', 'Vladimir Cosma', 'Ramin Djawadi', 'Koji Kondo', 'Danny Elfman', 'Alan Menken', 'Nobuo Uematsu', 'Toby Fox'],
    'Folk'              => ['Bob Dylan', 'Joni Mitchell', 'Simon & Garfunkel', 'Fleet Foxes', 'The Lumineers', 'Mumford & Sons', 'Nick Drake', 'Passenger', 'Iron & Wine', 'Ben Howard', 'Leonard Cohen', 'Cat Stevens'],
    'Metal'             => ['Metallica', 'Iron Maiden', 'Slipknot', 'Rammstein', 'Gojira', 'System of a Down', 'Black Sabbath', 'Megadeth', 'Ghost', 'Sleep Token', 'Bring Me The Horizon', 'Judas Priest'],
    'Musique arabe'     => ['Fairuz', 'Amr Diab', 'Nancy Ajram', 'Umm Kulthum', 'Khaled', 'Elissa', 'Cheb Mami', 'Mohammed Assaf', 'Saad Lamjarred', 'Warda', 'Sherine', 'TUL8TE'],
    'Musique asiatique' => ['BTS', 'BLACKPINK', 'NewJeans', 'Stray Kids', 'TWICE', 'YOASOBI', 'Kenshi Yonezu', 'ATEEZ', 'SEVENTEEN', 'IU', 'Ado', 'LE SSERAFIM'],
    'Musique brésilienne' => ['Anitta', 'Caetano Veloso', 'Gilberto Gil', 'Antônio Carlos Jobim', 'João Gilberto', 'Seu Jorge', 'Jorge Ben Jor', 'Marisa Monte', 'Ludmilla', 'Gusttavo Lima', 'Elis Regina', 'Tim Maia'],
    'Musique indienne'  => ['A.R. Rahman', 'Arijit Singh', 'Shreya Ghoshal', 'Sonu Nigam', 'Lata Mangeshkar', 'Diljit Dosanjh', 'Anirudh Ravichander', 'Badshah', 'Neha Kakkar', 'Pritam', 'Kishore Kumar', 'AP Dhillon'],
    'Reggae'            => ['Bob Marley & The Wailers', 'Jimmy Cliff', 'Peter Tosh', 'Toots & The Maytals', 'Damian Marley', 'Burning Spear', 'Tiken Jah Fakoly', 'Alpha Blondy', 'UB40', 'Chronixx', 'Protoje', 'Naâman'],
    'Soul & Funk'       => ['Stevie Wonder', 'Marvin Gaye', 'James Brown', 'Aretha Franklin', 'Otis Redding', 'Earth, Wind & Fire', 'Kool & The Gang', 'Bill Withers', 'Al Green', 'Amy Winehouse', 'Chic', 'Jamiroquai'],
];

/** Anciens morceaux dont le titre ne correspond pas à celui de Deezer : identifiant exact. */
const EXACT_IDS = [
    'Wizkid ft. Tems – Essence' => 1463057142,
    'Antonio Vivaldi – Les Quatre Saisons : Printemps' => 4648087,
];
/** Artistes ajoutés après coup : importés même si leur genre est déjà rempli. */
const LATE_ARTISTS = ['Umm Kulthum'];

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
    $exact = EXACT_IDS[$old['artist'] . ' – ' . $old['title']] ?? null;
    $result = $exact ? ['data' => [deezer_get('track/' . $exact)]] : deezer_get('search', ['q' => $old['artist'] . ' ' . $old['title'], 'limit' => 10]);
    pause_api();
    $found = null;
    foreach (deezer_tracks($result) as $track) {
        $same = plain($track['artist']) === plain($old['artist']) && plain($track['title']) === plain($old['title']);
        if (($exact || $same) && $track['cover'] !== '') {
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
    // Genre déjà rempli : on ne l'alourdit pas à chaque relance
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM tracks WHERE genre_id = :gid AND deezer_id IS NOT NULL');
    $stmt->execute(['gid' => $genres[$genre]]);
    if ((int) $stmt->fetchColumn() >= count($names) * TRACKS_PER_ARTIST * 0.8) {
        $names = array_intersect($names, LATE_ARTISTS);
    }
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
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM tracks WHERE artist_id = :aid');
        $stmt->execute(['aid' => (int) $artist['id']]);
        $kept = in_array($name, LATE_ARTISTS, true) ? (int) $stmt->fetchColumn() : 0;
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
    if ($names) {
        echo $genre, " OK\n";
    }
}
echo "$replaced anciens morceaux remplacés, $added ajoutés.\n";
if ($missing) {
    echo 'Non trouvés : ', implode(' ; ', $missing), "\n";
}
