<?php
declare(strict_types=1);

require_once __DIR__ . '/music.php';
require_once __DIR__ . '/listens.php';

/**
 * Wrapped, niveau, badges et compatibilité entre amis.
 * Tout est recalculé depuis l'activité réelle : rien à stocker, rien à falsifier.
 */
const WRAPPED_MIN_LIKES = 3;
const MONTH_NAMES = [1 => 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
const MONTH_SHORT = [1 => 'Janv', 'Févr', 'Mars', 'Avr', 'Mai', 'Juin', 'Juil', 'Août', 'Sept', 'Oct', 'Nov', 'Déc'];
const XP_RULES = ['swipes' => 2, 'likes' => 5, 'supers' => 10, 'sounds' => 10, 'friends' => 25, 'challenges' => 30];

/** @return array{swipes: int, likes: int, supers: int, sounds: int, friends: int, genres: int, days: string[]} */
function activity_counts(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare(
        "SELECT (SELECT COUNT(*) FROM swipes WHERE user_id = :u1) AS swipes,
                (SELECT COUNT(*) FROM swipes WHERE user_id = :u2 AND is_super = 1) AS supers,
                (SELECT COUNT(*) FROM messages WHERE sender_id = :u3 AND track_id IS NOT NULL) AS sounds,
                (SELECT COUNT(*) FROM friendships WHERE status = 'accepted' AND (user_low = :u4 OR user_high = :u5)) AS friends,
                (SELECT COUNT(*) FROM challenge_wins WHERE user_id = :u8) AS challenges,
                (SELECT COUNT(*) FROM playlist_tracks pt JOIN playlists p ON p.id = pt.playlist_id WHERE p.user_id = :u6) AS likes,
                (SELECT COUNT(DISTINCT t.genre_id) FROM playlist_tracks pt JOIN playlists p ON p.id = pt.playlist_id
                 JOIN tracks t ON t.id = pt.track_id WHERE p.user_id = :u7) AS genres"
    );
    $stmt->execute(array_fill_keys(['u1', 'u2', 'u3', 'u4', 'u5', 'u6', 'u7', 'u8'], $userId));
    $counts = array_map('intval', $stmt->fetch());

    $stmt = $pdo->prepare('SELECT DISTINCT DATE(created_at) AS d FROM swipes WHERE user_id = :uid ORDER BY d DESC');
    $stmt->execute(['uid' => $userId]);
    $counts['days'] = $stmt->fetchAll(PDO::FETCH_COLUMN);
    return $counts;
}

/** Jours de swipe d'affilée ; la série tient encore si le dernier jour est hier. */
function day_streak(array $days, string $today): int
{
    $days = array_flip($days);
    $day = new DateTimeImmutable($today);
    if (!isset($days[$day->format('Y-m-d')])) {
        $day = $day->modify('-1 day');
    }
    $count = 0;
    while (isset($days[$day->format('Y-m-d')])) {
        $count++;
        $day = $day->modify('-1 day');
    }
    return $count;
}

function level_for_xp(int $xp): int
{
    return (int) floor(sqrt($xp / 50)) + 1;
}

function get_progress(PDO $pdo, int $userId): array
{
    $counts = activity_counts($pdo, $userId);
    $xp = 0;
    foreach (XP_RULES as $key => $points) {
        $xp += $counts[$key] * $points;
    }
    $level = level_for_xp($xp);
    $floor = 50 * ($level - 1) ** 2;
    $next = 50 * $level ** 2;
    $streak = day_streak($counts['days'], date('Y-m-d'));
    // [icône, nom, description, valeur, objectif]
    $badges = [
        ['🎧', 'Première écoute', '1 swipe', $counts['swipes'], 1],
        ['🔥', 'Lancé', '50 swipes', $counts['swipes'], 50],
        ['🚀', 'Inarrêtable', '250 swipes', $counts['swipes'], 250],
        ['❤️', 'Coup de cœur', '10 likes', $counts['likes'], 10],
        ['💿', 'Collection', '50 likes', $counts['likes'], 50],
        ['⭐', 'Rare', '1 super like', $counts['supers'], 1],
        ['🌍', 'Tour du monde', '6 genres likés', $counts['genres'], 6],
        ['🤝', 'En bande', '1 ami', $counts['friends'], 1],
        ['💌', 'Passeur de sons', '10 sons envoyés', $counts['sounds'], 10],
        ['🎯', 'Défi relevé', '1 défi du jour', $counts['challenges'], 1],
        ['🏆', 'Champion', '15 défis du jour', $counts['challenges'], 15],
        ['📅', 'Semaine parfaite', "7 jours d'affilée", $streak, 7],
    ];
    return ['xp' => $xp, 'level' => $level, 'next' => $next, 'streak' => $streak, 'badges' => $badges,
        'percent' => (int) floor(($xp - $floor) / ($next - $floor) * 100)];
}

/** Barre de niveau lisible sans style en ligne. */
function level_html(array $progress): string
{
    return '<div class="level"><div class="level__row"><p><strong>Niveau ' . $progress['level'] . '</strong> · ' . $progress['xp'] . ' XP</p>'
        . '<p class="level__streak">🔥 ' . $progress['streak'] . ' jour' . ($progress['streak'] > 1 ? 's' : '') . " d'affilée</p></div>"
        . '<progress class="level__bar" max="100" value="' . $progress['percent'] . '" aria-label="Progression vers le niveau suivant">' . $progress['percent'] . ' %</progress>'
        . '<p class="text-small text-secondary">Encore ' . ($progress['next'] - $progress['xp']) . ' XP avant le niveau ' . ($progress['level'] + 1) . '</p></div>';
}

/** Bilan de l'année (ou d'un mois) ; null s'il n'y a pas assez de likes. */
function get_wrapped(PDO $pdo, int $userId, int $year, ?int $month = null): ?array
{
    $start = new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month ?? 1));
    $from = $start->format('Y-m-d');
    $to = $start->modify($month === null ? '+1 year' : '+1 month')->format('Y-m-d');
    $stmt = $pdo->prepare(
        'SELECT ' . MUSIC_COLUMNS . ", g.name AS genre, COALESCE(s.is_super, 0) AS is_super, MONTH(pt.added_at) AS month,
                (SELECT COALESCE(SUM(l.seconds), 0) FROM listens l
                 WHERE l.user_id = p.user_id AND l.track_id = t.id AND l.listened_at >= :f1 AND l.listened_at < :t1) AS heard
         FROM playlist_tracks pt JOIN playlists p ON p.id = pt.playlist_id
         JOIN tracks t ON t.id = pt.track_id JOIN genres g ON g.id = t.genre_id
         LEFT JOIN swipes s ON s.track_id = t.id AND s.user_id = p.user_id
         WHERE p.user_id = :uid AND pt.added_at >= :from AND pt.added_at < :to
         ORDER BY heard DESC, is_super DESC, pt.added_at DESC, t.id DESC"
    );
    $stmt->execute(['uid' => $userId, 'from' => $from, 'to' => $to, 'f1' => $from, 't1' => $to]);
    $tracks = $stmt->fetchAll();
    if (count($tracks) < WRAPPED_MIN_LIKES) {
        return null;
    }
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) AS swipes, COALESCE(SUM(action = 'like'), 0) AS liked, COUNT(DISTINCT DATE(created_at)) AS days
         FROM swipes WHERE user_id = :uid AND created_at >= :from AND created_at < :to"
    );
    $stmt->execute(['uid' => $userId, 'from' => $from, 'to' => $to]);
    $totals = array_map('intval', $stmt->fetch());

    $genres = array_count_values(array_column($tracks, 'genre'));
    arsort($genres);
    $artists = [];
    $months = [];
    foreach ($tracks as $track) {
        $artists[$track['artist']] ??= ['name' => $track['artist'], 'id' => (int) $track['artist_id'], 'likes' => 0, 'heard' => 0, 'track' => $track];
        $artists[$track['artist']]['likes']++;
        $artists[$track['artist']]['heard'] += (int) $track['heard'];
        $months[(int) $track['month']] ??= ['cover' => small_cover((string) $track['cover']), 'title' => $track['title'], 'likes' => 0];
        $months[(int) $track['month']]['likes']++;
    }
    usort($artists, static fn (array $a, array $b): int => [$b['likes'], $b['heard']] <=> [$a['likes'], $a['heard']]);
    $artists = array_map(static function (array $artist) use ($pdo): array {
        $picture = $artist['id'] > 0 ? deezer_image(deezer_cached($pdo, 'artist/' . $artist['id'], [], 86400)['picture_xl'] ?? '') : '';
        return $artist + ['picture' => $picture !== '' ? $picture : (string) $artist['track']['cover']];
    }, array_slice($artists, 0, 5));

    // Quiz : le titre n° 1 parmi deux autres de mes likes, toujours dans le même ordre pour la même période
    $quiz = array_slice($tracks, 0, 3);
    usort($quiz, static fn (array $a, array $b): int => md5($from . $a['id']) <=> md5($from . $b['id']));

    return [
        'year' => $year, 'month' => $month, 'swipes' => $totals['swipes'], 'days' => $totals['days'], 'likes' => count($tracks),
        'seconds' => listened_seconds($pdo, $userId, $from, $to),
        'since' => listening_since($pdo, $userId, $from),
        'genres' => array_slice($genres, 0, 5, true), 'genre_total' => count($genres), 'genre_pictures' => wrapped_genre_pictures($pdo, array_keys(array_slice($genres, 0, 3, true))),
        'artists' => $artists, 'tracks' => array_slice($tracks, 0, 5), 'quiz' => $quiz, 'months' => $months,
        'covers' => array_values(array_unique(array_map(static fn (array $t): string => small_cover((string) $t['cover']), array_slice($tracks, 0, 30)))),
        'clock' => listening_clock($pdo, $userId, $from, $to),
        'personality' => music_personality(count($tracks), count($genres), reset($genres), $artists[0]['likes'], $totals),
    ];
}

/** @return array<string, string> photo par nom de genre */
function wrapped_genre_pictures(PDO $pdo, array $names): array
{
    $genres = array_filter(get_all_genres_with_deezer($pdo), static fn (array $g): bool => in_array($g['name'], $names, true));
    $pictures = genre_pictures($pdo, $genres);
    $result = [];
    foreach ($genres as $genre) {
        $result[$genre['name']] = $pictures[(int) $genre['id']];
    }
    return $result;
}

function get_all_genres_with_deezer(PDO $pdo): array
{
    return $pdo->query('SELECT id, name, deezer_genre_id FROM genres')->fetchAll();
}

/** Activité par heure et par jour de semaine (swipes et écoutes). */
function listening_clock(PDO $pdo, int $userId, string $from, string $to): array
{
    $stmt = $pdo->prepare(
        'SELECT HOUR(moment) AS h, WEEKDAY(moment) AS d, COUNT(*) AS n FROM (
            SELECT created_at AS moment FROM swipes WHERE user_id = :u1 AND created_at >= :f1 AND created_at < :t1
            UNION ALL SELECT listened_at FROM listens WHERE user_id = :u2 AND listened_at >= :f2 AND listened_at < :t2
         ) activity GROUP BY h, d'
    );
    $stmt->execute(['u1' => $userId, 'f1' => $from, 't1' => $to, 'u2' => $userId, 'f2' => $from, 't2' => $to]);
    $hours = array_fill(0, 24, 0);
    $days = array_fill(0, 7, 0);
    foreach ($stmt->fetchAll() as $row) {
        $hours[(int) $row['h']] += (int) $row['n'];
        $days[(int) $row['d']] += (int) $row['n'];
    }
    return ['hours' => $hours, 'hour' => (int) array_search(max($hours), $hours, true),
        'day' => ['lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche'][(int) array_search(max($days), $days, true)], 'total' => array_sum($hours)];
}

/** Moment de la journée : [nom, phrase]. */
function day_moment(int $hour): array
{
    return match (true) {
        $hour < 5  => ['Oiseau de nuit', 'Quand tout le monde dort, tu écoutes.'],
        $hour < 12 => ['Lève-tôt musical', 'La journée commence en musique.'],
        $hour < 18 => ["Bande-son de l'après-midi", 'Ton meilleur compagnon de journée.'],
        default    => ['Ambiance du soir', 'La soirée, c\'est ton moment.'],
    };
}

/** Illustration animée de la personnalité (couleurs et mouvements dans components.css). */
function personality_art(string $emoji): string
{
    $rings = '<circle class="art__ring" cx="120" cy="120" r="104"/><circle class="art__ring art__ring--2" cx="120" cy="120" r="84"/>';
    $shape = match ($emoji) {
        '💎' => '<path class="art__main" d="M72 92h96l24 32-72 76-72-76z"/><path class="art__line" d="M72 92l48 108 48-108M48 124h144"/>',
        '🫶' => '<path class="art__main" d="M120 190C60 148 52 118 60 98c10-24 44-24 60 4 16-28 50-28 60-4 8 20 0 50-60 92z"/>',
        '🧭' => '<circle class="art__main" cx="120" cy="120" r="66"/><path class="art__needle" d="M120 66l16 54-16 54-16-54z"/>',
        '🎯' => '<circle class="art__main" cx="120" cy="120" r="66"/><circle class="art__hole" cx="120" cy="120" r="44"/><circle class="art__main" cx="120" cy="120" r="22"/>',
        default => '<rect class="art__bar" x="64" y="84" width="22" height="90" rx="11"/><rect class="art__bar art__bar--2" x="94" y="64" width="22" height="130" rx="11"/>'
            . '<rect class="art__bar art__bar--3" x="124" y="94" width="22" height="70" rx="11"/><rect class="art__bar" x="154" y="74" width="22" height="110" rx="11"/>',
    };
    return '<svg class="art" viewBox="0 0 240 240" aria-hidden="true" focusable="false">' . $rings . $shape . '</svg>';
}

/** @return array{0: string, 1: string, 2: string} icône, nom, explication */
function music_personality(int $likes, int $genreCount, int $topGenre, int $topArtist, array $totals): array
{
    $rate = $totals['swipes'] > 0 ? $totals['liked'] / $totals['swipes'] : 1;
    if ($totals['swipes'] >= 10 && $rate < 0.3) {
        return ['💎', 'Oreille exigeante', 'Tu ne gardes que le meilleur : moins de 3 titres sur 10.'];
    }
    if ($likes >= 5 && $topArtist / $likes >= 0.4) {
        return ['🫶', 'Fan fidèle', 'Quand tu aimes un artiste, tu aimes tout.'];
    }
    if ($genreCount >= 5) {
        return ['🧭', 'Âme exploratrice', "Aucune frontière : $genreCount genres dans tes likes."];
    }
    if ($topGenre / $likes >= 0.7) {
        return ['🎯', 'Cœur de spécialiste', 'Tu sais exactement ce que tu veux entendre.'];
    }
    return ['🎛️', 'Équilibre parfait', 'Un peu de tout, toujours avec goût.'];
}

/**
 * Compatibilité avec les amis acceptés, si les DEUX partagent leurs goûts et ont assez de likes.
 *
 * @return array<int, array{percent: int, common: int}> par identifiant d'amitié
 */
function friend_compatibilities(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare(
        "SELECT f.id AS friendship_id, p.user_id, t.id, t.genre_id
         FROM friendships f
         JOIN users me ON me.id = :u1 AND me.share_taste = 1
         JOIN users u ON u.id = IF(f.user_low = :u2, f.user_high, f.user_low) AND u.share_taste = 1
         JOIN playlists p ON p.user_id IN (me.id, u.id)
         JOIN playlist_tracks pt ON pt.playlist_id = p.id
         JOIN tracks t ON t.id = pt.track_id
         WHERE f.status = 'accepted' AND (f.user_low = :u3 OR f.user_high = :u4)"
    );
    $stmt->execute(['u1' => $userId, 'u2' => $userId, 'u3' => $userId, 'u4' => $userId]);
    $likes = [];
    foreach ($stmt->fetchAll() as $row) {
        $side = (int) $row['user_id'] === $userId ? 'me' : 'friend';
        $likes[(int) $row['friendship_id']][$side][(int) $row['id']] = (int) $row['genre_id'];
    }
    $result = [];
    foreach ($likes as $friendshipId => $sides) {
        $me = $sides['me'] ?? [];
        $friend = $sides['friend'] ?? [];
        if (min(count($me), count($friend)) >= WRAPPED_MIN_LIKES) {
            $result[$friendshipId] = taste_compatibility($me, $friend);
        }
    }
    return $result;
}

/** 70 % genres (cosinus), 30 % titres en commun. Entrées : identifiant du titre => genre. */
function taste_compatibility(array $a, array $b): array
{
    $ga = array_count_values($a);
    $gb = array_count_values($b);
    $dot = 0;
    foreach ($ga as $genre => $count) {
        $dot += $count * ($gb[$genre] ?? 0);
    }
    $norm = sqrt(array_sum(array_map(static fn (int $n): int => $n * $n, $ga)) * array_sum(array_map(static fn (int $n): int => $n * $n, $gb)));
    $common = count(array_intersect_key($a, $b));
    $percent = (int) round(70 * $dot / $norm + 30 * $common / min(count($a), count($b)));
    return ['percent' => $percent, 'common' => $common];
}
