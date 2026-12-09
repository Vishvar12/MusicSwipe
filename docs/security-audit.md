# Audit de sécurité — MusicSwipe

> Ticket T7 (branche `chore/security-deploy`), réalisé le 26/11/2026 sur l'environnement local MAMP (PHP 8.3, MySQL 8).
> Méthode : relecture du code + tests automatisés en ligne de commande (`curl`, deux sessions distinctes) + vérification dans le navigateur.
> Équivalent PHP / MySQL de la RLS de Supabase : **l'identité vient uniquement de `$_SESSION['user_id']`** et **chaque requête sur une donnée personnelle est filtrée par cet identifiant**.

## 1. Synthèse

| Domaine | Mesure en place | État |
|---|---|---|
| Mots de passe | `password_hash()` (bcrypt) / `password_verify()`, 8 à 72 caractères, rehash automatique | ✅ |
| Injection SQL | PDO, requêtes préparées partout, `ATTR_EMULATE_PREPARES = false` ; tri choisi dans une liste fixe ; `LIMIT`/`OFFSET` liés comme entiers ; jokers `%` `_` neutralisés | ✅ |
| XSS | Toute donnée affichée passe par `e()` (`htmlspecialchars`, `ENT_QUOTES`, UTF-8) ; côté JS uniquement `textContent` (aucun `innerHTML`) ; CSP sans script inline | ✅ |
| CSRF | Jeton aléatoire par session, vérifié sur chaque POST (formulaires + en-tête `X-CSRF-Token` des appels `fetch`) ; déconnexion en POST | ✅ |
| Contrôle d'accès | `require_login()` sur chaque page privée et chaque endpoint `api/` ; requêtes filtrées par `user_id` de session (jointure `playlists.user_id` pour `playlist_tracks`) | ✅ |
| Sessions | Cookie `HttpOnly`, `SameSite=Lax`, `Secure` en HTTPS ; `session_regenerate_id(true)` à la connexion ; `use_strict_mode` ; cookies uniquement ; en-têtes no-cache sur les pages privées | ✅ |
| Validation | Double validation : attributs HTML + JavaScript à l'écran, puis contrôle serveur systématique (listes blanches, longueurs, types) | ✅ |
| Secrets | Identifiants BDD dans `config.local.php`, ignoré par Git ; seul le modèle `config.example.php` est versionné | ✅ |
| Erreurs | Message générique à l'utilisateur, détail dans les logs (`error_log`) ; `display_errors` coupé hors `APP_DEBUG` | ✅ (corrigé, voir §2) |
| En-têtes HTTP | CSP, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, sans `X-Powered-By` | ✅ (corrigé, voir §2) |
| Fichiers internes | `includes/`, `migrations/`, `docs/`, `.git`, `*.sql`, `*.md`, `config*.php` refusés (403) ; pas de liste de dossier | ✅ (corrigé, voir §2) |
| Force brute | Blocage 5 minutes après 5 échecs de connexion (par session) | ⚠️ partiel (voir §4) |

## 2. Problèmes trouvés et corrigés

| # | Problème constaté | Risque | Correction | Preuve après correction |
|---|---|---|---|---|
| 1 | Session « orpheline » : un compte supprimé en base restait connecté (constaté en T3) | Accès avec une identité qui n'existe plus ; erreurs de clé étrangère | `require_login()` et `require_guest()` vérifient `user_exists()` ; sinon déconnexion | Compte supprimé → `api/get_tracks.php` = 401, `swipe.php` → `login.php`, `login.php` = 200 (pas de boucle) |
| 2 | Aucun en-tête de sécurité ; `X-Powered-By: PHP/8.3.14` exposé | Clickjacking, injection de ressources externes, empreinte du serveur | `includes/security.php` (CSP stricte, `frame-ancestors 'none'`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, suppression de `X-Powered-By`) | `curl -I` : en-têtes présents, plus de `X-Powered-By` ; aucune violation CSP dans la console sur les 6 écrans |
| 3 | `database.sql`, `*.md`, `migrations/`, `includes/*.php` accessibles par URL ; `includes/genre_picker.php` affichait une erreur fatale avec le chemin du serveur | Fuite du schéma, de la documentation interne et de l'arborescence serveur | `.htaccess` : `RedirectMatch 403` sur les dossiers internes, `Require all denied` sur les fichiers sensibles, `Options -Indexes` | 16 adresses testées → 403 ; pages et `assets/*.css` → 200 |
| 4 | `display_errors` actif (réglage MAMP) | Messages techniques visibles par les visiteurs en production | Constante `APP_DEBUG` (absente = `false`) : `display_errors` coupé, `log_errors` actif | Script de test avec variable inexistante : seule la sortie normale s'affiche, l'avertissement est dans le log |
| 5 | Connexion sans limite d'essais | Devinette de mot de passe par force brute | 5 échecs → blocage 5 minutes, message clair ; succès → compteur remis à zéro | 5e échec → « Trop de tentatives » ; 6e essai avec le bon mot de passe refusé ; 2 échecs puis succès → connecté |

## 3. Plan de test à 2 comptes (`AGENTS.md`)

Compte A et compte B créés pour l'audit, chacun dans sa propre session. A like 3 morceaux et écrit une note.

| # | Test | Résultat attendu | Résultat obtenu | ✔ |
|---|---|---|---|---|
| 1 | B ouvre `likes.php` | Aucun morceau de A | Liste vide, état « Aucun morceau liké pour l'instant » | ✅ |
| 2 | B ouvre `profil.php` | Compteurs de B uniquement | Swipes 0, Likes 0, Dislikes 0, taux « — » | ✅ |
| 3 | B supprime un like de A (`api/delete_like.php`) | 403/404, ligne intacte | 404 « Ce morceau n'est pas dans ta playlist » ; likes de A en base : 2, 3, 5 | ✅ |
| 4 | B modifie la note d'un like de A | 403/404, note inchangée | 404 ; note de A toujours « note de A » | ✅ |
| 5 | B envoie `user_id` / `playlist_id` de A dans le corps | Ignorés | Like enregistré au nom de B ; suppression chez A → 404 | ✅ |
| 6 | Déconnecté : pages privées et API | Redirection / 401 | `swipe`, `likes`, `profil`, `onboarding` → 302 `login.php` ; `api/get_tracks.php` → 401 | ✅ |
| 7 | Pseudo et note `<script>alert(1)</script>` | Affichés comme texte | `&lt;script&gt;…` dans le titre du profil et dans la note | ✅ |
| 8 | Recherche `' OR 1=1 --` | Aucun résultat en trop, pas d'erreur SQL | « Aucun morceau ne correspond à ta recherche », HTTP 200 | ✅ |
| 9 | POST sans jeton CSRF | 403 | `swipe_action`, `update_note`, `delete_like`, `profil`, `onboarding`, `logout` → 403 | ✅ |
| 10 | `git log -p --all` et `DB_PASS` | Seule la valeur d'exemple | Une seule définition : `define('DB_PASS', 'root')` de `config.example.php` (valeur par défaut publique de MAMP) | ✅ |

**Non-régression après corrections :** inscription → onboarding → chargement des morceaux → like → note → recherche → modification du profil → déconnexion → reconnexion : tout fonctionne.

## 4. Limites connues (non corrigées, assumées)

- **Limite de tentatives par session :** le compteur est stocké dans la session ; un attaquant qui supprime ses cookies à chaque essai repart de zéro. Une protection complète demanderait une table des tentatives par adresse IP et par email (hors périmètre du MVP).
- **Emails (ajout après T7) :** envoi limité par compte (1 par minute, 5 par heure), pas par adresse IP : les inscriptions en masse ne sont pas bloquées. La réponse de « mot de passe oublié » part avant l'envoi ; à revérifier selon l'hébergeur.
- **Données de test externes :** pochettes (picsum.photos) et extraits (soundhelix.com) sont chargés depuis des services tiers autorisés dans la CSP ; picsum renvoie parfois une 404, l'icône de remplacement s'affiche alors.
- **HTTPS :** le cookie `Secure` et le chiffrement dépendent de l'hébergeur (actif sur PlanetHoster, vérifié le 9 décembre 2026 : cookie `secure`, voir `docs/DEPLOY.md`) ; en local MAMP, la connexion est en HTTP.
- **`.htaccess` :** les protections du §2 (point 3) supposent Apache avec `AllowOverride` actif (cas de MAMP) ou LiteSpeed (PlanetHoster). Revérifié en production le 9 décembre 2026 : fichiers internes en 403.
- **Imports Deezer (T35) :** 60 nouveaux titres au plus par session et par 10 minutes ; compteur en session, remis à zéro par une nouvelle connexion.
- **Messagerie (T9) :** messages non chiffrés de bout en bout (lisibles en base par l'administrateur) ; actualisation toutes les 3 s ; limites de 30 messages par minute (compte) et 20 codes par heure (session, contournable en se reconnectant).
- **Deezer (T11) :** appels depuis le serveur, adresse fixe ; les termes recherchés par l'utilisateur sont transmis à Deezer, jamais son identité. Pochettes et extraits sont chargés par le navigateur depuis `*.dzcdn.net` (adresse IP visible par Deezer).
- **Partage des goûts (T12–T14) :** désactivé par défaut ; matchs, likes d'amis et compatibilité exigent une amitié acceptée et l'accord des deux comptes (testé avec 3 comptes).

- **Suggestions et playlists (T16–T18) :** chaque début de mot tapé dans la recherche est transmis à Deezer par le serveur, sans identité. Les playlists personnelles sont privées ; chaque requête filtre par propriétaire (B → 404, testé).

- **Hors ligne (T19) :** `sw.js` n'enregistre ni l'API ni les extraits. Dans l'application installée seulement, « Mes likes » et les playlists ouverts sont copiés sur l'appareil ; effacés à la déconnexion et à l'arrivée sur la connexion. Si l'application est fermée sans déconnexion, ces copies restent lisibles sur l'appareil.

- **Historique, suivis, recherches, albums (T21–T23) :** privés, filtrés par `user_id`, effaçables (historique, recherches) ; nom, titre et image viennent de Deezer, jamais du formulaire. Testé à 2 comptes. Les secondes d'écoute sont envoyées par le navigateur : bornées (3 à 30 s, 20 par minute), donc un utilisateur ne peut fausser que ses propres chiffres.

- **Cadre (T24) :** `frame-ancestors 'self'` et `X-Frame-Options: SAMEORIGIN` remplacent l'interdiction totale, pour garder la musique entre les pages. Un autre site ne peut toujours pas afficher MusicSwipe.
- **Entre amis (T28) :** mix à deux et écoute en ce moment vérifient côté serveur l'amitié acceptée et l'accord des deux comptes ; réaction réservée au destinataire du son, valeur en liste blanche, jeton CSRF. Testé à 3 comptes (dont un extérieur) : 404 ; après blocage, plus aucun accès.

## 5. Contre-audit T35 (séance 5, 08/12/2026)

> Branche `chore/security-review`, après T32 à T34. Objectif : vérifier ce qui a été ajouté après le premier audit (T8 à T34) avec la checklist de la séance 5 (secrets, isolation à plusieurs comptes, validation serveur, XSS, dépendances), plus l'accessibilité. Méthode : 28 vérifications `curl` à 3 comptes (A et B amis, C extérieur) contrôlées en base, tests dans le navigateur, et revue du code par une session IA séparée en rôle de relecteur (§5.4). Les 81 vérifications de la recette (`recette.md`) couvrent déjà US-01 à US-10.

### 5.1 Isolation et validation des fonctions ajoutées

| # | Vérification | Résultat |
|---|---|---|
| S01 | Envoyer un son absent de ses likes | ✅ 404 « Ce morceau n'est pas dans tes likes » |
| S02 | A envoie un son de ses likes à B | ✅ 200 |
| S03 | C ajoute à ses likes le son de la discussion A-B (`add_like`) | ✅ 404, rien ajouté |
| S04 | B (destinataire) ajoute le son reçu | ✅ 200, dans les likes de B |
| S05 | C réagit au son de la discussion A-B | ✅ 404 |
| S06 | A réagit à son propre son (réservé au destinataire) | ✅ 404 |
| S07 | Réaction hors liste blanche (`<script>`) | ✅ 400 |
| S08–S10 | `share_tracks`, `share_friends`, `friends_state` pour C | ✅ aucune donnée de A ni de B |
| S11 | Écoute de 2 s | ✅ 400, non comptée |
| S12 | Écoute de 9 999 s | ✅ enregistrée à 30 s au plus |
| S13 | 23 écoutes en moins d'une minute | ✅ 429 au-delà de 20 |
| S14 | Historique de C | ✅ aucune écoute de A |
| S15–S16 | C annule un swipe sans en avoir fait, ou en envoyant `track_id` / `user_id` de A | ✅ 404, swipe de A intact (le morceau vient de la session) |
| S17 | `preview.php?track=ID` | ✅ redirection vers `cdnt-preview.dzcdn.net` uniquement |
| S18 | `preview.php?track=https://evil.example` | ✅ 404, pas de redirection ouverte |
| S19 | `suggest.php?q=<script>…` | ⚠️ 500 « Suggestions indisponibles » : le pare-feu de Deezer refuse la requête (403, vérifié directement sur l'API). Réponse JSON générique, aucun HTML renvoyé ; voir §5.5 |
| S20 | Photo de profil : fichier PHP renommé `.jpg` | ✅ refusé |
| S21 | SVG contenant un script | ✅ refusé |
| S22 | Polyglotte `GIF89a` + PHP | ✅ refusé |
| S23 | Fichier de 6 Mo | ✅ refusé |
| S24 | PNG valide avec du PHP caché à la fin | ✅ accepté, réencodé en JPEG ; le code caché a disparu du fichier |
| S25 | Photo servie | ✅ `image/jpeg` |
| S26 | Liste de `uploads/avatars/` | ✅ 403 |
| S27 | Envoi de photo sans jeton CSRF | ✅ 403 |
| S28 | Suppression de la photo | ✅ fichier effacé du disque et de la base |

Avec T34 : une discussion d'autres comptes, inexistante ou bloquée répond 404 (`tests/chat_404.sh`).

### 5.2 Fichiers et en-têtes exposés

| Constat | Risque | Décision |
|---|---|---|
| `package.json`, `package-lock.json`, `tsconfig*.json` lisibles par URL (200) | Révèle les versions d'outils et l'organisation du projet | **Corrigé** : `json` et `sh` ajoutés aux extensions refusées de `.htaccess` → 403. Aucun `.json` n'est utilisé par le site (le manifeste passe par `manifest.php`) ; pages, CSS, JS et images toujours en 200 |
| Sources TypeScript `assets/ts/*.ts` lisibles | Aucun : le même code est déjà servi compilé dans `assets/js/` | Accepté |
| En-tête `Server: Apache/2.4.62 (Unix) OpenSSL/1.1.1w …` | Empreinte du serveur | Non réglable depuis `.htaccess` (`ServerTokens` est un réglage du serveur). À vérifier chez l'hébergeur au déploiement |
| En-têtes de sécurité | — | ✅ CSP `script-src 'self'`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, `SAMEORIGIN` ; cookie `HttpOnly; SameSite=Lax` (`Secure` ajouté en HTTPS) |

### 5.3 Accessibilité (WCAG AA)

| Contrôle | Méthode | Résultat |
|---|---|---|
| Champs avec un nom accessible (`label`, `aria-label`) | Script sur 19 pages (14 privées, 5 publiques), validé d'abord sur une page piégée où il trouve les 8 défauts placés | ✅ aucun champ sans label |
| Images sans `alt`, boutons et liens sans nom, `div` cliquable, `id` en double, `lang`, un seul `h1` | Même script | ✅ aucun défaut |
| Contraste texte / fond ≥ 4,5:1 (3:1 pour les grands textes) | Calcul sur les couleurs réelles de l'accueil, Mes likes, profil et swipe | ✅ aucun échec. Limite : les textes posés sur une image ou un dégradé ne sont pas mesurables par ce calcul |
| Focus visible au clavier | Tabulation réelle dans le navigateur | ✅ contour de 2 px décalé de 3 px (`:focus-visible`) |
| Clavier sur les actions principales | Recette N01, N02, N07 | ✅ ← → Espace sur le swipe, Échap ferme la modale et rend le focus |
| Lighthouse | — | Non lancé : l'outil n'est pas disponible dans l'environnement de test ; à passer dans Chrome avant la soutenance |

### 5.4 Revue de code par l'IA (relecteur séparé)

Un agent IA distinct, sans accès en écriture, a relu le code des tickets T8 à T34 avec la consigne de la séance 5 : chaque remarque avec fichier et ligne, sévérité (S1 bloquant à S4 suggestion), risque concret, correction proposée et niveau de confiance. Aucune S1. Chaque remarque a été vérifiée dans le code avant décision (aucune n'était inventée ; une était déjà corrigée). Décisions validées par l'étudiant ; une correction = un commit.

| # | Sév. | Remarque | Décision | Ce qui a été fait / pourquoi |
|---|---|---|---|---|
| 1 | S2 | Un compte connecté fait appeler Deezer sans limite (`deezer_id` inventés envoyés à `like_track`, `playlists`, `listen`) : quota Deezer du serveur épuisé pour tous, titres arbitraires ajoutés au catalogue | **Corriger, modifiée** | `befbd22` : 60 nouveaux imports au plus par session et par 10 min (`take_deezer_import_slot()`), échecs compris. Écarté : cache des réponses négatives (inutile, chaque échec consomme déjà le quota) et colonne `source` dans `tracks` (changement de schéma hors ticket). Testé : 62 identifiants inexistants → 60 appels à Deezer, 2 refusés ; un vrai titre s'importe toujours |
| 2 | S3 | L'annulation « z » n'expire jamais : des heures après, elle retire un like et sa note sans confirmation | **Corriger, modifiée** | `8d4b74b` : la session garde morceau, action et heure ; annulation refusée après 60 s ou si le swipe a changé depuis (dislike puis ajout aux likes). Écarté : effacer `last_swipe` dans 3 autres fichiers, la comparaison de l'action couvre le cas. Le premier essai (ne retirer que si l'action est « like ») échouait au test HTTP, car `like_track` transforme le dislike en like : corrigé avant commit |
| 3 | S3 | `add_to_playlist` et la vérification de `set_playlist_cover` ne filtrent pas par propriétaire (non exploitable : l'appelant vérifie), contraire à la règle 2 d'AGENTS.md | **Corriger, en partie** | `daba864` : filtre `p.user_id = :uid` dans les deux. **Rejeté :** `rename_playlist` (filtre déjà `user_id`, la remarque était fausse sur ce point) et `rowCount()` dans `set_playlist_cover` (remettre la même pochette donne 0 ligne modifiée : ce serait une fausse erreur) |
| 4 | S3 | Rotation d'une photo en échec → `TypeError` non attrapée → page 500 blanche | **Corriger, en partie** | `1091808` : `imagerotate()` en échec → photo refusée ; toute exception de l'encodage journalisée, message générique. **Rejeté :** baisser la limite à 12 Mpx (refuserait des photos de téléphone courantes). Limite : un dépassement mémoire reste une erreur fatale que PHP ne peut pas attraper (`memory_limit` porté à 256 Mo pendant l'encodage) |
| 5 | S3 | Hors ligne, un appareil partagé peut montrer les likes du compte précédent (cache du service worker) | **Reporter** | Limite déjà documentée au §4 (« Hors ligne ») ; la correction demande de revoir le service worker |
| 6 | S3 | `innerHTML` restant dans `fx.ts` (non exploitable) | **Corriger** | `89fa8cb` : lignes lues nœud par nœud ; plus aucun `innerHTML` dans `assets/ts`. Titre de l'accueil vérifié (4 lignes identiques) |
| 7 | S3 | `decris.php` : CSRF vérifié après les lectures ; playlist créée hors transaction (playlist à moitié remplie possible) | **Corriger** | `e3235e1` : `csrf_check()` en tête, création + ajouts en transaction avec `rollBack()`. Testé : sans jeton 403 et aucune playlist ; avec jeton, 1 playlist de 10 titres. Non traité : double clic = 2 playlists (bornées par `PLAYLISTS_MAX`) |
| 8 | S4 | Ouvrir une discussion (GET) marque les messages comme lus | **Reporter** | Impact faible (pastille « non lu » faussée) ; demande de modifier `chat.js` et l'API |
| 9 | S4 | Code ami devinable en partie ; limite de 20 essais en session | **Reporter** | Limite déjà documentée au §4 (« Messagerie ») |
| 10 | S4 | Deux envois de photo simultanés laissent un fichier orphelin | **Reporter** | Pas de fuite (noms aléatoires sur 128 bits), seulement de l'espace disque |
| 11 | S4 | Wrapped lent quand Deezer l'est (5 appels de 6 s au plus) | **Reporter** | Performance, pas sécurité ; réponses mises en cache 24 h |
| 12 | S4 | `package.json`, `tsconfig*.json` lisibles par URL | **Déjà corrigé** | `2c1421b` (§5.2) |

### 5.5 Notes

- **S19 (`suggest.php` et `<script>`) :** classé S4, non corrigé. C'est Deezer qui refuse la requête ; l'application répond déjà un JSON générique sans rien afficher de la saisie.
- **Limites ajoutées au §4 par ce contre-audit :** le plafond d'imports Deezer est compté en session, donc remis à zéro par une nouvelle connexion (même limite que les codes amis) ; les remarques 5 et 8 à 11 restent de la dette connue.
- **Vérifications après corrections :** `npm run build`, `npm run lint`, `npm test` (43 vérifications, dont 9 nouvelles pour les remarques 1 et 2), `npm run test:http`, scripts de recette et de sécurité rejoués. Casse volontaire : sans le plafond d'imports ou sans le délai d'annulation, `npm test` échoue (3 échecs), puis repasse une fois le code restauré.
