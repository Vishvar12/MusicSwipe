# AI-LOG.md — Journal des décisions IA (MusicSwipe)

> Une entrée par tâche, datée, rédigée juste après la vérification. Rubrique clé : **Décision** (accepté / modifié / refusé, et pourquoi).

## Modèle d'entrée
```markdown
## AAAA-MM-JJ — Ticket TX — Titre
- **Outil :** (ex. Claude Code, mode plan puis approbation manuelle)
- **Branche :** feature/...
- **Prompt / Objectif :** résumé de la demande (ou renvoi vers le prompt de tâche)
- **Résultat :** fichiers créés / modifiés
- **Vérification :** php -l, navigateur 390/1440 px, phpMyAdmin, test 2 comptes, diff relu
- **Décision :** accepté / modifié (quoi, pourquoi) / refusé (pourquoi)
- **Commit :** `feat(...): ...`
```

---

## 2026-11-26 — Initialisation du contexte projet et de la BDD MySQL
- **Outil :** Assistant IA (chat) + phpMyAdmin (MAMP)
- **Prompt / Objectif :** Transformer le cahier des charges MusicSwipe v1.0 en fichiers de contexte (`PROJECT.md`, `DESIGN.md`, `AGENTS.md`, `CLAUDE.md`, `README.md`), générer le schéma MySQL (`database.sql`) et la connexion PDO (`includes/db.php`).
- **Résultat :** 5 fichiers de documentation, 7 tables importées avec 10 genres et 8 morceaux de test, secrets isolés dans `config.local.php` (ignoré par `.gitignore`).
- **Vérification :** Tables et relations vérifiées dans phpMyAdmin ; fond sombre `#161522` ajouté pour compléter la palette officielle `#413f5b` / `#f0dcc5`.
- **Décision :** Accepté ; stack PHP / MySQL assumée à la place de Next.js / Supabase (justification : maîtrise du langage, hébergement MAMP local, sécurité équivalente à la RLS par filtrage systématique sur `$_SESSION['user_id']`).

## 2026-11-26 — Audit du contexte et enrichissement des fichiers .md (conception)
- **Outil :** Claude Code (lecture de tous les fichiers, puis modification des fichiers de documentation uniquement, aucun code applicatif)
- **Prompt / Objectif :** Auditer `PROJECT.md`, `DESIGN.md`, `AGENTS.md`, `database.sql`, `includes/db.php`, `.gitignore` au regard du barème (socle, 4 états, sécurité, Git) et détailler les fichiers de contexte.
- **Problèmes relevés :**
  - Aucune entité n'avait un CRUD complet (pas d'Update sur « Mes likes ») → ajout d'une **note personnelle** (`playlist_tracks.personal_note`, migration prévue en T4) + modification du profil (pseudo, genres).
  - `--danger: #f87171` sur `--bg-surface` = 3,6:1 → échec WCAG AA → remplacé par `#fca5a5` (5,3:1). Focus en hex dur remplacé par `--focus-ring`.
  - Recherche décrite comme « immédiate » alors que le barème exige des critères dans l'URL → formulaire GET `likes.php?q=&genre=&sort=&page=`.
  - `includes/db.php` affiche `$e->getMessage()` à l'utilisateur (fuite d'informations, contredit son propre commentaire) → correction planifiée en T0.
  - Pas de protection CSRF ni de `session_regenerate_id` prévue → ajoutées aux règles de sécurité.
  - Vercel ne fait pas tourner PHP + MySQL → hébergeur PHP/MySQL gratuit à choisir (ex. alwaysdata).
  - Le dossier n'est pas encore un dépôt Git → `git init` en T0.
  - `AI-LOG.md` contenait un bloc de code non fermé et `README.md` est tronqué (bloc d'installation non fermé).
- **Résultat :** `PROJECT.md` (tableau de couverture du socle, user flow Mermaid, arborescence, 10 user stories avec cas d'erreur et de sécurité), `DESIGN.md` (tokens complets avec contrastes calculés, composants, tableau des états par écran, guide Figma et nommage des exports), `AGENTS.md` (sécurité, workflow Git, plan de tickets T0–T7, plan de test 2 comptes, définition de « terminé »), `AI-LOG.md` (format corrigé + modèle).
- **Vérification :** contrastes recalculés avec la formule WCAG 2.x (script) ; relecture de cohérence entre `database.sql` et `PROJECT.md`.
- **Décision :** à valider par moi avant tout code. Le hors périmètre a été renforcé (pas de reset de mot de passe par e-mail, pas de playlists multiples).

## 2026-11-26 — Complétion du README.md
- **Outil :** Claude Code
- **Prompt / Objectif :** Compléter le `README.md` tronqué (bloc d'installation non fermé).
- **Résultat :** `README.md` complet : statut, liens (déploiement et Figma à compléter), fonctionnalités MVP, prérequis, installation MAMP/XAMPP en 5 étapes, structure, BDD, sécurité, déploiement, index de la documentation.
- **Vérification :** relecture ; blocs de code fermés ; liens relatifs vers les fichiers .md.
- **Décision :** accepté ; liens Figma et URL publique laissés en « à venir » (pas d'information inventée).

## 2026-11-26 — Wireframes Figma (Design System + écrans mobile)
- **Outil :** Claude Code + serveur MCP Figma (`use_figma`)
- **Prompt / Objectif :** Réaliser les wireframes dans le fichier Figma MusicSwipe à partir de `DESIGN.md` §6 et exporter les écrans dans `docs/screens/`.
- **Résultat :** page « 00 · Design System » (variables liées aux tokens, styles de texte, ombres, 18 icônes, 18 composants avec variantes) ; page « 01 · Mobile » avec 25 écrans couvrant les états rempli / chargement / vide / erreur / aucun résultat / succès ; 25 PNG + 2 vues d'ensemble dans `docs/screens/`.
- **Vérification :** captures relues écran par écran ; contrastes conformes à `DESIGN.md`.
- **Problèmes :** l'opacité appliquée sur une peinture liée à une variable ne s'affichait pas → ajout de 4 tokens translucides (`--primary-soft`, `--skeleton`, `--border-subtle`, `--veil`) documentés dans `DESIGN.md`. Quota d'appels MCP du plan Figma Starter atteint → écrans desktop non réalisés et PNG découpés depuis une capture d'ensemble (basse résolution).
- **Décision :** accepté pour le mobile ; desktop et exports haute résolution à faire (à la main ou quand le quota sera réinitialisé). Une tâche planifiée vérifie le quota chaque lundi à 9 h.

## 2026-11-26 — Ticket T0 — Structure, design tokens et layout de base
- **Outil :** Claude Code (plan T0 validé, puis exécution)
- **Branche :** `chore/setup` (après `git init` et un commit `docs:` sur `main`)
- **Prompt / Objectif :** Poser la structure du projet sans logique métier : tokens CSS, base, composants, gabarits PHP communs, page d'accueil statique, correction de `db.php`.
- **Résultat :** `assets/css/tokens.css`, `base.css`, `components.css` ; `includes/functions.php` (`e()`, `redirect()`, `icon()` en SVG `currentColor`), `header.php`, `footer.php`, `nav.php` (barre d'onglets mobile + en-tête desktop, onglet actif via `aria-current`) ; `index.php` conforme à `01-accueil-mobile` ; `db.php` n'affiche plus l'erreur technique (log + HTTP 500) ; `.gitignore` complété.
- **Vérification :** `php -l` OK sur les 6 fichiers PHP ; aucune couleur en dur hors `tokens.css` (grep) ; rendu vérifié à 390×844 et 1440×900 dans le navigateur ; console sans erreur ; `config.local.php` absent de `git status`.
- **Limites :** les liens « Créer un compte » / « J'ai déjà un compte » pointent vers `register.php` / `login.php` créés en T1 ; `nav.php` n'est pas encore affiché (aucune page privée avant T1) ; le bouton de déconnexion recevra son jeton CSRF en T1.
- **Décision :** à relire (`git diff`) puis committer.

## 2026-11-26 — Ticket T1 — Authentification (US-01, US-02)
- **Outil :** Claude Code (plan T1 validé, puis exécution)
- **Branche :** `feature/auth`
- **Prompt / Objectif :** Inscription, connexion, déconnexion, protection des pages privées, CSRF, sessions sécurisées.
- **Résultat :** `includes/auth.php` (cookie `HttpOnly`/`SameSite=Lax`, `require_login()`, `require_guest()`, `login_user()` avec `session_regenerate_id`, `logout_user()`, en-têtes no-cache), `includes/csrf.php`, `register.php` (transaction compte + playlist « Mes likes »), `login.php` (message générique, rehash), `logout.php` (POST + CSRF), pages provisoires protégées `onboarding/swipe/likes/profil.php`, `assets/js/forms.js` (état chargement des boutons), styles Input / Alert / Auth ; `form_field()` et `json_response()` ajoutés à `functions.php`.
- **Vérification (curl + navigateur + BDD) :** inscription → 302 onboarding, hash `$2y$`, playlist créée ; email existant refusé sans doublon ; champs invalides refusés côté serveur (validation HTML contournée) ; POST sans CSRF → 403 ; mauvais mot de passe → message générique ; 4 pages privées → 302 `login.php` sans session ; `Cache-Control: no-store` ; comptes A et B en parallèle avec sessions distinctes ; déconnexion de A sans effet sur B ; « Précédent » après déconnexion → `login.php` ; pseudo `<script>` affiché échappé ; `php -l` OK ; console sans erreur ; rendu 390 / 1440 px conforme aux maquettes `02-*`. Comptes de test supprimés ensuite.
- **Écarts au plan :** ajout de `assets/js/forms.js` (état de chargement exigé par `DESIGN.md` §4) et d'un bouton de déconnexion sur `profil.php` (seul accès à la déconnexion sur mobile).
- **Décision :** à relire (`git diff`) puis committer.

## 2026-11-26 — Ticket T2 — Onboarding des genres (US-03)
- **Outil :** Claude Code (plan T2 validé, puis exécution)
- **Branche :** `feature/onboarding-genres`
- **Prompt / Objectif :** Choix d'au moins un genre préféré, enregistré dans `user_genres`, avec double validation.
- **Résultat :** `includes/genres.php` (`get_all_genres`, `get_user_genre_ids`, `filter_valid_genre_ids`, `save_user_genres` en transaction — réutilisables en T6) ; `onboarding.php` (pastilles = vraies cases à cocher dans un `fieldset`, pré-cochage, état vide si aucun genre en base) ; `assets/js/onboarding.js` (compteur `aria-live`, blocage de l'envoi sans genre) ; styles GenrePill ; garde-fou dans `swipe.php` (sans genre → onboarding).
- **Vérification :** envoi vide → message serveur, 0 ligne ; `genres[]=999&genres[]=abc` seuls → refusé ; 999 et doublon ignorés dans un envoi valide → 3 lignes exactes ; pré-cochage ; remplacement sans doublon ; sans CSRF → 403 ; sans session → `login.php` ; redirections après connexion (sans genre → onboarding, avec → swipe) ; 2 comptes : `user_id=1` injecté par B ignoré, genres de A intacts ; navigateur : validation JS, clavier (Tab + Espace) avec focus visible, rendu 390 / 1440 px, console sans erreur. Comptes de test supprimés.
- **Bug trouvé et corrigé :** `.field__error { display: flex }` écrasait l'attribut `hidden` (message d'erreur toujours visible) → règle globale `[hidden] { display: none !important; }` dans `base.css`. Le navigateur gardait l'ancienne feuille en cache → ajout de `asset()` (URL versionnée `?v=date`) pour les CSS et JS.
- **Décision :** à relire (`git diff`) puis committer.

## 2026-11-26 — Ticket T3 — Swipe et lecteur audio 30 s (US-04)
- **Outil :** Claude Code (plan T3 validé, puis exécution)
- **Branche :** `feature/swipe-player`
- **Prompt / Objectif :** Découverte par swipe (glisser, boutons, clavier), lecteur d'extraits 30 s, enregistrement des likes / dislikes, 6 états d'écran.
- **Résultat :** `includes/tracks.php` (playlist de l'utilisateur, morceaux restants, prochains morceaux avec genres préférés en premier) ; `api/get_tracks.php` (GET) et `api/swipe_action.php` (POST JSON + `X-CSRF-Token`, transaction swipe + playlist, doublon → `already: true`) ; `swipe.php` (structure + états) ; `assets/js/player.js` (un seul `<audio>`, arrêt à 30 s, états chargement / lecture / pause / erreur) ; `assets/js/swipe.js` (pointer events avec seuil 100 px, ← → Espace, file de morceaux, textes via `textContent`) ; styles TrackCard, AudioPlayer, squelettes, StateBlock, Toast.
- **Vérification :** API (curl) : 401 sans session, 403 sans CSRF et avec le jeton d'un autre compte, 405, 400 action / id invalides, 404 morceau inconnu, like → `swipes` + `playlist_tracks`, dislike → `swipes` seul, doublon → 1 seule ligne, `user_id` / `playlist_id` envoyés par B ignorés (ligne au nom de B), morceaux déjà swipés exclus, ordre par genres préférés. Navigateur : lecture puis arrêt exact à 0:30, arrêt de l'audio au swipe, like clavier + message « Ajouté à Mes likes », glisser à gauche = dislike, glisser court = retour en place, extrait cassé → « Extrait indisponible » et swipe toujours possible, réseau coupé → carte conservée + Réessayer qui enregistre, erreur de chargement + Réessayer, pile vide → « Tu as tout découvert ! » (et toujours vide après rechargement), rendu 390 / 1440 px conforme aux maquettes `04-*`. Comptes de test supprimés.
- **Bug trouvé et corrigé :** en cas de coupure réseau, le message technique du navigateur (« Failed to fetch ») s'affichait → remplacé par « Ton choix n'a pas pu être enregistré. Vérifie ta connexion. ».
- **Point noté pour T7 :** une session dont l'utilisateur a été supprimé en base reste ouverte (`require_login()` ne revérifie pas l'existence du compte) ; à traiter lors de l'audit sécurité.
- **Décision :** à relire (`git diff`) puis committer.

## 2026-11-26 — Ticket T4 — Playlist « Mes likes » : lecture, note, suppression (US-05, US-07, US-08)
- **Outil :** Claude Code (plan T4 validé, puis exécution ; session reprise après une interruption — la branche, la migration et `database.sql` déjà préparés ont été vérifiés puis conservés)
- **Branche :** `feature/likes-crud`
- **Prompt / Objectif :** Compléter le CRUD de l'entité « Mes likes » (`playlist_tracks`) : Read (liste), Update (note personnelle), Delete (retrait confirmé) ; Create = like au swipe (T3).
- **Résultat :** migration `migrations/001_playlist_tracks_personal_note.sql` (appliquée en local) + colonne dans `database.sql` + étape dans `README.md` ; `includes/likes.php` (toutes les requêtes passent par `playlists.user_id = utilisateur connecté`) ; `api/update_note.php` (trim, 255 caractères max, vide = `NULL`, 404 si le morceau n'est pas dans SA playlist) ; `api/delete_like.php` (404 si 0 ligne, historique `swipes` conservé) ; `likes.php` (liste serveur, états rempli / vide / erreur) ; `assets/js/likes.js` (écoute un extrait à la fois et 30 s max, éditeur de note avec compteur, `<dialog>` de confirmation, messages de succès) ; styles TrackRow, IconButton, éditeur, Modal.
- **Vérification :** API (curl, 2 comptes) : note enregistrée avec trim, même note → 200 (vérification préalable car un UPDATE inchangé renvoie 0 ligne), note vide → `NULL`, 256 caractères → 400 (255 caractères accentués acceptés), note non texte → 400, B qui modifie ou supprime chez A → 404 et données de A intactes, jeton de A utilisé par B → 403, sans session → 401, sans CSRF → 403, GET → 405, double suppression → 404, swipe conservé et morceau non reproposé, note `<script>` affichée échappée. Navigateur : liste conforme à `05-likes-mobile`, édition + « Note enregistrée » + focus rendu au bouton ✎, erreurs 255 caractères et réseau (texte conservé), Annuler, modale (focus sur Annuler, Échap sans suppression, focus rendu), erreur réseau dans la modale, retrait pendant la lecture (audio coupé), compteur, état vide, un seul extrait à la fois et arrêt à 30 s, rendu 1440 px en 2 colonnes. Comptes de test supprimés.
- **Bugs trouvés et corrigés :** (1) la modale s'affichait en haut de l'écran : le reset `* { margin: 0 }` annulait le centrage natif du `<dialog>` → `margin: auto` ; (2) l'icône du message de succès faisait 0 px (SVG `max-width: 100 %` dans une ligne flex) → `flex-shrink: 0` sur les icônes de toast, y compris sur la page Swipe.
- **Non testé en direct :** l'état « erreur de lecture de la base » de `likes.php` (il faudrait casser la base locale) ; vérifié par relecture du code (try/catch → bloc d'erreur + Réessayer).
- **À noter :** le service d'images de test (picsum) renvoie parfois une 404 ; l'icône de remplacement s'affiche alors comme prévu.
- **Décision :** à relire (`git diff`) puis committer.

## 2026-11-26 — Ticket T5 — Recherche, filtre, tri et pagination de « Mes likes » (US-06)
- **Outil :** Claude Code (plan T5 validé, puis exécution)
- **Branche :** `feature/likes-search`
- **Prompt / Objectif :** Rechercher (titre / artiste), filtrer par genre, trier et paginer « Mes likes », critères conservés dans l'URL (`$_GET`) ; ajouter 20 morceaux de test.
- **Résultat :** `migrations/002_seed_more_tracks.sql` (20 morceaux, 2 par genre, `INSERT IGNORE`, appliquée en local) + mêmes lignes dans `database.sql` ; `includes/likes.php` : `read_like_filters()` (liste blanche, valeurs invalides → défaut), `search_user_likes()` (requête préparée, jokers `%` / `_` neutralisés avec `ESCAPE`, `ORDER BY` choisi dans `LIKE_SORTS`, `LIMIT`/`OFFSET` entiers, page trop grande → dernière page), `count_user_likes()`, `likes_url()` ; `likes.php` : formulaire GET (recherche, genre, tri, Rechercher, Réinitialiser), résumé « N résultats · page X sur Y », pagination accessible, états distincts vide / aucun résultat / chargement ; `likes.js` : envoi automatique au changement de genre ou de tri, URL sans champs vides, squelettes pendant le chargement, rechargement si la page devient vide après une suppression, retour arrière propre ; styles filtres, pagination, squelettes de lignes.
- **Vérification :** `q=weeknd&genre=1&sort=artist` → les 2 titres de The Weeknd dans l'ordre ; insensible à la casse et aux accents ; recherche sur l'artiste ; 4 tris ; page 2 et `page=99` → dernière page ; liens de pagination qui gardent les critères ; critères pré-remplis après rechargement ; `sort=hack&genre=999&page=abc` et paramètres en tableau → valeurs par défaut, HTTP 200 ; « Aucun résultat » + Réinitialiser ; `' OR 1=1 --`, `%` et `_` → aucun résultat en trop ; `"><script>` réaffiché échappé ; recherche tronquée à 100 caractères ; 2 comptes : B ne voit jamais les likes de A ; note et retrait (T4) toujours fonctionnels ; navigateur : saisie + Entrée, envoi automatique du genre avec squelette, pagination, bouton Précédent, rendu 390 / 1440 px. Comptes de test supprimés.
- **Corrigé pendant les tests :** l'option « Tous les genres » était coupée à 390 px → « Genre : tous ».
- **Limite connue (cosmétique) :** après avoir vidé une page par suppressions, la page se recharge sur la dernière page valide mais l'URL garde l'ancien `page=`.
- **Décision :** à relire (`git diff`) puis committer.

## 2026-11-26 — Ticket T6 — Dashboard et modification du profil (US-09, US-10)
- **Outil :** Claude Code (plan T6 validé, puis exécution)
- **Branche :** `feature/dashboard-profile`
- **Prompt / Objectif :** Tableau de bord avec compteurs réels (swipes, likes, dislikes, taux de like, genre le plus liké, genres préférés) et modification du pseudo et des genres (Update sur `users` et `user_genres`).
- **Décision de conception :** likes = morceaux actuellement dans « Mes likes » (règle de `PROJECT.md`) ; taux de like = swipes « like » ÷ swipes, calculé sur l'historique pour ne pas changer quand on retire un morceau ; « — » sans swipe. Règle ajoutée dans `PROJECT.md` §6.
- **Résultat :** `includes/stats.php` (`get_user_stats()`, requêtes filtrées par l'utilisateur) ; `profil.php` (dashboard + formulaire, validation serveur, transaction pseudo + genres, Post/Redirect/Get avec message de succès unique, états rempli / vide / erreur / chargement / succès) ; `includes/genre_picker.php` (pastilles sorties de `onboarding.php` et partagées) ; `save_user_genres()` peut s'intégrer à une transaction déjà ouverte ; styles StatCard, avatar, profil.
- **Vérification :** nouveau compte → compteurs 0, taux « — », « Commencer à swiper » ; 3 likes + 2 dislikes → 5 / 3 / 2 / 60 %, identiques aux `COUNT(*)` SQL ; après retrait d'un like → likes 2, taux toujours 60 % ; genre le plus liké exact ; compte B à 0 ; B qui envoie `user_id` = A → seul B est modifié ; modification pseudo + 2 genres → `users` et `user_genres` à jour, message affiché une seule fois (rien au rechargement) ; pseudo vide, 1 caractère, 31 caractères, espaces seuls, aucun genre, genre 999 → refusés avec message par champ et rien d'enregistré ; sans CSRF → 403 ; pseudo `<script>` affiché échappé ; onboarding inchangé après le déplacement des pastilles ; navigateur : blocage à l'écran sans genre, rendu 390 / 1440 px conforme aux maquettes `06-*`. Comptes de test supprimés.
- **Écart au plan :** la barre de navigation n'affiche pas le pseudo (elle ne l'a jamais affiché) ; le nouveau pseudo apparaît dans le titre et l'avatar du profil.
- **Décision :** à relire (`git diff`) puis committer.

## 2026-11-26 — Ticket T7 — Audit de sécurité, durcissement et préparation du déploiement
- **Outil :** Claude Code (pré-audit en lecture seule, plan T7 validé, puis exécution)
- **Branche :** `chore/security-deploy`
- **Prompt / Objectif :** Auditer l'application (XSS, SQL, CSRF, sessions, secrets, fichiers exposés), corriger, exécuter le plan de test à 2 comptes d'`AGENTS.md`, préparer le déploiement public.
- **Pré-audit :** aucune sortie non échappée (seulement des entiers), aucune concaténation de saisie dans le SQL, aucun secret dans l'historique Git. 5 problèmes trouvés : session orpheline, aucun en-tête de sécurité + `X-Powered-By`, fichiers internes accessibles par URL (erreur fatale avec chemin serveur sur `includes/genre_picker.php`), `display_errors` actif, connexion sans limite d'essais.
- **Résultat :** `includes/security.php` (CSP stricte, `X-Frame-Options`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, sans `X-Powered-By`) ; `auth.php` charge la sécurité et la BDD, vérifie que le compte existe (`user_exists()`), `use_strict_mode` ; toutes les pages en `require_once` ; `.htaccess` (dossiers et fichiers internes en 403, pas de listing) ; `APP_DEBUG` dans `db.php` et `config.example.php` ; limite de 5 tentatives de connexion ; `docs/security-audit.md` ; `docs/DEPLOY.md` (alwaysdata) ; README (sécurité, déploiement, index de la doc).
- **Vérification :** voir `docs/security-audit.md` — 5 corrections prouvées (curl), 10/10 tests du plan à 2 comptes, non-régression complète (inscription → profil → déconnexion), aucune violation CSP sur les 6 écrans (audio, pochettes et police chargés). Comptes et fichier de test supprimés.
- **Limites assumées :** blocage de connexion par session (contournable en supprimant les cookies) ; HTTPS dépendant de l'hébergeur ; protections `.htaccess` à revérifier en production.
- **Reste à faire (par l'étudiant, avec ses identifiants) :** créer le compte d'hébergement, la base, `config.local.php` de production et envoyer le code ; puis tests en production avec Claude et ajout de l'URL dans le README. Bonus API Deezer/iTunes ensuite, sur `feature/bonus-api`.
- **Décision :** à relire (`git diff`) puis committer.

## 2026-12-02 — Mot de passe oublié et confirmation d'email
- **Outil :** Claude Code (plan validé avant exécution)
- **Branche :** `feature/email-auth`
- **Prompt / Objectif :** Ajouter un « mot de passe oublié » avec un email soigné, et un email de bienvenue et de confirmation à l'inscription.
- **Écart de périmètre validé :** la réinitialisation par email était dans « Won't have » ; `PROJECT.md` mis à jour.
- **Résultat :** 4 pages (`forgot_password`, `reset_password`, `verify_email`, `resend_verification`), client SMTP sans librairie, modèles d'emails lisant les couleurs de `tokens.css`, table `email_tokens` (hash SHA-256, usage unique), `session_version` pour déconnecter les autres appareils, migration 003.
- **Vérification :** base de test séparée et faux serveur SMTP : parcours complets, liens expirés / réutilisés / mauvais usage refusés, CSRF 403, compte B intact, limite d'envoi, panne SMTP ; `php -l` OK ; rendu 390 et 1440 px ; TLS vers smtp.gmail.com OK.
- **Ajustement demandé :** réception confirmée par l'étudiant pour l'email de mot de passe oublié ; essai d'un fond blanc avec pied noir, refusé par l'étudiant : design sombre d'origine rétabli.
- **Non vérifié :** réception de l'email de bienvenue, rendu dans les autres messageries.
- **Décision :** à relire (`git diff`) puis committer.

## 2026-12-02 — Ticket T8 — Photo de profil
- **Outil :** Claude Code (plan validé) — **Branche :** `feature/avatar`
- **Résultat :** envoi, aperçu et suppression de la photo ; image réencodée en JPEG 512 px (`includes/avatar.php`), fichiers hors Git, `uploads/.htaccess` sans exécution de scripts.
- **Vérification :** 15 contrôles (PNG, JPEG piégé nettoyé, PHP / SVG / GIF / image géante / tronquée refusés, 5 Mo, CSRF, compte B intact) ; script PHP déposé dans `uploads/` → 403.

## 2026-12-02 — Ticket T9 — Amis et messagerie
- **Outil :** Claude Code (plan validé) — **Branche :** `feature/friends-chat`
- **Écart de périmètre validé :** le social était dans « Won't have » ; `PROJECT.md` et `AGENTS.md` mis à jour à la demande de l'étudiant.
- **Résultat :** `amis.php`, `chat.php`, 3 endpoints, migration 004, 4e onglet avec pastille.
- **Vérification :** 51 contrôles à 3 comptes (C ne peut ni lire, ni écrire, ni agir sur la conversation A–B ; CSRF, XSS, limites, blocage, retrait).

## 2026-12-02 — Ticket T10 — Sons du jour et flammes
- **Outil :** Claude Code (plan validé) — **Branche :** `feature/flames`
- **Résultat :** envoi d'un son depuis « Mes likes », lecteur 30 s, ajout aux likes, flammes, paliers, animation ; migration 005 ; PHP et MySQL réglés sur l'heure de Paris.
- **Vérification :** 34 contrôles (jour manqué, changement de jour et d'heure d'été, 18 h, un seul point par jour, compte C refusé, CSRF) ; rendu 390 et 1440 px, console sans erreur.
- **Décision :** branches à relire ; rien n'est fusionné dans `main`.

## 2026-12-02 — Ticket T11 — Vraie musique (Deezer)
- **Outil :** Claude Code (plan validé) — **Branche :** `feature/deezer`
- **Choix :** Deezer retenu (gratuit, sans clé, extraits 30 s) ; iTunes sans résultat, Audius / Jamendo limités aux indépendants ; morceaux complets hors périmètre.
- **Résultat :** 468 titres, migration 006, cache, renouvellement des extraits ; 26 anciens titres remplacés, 2 introuvables conservés ; les 21 likes existants conservés.

## 2026-12-02 — Ticket T12 — Swipe immersif
- **Outil :** Claude Code (plan validé) — **Branche :** `feature/swipe-pro`
- **Résultat :** super like, annulation, envoi, compatibilité, matchs ; migration 007 (additive, sauvegarde faite juste après et non avant).
- **Vérification :** scénario à 3 comptes ; gestes contrôlés dans le navigateur. La carte suivante revenait depuis le bord : corrigé dans T14.

## 2026-12-02 — Ticket T13 — Accueil et exploration
- **Outil :** Claude Code (plan validé) — **Branche :** `feature/home`
- **Corrigé pendant les tests :** like refusé depuis l'accueil (session libérée trop tôt, jeton CSRF absent) ; page artiste trop large à 390 px.
- **Vérification :** 28 contrôles ; rendu 390 et 1440 px.

## 2026-12-02 — Ticket T14 — Wrapped, niveaux, badges, compatibilité
- **Outil :** Claude Code (plan validé) — **Branche :** `feature/wrapped`
- **Corrigé pendant les tests :** couleur inexistante (image vide), navigation par-dessus les stories, contraste des tuiles.
- **Vérification :** 16 contrôles à 3 comptes + calculs ; scénarios T8 à T13 rejoués ; console sans erreur après correction ; rendu 390 et 1440 px.
- **Décision :** à relire ; rien n'est fusionné dans `main` ni poussé.

## 2026-12-02 — Ticket T15 — Genres et catalogue
- **Outil :** Claude Code (plan validé) — **Branche :** `feature/genres`
- **Résultat :** 14 genres, photos, 663 titres ajoutés (1 131 au total), migration 008 (sauvegarde faite avant).
- **Non trouvés :** Wizkid – Essence, Vivaldi – Printemps, artiste Oum Kalthoum.

## 2026-12-02 — Ticket T16 — Tout Deezer
- **Outil :** Claude Code (plan validé) — **Branche :** `feature/deezer-max`
- **Choix :** recherche en direct, car copier tout Deezer est impossible ; 300 résultats au plus par recherche.
- **Résultat :** suggestions, onglets, « Voir plus », playlists Deezer, pages d'artiste complètes, swipe sans fin.

## 2026-12-02 — Ticket T17 — Lecteur plein écran
- **Outil :** Claude Code (plan validé) — **Branche :** `feature/player-pro`
- **Écart de règle validé :** écoute d'1 min. Deezer ne fournit que 30 s : l'extrait est joué deux fois avec fondu.
- **Vérification :** boucle, suivant, aléatoire, volume et durée contrôlés dans le navigateur.

## 2026-12-02 — Ticket T18 — Playlists, radio, défi, thèmes
- **Outil :** Claude Code (plan validé) — **Branche :** `feature/wow`
- **Écart de périmètre validé :** playlists multiples (restent privées).
- **Résultat :** migration 009 (sauvegarde faite avant) ; « Nouveautés » = derniers albums des artistes likés, la liste de Deezer étant vide.
- **Vérification :** scénarios T8 à T18 rejoués ; tests à plusieurs comptes ; rendu 390 et 1440 px ; console sans erreur hormis un avertissement de vibration dû aux clics simulés.
- **Non vérifié :** installation et geste sur un vrai téléphone.
- **Décision :** à relire ; rien n'est fusionné dans `main` ni poussé.

## 2026-12-02 — Ticket T19 — Retour à 30 s, hors ligne, titres manquants
- **Outil :** Claude Code (demandé par l'étudiant) — **Branche :** `feature/offline`
- **Résultat :** choix 1 min retiré ; `sw.js`, `offline.html`, `offline.js` ; Umm Kulthum (4 titres), WizKid – Essence (avec Justin Bieber & Tems) et Vivaldi – Le Printemps (Allegro) importés, likes conservés (sauvegarde faite avant).
- **Vérification :** 254 contrôles rejoués ; Chrome en émulation mobile avec événements tactiles (390, 375 et 360 px) : swipe droite, gauche, super like ; critères d'installation sans erreur ; serveur arrêté : likes et playlists lisibles, page de secours ailleurs ; copies effacées à la déconnexion.
- **Non vérifié :** vrai téléphone (ni Xcode ni Android SDK sur la machine ; aucun appareil accessible), Safari iOS ; mode installé simulé.

## 2026-12-02 — Ticket T20 — Wrapped en images
- **Outil :** Claude Code (plan validé) — **Branche :** `feature/wrapped-pro`
- **Résultat :** écrans refaits avec photos et pochettes, quiz sur mes propres likes, musique par écran, 3 cartes à partager, Wrapped du mois.

## 2026-12-02 — Ticket T21 — Écoute
- **Outil :** Claude Code (plan validé) — **Branche :** `feature/listening`
- **Résultat :** migration 010 ; historique, reprise, minuterie, répétition, file modifiable, écran verrouillé.
- **Choix :** fondu de sortie puis d'entrée avec préchargement, sans superposer deux titres (règle « un seul extrait à la fois »).

## 2026-12-02 — Ticket T22 — Découverte
- **Outil :** Claude Code (plan validé) — **Branche :** `feature/discover`
- **Résultat :** migration 011 ; découvertes de la semaine, radar, artistes suivis, titres similaires, recherches récentes.

## 2026-12-02 — Ticket T23 — Bibliothèque
- **Outil :** Claude Code (plan validé) — **Branche :** `feature/library`
- **Résultat :** migration 012 ; albums, playlists intelligentes, ordre, description, couverture.
- **Vérification (T20–T23) :** 332 contrôles à plusieurs comptes, aucun échec ; sauvegarde avant chaque migration ; Chrome en émulation mobile (390 px) et 1440 px, sans erreur de console. Corrigés au contrôle visuel : débordement de la page « Réorganiser », onglets sur deux lignes, boutons illisibles sur photo claire.
- **Non vérifié :** vrai téléphone, commandes de l'écran verrouillé sur appareil, partage natif.
- **Décision :** à relire ; rien n'est fusionné ni poussé.

## 2026-12-03 — Ticket T24 — Finitions
- **Outil :** Claude Code — **Branche :** `feature/polish`
- **Résultat :** boutons de bannière en ligne, notification en haut du lecteur, musique continue entre les pages (`shell.js`), fondu enchaîné, « Mes likes » sur le lecteur commun, mix par genre, date de départ des minutes dans le Wrapped.
- **Vérification :** 117 contrôles HTTP à 2 comptes, 62 dans Chrome (390 et 1440 px), 31 dans le moteur de Safari avec identité d'iPhone, aucun échec ; `php -l` OK.
- **Corrigé pendant les tests :** lecture indiquée « en pause » par Safari après un fondu ; boutons inactifs dans le cadre avant la fin du chargement des images.
- **Non vérifié :** appareil réel, écran réellement verrouillé (commandes simulées), choix d'une application dans le menu de partage (image vérifiée). Sur iPhone, volume non réglable par un site : enchaînement simple sans superposition.
- **Décision :** à relire.

## 2026-12-03 — Ticket T25 — Page publique
- **Outil :** Claude Code — **Branche :** `feature/landing`
- **Résultat :** `index.php` enrichi (démo, étapes, fonctions, Wrapped, équipe, questions, pied de page), `landing.js`, `includes/team.php`.
- **Vérification :** 15 contrôles dans Chrome à 320, 390, 768 et 1440 px, sans échec ni erreur de console ; `php -l` OK.
- **À compléter :** rôles, phrases et photos de l'équipe (non fournis).
- **Décision :** à relire.

## 2026-12-03 — Ticket T26 — Découvrir autrement
- **Outil :** Claude Code (plan validé) — **Branche :** `feature/discover-plus`
- **Résultat :** migration 013 (sauvegarde faite avant) ; 1135 morceaux datés par `scripts/fill_years.php` ; playlist décrite, époques, raisons.
- **Écart :** « rythme » retiré, car Deezer renvoie un tempo souvent nul et sa recherche par tempo est vide. Année la plus ancienne entre l'album et l'ISRC ; une réédition peut rester datée trop tard.
- **Vérification :** 28 contrôles HTTP, dont `' OR 1=1 --`, balise script, CSRF, compte B.

## 2026-12-03 — Ticket T27 — Titres et artistes
- **Outil :** Claude Code (plan validé) — **Branche :** `feature/track-page`
- **Résultat :** `titre.php`, `discographie.php`, page d'artiste par type de sortie.
- **Écart :** pas de biographie (autre source que Deezer interdite par AGENTS.md).
- **Vérification :** 19 contrôles ; B ne voit ni les likes ni les écoutes de A.

## 2026-12-03 — Ticket T28 — Entre amis
- **Outil :** Claude Code (plan validé) — **Branche :** `feature/duo`
- **Résultat :** migration 014 (sauvegarde faite avant) ; mix à deux, écoute en ce moment, réactions.
- **Vérification (T26–T28) :** 34 contrôles à 3 comptes ; Chrome 390 et 1440 px sans erreur de console ni débordement ; scénarios précédents rejoués (117 HTTP, 62 Chrome) ; `php -l` OK. Corrigés au contrôle visuel : textes coupés en 390 px.
- **Non vérifié :** vrai téléphone.
- **Décision :** à relire ; rien n'est fusionné ni poussé.

## 2026-12-03 — Ticket T29 — Refonte du design
- **Outil :** Claude Code (direction « La pochette éclaire tout » et deux exceptions validées) — **Branche :** `feature/redesign`
- **Exceptions validées :** réécriture de `components.css` et du HTML des pages (logique PHP, base et sécurité identiques) ; `connect-src https://*.dzcdn.net` dans la CSP pour analyser le son des extraits.
- **Résultat :** toutes les pages refaites ; fond liquide WebGL aux couleurs de la pochette, titres égaliseurs, formes d'onde réelles, carte holographique, vinyles, disques d'or, Wrapped avec une lumière par écran, nouvelle icône. Effets inspirés de reactbits, skiper-ui et vengenceui, **réécrits à la main** : aucune librairie ajoutée. Polices Anybody et Instrument Sans (Google Fonts, déjà autorisé par la CSP).
- **Vérification :** `php -l` sur les 39 fichiers PHP modifiés ; toutes les pages à 390 et 1440 px sans débordement ni erreur de console ; swipe (clavier et glissé), note, retrait, recherche, message, son, 5 thèmes ; plan à 2 comptes (suppression et note chez l'autre : 404, sans jeton : 403, déconnecté : connexion / 401) ; `<script>` affiché tel quel, `' OR 1=1 --` sans résultat ; mouvement réduit : 0 animation en boucle ; aucune couleur hors `tokens.css`, aucun style ni script en ligne.
- **Corrigé au contrôle visuel :** vinyle sur le texte du lecteur, en-tête illisible au défilement, lumière terne sur les pochettes grises, cartes de mix orphelines, ombre de l'éventail sur les titres, texte secondaire sur lumière vive.
- **Non vérifié :** vrai téléphone, Safari, Firefox, fluidité sur un ordinateur ancien.
- **Décision :** accepté, fusionné dans `main` le 2026-12-03 ; pas encore poussé.

## 2026-12-03 — Ticket T30 — Retours sur la refonte
- **Outil :** Claude Code (corrections demandées après relecture de T29) — **Branche :** `fix/redesign-retours`
- **Cause (Wrapped) :** l'animation d'ouverture des écrans créait un contexte d'empilement ; tous les boutons passaient sous les zones précédent / suivant, donc « C'est parti, avec le son » changeait d'écran sans lancer la musique. Le cadre était le contour de sélection de ces zones. Les tests de T29 cliquaient par script et ne pouvaient pas le voir.
- **Cause (thèmes) :** la lumière de la pochette remplaçait toutes les couleurs du thème ; si un titre jouait, la page du lecteur gardait l'ancien thème.
- **Résultat :** croix dans le mini-lecteur ; Wrapped : boutons, quiz, partage et musique réparés, l'intro attend un geste, pause coupe aussi le son ; photo de profil agrandie (158 → 251 px) ; chaque thème garde sa couleur partout (Rose suit toujours la pochette).
- **Vérification :** vrais clics et vrais touchers (1440 et 390 px, son soumis au geste comme dans Chrome) sur tous les boutons du Wrapped ; croix testée sur la page, dans le cadre et à 360 px ; 5 thèmes ; scénarios de T29 rejoués ; `php -l` OK ; contraste des tuiles ≥ 5,6:1.
- **Non vérifié :** vrai téléphone, Safari, Firefox ; feuille de partage de l'ordinateur (remplacée par un témoin pendant le test).
- **Décision :** accepté, fusionné dans `main` le 2026-12-03.

## 2026-12-07 — Ticket T31 — Scripts en TypeScript
- **Outil :** Claude Code (plan validé, ajout de Node et TypeScript accepté) — **Branche :** `chore/typescript`
- **Résultat :** les 21 scripts de `assets/js/` et `sw.js` sont écrits en TypeScript dans `assets/ts/` ; `npm run build` les compile aux mêmes chemins, donc aucun fichier PHP ne change. Seuls des types ont été ajoutés (`querySelector<…>`, `as …`, paramètres optionnels) ; `assets/ts/globals.d.ts` décrit les API partagées sur `window`. Les `.js` compilés restent versionnés : l'hébergeur n'a pas besoin de Node.
- **Choix :** TypeScript 5.9 et non 7 : la version 7 ajoute `"use strict"` en tête de chaque fichier, ce qui aurait pu changer le comportement des scripts.
- **Vérification :** `tsc` sans erreur ; le code produit est identique à l'ancien pour les 22 fichiers (comparaison sans commentaires ni mise en forme). Le compilateur supprime quelques commentaires et lignes vides dans les `.js` ; ils restent dans les `.ts`. Navigateur à 390 et 1440 px avec un compte de test local : démo de l'accueil, inscription, onboarding (blocage à 0 genre, compteur), swipe (lecture, ← →, audio remis à zéro), Mes likes (note `<script>` affichée en texte, retrait confirmé, état vide), mini-lecteur et plein écran, musique conservée d'une page à l'autre, suggestions de recherche, profil, amis, Wrapped. Console : seulement l'échec d'installation du service worker, propre au navigateur de test et déjà présent avec l'ancien `sw.js`, et les transitions CSS entre pages. Aucune nouvelle erreur PHP.
- **Non vérifié :** discussion (il faut deux comptes amis), envoi d'une photo de profil, mode hors ligne dans une application installée.
- **Décision :** à relire ; rien n'est commité. *(Mise à jour T36 : relu et accepté, commité en `43a2a95` et fusionné dans `main` en `676aed0`.)*

## 2026-12-08 — Ticket T32 — Lint, tests unitaires et TypeScript plus strict (séance 5)
- **Outil :** Claude Code (cours relu, plan T32 à T36 validé) — **Branche :** `chore/quality-checks`
- **Prompt / Objectif :** appliquer la séance 5 « Contrôler ce que l'IA produit » : `npm run build` **et** `npm run lint` doivent passer, des tests unitaires couvrent les règles critiques, plus de `as any`.
- **Résultat :** `scripts/lint.php` (`php -l` sur les 93 fichiers PHP, refus d'une couleur hexadécimale hors `tokens.css`) ; scripts `npm run lint` (lint PHP + `tsc --noEmit`) et `npm test` ; `tests/run.php`, lanceur sans framework (34 vérifications : `e()`, mot de passe 8 à 72 caractères, liste blanche de tri / genre / page de « Mes likes », chemin de la photo de profil). Valeurs attendues tirées de PROJECT.md et AGENTS.md, pas de la sortie actuelle du code. `tests/` et `node_modules/` ajoutés aux dossiers refusés par `.htaccess`. AGENTS.md et README mis à jour.
- **TypeScript strict :** `"strict": true` complet = 683 erreurs (667 `strictNullChecks`, 446 `noImplicitAny`), soit une réécriture des 22 scripts : **refusé pour ce ticket**. Activé : `strict` sauf ces deux options → 16 erreurs corrigées par des types seulement (`catch` typés `Error`, listes d'éléments `HTMLElement`, `self` du service worker). Les 2 `as any` remplacés (`String(width)`, `form.elements.namedItem('name')`).
- **Casse volontaire :** tri `id; DROP TABLE users` accepté et mot de passe de 7 caractères accepté → `npm test` échoue (2 échecs, attendu / obtenu affichés, code 1) ; couleur `#ff0000` dans `components.css` et fichier PHP invalide → `npm run lint` échoue (2 problèmes, code 1). Code restauré par `git restore`, tout repasse au vert.
- **Vérification :** `npm run build`, `npm run lint`, `npm test` OK ; JS compilé comparé à l'ancien : seules les 2 lignes `as any` changent, `sw.js` identique ; `curl` : `tests/run.php`, `scripts/lint.php`, `node_modules/` → 403, accueil → 200 ; navigateur avec un compte de test local : titre ajusté (`fx.js`) à 390 et 1440 px, création de playlist « ␣␣Test T32␣␣ » → enregistrée « Test T32 » avec le morceau en base ; aucune nouvelle erreur PHP ; console : seulement les 2 erreurs déjà notées en T31. Compte de test supprimé.
- **Dette connue, non traitée :** `strictNullChecks` et `noImplicitAny` désactivés (1 100 erreurs) ; à traiter script par script. `package.json` et `tsconfig*.json` restent lisibles par URL (à voir en T35).
- **Décision :** à relire.

## 2026-12-08 — Ticket T33 — Recette du MVP (séance 5)
- **Outil :** Claude Code, en rôle de testeur QA (le code n'est pas défendu) — **Branche :** `docs/recette`
- **Prompt / Objectif :** transformer chaque critère d'acceptation de PROJECT.md en scénario de recette, ajouter les cas limites, jouer la recette et le test à 2 comptes, noter chaque anomalie avec sa sévérité.
- **Résultat :** `recette.md` (synthèse, 13 scénarios navigateur, cas limites, test d'isolation étendu aux tables ajoutées après T7, anomalies, checklist sécurité, annexe des 81 vérifications serveur) ; lien ajouté dans le README.
- **Vérification :** script `curl` (3 comptes, sessions séparées, contrôles en base) : 80 OK, 1 KO ; navigateur : clavier ← → et Espace, coupure réseau simulée + « Réessayer », extrait introuvable, arrêt à 30 s, note, modale (Échap et confirmation), aucun résultat, compteurs du profil, « Précédent » après déconnexion, 390 et 1440 px ; envois simultanés (3 inscriptions, 4 likes) sans doublon ; `npm audit` : 0 vulnérabilité. Comptes de test supprimés.
- **Erreurs de l'IA corrigées pendant la recette :** 2 KO du premier passage examinés avant toute conclusion. R51 était une **erreur du script** (il comparait « Likes » aux swipes « like », alors que T6 a choisi le contenu de « Mes likes ») : attente corrigée, pas le code. R65 est un **vrai écart** (A1).
- **Anomalies :** A1 (S3) `chat.php` d'une autre discussion → redirection au lieu du 404 écrit dans US-11, sans fuite ; A2 (S3) à 390 px le message « aucun résultat » est sous le bas de l'écran ; A3 (S4) chiffres du profil qui ne se recoupent pas ; A4 et A5 : observations sans correction.
- **Décision :** à relire. A1 et A2 passent en T34 (rapport de bug, une correction à la fois).

## 2026-12-08 — Ticket T34 — Bug : discussion d'autres comptes sans 404 (A1)
- **Outil :** Claude Code (méthode de débogage de la séance 5 : reproduire, isoler, lire l'erreur exacte, hypothèses classées, une seule correction) — **Branche :** `fix/chat-404`
- **Prompt / Objectif :** traiter l'anomalie A1 de la recette avec un rapport de bug complet avant toute correction.
- **Résultat :** rapport [`docs/bugs/2026-12-08-chat-404.md`](docs/bugs/2026-12-08-chat-404.md) ; `chat.php` répond 404 avec l'état « Conversation introuvable » (même réponse pour un tiers, une discussion inexistante ou bloquée), 500 + « Réessayer » si la base ne répond pas ; test de non-régression `tests/chat_404.sh` (`npm run test:http`) ; AGENTS.md précise où placer le test d'un bug de page ; recette.md renvoie au rapport.
- **Hypothèses :** 1. choix de conception de T9 (confirmée par le commentaire et `git log -S`) ; 2. US-11 modifiée après coup (écartée : même commit `91192cf`) ; 3. redirection de `require_login()` (écartée).
- **Choix :** corriger le code plutôt que la documentation, pour suivre le plan à 2 comptes et `duo.php` / `playlist.php`. Proposition écartée : rester sur la redirection et écrire « redirection » dans US-11 (plus simple, mais le test d'accès direct d'un autre compte attend un refus explicite).
- **Vérification :** 5 cas rejoués (200 pour le propriétaire, 404 pour les 4 refus) ; pages 404 « tiers » et « inexistante » identiques hors jeton CSRF ; casse volontaire : le test échoue 4 fois sur l'ancien code (attendu 404, obtenu 302), puis repasse ; navigateur 390 / 1440 px, console vide ; `php -l chat.php`, lint, tests et build OK ; aucune nouvelle erreur PHP. Cas 500 non vérifié (impossible sans casser la configuration locale). Comptes de test supprimés.
- **Décision :** à relire. A2 (message « aucun résultat » sous le bas de l'écran à 390 px) reste à traiter dans un ticket séparé.

## 2026-12-08 — Ticket T35 — Contre-audit sécurité, accessibilité et revue de code par l'IA (séance 5)
- **Outils :** Claude Code (auteur des corrections) et un agent IA séparé en lecture seule, rôle de relecteur — **Branche :** `chore/security-review`
- **Prompt / Objectif :** refaire la checklist sécurité de la séance 5 sur tout ce qui a été ajouté depuis T7 (3 comptes), contrôler l'accessibilité, faire relire le code par une IA avec sévérités S1 à S4, puis trier chaque remarque (corriger / reporter / rejeter) avant de toucher au code.
- **Résultat :** [`docs/security-audit.md`](docs/security-audit.md) §5 : 28 vérifications à 3 comptes (§5.1), fichiers exposés (§5.2, `.json` et `.sh` refusés par `.htaccess`), accessibilité (§5.3), tableau de la revue IA avec décision et commit pour chacune des 12 remarques (§5.4).
- **Revue IA (12 remarques, aucune S1) :** corrigées 1 (S2, imports Deezer sans limite), 2, 3, 4, 6, 7 (S3), un commit chacune ; reportées 5 et 8 à 11, avec leur raison ; 12 déjà corrigée.
- **Propositions de l'IA modifiées ou rejetées :** n°1 limite en session plutôt que table de compteurs, cache négatif et colonne `source` écartés ; n°2 comparaison de l'action du swipe au lieu d'effacer la session dans 3 fichiers ; n°3 `rename_playlist` filtrait déjà par propriétaire (remarque fausse sur ce point) et `rowCount()` aurait renvoyé une fausse erreur pour une pochette inchangée ; n°4 limite de 12 Mpx refusée (photos de téléphone courantes).
- **Erreur de ma part détectée par les tests :** la première version de la n°2 ne retirait le titre que pour un like ; le test HTTP « dislike puis ajout aux likes puis annulation » a montré que le titre disparaissait quand même (`like_track` transforme le dislike en like). Corrigé avant commit. Pour la n°1, le compteur n'était jamais enregistré, car les API ferment la session avant l'import : vu au test (62 appels sur 62), corrigé en rouvrant la session le temps de compter.
- **Vérification :** `npm run build`, `npm run lint` (PHP, couleurs, TypeScript), `npm test` 43/43 (9 nouvelles vérifications), `npm run test:http` OK ; recette rejouée 81/81 ; sécurité 27/28, le KO restant est S19 (refus du pare-feu Deezer, classé S4) ; casse volontaire : sans le plafond ou sans le délai, `npm test` échoue 3 fois puis repasse ; tests HTTP ciblés pour 1, 2, 4 et 7 contrôlés en base ; titre de l'accueil vérifié dans le navigateur après la n°6 ; aucune nouvelle erreur PHP. Comptes et fichiers de test supprimés.
- **Non vérifié :** retour arrière dans le navigateur (le code client n'a pas changé) ; erreur fatale par manque de mémoire sur une photo géante (PHP ne peut pas l'attraper) ; Lighthouse.
- **Décision :** à relire. Reste : anomalie A2 (ticket séparé), puis T36 (livraison).

## 2026-12-08 — Anomalie A2 — « Aucun résultat » invisible sur mobile dans Mes likes
- **Outil :** Claude Code (méthode de débogage de la séance 5 : reproduire, mesurer, hypothèses classées, une seule correction) — **Branche :** `fix/likes-empty-state`
- **Prompt / Objectif :** traiter l'anomalie A2 de la recette avec un rapport de bug et un test de non-régression.
- **Résultat :** rapport [`docs/bugs/2026-12-08-likes-aucun-resultat.md`](docs/bugs/2026-12-08-likes-aucun-resultat.md) ; à l'ouverture d'une recherche sans résultat, `likes.js` fait défiler le message juste au-dessus de la barre d'onglets (`scrollIntoView` + `scroll-margin-bottom`) ; test `tests/likes_noresult.sh` ajouté à `npm run test:http` ; `recette.md` renvoie au rapport.
- **Choix :** proposition écartée : réduire le grand titre « Mes likes » sur mobile, comme sur la maquette. Ce titre fait partie de la charte de toutes les pages, et le changer dépasse cette anomalie.
- **Vérification :** navigateur avec un compte de test local : à 390 px, message de 326 à 744 px (barre d'onglets à 768) avec le champ de recherche encore visible ; à 1440 px, message entier et formulaire à l'écran ; liste avec résultats, aucun défilement. Casse volontaire : 3 échecs sur l'ancien code, puis tout repasse. Mon premier script de test plantait au lieu d'afficher « ÉCHEC » (variable vide avec `set -u`) : corrigé et rejoué. `npm run build`, `npm run lint`, `npm test` (43/43) et `npm run test:http` (10/10) OK ; console : seulement l'erreur du service worker déjà notée (A4) ; aucune nouvelle erreur PHP. Comptes de test supprimés.
- **Limite :** le test HTTP vérifie le repère, le script et la marge, pas la position à l'écran, qui se contrôle dans le navigateur.
- **Décision :** à relire.

## 2026-12-08 — Ticket T36 — Documents de livraison (séance 6)
- **Outil :** Claude Code (consignes et générateurs de la séance 6 relus, plan T32 à T36 validé) — **Branche :** `docs/livraison`
- **Prompt / Objectif :** rendre le projet défendable : README vérifié, PROJECT.md à l'état réel, fiche des données (séance 4), plan de soutenance, AI-LOG finalisé, sans rien citer qui n'existe pas dans le code.
- **Résultat :** `README.md` mis à jour (statut, stack exacte, variables de configuration avec leur rôle et sans valeur, comptes de test sans mot de passe, `npm run test:http` et `watch`, structure, limites, méthode IA) ; `PROJECT.md` §11 « État réel à la livraison » et passages obsolètes corrigés (`personal_note` « à ajouter », 7 tables, hébergeur « à choisir ») ; `data-model.md` écrit à partir de `database.sql` (tables, colonnes, liens, règles métier, règles d'accès par opération) et référencé dans `AGENTS.md` ; `soutenance.md` (pitch, démo scénarisée, choix techniques, méthode IA avec exemples d'AI-LOG, limites, questions, plan B) ; entrée T31 complétée (elle disait « rien n'est commité » alors que la branche est fusionnée).
- **Vérification :** guide d'installation suivi à la lettre depuis un **clone neuf** (base séparée, serveur `php -S`) : `database.sql` crée 20 tables et 28 titres ; inscription, connexion, onboarding, swipe, Mes likes, profil et accueil OK. Ce test a révélé 2 manques, ajoutés au README : sans SMTP, il faut confirmer le compte en SQL ; `php -S` ignore `.htaccess` (`database.sql` lisible par URL), donc réservé au local. Secrets : `git log -p` sur tout l'historique ne montre que les valeurs d'exemple ; `config.local.php` jamais versionné. Chaque affirmation de `data-model.md` a été recoupée avec le code (2 règles corrigées : défis non supprimables, actions sur les amitiés). Clone, base de test et compte de test supprimés.
- **Choix :** aucune URL ni aucun compte de démo inventés : l'URL reste à ajouter après le déploiement, fait par l'étudiant avec ses identifiants (`docs/DEPLOY.md`), et les mots de passe des comptes de démo sont donnés à l'oral. Pas de `brief.md` ni de `tache.md` reconstitués après coup.
- **Décision :** à relire. Reste à faire par l'étudiant : déployer, ajouter l'URL au README et à `soutenance.md`, créer les 2 comptes de démo, répéter la démo, enregistrer la vidéo du plan B.

## 2026-12-08 — Ticket T37 — Sous-agents Claude Code : code-reviewer, bug-fixer, test-writer (séance 5)
- **Outil :** Claude Code (documentation officielle des sous-agents relue : fichiers Markdown + en-tête YAML dans `.claude/agents/`) — **Branche :** `chore/agents`
- **Prompt / Objectif :** ajouter les 3 agents demandés par le professeur, chacun appliquant un chapitre de la séance 5 : revue critique, débogage, tests.
- **Résultat :** `.claude/agents/code-reviewer.md` (lecture seule : `Read, Grep, Glob, Bash`, tableau S1 à S4, décision Accepter / Corriger / Rejeter), `bug-fixer.md` (reproduire, isoler, erreur exacte, hypothèses classées, une correction, test de non-régression, casse volontaire, rapport `docs/bugs/`, arrêt après 2 échecs, mode « diagnostic seulement »), `test-writer.md` (tests sans framework tirés de PROJECT.md, casse volontaire pour chaque test, ne touche pas au code de l'application). Mode d'emploi dans `AGENTS.md`, renvoi dans le README. Aucun agent ne commite.
- **Essai de chaque agent sur un cas réel :**
  - `code-reviewer` sur le commit `8d4b74b` (retour arrière d'un swipe) : n'a rien modifié ; 3 remarques. S3 n°1 `api/undo_swipe.php:30` : un like retiré puis remis par le cœur du mini-lecteur en moins de 60 s peut être annulé par « z » (scénario vérifié dans le code, plausible) ; S3 n°2 : pas de test du cas dislike → like → annuler ; S4 n°3 : transaction ouverte même sans swipe à annuler. **Décision : reportées** dans un ticket `fix/undo-swipe` séparé, hors du périmètre de ce ticket.
  - `bug-fixer` sur un bug injecté exprès dans une copie jetable (filtre propriétaire retiré de `update_like_note()`, IDOR S1) : bug trouvé, hypothèse confirmée par `git log -S`, correction minimale exacte, test `tests/likes_note_owner.sh` et rapport. **Limite constatée :** l'agent n'avait pas pu lancer son script et l'a dit. En le lançant, 2 échecs sur le code juste : le bash 3.2 de macOS coupait le JSON (expansion d'accolades dans `"$( … )"`) et `grep 'note de B'` trouvait « note de **B**linding Lights ». **Modifié :** JSON construit par `printf`, recherche sur `data-note="…"` ; puis 7/7 sur le code juste et 3 échecs sur le code cassé (casse volontaire). Le piège est ajouté aux consignes de `bug-fixer` et `test-writer`. Le test est gardé (sécurité US-07 à 2 comptes, absent jusqu'ici) ; le rapport de bug ne l'est pas, le bug n'ayant jamais existé dans `main`.
  - `test-writer` sur `describe_criteria()` (US-28, sans test) : 57 vérifications dans `tests/run.php`, casse volontaire en 4 lots ; il a supprimé lui-même un test qui ne détectait rien et signalé une branche de la regex non couverte faute de règle écrite. Casse refaite par moi (limite 120 → 121) : 2 échecs, puis 100/100 après restauration. **Accepté.**
- **Vérification :** en-têtes YAML valides ; agents reconnus par Claude Code (liste des agents disponibles) ; `npm run build`, `npm run lint` OK, `npm test` 100/100, `npm run test:http` OK (17 vérifications), 0 compte `@example.test` restant ; copie jetable et serveur d'essai supprimés.
- **Décision :** à relire.

## 2026-12-08 — Ticket T39a — Brief et prompt de tâche (séances 1 et 3)
- **Outil :** Claude Code (gabarits « mini-brief » de la séance 1 et « tache.md » de la séance 3 relus) — **Branche :** `docs/brief-tache`
- **Prompt / Objectif :** ajouter les deux livrables du cours absents du dépôt.
- **Résultat :** `brief.md` reconstitué à partir de `CAHIER DES CHARGES.pdf` (8 rubriques), daté et signalé comme reconstitué, avec le changement de stack de la séance 2 ; `tache.md` en 6 rubriques pour T38 (annulation de swipe, remarques n°1 à n°3 de `code-reviewer`), chaque fichier et fonction cité vérifié dans le code. `AGENTS.md` renvoie aux deux.
- **Modifié :** le critère de réussite chiffré de ma première version (« moins de 3 minutes ») ne figurait dans aucune source ; remplacé par le parcours principal du cahier des charges, vérifié dans `recette.md`.
- **Décision :** à relire.

## 2026-12-08 — Ticket T39b — Plan de construction (séance 4)
- **Outil :** Claude Code (gabarit « BUILD-PLAN.md » de la séance 4 relu) — **Branche :** `docs/build-plan`
- **Prompt / Objectif :** donner au projet le plan de construction demandé en séance 4 ; jusqu'ici, il n'existait que sous forme de tableau dans `AGENTS.md`.
- **Résultat :** `BUILD-PLAN.md` : tickets T0 à T38 cochés d'après `git log --merges`, critère « terminé quand » repris d'`AGENTS.md` pour le socle, contrôles réels d'`AI-LOG.md` pour les bonus, vérifications, modèle de commit, définition de « terminé ». `AGENTS.md` y renvoie.
- **Modifié :** ma première version donnait aux bonus des critères que je n'avais pas trouvés dans les sources ; remplacés par les contrôles notés dans leurs entrées.
- **Décision :** à relire.

## 2026-12-08 — Fusion de T37, T39a et T39b dans `main` : conflits résolus
- **Outil :** Claude Code, fusion validée par l'étudiant — **Branches :** `chore/agents`, `docs/brief-tache`, `docs/build-plan`
- **Conflits :** `AI-LOG.md` à chaque fusion (les trois branches ajoutaient leur entrée à la fin du fichier) ; `AGENTS.md` à la dernière (`docs/brief-tache` et `docs/build-plan` ajoutaient chacune une phrase à la même ligne « Contexte »).
- **Résolution :** entrées gardées toutes les trois, dans l'ordre des tickets ; les deux phrases d'`AGENTS.md` gardées bout à bout. Piège évité : Git plaçait la ligne « Décision : à relire. », commune aux entrées, après les marqueurs. Garder simplement les deux blocs aurait laissé une entrée sans décision ; elle est rendue à chacune.
- **Après fusion :** `BUILD-PLAN.md` mis à jour (T37 coché, T39 ajouté).
- **Vérification :** aucun marqueur de conflit restant (`grep`), `npm run build`, `npm run lint`, `npm test`, `npm run test:http` relancés sur `main`.

## 2026-12-08 — Ticket T40 — Audit Lighthouse (séance 5)
- **Outil :** Claude Code, Lighthouse 12.8.2 par `npx` (téléchargement accepté par l'étudiant, rien ajouté à `package.json`) — **Branche :** `docs/lighthouse`
- **Prompt / Objectif :** passer l'outil rapide de la séance 5 sur les pages principales, publiques et privées, en mobile et desktop.
- **Résultat :** [`docs/lighthouse.md`](docs/lighthouse.md) : 7 pages × 2 profils. Accessibilité, bonnes pratiques et SEO à 96–100 ; performance à 97–99 sur desktop et 70–96 sur mobile (MAMP sans compression). 2 défauts d'accessibilité S3 : L1 contraste 4,08:1 des étapes atténuées de l'accueil public, L2 liens des tuiles de 18–20 px de haut sur `accueil.php`.
- **Vérification :** pages privées auditées avec un compte de test local ; dans chaque rapport, la page finale est la page demandée et non `login.php`. Causes de L1 et L2 lues dans le CSS ; renvois du rapport contrôlés (deux phrases corrigées : le lecteur d'écran n'a jamais été testé, et `docs/DEPLOY.md` ne parle pas encore de compression). Compte de test et cookie supprimés.
- **Décision :** à relire. L1 et L2 à corriger dans `fix/a11y-lighthouse` ; compression à vérifier au déploiement.

## 2026-12-08 — Ticket T38 — Fiabiliser « Annuler le dernier swipe »
- **Outil :** Claude Code, prompt `tache.md` — **Branche :** `fix/undo-swipe`
- **Résultat :** rapport [`docs/bugs/2026-12-08-undo-swipe.md`](docs/bugs/2026-12-08-undo-swipe.md) ; `forget_undoable_swipe()` appelée au retrait d'un like ; 404 avant la transaction quand rien n'est annulable ; `tests/undo_swipe.sh` + 3 tests unitaires.
- **Choix :** option « oublier au retrait » plutôt qu'« oublier dans `like_track()` », car `like_track.php` ferme la session avant l'appel.
- **Vérification :** bug reproduit (2 échecs) sur l'ancien code, 11/11 après correction ; 3 casses volontaires, chacune en échec au bon endroit. Une première série de casses était faussée par l'OPcache de MAMP (fichiers relus toutes les 2 s) : rejouée avec 3 s d'attente.
- **Navigateur :** à 375 et 1440 px, « z » rend la carte et affiche « Swipe annulé » ; après un retrait dans « Mes likes », rien n'est annulé (détail dans le rapport).
- **Relecture `code-reviewer` :** aucun S1 à S3 ; deux S4 **acceptés** et notés dans le rapport (changement de comportement voulu, limite à plusieurs appareils). Vérifiés dans le code : `delete_like.php` est bien le seul chemin de retrait (`git grep`).
- **Décision :** accepté, fusionné après validation de l'étudiant.

## 2026-12-08 — Ticket T41 — Accessibilité : défauts L1 et L2 de l'audit Lighthouse
- **Outil :** Claude Code — **Branche :** `fix/a11y-lighthouse`
- **Résultat :** L1, opacité des étapes atténuées de l'accueil public de 0,45 à 0,6 ; L2, liens des tuiles de morceau d'au moins 24 px de haut. Détail et calculs dans `docs/lighthouse.md` §4.
- **Choix :** opacité calculée pour les 5 thèmes, pas seulement le thème par défaut ; règle des liens limitée aux tuiles de morceau pour ne rien changer ailleurs.
- **Vérification :** Lighthouse relancé, accessibilité 100 sur les 2 pages en mobile et desktop ; navigateur à 375 et 1440 px (liens 24 px, points de suspension conservés) ; `npm run lint` OK.
- **Non vérifié :** l'aspect de l'accueil public pendant le défilement du clip, contrôlé seulement par le calcul et par Lighthouse.
- **Décision :** à relire.

## 2026-12-09 — Ticket T42 — Nettoyage du dépôt avant livraison (séance 6)
- **Outil :** Claude Code — **Branche :** `chore/repo-cleanup`
- **Contexte :** audit du dépôt demandé par l'étudiant au regard du cours de la séance 6 (chapitre « Repository propre »).
- **Résultat :** `CAHIER DES CHARGES.pdf` déplacé de la racine vers `docs/cahier-des-charges.pdf` (nom sans espace), lien de `brief.md` et arborescence du README mis à jour. Les branches de tickets, fusionnées jusque-là seulement en local, sont poussées sur GitHub pour que l'historique branche par branche soit lisible par le jury.
- **Pas de déploiement de preview :** le cours demande de ne fusionner dans `main` que du code testé en preview (Vercel). MusicSwipe tourne en PHP + MySQL, que Vercel n'exécute pas, et l'hébergeur retenu (alwaysdata, offre gratuite) n'offre pas d'URL de preview par branche. La preview est remplacée par une vérification locale de chaque branche avant fusion : `npm run build`, `npm run lint`, `npm test` (et `npm run test:http` pour les bugs corrigés), test navigateur à 390 et 1440 px, test à 2 comptes si le ticket touche des données personnelles, relecture du diff. `main` est ensuite déployée en production avec `git pull` sur le serveur (`docs/DEPLOY.md`).
- **Protection des secrets GitHub :** vérifiée le 2026-12-09 dans *Settings → Advanced Security* du dépôt : « Secret Protection » activée (alertes de secrets) et « Push protection » sur *On* (un push contenant une clé reconnue est bloqué).
- **Choix :** pas de pull request rétroactive pour les tickets déjà fusionnés (elles seraient vides) ; les prochains tickets pourront passer par une PR.
- **Vérification :** `git grep` : plus aucun lien vers l'ancien nom du PDF hors de cette entrée et de l'entrée T39a (historique conservé) ; `npm run lint` et `npm test` OK.
- **Décision :** à relire.

## 2026-12-09 — Ticket T43 — Mise en ligne sur PlanetHoster (séance 6)
- **Outil :** Claude Code — **Branche :** `docs/deploiement`
- **Contexte :** l'étudiant a déployé le site sur PlanetHoster (https://vishnujan-paraneetharan.mds-melun.yt/MusicSwipe/) au lieu d'alwaysdata, prévu dans `docs/DEPLOY.md`. Symptôme signalé : un compte créé en ligne ne pouvait pas se connecter, le lien reçu par email ouvrait localhost.
- **Diagnostic IA :** le lien est construit avec `APP_URL` (`includes/account_emails.php`), jamais avec l'en-tête `Host` du client (protection contre l'empoisonnement des liens). Le `config.local.php` du serveur avait gardé la valeur de MAMP. Aucun changement de code : correction faite par l'étudiant dans le `config.local.php` du serveur.
- **Résultat :** URL publique dans le README ; `PROJECT.md` (M8 ✅), `soutenance.md`, `docs/DEPLOY.md` (piège `APP_URL`, résultats en production) et `docs/security-audit.md` mis à jour.
- **Vérification :** l'étudiant a confirmé inscription, email et connexion en ligne. Claude a contrôlé par `curl` : HTTPS, redirections vers `login.php`, 401 JSON de l'API sans session, cookie `secure; HttpOnly; SameSite=Lax`, CSP, fichiers internes en 403, `.git/` en 404.
- **Non vérifié :** test à 2 comptes en production et console du navigateur, notés « reste à faire » dans `docs/DEPLOY.md`.
- **Décision :** à relire.
