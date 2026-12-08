<?php
declare(strict_types=1);

// Vérifications de qualité (ticket T32), lancées par `npm run lint` :
// 1. `php -l` sur chaque fichier PHP du projet ;
// 2. aucune couleur hexadécimale dans les CSS hors de tokens.css (règle d'AGENTS.md).
// Sortie : code 0 si tout passe, 1 sinon.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__);
$skip = ['.git', 'node_modules', 'uploads'];
$failures = 0;

$files = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
    fn (SplFileInfo $file) => !($file->isDir() && in_array($file->getFilename(), $skip, true))
));

$php = 0;
foreach ($files as $file) {
    if ($file->getExtension() !== 'php') {
        continue;
    }
    $php++;
    $output = [];
    exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file->getPathname()) . ' 2>&1', $output, $code);
    if ($code !== 0) {
        $failures++;
        echo implode("\n", $output), "\n";
    }
}
echo "php -l : $php fichiers vérifiés\n";

foreach (glob($root . '/assets/css/*.css') as $css) {
    if (basename($css) === 'tokens.css') {
        continue;
    }
    foreach (file($css) as $number => $line) {
        if (preg_match('/#[0-9a-fA-F]{3,8}\b/', $line)) {
            $failures++;
            echo 'Couleur en dur hors tokens.css : ', basename($css), ':', $number + 1, ' ', trim($line), "\n";
        }
    }
}
echo "CSS : couleurs vérifiées\n";

if ($failures > 0) {
    echo "$failures problème(s) trouvé(s)\n";
    exit(1);
}
echo "Lint OK\n";
