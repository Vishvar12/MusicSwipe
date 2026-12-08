# Rapport de bug — « Aucun résultat » invisible sur mobile dans Mes likes

> Anomalie A2 de la recette ([`recette.md`](../../recette.md), scénario N09). Sévérité **S3 Mineur** : aucune donnée en jeu, mais l'état « aucun résultat » de DESIGN.md §4 n'est pas vu sans défiler.

## Étapes pour reproduire
1. Se connecter avec un compte qui a au moins un morceau dans « Mes likes ».
2. Mettre le navigateur à 390 × 844 px (DevTools, mode appareil).
3. Ouvrir `likes.php?q=zzzz` (ou taper « zzzz » dans la recherche puis « Rechercher »).

## Résultat attendu
Le message « Aucun morceau ne correspond à ta recherche » et le bouton « Réinitialiser les filtres » sont visibles sans défiler, comme sur la maquette [`05-likes-mobile-aucun-resultat.png`](../screens/05-likes-mobile-aucun-resultat.png).

## Résultat obtenu
L'écran montre seulement le grand titre « Mes likes », les onglets et le formulaire de recherche. Le bloc « aucun résultat » commence à 684 px et son titre à environ 896 px. Comme la barre d'onglets fixe commence à 768 px, le titre est caché dessous. L'utilisateur croit que la recherche n'a rien fait.

## Erreur exacte
Aucune erreur dans la console ni dans le journal PHP : c'est un problème de mise en page. Mesure dans le navigateur (`getBoundingClientRect`) à 390 × 844 px :

| Élément | Haut → bas (px) |
|---|---|
| En-tête (titre « Mes likes » + nombre de morceaux) | 24 → 305 |
| Onglets | 329 → 381 |
| Formulaire de recherche | 405 → 660 |
| Bloc « aucun résultat » | 684 → 1103 |
| Barre d'onglets fixe | 768 → 844 |

## Environnement
MAMP (Apache, PHP 8, MySQL 8), `http://localhost:8888/MusicSwipe/`, navigateur intégré (Chromium), viewport 390 × 844 et 1440 × 900, branche `fix/likes-empty-state` partie de `main` après T35.

## Hypothèses (classées)
1. **L'en-tête décoratif occupe le haut de l'écran** (titre ajusté à la largeur par `fx.js`, de 52 à 150 px de haut par ligne) : le contenu passe sous la ligne de flottaison. **Confirmée** par les mesures ci-dessus : l'en-tête et les onglets prennent 381 px avant même le formulaire.
2. Un espacement trop grand du bloc d'état (`state-block` : marge interne et disque de 148 px). Elle aggrave le problème, mais elle n'en est pas la cause : même sans le disque, le titre du message tomberait sous la barre d'onglets.
3. Un bug d'affichage (bloc caché ou `hidden`). **Écartée** : le bloc est bien rendu et visible après défilement.

## Correction
Le titre décoratif et le formulaire ne changent pas, car réduire l'en-tête modifierait la charte de toutes les pages. À l'ouverture d'une recherche sans résultat, `likes.js` fait défiler le message juste ce qu'il faut (`scrollIntoView({ block: 'nearest' })`, sans animation). `scroll-margin-bottom` le garde au-dessus de la barre d'onglets. Si le message est déjà visible, la page ne bouge pas. Quand il y a des résultats, rien ne change.

- `likes.php` : repère `data-likes-noresult` et classe `likes__noresult` sur le bloc.
- `assets/ts/likes.ts` → `assets/js/likes.js` : une ligne de défilement.
- `assets/css/pages.css` : `.likes__noresult { scroll-margin-bottom: calc(var(--tabbar-height) + var(--space-4)); }` (variables de `tokens.css` uniquement).

## Vérification
- **390 × 844 :** bloc de 326 à 744 px, au-dessus de la barre d'onglets (768 px). Le champ de recherche reste visible en haut (60 → 112 px), avec la saisie « zzzz ».
- **1440 × 900 :** bloc de 427 à 820 px, formulaire toujours à l'écran.
- **Liste avec résultats :** aucun défilement (`scrollY = 0`).
- **Test de non-régression :** `tests/likes_noresult.sh` (dans `npm run test:http`). Casse volontaire : sur l'ancien code, 3 vérifications échouent (code 1), puis tout repasse une fois la correction remise.
- `npm run build`, `npm run lint`, `npm test` OK. Console : seulement l'erreur du service worker propre au navigateur de test (A4). Aucune nouvelle erreur PHP.
- **Limite :** le test HTTP vérifie le repère, le script et la marge, pas la position réelle à l'écran. Un script `curl` ne calcule pas la mise en page, donc la position se contrôle dans le navigateur.
