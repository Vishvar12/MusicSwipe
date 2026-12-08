<?php
declare(strict_types=1);

// Tests unitaires sans framework (ticket T32), lancés par `npm test` ou `php tests/run.php`.
// Ils couvrent les fonctions pures dont dépendent les critères d'acceptation et la sécurité :
// échappement XSS, mot de passe (US-01), critères de « Mes likes » (US-06), photo de profil.
// Les valeurs attendues viennent de PROJECT.md / AGENTS.md, pas de ce que le code renvoie aujourd'hui.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/likes.php';
require __DIR__ . '/../includes/avatar.php';
require __DIR__ . '/../includes/tracks.php';

$passed = 0;
$failed = 0;

function check(string $label, mixed $actual, mixed $expected): void
{
    global $passed, $failed;
    if ($actual === $expected) {
        $passed++;
        return;
    }
    $failed++;
    echo "ÉCHEC  $label\n  attendu : ", var_export($expected, true), "\n  obtenu  : ", var_export($actual, true), "\n";
}

// --- e() : toute donnée affichée est échappée (test 7 du plan à 2 comptes) ---
check('e() échappe une balise script', e('<script>alert(1)</script>'), '&lt;script&gt;alert(1)&lt;/script&gt;');
check('e() échappe apostrophe et guillemets', e("l'été \"x\""), 'l&#039;été &quot;x&quot;');
check('e() accepte null', e(null), '');
check('e() garde accents et emoji', e('Beyoncé ❤️'), 'Beyoncé ❤️');

// --- new_password_errors() : 8 à 72 caractères, confirmation identique (US-01) ---
check('mot de passe de 7 caractères refusé', array_keys(new_password_errors('abcdefg', 'abcdefg')), ['password']);
check('mot de passe de 8 caractères accepté', new_password_errors('abcdefgh', 'abcdefgh'), []);
check('mot de passe de 72 caractères accepté', new_password_errors(str_repeat('a', 72), str_repeat('a', 72)), []);
check('mot de passe de 73 caractères refusé', array_keys(new_password_errors(str_repeat('a', 73), str_repeat('a', 73))), ['password']);
check('confirmation différente refusée', array_keys(new_password_errors('abcdefgh', 'abcdefgX')), ['password_confirm']);
check('mot de passe vide refusé', array_key_exists('password', new_password_errors('', '')), true);

// --- read_like_filters() : liste blanche, valeurs invalides ignorées (US-06) ---
$genres = [1, 2, 3];
check('aucun critère : valeurs par défaut', read_like_filters([], $genres), ['q' => '', 'genre' => null, 'sort' => 'recent', 'page' => 1]);
check('tri autorisé conservé', read_like_filters(['sort' => 'title'], $genres)['sort'], 'title');
check('tri inconnu ignoré', read_like_filters(['sort' => 'id; DROP TABLE users'], $genres)['sort'], 'recent');
check('tri envoyé en tableau ignoré', read_like_filters(['sort' => ['title']], $genres)['sort'], 'recent');
check('genre existant conservé', read_like_filters(['genre' => '2'], $genres)['genre'], 2);
check('genre inexistant ignoré', read_like_filters(['genre' => '999'], $genres)['genre'], null);
check('genre non numérique ignoré', read_like_filters(['genre' => 'abc'], $genres)['genre'], null);
check('genre négatif ignoré', read_like_filters(['genre' => '-1'], $genres)['genre'], null);
check('page valide conservée', read_like_filters(['page' => '3'], $genres)['page'], 3);
check('page 0 ramenée à 1', read_like_filters(['page' => '0'], $genres)['page'], 1);
check('page négative ramenée à 1', read_like_filters(['page' => '-5'], $genres)['page'], 1);
check('page texte ramenée à 1', read_like_filters(['page' => 'abc'], $genres)['page'], 1);
check('recherche nettoyée des espaces', read_like_filters(['q' => '  Daft Punk  '], $genres)['q'], 'Daft Punk');
check('recherche limitée à 100 caractères', mb_strlen(read_like_filters(['q' => str_repeat('é', 150)], $genres)['q']), 100);
check('recherche en tableau ignorée', read_like_filters(['q' => ['x']], $genres)['q'], '');
check("injection SQL gardée comme simple texte", read_like_filters(['q' => "' OR 1=1 --"], $genres)['q'], "' OR 1=1 --");

// --- Photo de profil : seul un fichier généré par le serveur est accepté ---
$valid = 'uploads/avatars/' . str_repeat('a1', 16) . '.jpg';
check('chemin de photo généré accepté', is_valid_avatar_url($valid), true);
check('remontée de dossier refusée', is_valid_avatar_url('uploads/avatars/../../config.local.php'), false);
check('nom de fichier libre refusé', is_valid_avatar_url('uploads/avatars/photo.jpg'), false);
check('URL javascript refusée', is_valid_avatar_url('javascript:alert(1)'), false);
check('saut de ligne final refusé', is_valid_avatar_url($valid . "\n"), false);
check('absence de photo refusée', is_valid_avatar_url(null), false);
check("avatar sans photo : pas d'image", str_contains(avatar_html('Léa', null), '<img'), false);
check('initiale du pseudo échappée', str_contains(avatar_html('<b>', null), '<span>&lt;</span>'), true);

// --- Annulation du dernier swipe : une seule fois, dans la minute (revue T35) ---
$_SESSION = [];
remember_swipe(42, 'like');
check('swipe récent annulable', has_undoable_swipe(), true);
check('annulation : morceau et action du dernier swipe', take_undoable_swipe(), ['track' => 42, 'action' => 'like']);
check('pas de seconde annulation', take_undoable_swipe(), null);
$_SESSION['last_swipe'] = ['track' => 42, 'at' => time() - UNDO_SECONDS - 1];
check('swipe trop ancien non annulable', has_undoable_swipe(), false);
check('swipe trop ancien : rien à annuler', take_undoable_swipe(), null);
$_SESSION['last_swipe'] = 42; // ancien format de session
check('ancien format de session ignoré', take_undoable_swipe(), null);

// --- Imports Deezer limités par session (revue T35) ---
$_SESSION = [];
$granted = 0;
for ($i = 0; $i < DEEZER_IMPORTS_MAX + 5; $i++) {
    $granted += take_deezer_import_slot() ? 1 : 0;
}
check('imports Deezer plafonnés par fenêtre', $granted, DEEZER_IMPORTS_MAX);
$_SESSION['deezer_imports'] = array_fill(0, DEEZER_IMPORTS_MAX, time() - DEEZER_IMPORTS_WINDOW);
check('imports anciens libérés', take_deezer_import_slot(), true);
$_SESSION['deezer_imports'] = 'abc';
check('compteur de session invalide ignoré', take_deezer_import_slot(), true);

echo "$passed réussi(s), $failed échec(s)\n";
exit($failed === 0 ? 0 : 1);
