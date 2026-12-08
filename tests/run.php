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
require __DIR__ . '/../includes/describe.php';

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
// Retrait dans « Mes likes » : le swipe de ce morceau n'est plus annulable, celui d'un autre l'est encore (T38)
remember_swipe(42, 'like');
forget_undoable_swipe(7);
check('retrait d\'un autre morceau : swipe toujours annulable', has_undoable_swipe(), true);
forget_undoable_swipe(42);
check('retrait du morceau swipé : plus rien à annuler', take_undoable_swipe(), null);
$_SESSION['last_swipe'] = 42; // ancien format de session
forget_undoable_swipe(42);
check('ancien format de session : retrait sans erreur', $_SESSION['last_swipe'], 42);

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

// --- describe_criteria() : « Décris ta playlist », mots reconnus et listes blanches (US-28) ---
// Genres fixes (pas ceux de la base) : identifiants volontairement différents de leur rang.
$dGenres = [['id' => 21, 'name' => 'Rap'], ['id' => 22, 'name' => 'Jazz'], ['id' => 23, 'name' => 'Électro'],
    ['id' => 24, 'name' => 'R&B'], ['id' => 25, 'name' => 'Chanson française'], ['id' => 26, 'name' => 'Rock']];
$describe = static fn (array $input): array => describe_criteria($input, $dGenres);
// Chemin normal : genre, époque et envie reconnus dans le texte (US-28 nominal)
$c = $describe(['q' => 'du rap des années 2000, des pépites']);
check('texte complet : genre reconnu', $c['genre'], 21);
check('texte complet : époque reconnue', $c['decade'], 2000);
check('texte complet : envie « pépites » reconnue', $c['known'], 'pepites');
check('texte complet : texte reconnu', $c['unknown'], false);
check('aucun critère : rien de choisi, pas de message « non reconnu »', $describe([]),
    ['q' => '', 'genre' => 0, 'decade' => 0, 'known' => '', 'source' => '', 'size' => 20, 'unknown' => false]);
// Genres : majuscules, accents, autres écritures, mot entier seulement
check('genre en majuscules reconnu', $describe(['q' => 'JAZZ'])['genre'], 22);
check('genre écrit sans accent reconnu', $describe(['q' => 'electro'])['genre'], 23);
check('« hip-hop » reconnu comme Rap', $describe(['q' => 'hip-hop'])['genre'], 21);
check('« R&B » reconnu', $describe(['q' => 'du R&B'])['genre'], 24);
check('« chanson française » reconnue', $describe(['q' => 'chanson française'])['genre'], 25);
check('« rapide » ne veut pas dire Rap', $describe(['q' => 'rapide'])['genre'], 0);
check('« jazzy » ne veut pas dire Jazz', $describe(['q' => 'jazzy'])['genre'], 0);
check('genre absent de la liste non reconnu (k-pop)', $describe(['q' => 'kpop'])['genre'], 0);
check('genre absent de la liste : texte non reconnu', $describe(['q' => 'kpop'])['unknown'], true);
// Époques : DECADES = années 60 à 2020
check('« années 80 » => 1980', $describe(['q' => 'années 80'])['decade'], 1980);
check('« 1990 » => 1990', $describe(['q' => 'tubes de 1990'])['decade'], 1990);
check('« 70s » => 1970', $describe(['q' => 'disco 70s'])['decade'], 1970);
check('« années 2010 » => 2010', $describe(['q' => 'années 2010'])['decade'], 2010);
check('époque hors liste (1950) ignorée', $describe(['q' => 'rock 1950'])['decade'], 0);
check('année non ronde (1985) ignorée', $describe(['q' => 'rock 1985'])['decade'], 0);
// Envie et source reconnues
check('« tubes » => titres connus', $describe(['q' => 'des tubes'])['known'], 'connus');
check('« méconnus » => pépites', $describe(['q' => 'des titres méconnus'])['known'], 'pepites');
check('« nouveautés » => jamais swipés', $describe(['q' => 'des nouveautés'])['source'], 'nouveaux');
check('« mes likes » => mes likes', $describe(['q' => 'dans mes likes'])['source'], 'likes');
// Les choix du formulaire passent avant les mots du texte
check('genre choisi prioritaire sur le texte', $describe(['q' => 'rap', 'genre' => '22'])['genre'], 22);
check('époque choisie prioritaire sur le texte', $describe(['q' => 'années 80', 'decade' => '1990'])['decade'], 1990);
check('envie choisie prioritaire sur le texte', $describe(['q' => 'pépites', 'known' => 'connus'])['known'], 'connus');
check('texte inconnu mais choix fait : pas de message « non reconnu »', $describe(['q' => 'blabla', 'genre' => '22'])['unknown'], false);
// Texte non reconnu (US-28 erreur)
check('texte non reconnu signalé', $describe(['q' => 'blabla truc'])['unknown'], true);
check('balise script : non reconnue, gardée comme texte', $describe(['q' => '<script>alert(1)</script>']),
    ['q' => '<script>alert(1)</script>', 'genre' => 0, 'decade' => 0, 'known' => '', 'source' => '', 'size' => 20, 'unknown' => true]);
check('injection SQL : non reconnue, gardée comme texte', $describe(['q' => "' OR 1=1 --"])['q'], "' OR 1=1 --");
// Texte : espaces, longueur maximale (maxlength 120 du champ), encodage, tableau
check('texte nettoyé des espaces', $describe(['q' => '  jazz  '])['q'], 'jazz');
check('texte de 120 caractères gardé entier', $describe(['q' => str_repeat('é', 120)])['q'], str_repeat('é', 120));
check('texte de 121 caractères coupé à 120', mb_strlen($describe(['q' => str_repeat('é', 121)])['q']), 120);
check('emoji comptés comme 1 caractère', $describe(['q' => str_repeat('🎵', 130)])['q'], str_repeat('🎵', 120));
check('texte en UTF-8 invalide ignoré', $describe(['q' => "jazz \xff"])['q'], '');
check('texte envoyé en tableau ignoré', $describe(['q' => ['jazz']])['q'], '');
// Listes blanches des choix
check('genre choisi de la liste conservé', $describe(['genre' => '25'])['genre'], 25);
check('genre inexistant ignoré', $describe(['genre' => '999'])['genre'], 0);
check('genre négatif ignoré', $describe(['genre' => '-21'])['genre'], 0);
check('genre en tableau ignoré', $describe(['genre' => ['21']])['genre'], 0);
check('époque de la liste conservée', $describe(['decade' => '1960'])['decade'], 1960);
check('époque hors liste ignorée', $describe(['decade' => '1985'])['decade'], 0);
check('envie « pepites » conservée', $describe(['known' => 'pepites'])['known'], 'pepites');
check('envie inconnue ignorée', $describe(['known' => 'CONNUS'])['known'], '');
check('envie en injection SQL ignorée', $describe(['known' => "connus' OR 1=1 --"])['known'], '');
check('source « likes » conservée', $describe(['source' => 'likes'])['source'], 'likes');
check('source inconnue ignorée', $describe(['source' => 'tous_les_comptes'])['source'], '');
check('source en tableau ignorée', $describe(['source' => ['likes']])['source'], '');
foreach (DESCRIBE_SIZES as $size) {
    check("nombre de titres $size conservé", $describe(['size' => (string) $size])['size'], $size);
}
check('nombre de titres hors liste (15) => 20', $describe(['size' => '15'])['size'], 20);
check('nombre de titres 0 => 20', $describe(['size' => '0'])['size'], 20);
check('nombre de titres négatif => 20', $describe(['size' => '-40'])['size'], 20);
check('nombre de titres énorme => 20', $describe(['size' => '100000'])['size'], 20);
check('nombre de titres en tableau => 20', $describe(['size' => ['40']])['size'], 20);

echo "$passed réussi(s), $failed échec(s)\n";
exit($failed === 0 ? 0 : 1);
