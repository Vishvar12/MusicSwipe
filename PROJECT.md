# PROJECT.md — MusicSwipe

> Fichier « quoi et pourquoi » du projet. Les règles techniques sont dans `AGENTS.md`, l'interface dans `DESIGN.md`, les données dans `data-model.md`, les décisions dans `AI-LOG.md`.
> **État réel à la livraison : voir la [section 11](#11-état-réel-à-la-livraison-8-décembre-2026).**

## 1. Pitch & proposition de valeur
**MusicSwipe** — *Swipe, découvre, crée ta playlist.*

Pour les étudiants et jeunes actifs qui veulent découvrir de nouveaux morceaux sans perdre de temps, **MusicSwipe** est une application web de découverte musicale par swipe qui crée automatiquement une playlist « Mes likes » avec les morceaux aimés.
Contrairement aux plateformes de streaming et à leurs menus complexes et playlists répétitives, MusicSwipe propose une décision simple en 30 secondes (j'aime / je passe) et garde chaque coup de cœur à portée de main, avec recherche, filtre et note personnelle.

## 2. Énoncé du problème
Les amateurs de musique qui utilisent les plateformes de streaming ont du mal à découvrir de nouveaux artistes rapidement, parce que les catalogues sont immenses et les playlists recommandées souvent répétitives, ce qui les pousse à réécouter toujours les mêmes morceaux et à oublier les titres découverts par hasard.

## 3. Persona
### Persona principal — Camélia
| Rubrique | Contenu |
|---|---|
| Identité | Camélia, 21 ans, étudiante en licence, écoute de la musique tous les jours. |
| Contexte d'usage | Smartphone dans les transports (sessions de 5 à 10 min, une main) ; ordinateur le soir en travaillant. |
| Objectifs | Trouver vite de nouveaux sons dans ses genres préférés et les retrouver facilement plus tard. |
| Frustrations | Catalogues infinis, recommandations qui tournent en rond, titres aimés oubliés faute de les avoir notés. |
| Citation | « Je veux juste écouter 30 secondes, swiper si j'aime, et retrouver mes coups de cœur sans me prendre la tête. » |

### Persona secondaire — Yanis
Yanis, 24 ans, jeune actif, utilise surtout la version desktop le soir pour faire le tri dans sa playlist (recherche, filtre par genre, notes personnelles). Il n'est pas prioritaire : le MVP est pensé mobile d'abord.

## 4. Périmètre MVP (MoSCoW)

### Must have — socle obligatoire
| # | Fonctionnalité | Exigence du socle couverte |
|---|---|---|
| M1 | Inscription, connexion, déconnexion, sessions PHP, redirection des pages privées vers `login.php` | Authentification |
| M2 | Onboarding : choix d'au moins 1 genre préféré | BDD + relation (`user_genres`) |
| M3 | Swipe like / dislike (glisser ou boutons Cœur / Croix) avec extrait audio 30 s | Cœur métier |
| M4 | Playlist « Mes likes » : liste, réécoute, **note personnelle modifiable**, suppression confirmée | CRUD complet |
| M5 | Recherche (titre/artiste) + filtre (genre) + tri + pagination, critères dans l'URL (`$_GET`) | Recherche / filtrage |
| M6 | Profil / Dashboard : compteurs réels + **modification du pseudo et des genres** | Espace personnel + Update |
| M7 | Responsive mobile-first, Design System (tokens CSS, WCAG AA), 4 états par écran | Responsive + Design System |
| M8 | Dépôt GitHub (1 ticket = 1 branche), déploiement public (hébergeur PHP/MySQL) | Git + Déploiement |

### Should have
- Exclusion des morceaux déjà swipés et priorité aux genres préférés dans la pile de swipe.
- Bouton « Annuler le dernier swipe » (uniquement le dernier, dans la session courante, dans la minute depuis T35).

### Could have — bonus, uniquement quand le MVP est 100 % fonctionnel et déployé
- ✅ Fait (T11) : alimentation du catalogue via l'API Deezer (gratuite, sans clé), avec mise en cache dans `tracks`.
- Avatar de profil : photo envoyée depuis `profil.php` (réencodée, 512 px), initiale par défaut. **Fait.**

### Won't have (this time) — Hors périmètre, NE PAS IMPLÉMENTER
- Pas de partage de playlists, de playlists collaboratives ni de conversations de groupe (amis et messagerie à deux : ajoutés par T9 et T10).
- Pas de profils publics ni de classements communautaires.
- Pas de blind test ni de découverte par humeur.
- Pas de paiement, pas d'abonnement.
- Pas de rôle administrateur ni de back-office de modération (le catalogue est alimenté par `database.sql` et l'import Deezer côté serveur).
- Pas de lecture de morceaux complets (extraits de 30 s uniquement).
- *(Les playlists personnelles privées étaient exclues : ajoutées par T18 à la demande de l'étudiant.)*

## 5. Couverture du socle (tableau de contrôle 20/20)
| Exigence | Comment MusicSwipe la couvre | Où le vérifier |
|---|---|---|
| Authentification | `register.php`, `login.php`, `logout.php`, `password_hash()` / `password_verify()`, `session_regenerate_id()` | Navigateur + table `users` |
| Pages privées | `includes/auth.php` inclus en tête de `onboarding.php`, `swipe.php`, `likes.php`, `profil.php` et de chaque `api/*.php` → redirection `login.php` (ou JSON 401) | Navigation privée sans session |
| ≥ 2 entités reliées | 7 tables du socle : `users`, `genres`, `user_genres`, `tracks`, `swipes`, `playlists`, `playlist_tracks` (clés étrangères) ; 20 tables au total, voir `data-model.md` | phpMyAdmin → Concepteur |
| **C**reate | Inscription ; swipe « like » → ligne dans `swipes` + `playlist_tracks` | phpMyAdmin |
| **R**ead | Pile de swipe ; liste « Mes likes » ; dashboard | Navigateur |
| **U**pdate | (1) Note personnelle d'un morceau liké (`playlist_tracks.personal_note`) ; (2) pseudo et genres préférés depuis `profil.php` | Navigateur + phpMyAdmin |
| **D**elete | Retirer un morceau de « Mes likes » après modale de confirmation | Navigateur + phpMyAdmin |
| Recherche + filtre + tri | `likes.php?q=…&genre=…&sort=…&page=…` (formulaire GET, critères conservés au rechargement) | URL + rechargement |
| Dashboard | `profil.php` : swipes, likes, dislikes, taux de like, genre le plus liké, genres préférés | Comparaison avec `COUNT(*)` dans phpMyAdmin |
| Responsive | Mobile-first 390 px → desktop 1440 px | DevTools mode appareil |
| Design System | `assets/css/tokens.css` + `DESIGN.md` (contrastes calculés AA) | Inspecteur CSS |
| Sécurité (équivalent RLS) | Toute requête filtre par `$_SESSION['user_id']`, PDO préparé, `htmlspecialchars`, jeton CSRF, double validation | Test 2 comptes (`AGENTS.md`) |
| Git | 1 ticket = 1 branche `feature/…`, commits clairs, merge dans `main` | `git log --oneline --graph` |
| Déploiement | Hébergeur PHP 8 + MySQL : PlanetHoster (HTTPS) — Vercel ne fait pas tourner PHP + MySQL | URL publique dans `README.md` |

## 6. Entités métier et relations (MySQL)
| Table | Rôle | Colonnes principales | Relations / contraintes |
|---|---|---|---|
| `users` | Compte utilisateur | `id`, `email` (unique), `password_hash`, `pseudo`, `avatar_url` (nullable), `created_at`, `email_verified_at` (nullable), `session_version`, `friend_code` (unique) | 1 user → 1 playlist, N swipes, N genres |
| `email_tokens` | Liens envoyés par email | `id`, `user_id`, `purpose` (`verify`/`reset`), `token_hash` (SHA-256, unique), `created_at`, `expires_at`, `used_at` | FK → `users` (CASCADE) |
| `friendships` | Relation entre deux comptes | `id`, `user_low`, `user_high`, `requested_by`, `status`, `blocked_by`, `created_at` | UNIQUE (`user_low`, `user_high`) ; FK → `users` (CASCADE) |
| `messages` | Messages d'une conversation | `id`, `friendship_id`, `sender_id`, `body`, `track_id` (nullable), `created_at`, `read_at` | FK → `friendships`, `users` (CASCADE) |
| `message_reactions` | Réaction à un son reçu (T28) | `message_id`, `user_id`, `reaction` | PK composite, FK → `messages`, `users` (CASCADE) |
| `streaks` | Flamme de deux amis | `friendship_id` (PK), `count`, `best`, `last_day`, `low_day`, `high_day` | FK → `friendships` (CASCADE) |
| `genres` | Catalogue des genres (25 en base, « Autre » n'est pas proposé) | `id`, `name` (unique), `deezer_genre_id` (nullable) | — |
| `user_genres` | Genres préférés (N-N) | `user_id`, `genre_id` (PK composite) | FK → `users`, `genres` (CASCADE) |
| `tracks` | Catalogue de morceaux | `id`, `title`, `artist`, `cover_url`, `preview_url`, `genre_id`, `created_at`, `deezer_id` (unique), `artist_id`, `album`, `album_id`, `popularity`, `release_year` | FK → `genres` (RESTRICT) |
| `swipes` | Historique des décisions | `id`, `user_id`, `track_id`, `action` (`like`/`dislike`), `is_super`, `created_at` | UNIQUE (`user_id`, `track_id`) |
| `playlists` | Playlist « Mes likes » (créée à l'inscription) | `id`, `user_id`, `name`, `created_at` | FK → `users` (CASCADE) |
| `playlist_tracks` | Morceaux de la playlist (N-N) | `playlist_id`, `track_id`, `added_at`, **`personal_note` VARCHAR(255) NULL** *(ajoutée en T4)* | PK composite, FK CASCADE |
| `custom_playlists` | Playlists personnelles privées (T18) | voir `database.sql` | FK → `users` (CASCADE) |
| `custom_playlist_tracks` | Titres d'une playlist (N-N) | `playlist_id`, `track_id` | PK composite, FK CASCADE |
| `challenge_wins` | Défis du jour réussis | voir `database.sql` | FK → `users` (CASCADE) |
| `listens` | Historique d'écoute privé (T21) | `user_id`, `track_id`, `seconds`, `listened_at` | FK → `users`, `tracks` (CASCADE) |
| `followed_artists` | Artistes suivis (T22) | `user_id`, `artist_id` (Deezer) | PK composite, FK → `users` (CASCADE) |
| `search_history` | 10 dernières recherches (T22) | `user_id`, `q` | UNIQUE, FK → `users` (CASCADE) |
| `saved_albums` | Albums enregistrés (T23) | `user_id`, `album_id` (Deezer) | PK composite, FK → `users` (CASCADE) |

**Règles métier :**
- Un morceau n'est proposé qu'une fois par utilisateur (contrainte unique sur `swipes`).
- Retirer un morceau de « Mes likes » supprime la ligne de `playlist_tracks` mais **garde l'historique** dans `swipes` (le morceau n'est pas reproposé, les statistiques de swipe restent justes).
- Les compteurs du dashboard : *swipes* = `COUNT(swipes)`, *likes* = `COUNT(playlist_tracks)` de sa playlist, *dislikes* = `COUNT(swipes WHERE action='dislike')`.
- *Taux de like* = swipes `like` ÷ swipes (calculé sur l'historique : retirer un morceau de « Mes likes » ne change pas le taux) ; « — » s'il n'y a encore aucun swipe. *Genre le plus liké* = genre le plus présent dans « Mes likes », égalité départagée par ordre alphabétique.
- Un utilisateur sans genre préféré est redirigé vers `onboarding.php` après connexion.

## 7. Arborescence des écrans
| Route | Écran | Accès |
|---|---|---|
| `index.php` | Accueil / présentation | Public (redirige vers `accueil.php` si connecté) |
| `register.php` | Inscription | Public (redirige si connecté) |
| `login.php` | Connexion | Public (redirige si connecté) |
| `logout.php` | Déconnexion (POST + CSRF) → `index.php` | Privé |
| `onboarding.php` | Choix des genres | Privé |
| `swipe.php` | Découverte par swipe | Privé |
| `likes.php` | Playlist « Mes likes » (recherche, filtre, tri, note, suppression) | Privé |
| `profil.php` | Dashboard + modification pseudo / genres | Privé |

## 8. User flow
```mermaid
flowchart TD
    A([Visiteur arrive sur index.php]) --> B{Session active ?}
    B -- Oui --> SW
    B -- Non --> C[Accueil : pitch + CTA]
    C --> D[register.php]
    C --> E[login.php]
    D --> D1{Formulaire valide ?<br/>email unique, mdp ≥ 8}
    D1 -- Non --> D2[Erreurs sous les champs] --> D
    D1 -- Oui --> D3[Création user + playlist « Mes likes »<br/>email de bienvenue] --> V
    V[resend_verification.php] --> V1[Lien de l'email : verify_email.php] --> E
    E --> E1{Identifiants corrects ?}
    E1 -- Non --> E2[Message générique d'erreur] --> E
    E1 -- Oui --> E3{A au moins 1 genre ?}
    E3 -- Non --> O
    E --> F[forgot_password.php] --> F1[Lien de l'email : reset_password.php] --> E
    E3 -- Oui --> SW
    O[onboarding.php : choix des genres] --> O1{≥ 1 genre ?}
    O1 -- Non --> O2[Message : choisis au moins 1 genre] --> O
    O1 -- Oui --> SW
    SW[swipe.php : carte + extrait 30 s] --> S1{Morceaux restants ?}
    S1 -- Non --> S2[État vide : tout découvert<br/>→ Mes likes / modifier genres]
    S1 -- Oui --> S3{Décision}
    S3 -- Cœur / droite --> S4[Like : swipes + playlist_tracks] --> SW
    S3 -- Croix / gauche --> S5[Dislike : swipes] --> SW
    SW --> L[likes.php]
    L --> L1[Recherche / filtre / tri via URL]
    L1 --> L2{Résultats ?}
    L2 -- Non --> L3[Aucun résultat + Réinitialiser]
    L2 -- Oui --> L4[Liste paginée]
    L4 --> L5[Modifier la note personnelle]
    L4 --> L6[Supprimer → modale de confirmation]
    SW --> P[profil.php : compteurs]
    P --> P1[Modifier pseudo / genres]
    P --> X[Déconnexion] --> A
    Z([Accès direct à une page privée sans session]) --> E
```

## 9. User stories (Must) & critères d'acceptation

### US-01 — Inscription
En tant que visiteur, je veux créer un compte afin de sauvegarder mes découvertes.
- **Nominal :** Étant donné que je ne suis pas connecté, quand je soumets un pseudo (2–30 caractères), un email valide et un mot de passe d'au moins 8 caractères identique à sa confirmation, alors mon compte est créé (mot de passe haché), ma playlist « Mes likes » est créée, un email de bienvenue avec un lien de confirmation (24 h) m'est envoyé ; je peux me connecter une fois mon email confirmé.
- **Erreur :** Étant donné qu'un compte existe déjà avec cet email, quand je valide, alors le message « Cet email est déjà utilisé » s'affiche, mes saisies (sauf mot de passe) sont conservées et aucun doublon n'est créé.
- **Limite :** Étant donné que je contourne la validation HTML (champ vide envoyé), quand le serveur reçoit la requête, alors il refuse et réaffiche le formulaire avec l'erreur.

### US-02 — Connexion / déconnexion / pages protégées
En tant qu'utilisateur, je veux me connecter et me déconnecter afin d'accéder à mon espace en sécurité.
- **Nominal :** Étant donné un compte existant, quand je saisis les bons identifiants, alors je suis redirigé vers `accueil.php` (ou `onboarding.php` si je n'ai aucun genre).
- **Email non confirmé :** Étant donné un compte non confirmé, quand je saisis les bons identifiants, alors la connexion est refusée et je peux demander un nouvel email.
- **Mot de passe oublié :** Étant donné que je saisis mon email sur `forgot_password.php`, quand le compte existe, alors je reçois un lien à usage unique (1 h) ; la réponse affichée est la même si le compte n'existe pas.
- **Erreur :** Étant donné un mauvais mot de passe, quand je valide, alors le message générique « Email ou mot de passe incorrect » s'affiche (sans préciser lequel).
- **Protection :** Étant donné que je ne suis pas connecté, quand j'ouvre `swipe.php`, `likes.php`, `profil.php` ou `onboarding.php`, alors je suis redirigé vers `login.php`.
- **Déconnexion :** Étant donné que je suis connecté, quand je clique sur « Se déconnecter », alors ma session est détruite et le bouton « Précédent » ne redonne pas accès aux pages privées.

### US-03 — Onboarding des genres
En tant que nouvel utilisateur, je veux choisir mes genres préférés afin de recevoir des morceaux adaptés.
- **Nominal :** Étant donné que je suis sur l'onboarding, quand je sélectionne au moins un genre et valide, alors mes choix sont enregistrés dans `user_genres` et je suis redirigé vers `swipe.php`.
- **Erreur :** Étant donné que je ne sélectionne aucun genre, quand je valide, alors le message « Choisis au moins un genre » s'affiche (côté écran et côté serveur).
- **Limite :** Étant donné qu'un `genre_id` inexistant est envoyé, quand le serveur le reçoit, alors il est ignoré.

### US-04 — Swipe et écoute d'extrait
En tant qu'utilisateur connecté, je veux écouter un extrait de 30 s et swiper afin de trier mes découvertes.
- **Like :** Étant donné une carte affichée, quand je clique sur Cœur ou glisse à droite, alors un swipe `like` est enregistré, le morceau est ajouté à « Mes likes », l'audio s'arrête et la carte suivante s'affiche.
- **Dislike :** Étant donné une carte affichée, quand je clique sur Croix ou glisse à gauche, alors un swipe `dislike` est enregistré et la carte suivante s'affiche.
- **Vide :** Étant donné que j'ai swipé tous les morceaux, quand la pile est vide, alors l'état « Tu as tout découvert ! » s'affiche avec des liens vers « Mes likes » et « Modifier mes genres ».
- **Erreur audio :** Étant donné qu'un extrait ne charge pas, quand je lance la lecture, alors « Extrait indisponible » s'affiche et je peux quand même swiper.
- **Erreur réseau :** Étant donné que l'enregistrement du swipe échoue, alors la carte reste affichée avec un message et un bouton « Réessayer ».
- **Limite :** Étant donné que j'envoie deux fois le même swipe, alors une seule ligne existe en base (contrainte unique).

### US-05 — Consulter « Mes likes »
En tant qu'utilisateur connecté, je veux voir ma playlist afin de réécouter mes coups de cœur.
- **Nominal :** Étant donné que j'ai liké des morceaux, quand j'ouvre `likes.php`, alors je vois la liste (pochette, titre, artiste, genre, note, date d'ajout), du plus récent au plus ancien, 10 par page.
- **Vide :** Étant donné que je n'ai aucun like, alors « Aucun morceau liké pour l'instant » s'affiche avec le bouton « Commencer à swiper ».

### US-06 — Rechercher, filtrer, trier
En tant qu'utilisateur connecté, je veux rechercher et filtrer mes likes afin de retrouver un morceau rapidement.
- **Nominal :** Étant donné ma playlist, quand je tape « weeknd » et choisis le genre « Pop » puis le tri « Artiste A→Z », alors l'URL devient `likes.php?q=weeknd&genre=1&sort=artist` et la liste est filtrée.
- **Persistance :** Étant donné une URL avec critères, quand je recharge la page, alors les critères sont toujours appliqués et pré-remplis dans le formulaire.
- **Aucun résultat :** Étant donné une recherche sans correspondance, alors « Aucun morceau ne correspond à ta recherche » s'affiche avec « Réinitialiser les filtres ».
- **Limite :** Étant donné une valeur de `sort` ou `genre` invalide dans l'URL, alors le serveur applique la valeur par défaut sans erreur.

### US-07 — Modifier la note personnelle d'un morceau (Update)
En tant qu'utilisateur connecté, je veux ajouter ou modifier une note sur un morceau liké afin de me rappeler pourquoi je l'aime.
- **Nominal :** Étant donné un morceau de ma playlist, quand je saisis « parfait pour courir » et enregistre, alors la note est sauvegardée et un message « Note enregistrée » s'affiche.
- **Erreur :** Étant donné une note de plus de 255 caractères, alors elle est refusée côté écran et côté serveur.
- **Sécurité :** Étant donné que l'utilisateur B envoie une modification sur un morceau de la playlist de A, alors le serveur refuse (aucune ligne modifiée).

### US-08 — Retirer un morceau (Delete)
En tant qu'utilisateur connecté, je veux retirer un morceau de « Mes likes » afin de garder une playlist à jour.
- **Nominal :** Étant donné un morceau, quand je clique sur « Retirer » puis confirme dans la modale « Retirer *Blinding Lights* de Mes likes ? », alors il disparaît de la liste et de `playlist_tracks`, et un message de succès s'affiche.
- **Annulation :** Étant donné la modale ouverte, quand je clique sur « Annuler », alors rien n'est supprimé.
- **Sécurité :** Étant donné que B envoie une suppression ciblant la playlist de A, alors le serveur refuse et les données de A sont intactes.

### US-09 — Dashboard
En tant qu'utilisateur connecté, je veux voir mes statistiques afin de suivre mes découvertes.
- **Nominal :** Étant donné 3 likes et 2 dislikes, quand j'ouvre `profil.php`, alors je vois : 5 swipes, 3 likes, 2 dislikes, 60 % de taux de like, mon genre le plus liké et mes genres préférés.
- **Vide :** Étant donné un nouveau compte, alors les compteurs affichent 0 et un lien « Commencer à swiper ».
- **Isolation :** Étant donné le compte B, alors ses compteurs ne comptent jamais les données de A.

### US-10 — Modifier mon profil (Update)
En tant qu'utilisateur connecté, je veux modifier mon pseudo et mes genres préférés afin d'adapter mes découvertes.
- **Nominal :** Étant donné `profil.php`, quand je change mon pseudo et coche 2 nouveaux genres puis enregistre, alors `users.pseudo` et `user_genres` sont mis à jour et « Profil mis à jour » s'affiche.
- **Erreur :** Étant donné un pseudo vide ou aucun genre, alors le formulaire est refusé avec un message par champ.

## 10. Hypothèses et questions ouvertes
- Catalogue (T11) : vrais titres Deezer (extraits officiels de 30 s). Les morceaux complets restent hors périmètre : aucune API gratuite et légale ne les fournit.
- Hébergement : PlanetHoster (PHP 8 + MySQL, HTTPS, serveur LiteSpeed) ; en ligne depuis le 9 décembre 2026 : https://vishnujan-paraneetharan.mds-melun.yt/MusicSwipe/ ; procédure dans `docs/DEPLOY.md`.

### US-11 — Amis et messages (T9)
En tant qu'utilisateur, je veux ajouter un ami et discuter avec lui.
- **Nominal :** quand je saisis le code d'un ami et qu'il accepte, nous pouvons nous écrire (500 caractères maximum).
- **Protection :** un tiers ne peut ni lire ni écrire dans ma conversation (404) ; un compte bloqué ne peut plus me joindre.

### US-12 — Sons du jour et flammes (T10)
En tant qu'utilisateur, je veux échanger un son par jour avec un ami pour faire grandir notre flamme.
- **Nominal :** quand nous nous envoyons tous les deux un son le même jour (heure de Paris), la flamme gagne 1 ; elle s'affiche à partir de 3 jours, avec des paliers à 3, 7, 30 et 100.
- **Limite :** un jour manqué remet la flamme à 0, le record est conservé ; après 18 h, une journée incomplète affiche « Flamme en danger ».
- **Protection :** le compteur et la date viennent du serveur ; un son doit faire partie de mes likes.

### US-13 — Vraie musique (T11)
- **Nominal :** les titres, artistes, albums, pochettes et extraits viennent de Deezer ; un lien d'extrait expiré est renouvelé automatiquement.
- **Erreur :** si Deezer ne répond pas, le catalogue local reste utilisable.
- **Données :** `tracks` gagne `deezer_id`, `artist_id`, `album`, `album_id`, `popularity` ; `api_cache` garde des réponses sans donnée personnelle.

### US-14 — Swipe immersif (T12)
- **Nominal :** super like (1 par jour), annulation, envoi à un ami, compatibilité calculée sur mes swipes, « C'est un match ! ».
- **Vie privée :** un match n'apparaît qu'entre amis acceptés ayant **tous les deux** activé « Partager mes goûts » (désactivé par défaut, `users.share_taste`).

### US-15 — Accueil et exploration (T13)
- **Nominal :** `accueil.php` (mix du jour, tendances, artistes proches, likes des amis, genres), `artiste.php`, `album.php`, `genre.php`, `recherche.php`, mini-lecteur 30 s.
- **Vie privée :** les likes des amis suivent la règle d'US-14.

### US-16 — Wrapped, niveaux et compatibilité (T14)
- **Nominal :** `wrapped.php` à partir de 3 likes dans l'année, image à télécharger ; XP, niveaux, badges et série de jours recalculés depuis l'activité, jamais stockés.
- **Vie privée :** compatibilité entre amis selon la règle d'US-14, avec au moins 3 likes chacun.

### US-17 — Genres et catalogue élargis (T15)
- **Nominal :** 24 genres proposés avec photo ; 1 131 titres en base.

### US-18 — Tout Deezer en direct (T16)
- **Nominal :** suggestions, onglets titres / artistes / albums / playlists, « Voir plus » ; pages d'artiste complètes ; le swipe se recharge tout seul.
- **Limite :** Deezer renvoie 300 résultats au plus par recherche.

### US-19 — Lecteur plein écran (T17)
- **Nominal :** vinyle, file d'attente, aléatoire, volume ; extrait de 30 s avec fondu (la durée d'1 min a été retirée par T19).

### US-20 — Playlists, radio, défi, thèmes (T18)
- **Nominal :** playlists privées (créer, renommer, ajouter, retirer, supprimer), radio d'artiste, nouveautés des artistes likés, classement par genre, défi du jour (+30 XP), 5 thèmes, installation sur téléphone.
- **Sécurité :** B ne peut ni voir, ni modifier, ni supprimer une playlist de A (404).

### US-21 — Hors ligne (T19)
- **Nominal :** installé, l'application garde « Mes likes » et les playlists déjà ouverts (lecture seule, sans son). Ailleurs : page « Tu es hors ligne ».
- **Vie privée :** copies seulement dans l'application installée, effacées à la déconnexion ; HTTPS obligatoire (ou localhost).

### US-22 — Wrapped en images (T20)
- **Nominal :** une douzaine d'écrans (mur de pochettes, chiffres, podium, artiste, quiz sur mes propres likes, vinyle, mois, heures, personnalité animée, âme sœur), musique qui change, 3 images à télécharger ou partager ; `?mois=AAAA-MM` pour le mois.

### US-23 — Écoute (T21)
- **Nominal :** historique privé et effaçable, reprise, minutes d'écoute, minuterie, répétition, file d'attente modifiable, commandes de l'écran verrouillé.
- **Règle :** une écoute compte à partir de 3 s, 30 s au plus, 20 par minute.

### US-24 — Découverte (T22)
- **Nominal :** découvertes de la semaine, radar des sorties (6 mois), mix d'artistes, titres similaires, artistes suivis, recherches récentes.

### US-25 — Bibliothèque (T23)
- **Nominal :** albums enregistrés, playlists intelligentes, ordre, description et couverture des playlists.

### US-26 — Finitions d'écoute (T24)
- **Nominal :** la musique continue d'une page à l'autre ; fondu enchaîné réglable (0 à 5 s) ; « Mes likes » utilise le lecteur commun ; mix par genre (`mix.php?type=genre&genre=ID`) ; le Wrapped indique depuis quand l'écoute est comptée.

### US-27 — Page publique (T25)
- **Nominal :** accroche, démo du swipe sans compte (rien n'est enregistré), étapes, fonctions, Wrapped, équipe, questions, pied de page. Rôles et phrases dans `includes/team.php`, photos dans `assets/img/equipe/`.

### US-28 — Découvrir autrement (T26)
- **Nominal :** « Décris ta playlist » (`decris.php`) reconnaît genre, époque et envie, sans intelligence artificielle, et enregistre une playlist privée ; voyage par époque (`mix.php?type=epoque&d=1980`, colonne `tracks.release_year`) ; la raison de chaque proposition s'affiche dans le swipe et les découvertes.
- **Erreur :** texte non reconnu ou aucun titre : message et « Recommencer ». Le rythme n'est pas proposé : Deezer ne fournit plus le tempo.

### US-29 — Titres et artistes (T27)
- **Nominal :** fiche du titre (`titre.php`) : infos, versions, reprises, mes likes et écoutes ; discographie par année (`discographie.php`). Pas de biographie : Deezer n'en fournit pas.
- **Erreur :** titre ou artiste introuvable : 404 avec message.

### US-30 — Entre amis (T28)
- **Nominal :** mix à deux (`duo.php`) si les deux amis partagent leurs goûts ; écoute en ce moment (3 min), désactivée par défaut et visible seulement si les deux l'activent ; réactions aux sons reçus.
- **Erreur :** sans accord des deux, le mix reste verrouillé ; amitié absente ou bloquée : 404.

## 11. État réel à la livraison (8 décembre 2026)

### Livré et vérifié
| # | Fonctionnalité | État | Preuve |
|---|---|---|---|
| M1 | Inscription (avec confirmation par email), connexion, mot de passe oublié, déconnexion en POST, pages privées | ✅ | `recette.md` US-01, US-02 |
| M2 | Onboarding des genres (au moins 1, refus côté écran et serveur) | ✅ | `recette.md` US-03 |
| M3 | Swipe like / dislike, extrait de 30 s arrêté à chaque swipe, clavier ← → | ✅ | `recette.md` US-04 |
| M4 | « Mes likes » : liste, réécoute, note modifiable, retrait confirmé | ✅ | `recette.md` US-05, US-07, US-08 ; test à 2 comptes |
| M5 | Recherche, filtre genre, tri, pagination par 10, critères dans l'URL | ✅ | `recette.md` US-06 ; message « aucun résultat » corrigé sur mobile (A2) |
| M6 | Dashboard (compteurs = `COUNT(*)` en base) et modification du pseudo, de la photo et des genres | ✅ | `recette.md` US-09, US-10 |
| M7 | Responsive 390 → 1440 px, Design System, états d'écran, accessibilité AA contrôlée | ✅ | `docs/security-audit.md` §5.3 |
| M8 | Dépôt GitHub (1 ticket = 1 branche, Conventional Commits) | ✅ | `git log --graph` |
| M8 | Déploiement public | ✅ | PlanetHoster, URL dans le README ; tests en production : `docs/DEPLOY.md` |
| Should | Morceaux déjà swipés exclus, genres préférés en priorité ; annulation du dernier swipe | ✅ | `recette.md` US-04 |
| Could | Catalogue Deezer (bonus API externe) ; photo de profil | ✅ | US-13 ; `docs/security-audit.md` §5.1 |

Au-delà du MVP, les tickets T9 à T28 ont ajouté les fonctions des user stories US-11 à US-30 (amis, messages, Wrapped, playlists privées, hors ligne, découverte…). Elles ont été vérifiées avec 3 comptes pendant le contre-audit T35.

### Qualité
`npm run build`, `npm run lint` (PHP, couleurs, TypeScript) et `npm test` (43 vérifications) passent ; `npm run test:http` rejoue les 2 bugs corrigés. Recette : 81 vérifications automatiques plus 13 scénarios dans le navigateur. Revue de code par une seconde IA : 12 remarques triées, 6 corrigées.

### Reporté ou limité (décisions de périmètre)
- **Déploiement :** compte d'hébergement et identifiants personnels, donc fait par l'étudiant (`docs/DEPLOY.md`).
- **Limites en session** (tentatives de connexion, codes amis, imports Deezer) : remises à zéro par une nouvelle connexion ; une table des tentatives est la prochaine étape.
- **Hors ligne sur un appareil partagé :** les copies de « Mes likes » restent lisibles si l'application est fermée sans déconnexion.
- **Remarques de revue reportées :** messages marqués lus par une simple ouverture, code ami en partie devinable, fichier de photo orphelin en cas d'envois simultanés, Wrapped lent si Deezer l'est (`docs/security-audit.md` §5.4).
- **TypeScript :** `strictNullChecks` et `noImplicitAny` désactivés (environ 1 100 erreurs), à corriger script par script.
- **Pas de suppression de compte en libre-service.**
- **Hors périmètre maintenu :** tout le « Won't have » (§4) reste non implémenté. Seules exceptions décidées par l'étudiant et notées dans `AI-LOG.md` : messagerie à deux (T9) et playlists privées (T18).

