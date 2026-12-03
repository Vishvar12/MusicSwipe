<?php
/**
 * Mur de pochettes des pages de connexion (grand écran). Purement décoratif : sans base ou sans pochette, rien n'est affiché.
 * Variable attendue : $pdo (fourni par auth.php).
 */
$sleeves = [];
try {
    $sleeves = $pdo->query("SELECT cover_url FROM tracks WHERE deezer_id IS NOT NULL AND cover_url <> '' ORDER BY RAND() LIMIT 18")->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    error_log('MusicSwipe auth_aside : ' . $e->getMessage());
}
?>
<?php if (count($sleeves) === 18): ?>
    <div class="auth__sleeves" aria-hidden="true" data-glow>
        <?php foreach (array_chunk($sleeves, 6) as $column): ?>
            <div class="auth__column">
                <?php foreach (array_merge($column, $column) as $cover): ?>
                    <span class="cover"><img src="<?= e(str_replace('/1000x1000-', '/500x500-', (string) $cover)) ?>" alt="" loading="lazy" width="500" height="500"></span>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
