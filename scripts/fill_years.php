<?php
declare(strict_types=1);

// Année de sortie des morceaux du catalogue (ticket T26). À lancer en ligne de commande, sans risque à relancer.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/years.php';

$done = 0;
do {
    $count = fill_years($pdo, 20, 110000); // moins de 50 appels par 5 s
    $done += $count;
    echo "\r$done morceaux datés";
} while ($count > 0);
echo "\n";
