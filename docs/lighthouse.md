# Audit Lighthouse — MusicSwipe

> Outil rapide de la séance 5 (« un premier score d'accessibilité et de bonnes pratiques ; il ne remplace pas un test au clavier ni la recette »).
> **Date :** 2026-12-08 — **Lighthouse** 12.8.2 (`npx lighthouse@12`, sans l'ajouter à `package.json`), Chrome sans interface.
> **Cible :** MAMP local `http://localhost:8888/MusicSwipe/`, commit `76fc751`. Profils « mobile » (par défaut : écran de téléphone, réseau 4G lent et processeur ralentis par simulation) et « desktop » (`--preset=desktop`).
> **Pages privées :** auditées connectées avec un compte de test local `@example.test` (2 genres, 5 likes), cookie de session passé par `--extra-headers`. Chaque rapport a été contrôlé : la page finale est bien la page demandée, pas `login.php`. Compte supprimé après l'audit.

## 1. Scores (sur 100)

| Page | Mobile : Perf. | Access. | Bonnes prat. | SEO | Desktop : Perf. | Access. | Bonnes prat. | SEO |
|---|---|---|---|---|---|---|---|---|
| `index.php` (accueil public) | 74 | **96** | 100 | 100 | 98 | **96** | 100 | 100 |
| `login.php` | 96 | 100 | 100 | 100 | 99 | 100 | 100 | 100 |
| `register.php` | 88 | 100 | 100 | 100 | 98 | 100 | 100 | 100 |
| `accueil.php` (connecté) | 70 | **96** | 100 | 100 | 98 | **96** | 100 | 100 |
| `swipe.php` | 75 | 100 | 100 | 100 | 97 | 100 | 100 | 100 |
| `likes.php` | 70 | 100 | 100 | 100 | 99 | 100 | 100 | 100 |
| `profil.php` | 87 | 100 | 100 | 100 | 98 | 100 | 100 | 100 |

**Lecture :** accessibilité, bonnes pratiques et SEO sont à 96–100 partout. Sur desktop, la performance est à 97–99. Sur mobile, elle descend à 70–96 : c'est le profil le plus sévère (réseau et processeur ralentis), mesuré sur MAMP, qui ne compresse pas les fichiers (§3).

Mesures mobiles détaillées : `index.php` LCP 4,4 s, CLS 0,179 ; `accueil.php` LCP 5,8 s ; `swipe.php` LCP 5,0 s ; `likes.php` LCP 4,9 s, CLS 0,198. Blocage du fil principal (TBT) : 60 ms au plus. Desktop : LCP 0,7 à 1,1 s, CLS 0,083 au plus.

## 2. Accessibilité : 2 défauts relevés

| # | Page | Règle | Élément | Mesure | Gravité |
|---|---|---|---|---|---|
| L1 | `index.php` | Contraste (WCAG 1.4.3) | Texte des étapes du « clip » d'accueil pas encore atteintes au défilement (`.clip__step p`) | 4,08:1 au lieu de 4,5:1 (`#856f76` sur `#22061a`) | S3 |
| L2 | `accueil.php` | Taille des cibles (WCAG 2.5.8) | Liens titre et artiste des tuiles (`.tile__title a`, `.tile .text-small a`), cœur partiellement recouvert | 18 à 20 px de haut au lieu de 24 px, cibles trop proches | S3 |

- **L1, cause :** les étapes non atteintes sont volontairement atténuées (`opacity: 0.45`, `assets/css/pages.css:382`) ; à pleine opacité le contraste est respecté. Le texte reste donc lisible à son tour, mais une personne qui lit en avance ou zoome voit un texte trop pâle. Correction proposée : une opacité plus haute pour les étapes atténuées, calculée pour atteindre 4,5:1, ou une atténuation du seul numéro d'étape et pas du texte.
- **L2, cause :** les liens texte des tuiles n'ont que la hauteur de leur ligne. Correction proposée : agrandir la zone cliquable (padding vertical ou `min-height` de 24 px) sans changer l'aspect, et vérifier l'espace autour du bouton cœur.
- **Hors de portée de Lighthouse :** la navigation au clavier a été contrôlée à la main (focus visible, swipe ← → Espace, Échap dans la modale : `docs/security-audit.md` §accessibilité, recette N01, N02, N07). **Non testé :** un vrai lecteur d'écran (VoiceOver).

## 3. Performance mobile : causes principales

| Cause relevée | Gain estimé par Lighthouse (accueil connecté) | Origine |
|---|---|---|
| Fichiers texte non compressés (HTML, CSS, JS) | 1,5 s ; 323 Kio | MAMP n'active pas la compression ; à activer chez l'hébergeur (`mod_deflate`) |
| Ressources qui bloquent l'affichage | 2,1 s | 4 feuilles CSS, `boot.js` et la feuille Google Fonts chargés avant le premier affichage |
| Règles CSS inutilisées sur la page | 0,6 s ; 122 Kio | `pages.css` contient les styles de toutes les pages |
| Pochettes trop grandes / format ancien | 0,8 s ; 186 Kio | Images Deezer servies en 250 px et en JPEG, affichées plus petites |
| Décalage de mise en page (CLS) | `likes.php` 0,198 ; `index.php` 0,179 | Bloc d'éventail des pochettes de `likes.php` (`.fan`) et boutons de l'accueil, placés après le chargement des polices |

L'élément le plus long à s'afficher (LCP) est le grand titre animé (`h1.eq`) sur l'accueil, et une pochette sur `likes.php`.

## 4. Suite donnée

- **L1 et L2 : corrigés** dans `fix/a11y-lighthouse` (même jour).
  - L1 : opacité des étapes à venir passée de 0,45 à 0,6 (`assets/css/pages.css`). Calcul sur les 5 thèmes de `tokens.css` : 0,45 ne donnait que 2,99 à 3,36:1 une fois la transition finie (Lighthouse avait mesuré 4,08 en pleine transition) ; il faut 0,57 à 0,59 ; à 0,6, le pire thème (« nuit ») est à 4,69:1.
  - L2 : liens titre et artiste des tuiles de morceau en bloc d'au moins 24 px de haut, avec les points de suspension sur le lien (`assets/css/components.css`, `.tile__text > .tile__title > a`). Mesuré dans le navigateur : 87 × 24 px au lieu de 87 × 20.
  - **Relance Lighthouse :** accessibilité **100** sur `index.php` et `accueil.php`, en mobile et en desktop ; contraste et taille des cibles validés. Tuiles contrôlées à l'œil à 375 et 1440 px.
- **Compression :** à activer chez l'hébergeur au déploiement (étape à ajouter à `docs/DEPLOY.md`, qui n'en parle pas encore), puis à remesurer sur l'URL publique. Ce rapport mesure MAMP, pas l'hébergeur.
- **Décalages (CLS) et CSS bloquante :** pistes d'amélioration, sans priorité pour le MVP : réserver la hauteur de `.fan`, et charger chaque page avec ses seuls styles.
- **Google Fonts :** choix documenté dans `DESIGN.md` §Typographie et autorisé dans la CSP (`includes/security.php`). Ce n'est pas un défaut ; la feuille de police compte toutefois parmi les ressources bloquantes.

## 5. Refaire l'audit
```bash
export CHROME_PATH="/Applications/Google Chrome.app/Contents/MacOS/Google Chrome"
npx --yes lighthouse@12 http://localhost:8888/MusicSwipe/index.php --chrome-flags="--headless=new" --output=html --output-path=./lighthouse-index.html
```
Ajouter `--preset=desktop` pour le profil desktop. Pour une page privée : `--extra-headers=entete.json`, où le fichier contient `{"Cookie":"MUSICSWIPESESSID=<cookie d'un compte de test>"}`. Ne jamais versionner ce fichier. Les rapports HTML ne sont pas versionnés : ils pèsent environ 1 Mo chacun et se régénèrent avec cette commande.
