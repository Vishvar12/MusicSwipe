<?php
declare(strict_types=1);

require_once __DIR__ . '/discover.php';
require_once __DIR__ . '/playlists.php';

/** Bibliothèque : albums enregistrés (privés, filtrés par user_id) et onglets communs. */
const SAVED_ALBUMS_MAX = 300;
const LIBRARY_TABS = ['bibliotheque' => 'Bibliothèque', 'likes' => 'Mes likes', 'playlists' => 'Mes playlists', 'historique' => 'Historique'];

function library_tabs(string $current): string
{
    $html = '';
    foreach (LIBRARY_TABS as $key => $label) {
        $html .= '<a class="tabs__item" href="' . $key . '.php"' . ($key === $current ? ' aria-current="page"' : '') . '>' . e($label) . '</a>';
    }
    return '<nav class="tabs" aria-label="Ma musique">' . $html . '</nav>';
}

function list_saved_albums(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare('SELECT album_id, title, artist, cover FROM saved_albums WHERE user_id = :uid ORDER BY created_at DESC, album_id');
    $stmt->execute(['uid' => $userId]);
    return $stmt->fetchAll();
}

function is_album_saved(PDO $pdo, int $userId, int $albumId): bool
{
    $stmt = $pdo->prepare('SELECT 1 FROM saved_albums WHERE user_id = :uid AND album_id = :aid');
    $stmt->execute(['uid' => $userId, 'aid' => $albumId]);
    return (bool) $stmt->fetchColumn();
}

/** Faux si la limite est atteinte. Titre et pochette viennent de Deezer, jamais du formulaire. */
function save_album(PDO $pdo, int $userId, array $album): bool
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM saved_albums WHERE user_id = :uid');
    $stmt->execute(['uid' => $userId]);
    if ((int) $stmt->fetchColumn() >= SAVED_ALBUMS_MAX) {
        return false;
    }
    $stmt = $pdo->prepare('INSERT IGNORE INTO saved_albums (user_id, album_id, title, artist, cover) VALUES (:uid, :aid, :title, :artist, :cover)');
    $stmt->execute(['uid' => $userId, 'aid' => (int) $album['id'], 'title' => mb_substr((string) $album['title'], 0, 255),
        'artist' => mb_substr((string) ($album['artist']['name'] ?? ''), 0, 255), 'cover' => deezer_image($album['cover_big'] ?? '')]);
    return true;
}

function remove_album(PDO $pdo, int $userId, int $albumId): void
{
    $stmt = $pdo->prepare('DELETE FROM saved_albums WHERE user_id = :uid AND album_id = :aid');
    $stmt->execute(['uid' => $userId, 'aid' => $albumId]);
}
