<?php
declare(strict_types=1);

/**
 * GET api/preview.php?track=ID ou ?deezer=ID — redirige vers un extrait de 30 s valide.
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/deezer.php';
require_once __DIR__ . '/../includes/friends.php';

require_login();
session_write_close();

try {
    $deezerId = positive_int64($_GET['deezer'] ?? null);
    $url = null;
    if ($deezerId === 0) {
        $stmt = $pdo->prepare('SELECT deezer_id, preview_url FROM tracks WHERE id = :id');
        $stmt->execute(['id' => positive_int($_GET['track'] ?? null)]);
        $track = $stmt->fetch();
        if ($track !== false) {
            $deezerId = (int) $track['deezer_id'];
            $url = $deezerId === 0 && str_starts_with($track['preview_url'], 'https://www.soundhelix.com/') ? $track['preview_url'] : null;
        }
    }
    $url ??= $deezerId > 0 ? fresh_preview($pdo, $deezerId) : null;
    if ($url === null) {
        json_response(['ok' => false, 'error' => 'Extrait indisponible.'], 404);
    }
    header('Location: ' . $url, true, 302);
} catch (PDOException $e) {
    error_log('MusicSwipe preview : ' . $e->getMessage());
    json_response(['ok' => false, 'error' => 'Extrait indisponible.'], 500);
}
