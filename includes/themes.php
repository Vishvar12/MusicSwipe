<?php
declare(strict_types=1);

/** Thèmes de couleur : les valeurs sont dans tokens.css ([data-theme]). Liste blanche. */
const THEMES = ['rose' => 'Rose', 'ocean' => 'Océan', 'foret' => 'Forêt', 'coucher' => 'Coucher de soleil', 'nuit' => 'Nuit noire'];

function user_theme(PDO $pdo, ?int $userId): string
{
    if ($userId === null) {
        return 'rose';
    }
    try {
        $stmt = $pdo->prepare('SELECT theme FROM users WHERE id = :uid');
        $stmt->execute(['uid' => $userId]);
        $theme = (string) $stmt->fetchColumn();
        return isset(THEMES[$theme]) ? $theme : 'rose';
    } catch (PDOException $e) {
        error_log('MusicSwipe thème : ' . $e->getMessage());
        return 'rose';
    }
}
