<?php
declare(strict_types=1);

require_once __DIR__ . '/tracks.php';
require_once __DIR__ . '/friends.php';

/**
 * Accueil, artistes, albums, genres et recherche.
 * Un morceau affiché a toujours la forme : id?, deezer_id, title, artist, artist_id, album, album_id, cover, liked.
 */
const MUSIC_SCRIPTS = ['assets/js/listen.js', 'assets/js/miniplayer.js', 'assets/js/more.js', 'assets/js/suggest.js', 'assets/js/playlists.js', 'assets/js/shell.js'];
const SEARCH_TYPES = ['titres' => 'Titres', 'artistes' => 'Artistes', 'albums' => 'Albums', 'playlists' => 'Playlists'];
const PAGE_SIZE = 50;
const MUSIC_COLUMNS = 't.id, t.deezer_id, t.title, t.artist, t.artist_id, t.album, t.album_id, t.cover_url AS cover';

function fetch_tracks(PDO $pdo, int $userId, string $sql, array $params): array
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return mark_liked($pdo, $userId, $stmt->fetchAll());
}

/**
 * Ajoute « liked » à chaque morceau, d'après les likes de l'utilisateur connecté.
 */
function mark_liked(PDO $pdo, int $userId, array $tracks): array
{
    $stmt = $pdo->prepare(
        'SELECT t.id, t.deezer_id FROM playlist_tracks pt JOIN playlists p ON p.id = pt.playlist_id
         JOIN tracks t ON t.id = pt.track_id WHERE p.user_id = :uid'
    );
    $stmt->execute(['uid' => $userId]);
    $rows = $stmt->fetchAll();
    $ids = array_flip(array_column($rows, 'id'));
    $deezer = array_flip(array_filter(array_column($rows, 'deezer_id')));
    return array_map(static function (array $track) use ($ids, $deezer): array {
        $track['liked'] = isset($ids[$track['id'] ?? 0]) || isset($deezer[$track['deezer_id'] ?? 0]);
        return $track;
    }, $tracks);
}

/** Mix du jour : le même toute la journée, dans les genres préférés, sans les « je passe ». */
function daily_mix(PDO $pdo, int $userId): array
{
    return fetch_tracks($pdo, $userId,
        'SELECT ' . MUSIC_COLUMNS . " FROM tracks t
         JOIN user_genres ug ON ug.genre_id = t.genre_id AND ug.user_id = :u1
         WHERE NOT EXISTS (SELECT 1 FROM swipes s WHERE s.track_id = t.id AND s.user_id = :u2 AND s.action = 'dislike')
         ORDER BY SHA2(CONCAT(t.id, :seed), 256) LIMIT 15",
        ['u1' => $userId, 'u2' => $userId, 'seed' => '-' . $userId . '-' . date('Y-m-d')]);
}

/** Tendances Deezer ; si Deezer ne répond pas, titres les plus populaires du catalogue. */
function trending_tracks(PDO $pdo, int $userId): array
{
    $tracks = deezer_tracks(deezer_cached($pdo, 'chart/0/tracks', ['limit' => 20], 21600));
    if ($tracks) {
        return mark_liked($pdo, $userId, $tracks);
    }
    return fetch_tracks($pdo, $userId, 'SELECT ' . MUSIC_COLUMNS . ' FROM tracks t ORDER BY t.popularity DESC LIMIT 20', []);
}

/** Artistes proches du dernier artiste liké : [nom, artistes] ou null. */
function because_you_liked(PDO $pdo, int $userId): ?array
{
    $stmt = $pdo->prepare(
        'SELECT t.artist, t.artist_id FROM playlist_tracks pt JOIN playlists p ON p.id = pt.playlist_id
         JOIN tracks t ON t.id = pt.track_id
         WHERE p.user_id = :uid AND t.artist_id IS NOT NULL ORDER BY pt.added_at DESC, t.id DESC LIMIT 1'
    );
    $stmt->execute(['uid' => $userId]);
    $seed = $stmt->fetch();
    if ($seed === false) {
        return null;
    }
    $artists = deezer_artists(deezer_cached($pdo, 'artist/' . (int) $seed['artist_id'] . '/related', ['limit' => 12], 604800));
    return $artists ? [$seed['artist'], $artists] : null;
}

/** @return array<int, array{id: int, name: string, picture: string}> */
function deezer_artists(?array $response): array
{
    $artists = [];
    foreach ($response['data'] ?? [] as $row) {
        if (!empty($row['id']) && isset($row['name'])) {
            $artists[] = ['id' => (int) $row['id'], 'name' => (string) $row['name'], 'picture' => deezer_image($row['picture_big'] ?? '')];
        }
    }
    return $artists;
}

/** Derniers albums des artistes likés récemment. */
function new_releases(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare(
        'SELECT t.artist_id, MAX(t.artist) AS artist FROM playlist_tracks pt JOIN playlists p ON p.id = pt.playlist_id
         JOIN tracks t ON t.id = pt.track_id WHERE p.user_id = :uid AND t.artist_id IS NOT NULL
         GROUP BY t.artist_id ORDER BY MAX(pt.added_at) DESC LIMIT 5'
    );
    $stmt->execute(['uid' => $userId]);
    $albums = [];
    foreach ($stmt->fetchAll() as $artist) {
        foreach (deezer_cached($pdo, 'artist/' . (int) $artist['artist_id'] . '/albums', ['limit' => 100], 86400)['data'] ?? [] as $album) {
            if (!empty($album['id']) && !empty($album['release_date'])) {
                $albums[(int) $album['id']] = ['id' => (int) $album['id'], 'title' => (string) $album['title'], 'cover' => deezer_image($album['cover_big'] ?? ''),
                    'artist' => $artist['artist'], 'date' => (string) $album['release_date']];
            }
        }
    }
    usort($albums, static fn (array $a, array $b): int => $b['date'] <=> $a['date']);
    return array_slice($albums, 0, 15);
}

/** Classement Deezer d'un genre. */
function genre_chart(PDO $pdo, int $userId, int $deezerGenreId): array
{
    return $deezerGenreId > 0 ? mark_liked($pdo, $userId, deezer_tracks(deezer_cached($pdo, 'chart/' . $deezerGenreId . '/tracks', ['limit' => 50], 21600))) : [];
}

/** Likes récents des amis acceptés, si les deux partagent leurs goûts. */
function friends_likes(PDO $pdo, int $userId): array
{
    return fetch_tracks($pdo, $userId,
        'SELECT ' . MUSIC_COLUMNS . ", MAX(u.pseudo) AS friend FROM friendships f
         JOIN users me ON me.id = :u1 AND me.share_taste = 1
         JOIN users u ON u.id = IF(f.user_low = :u2, f.user_high, f.user_low) AND u.share_taste = 1
         JOIN playlists p ON p.user_id = u.id
         JOIN playlist_tracks pt ON pt.playlist_id = p.id
         JOIN tracks t ON t.id = pt.track_id
         WHERE f.status = 'accepted' AND (f.user_low = :u3 OR f.user_high = :u4)
         GROUP BY t.id ORDER BY MAX(pt.added_at) DESC LIMIT 15",
        ['u1' => $userId, 'u2' => $userId, 'u3' => $userId, 'u4' => $userId]);
}

/**
 * Photo de chaque genre : celle de Deezer, sinon la pochette la plus populaire du genre.
 *
 * @return array<int, string> par identifiant de genre
 */
function genre_pictures(PDO $pdo, array $genres): array
{
    $deezer = [];
    foreach (deezer_cached($pdo, 'genre', [], 604800)['data'] ?? [] as $row) {
        $deezer[(int) $row['id']] = deezer_image($row['picture_big'] ?? '');
    }
    $covers = $pdo->query("SELECT genre_id, cover_url FROM tracks WHERE deezer_id IS NOT NULL AND cover_url <> '' ORDER BY popularity")
        ->fetchAll(PDO::FETCH_KEY_PAIR); // le dernier, donc le plus populaire, l'emporte
    $pictures = [];
    foreach ($genres as $genre) {
        $picture = $deezer[(int) $genre['deezer_genre_id']] ?? '';
        $pictures[(int) $genre['id']] = $picture !== '' ? $picture : small_cover((string) ($covers[$genre['id']] ?? ''));
    }
    return $pictures;
}

function greeting(): string
{
    $hour = (int) date('G');
    return $hour < 5 ? 'Bonne nuit' : ($hour < 18 ? 'Bonjour' : 'Bonsoir');
}

/** Attributs d'écoute lus par miniplayer.js. */
function play_attributes(array $track): string
{
    $attributes = ['src' => preview_src($track), 'title' => $track['title'], 'artist' => $track['artist'], 'cover' => $track['cover']];
    $html = '';
    foreach ($attributes as $name => $value) {
        $html .= ' data-' . $name . '="' . e((string) $value) . '"';
    }
    return $html;
}

function cover_html(string $url): string
{
    return '<span class="cover">' . icon('music', 32) . ($url !== '' ? '<img src="' . e($url) . '" alt="" loading="lazy" width="250" height="250">' : '') . '</span>';
}

/** Grande pochette d'en-tête, avec son vinyle : elle éclaire la page (light.js). */
function sleeve_html(string $cover, string $light, string $kind = 'album'): string
{
    return '<div class="sleeve sleeve--' . e($kind) . '" data-beat data-light-cover="' . e($light) . '">' . $cover . '</div>';
}

/** Éventail de pochettes (mix) : la première éclaire la page. */
function fan_html(array $tracks, int $most = 7): string
{
    $covers = '';
    foreach (array_slice($tracks, 0, $most) as $track) {
        $covers .= cover_html(str_replace('/1000x1000-', '/500x500-', (string) $track['cover']));
    }
    return '<div class="fan" aria-hidden="true" data-glow data-light-cover="' . e((string) ($tracks[0]['cover'] ?? '')) . '">' . $covers . '</div>';
}

/** Pochette de taille réduite (les images Deezer portent leur taille dans l'adresse). */
function small_cover(string $url): string
{
    return str_replace('/1000x1000-', '/250x250-', $url);
}

/** Identifiant lu par les boutons « liker » et « ajouter à une playlist ». */
function track_key(array $track): string
{
    return !empty($track['id']) ? 'data-track="' . (int) $track['id'] . '"' : 'data-deezer="' . (int) $track['deezer_id'] . '"';
}

function add_button(array $track): string
{
    return '<button class="like-btn" type="button" data-add ' . track_key($track) . ' aria-label="Ajouter à une playlist : ' . e($track['title']) . '">' . icon('plus', 20) . '</button>';
}

function like_button(array $track): string
{
    return '<button class="like-btn" type="button" data-like ' . track_key($track) . ($track['liked'] ? ' disabled' : '')
        . ' aria-label="' . e(($track['liked'] ? 'Dans tes likes : ' : 'Liker ') . $track['title']) . '">' . icon('heart', 20) . '</button>';
}

/** Carte carrée (rangées de l'accueil). */
function track_tile(array $track): string
{
    $play = '<button class="tile__play" type="button" data-play' . play_attributes($track) . ' aria-label="Écouter ' . e($track['title']) . '">'
        . '<span class="icon-play">' . icon('play', 22) . '</span><span class="icon-pause">' . icon('pause', 22) . '</span></button>';
    return '<li class="tile"><div class="tile__cover">' . cover_html(small_cover((string) $track['cover'])) . $play . '</div>'
        . '<div class="tile__row"><div class="tile__text"><p class="tile__title">' . title_link($track) . '</p>'
        . '<p class="text-small text-secondary tile__title">' . artist_link($track) . '</p>'
        . (isset($track['friend']) ? '<p class="text-small tile__friend tile__title">♥ ' . e($track['friend']) . '</p>' : '')
        . '</div>' . like_button($track) . '</div></li>';
}

/** Ligne de liste (artiste, album, genre, recherche). */
function track_line(array $track, int $number, ?string $action = null): string
{
    $album = !empty($track['album_id']) && !empty($track['album'])
        ? ' · <a href="album.php?id=' . (int) $track['album_id'] . '">' . e($track['album']) . '</a>' : '';
    return '<li class="line"><span class="line__number text-secondary">' . $number . '</span>'
        . '<button class="line__play" type="button" data-play' . play_attributes($track) . ' aria-label="Écouter ' . e($track['title']) . '">'
        . cover_html(small_cover((string) $track['cover']))
        . '<span class="icon-play">' . icon('play', 20) . '</span><span class="icon-pause">' . icon('pause', 20) . '</span></button>'
        . '<div class="line__text"><p class="tile__title">' . title_link($track) . '</p><p class="text-small text-secondary tile__title">'
        . artist_link($track) . $album . '</p>' . (!empty($track['reason']) ? '<p class="text-small line__reason">' . e((string) $track['reason']) . '</p>' : '') . '</div>' . ($action ?? add_button($track)) . like_button($track) . '</li>';
}

/** Titre cliquable vers sa fiche (les morceaux sans fiche Deezer restent du texte). */
function title_link(array $track): string
{
    return empty($track['deezer_id']) ? e($track['title']) : '<a href="titre.php?deezer=' . (int) $track['deezer_id'] . '">' . e($track['title']) . '</a>';
}

function artist_link(array $track): string
{
    return !empty($track['artist_id'])
        ? '<a href="artiste.php?id=' . (int) $track['artist_id'] . '">' . e($track['artist']) . '</a>' : e($track['artist']);
}

function artist_tile(array $artist): string
{
    return '<li class="tile"><a class="artist-tile" href="artiste.php?id=' . $artist['id'] . '">' . cover_html($artist['picture'])
        . '<span class="tile__title">' . e($artist['name']) . '</span></a></li>';
}

function music_row(string $title, string $items): string
{
    return $items === '' ? '' : '<section class="row"><h2 class="subtitle">' . e($title) . '</h2><ul class="row__list" data-tracklist tabindex="0" aria-label="' . e($title) . '">' . $items . '</ul></section>';
}

function music_lines(array $tracks, int $offset = 0): string
{
    $html = '';
    foreach ($tracks as $i => $track) {
        $html .= track_line($track, $offset + $i + 1);
    }
    return '<ul class="lines" data-tracklist data-more-list>' . $html . '</ul>';
}

/** Bloc d'état (vide ou erreur) des pages musique. */
function music_state(string $title, string $text, string $href, string $label, bool $error = false): string
{
    return '<div class="state-block" role="' . ($error ? 'alert' : 'status') . '"><span class="state-block__icon' . ($error ? ' state-block__icon--error' : '') . '">'
        . icon($error ? 'alert' : 'music', 32) . '</span><h2 class="subtitle">' . e($title) . '</h2><p class="text-secondary">' . e($text) . '</p>'
        . '<a class="btn btn--secondary" href="' . e($href) . '">' . e($label) . '</a></div>';
}

/** Carte d'un album ou d'une playlist Deezer. */
function album_tile(string $href, string $title, string $image, string $detail): string
{
    return '<li class="tile"><a class="album-tile" href="' . e($href) . '">' . cover_html($image)
        . '<span class="tile__title">' . e($title) . '</span><span class="text-small text-secondary tile__title">' . e($detail) . '</span></a></li>';
}

function tile_grid(string $items): string
{
    return '<ul class="tile-grid" data-more-list>' . $items . '</ul>';
}

function more_link(string $page, array $query, int $next): string
{
    return '<a class="btn btn--secondary more" data-more href="' . e($page . '?' . http_build_query($query + ['page' => $next])) . '">Voir plus</a>';
}

/** Champ de recherche avec suggestions. */
function search_form(string $q = ''): string
{
    return '<form class="feed__search" method="get" action="recherche.php" role="search" data-suggest>'
        . '<label class="visually-hidden" for="f-q">Rechercher un titre, un artiste, un album</label>'
        . '<input class="field__input" id="f-q" type="search" name="q" value="' . e($q) . '" maxlength="100" required autocomplete="off" placeholder="Titre, artiste, album…">'
        . '<button class="btn btn--primary" type="submit" aria-label="Rechercher">' . icon('search', 20) . '</button>'
        . '<ul class="suggest" data-suggest-list hidden></ul></form>';
}
