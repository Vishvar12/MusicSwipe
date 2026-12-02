<?php
declare(strict_types=1);

/**
 * GET api/suggest.php?q= — suggestions pendant la frappe (artistes puis titres).
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/deezer.php';

require_login();
session_write_close();

$q = is_string($_GET['q'] ?? null) && mb_check_encoding($_GET['q'], 'UTF-8') ? mb_substr(trim($_GET['q']), 0, 100) : '';
if (mb_strlen($q) < 2) {
    json_response(['ok' => true, 'data' => []]);
}
try {
    $response = deezer_cached($pdo, 'search/autocomplete', ['q' => $q, 'limit' => 5], 3600);
    if ($response === null) {
        json_response(['ok' => false, 'error' => 'Suggestions indisponibles.'], 500);
    }
    $items = [];
    foreach (array_slice($response['artists']['data'] ?? [], 0, 3) as $artist) {
        $items[] = ['label' => (string) $artist['name'], 'kind' => 'Artiste', 'href' => 'artiste.php?id=' . (int) $artist['id'],
            'image' => deezer_image($artist['picture_small'] ?? '')];
    }
    foreach (array_slice(deezer_tracks($response['tracks'] ?? null), 0, 5) as $track) {
        $items[] = ['label' => $track['title'], 'kind' => $track['artist'],
            'href' => 'recherche.php?' . http_build_query(['q' => $track['artist'] . ' ' . $track['title']]),
            'image' => str_replace('/1000x1000-', '/56x56-', $track['cover'])];
    }
    json_response(['ok' => true, 'data' => $items]);
} catch (PDOException $e) {
    error_log('MusicSwipe suggest : ' . $e->getMessage());
    json_response(['ok' => false, 'error' => 'Suggestions indisponibles.'], 500);
}
