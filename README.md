# 🎵 MusicSwipe

**Swipe, découvre, crée ta playlist.**

MusicSwipe est une application web interactive de découverte musicale inspirée du swipe. Écoutez des extraits de 30 secondes, swipez à droite pour aimer (ajout automatique à la playlist « Mes likes ») ou à gauche pour passer.

> ✅ **Statut (9 décembre 2026) :** MVP terminé et **en ligne** : les 10 user stories « Must » passent leur recette ([`recette.md`](recette.md)), l'audit de sécurité est fait, `npm run build`, `npm run lint` et `npm test` passent, et le site est déployé sur PlanetHoster ([`docs/DEPLOY.md`](docs/DEPLOY.md)).

## Liens
- **Application déployée :** https://vishnujan-paraneetharan.mds-melun.yt/MusicSwipe/
- **Maquettes Figma :** [MusicSwipe (Figma)](https://www.figma.com/design/6Li5ySI7w7VZokzkZHBZIb/MusicSwipe) — exports dans [`docs/screens/`](docs/screens/)
- **Dépôt GitHub :** https://github.com/Vishvar12/MusicSwipe

## Fonctionnalités (MVP)
- Inscription avec confirmation par email, connexion, mot de passe oublié, déconnexion ; pages privées protégées
- Onboarding : choix des genres musicaux préférés
- Swipe like / dislike (glisser, boutons ou clavier ← →) avec extrait audio de 30 s ; annulation du dernier swipe dans la minute
- Playlist « Mes likes » : réécoute, note personnelle modifiable, suppression confirmée
- Recherche, filtre par genre, tri et pagination (critères conservés dans l'URL)
- Dashboard : swipes, likes, dislikes, taux de like, genre favori ; modification du pseudo, de la photo et des genres
- Amis par code, discussion à deux, blocage, sons du jour et flammes 🔥
- Recherche dans tout Deezer, radios, playlists privées, lecteur plein écran, mode hors ligne, Wrapped en images, historique et minuterie, découvertes de la semaine, bibliothèque, défi du jour, thèmes de couleur
- Responsive mobile-first, Design System accessible (WCAG AA)

## Stack technique
- **Front-end :** HTML5, CSS3 (Design System en variables CSS), JavaScript natif sans librairie, écrit en TypeScript (`assets/ts/`) et compilé dans `assets/js/` (les `.js` compilés sont versionnés : l'hébergeur n'a pas besoin de Node)
- **Back-end :** PHP 8.1+ (PDO, sessions natives), sans framework
- **Base de données :** MySQL 8 (phpMyAdmin)
- **Catalogue audio :** API Deezer (gratuite, sans clé), appelée par le serveur et copiée en base MySQL ; import : `php scripts/import_deezer.php`
- **Outils :** Git / GitHub ; Node.js et TypeScript 5.9 seulement pour compiler et vérifier les scripts
- **Agent de code :** Claude Code, piloté par `PROJECT.md`, `DESIGN.md` et `AGENTS.md`

## Prérequis
- MAMP, XAMPP, WAMP ou Laragon (PHP 8.1+ avec les extensions `pdo_mysql`, `curl`, `gd`, et MySQL 8), ou PHP 8.1 en ligne de commande + un serveur MySQL
- Git
- Node.js (facultatif) : seulement pour recompiler les scripts et lancer les vérifications

## Installation en local (MAMP / XAMPP)

1. **Cloner le dépôt** dans le dossier web du serveur (`/Applications/MAMP/htdocs/` pour MAMP, `C:\xampp\htdocs\` pour XAMPP) :
   ```bash
   git clone https://github.com/Vishvar12/MusicSwipe.git
   cd MusicSwipe
   ```

2. **Créer la base de données :** ouvrir phpMyAdmin, créer une base `musicswipe` (interclassement `utf8mb4_general_ci`), puis onglet **Importer** → sélectionner `database.sql` → **Exécuter**.

   **Base déjà créée avant une mise à jour ?** Exécuter dans l'onglet **SQL** de phpMyAdmin, dans l'ordre, les fichiers du dossier [`migrations/`](migrations/) qui n'ont pas encore été appliqués (ex. `001_playlist_tracks_personal_note.sql`, ajouté au ticket T4). Une base importée depuis le `database.sql` à jour n'en a pas besoin.

3. **Configurer la connexion :** dupliquer le modèle puis renseigner vos identifiants locaux.
   ```bash
   cp config.example.php config.local.php
   ```
   | Serveur | Port MySQL | Utilisateur | Mot de passe |
   |---|---|---|---|
   | MAMP (macOS) | `8889` | `root` | `root` |
   | XAMPP / WAMP | `3306` | `root` | _(vide)_ |

   `config.local.php` est ignoré par Git : ne le committez jamais.

   **Emails :** renseigner `APP_URL` et les constantes `SMTP_*` (voir `config.example.php`). Avec Gmail, créer un mot de passe d'application : https://myaccount.google.com/apppasswords

   **Sans SMTP** (`SMTP_USER` vide), aucun email ne part : le compte créé ne peut pas se connecter tant qu'il n'est pas confirmé. En local, le confirmer dans l'onglet **SQL** de phpMyAdmin :
   ```sql
   UPDATE users SET email_verified_at = NOW() WHERE email = 'adresse@du.compte';
   ```

   **Vraie musique :** une base neuve contient 28 titres de départ. Pour importer le catalogue Deezer (extension `curl`, accès à `api.deezer.com`) :
   ```bash
   php scripts/import_deezer.php
   ```

4. **Lancer l'application :**
   - MAMP : démarrer les serveurs puis ouvrir http://localhost:8888/MusicSwipe/
   - XAMPP : http://localhost/MusicSwipe/
   - Sans MAMP :
     ```bash
     php -S localhost:8000
     ```
     puis ouvrir http://localhost:8000. Le serveur intégré de PHP ignore `.htaccess` : `database.sql` et les `.md` y sont lisibles par URL. À utiliser seulement en local, jamais en ligne.

5. **Tester :** créer deux comptes (dont un en navigation privée) pour vérifier l'isolation des données — voir le plan de test dans [`AGENTS.md`](AGENTS.md).

6. **Vérifications automatiques** (Node.js et PHP en ligne de commande, après `npm install`) :
   ```bash
   npm run build   # compile assets/ts en assets/js (TypeScript)
   npm run lint    # php -l sur chaque fichier PHP, couleurs hors tokens.css, types TypeScript
   npm test        # tests unitaires PHP (tests/run.php)
   npm run test:http   # tests de non-régression des bugs corrigés (MAMP démarré sur le port 8888)
   ```
   `npm run watch` recompile à chaque modification d'un fichier de `assets/ts/`.

## Variables de configuration
PHP n'utilise pas de `.env` : les réglages sont des constantes de `config.local.php` (ignoré par Git), copié depuis [`config.example.php`](config.example.php), qui ne contient que des valeurs d'exemple. Toutes restent côté serveur.

| Constante | Rôle |
|---|---|
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` | Connexion MySQL |
| `APP_DEBUG` | `true` en local seulement : affiche les erreurs PHP. Absent ou `false` en production : erreurs dans les logs uniquement |
| `APP_URL` | Adresse publique du site, sans `/` final, pour construire les liens des emails |
| `SMTP_HOST`, `SMTP_PORT`, `SMTP_SECURE`, `SMTP_USER`, `SMTP_PASS` | Serveur d'envoi des emails (confirmation de compte, mot de passe oublié) |
| `MAIL_FROM` | Expéditeur des emails (vide = `SMTP_USER`) |

## Comptes de test
Aucun compte n'est fourni dans `database.sql` et aucun mot de passe n'est versionné. Pour la démo, créer après le déploiement deux comptes déjà confirmés :

| Compte | Contenu | Mot de passe |
|---|---|---|
| Compte A (démo) | Genres choisis, une dizaine de likes avec des notes, une playlist privée | Donné au jury le jour de la soutenance |
| Compte B | Second compte, pour montrer que les données de A sont invisibles | Donné au jury le jour de la soutenance |

## Structure du projet
```
*.php           pages (index, register, login, onboarding, swipe, likes, profil, amis, chat, accueil…)
api/            endpoints JSON (swipe, likes, notes, messages, playlists, extraits…)
includes/       connexion PDO, session et accès, CSRF, fonctions métier (likes, amis, Deezer, playlists…)
assets/css/     tokens.css (Design System), base.css, components.css, pages.css
assets/ts/      sources TypeScript ; assets/js/ : scripts compilés servis au navigateur
migrations/     mises à jour d'une base existante (001 à 014)
scripts/        import Deezer, années de sortie, lint
tests/          tests unitaires (run.php) et tests HTTP de non-régression (*.sh)
docs/           maquettes (screens/), rapports de bug (bugs/), cahier des charges d'origine, audit de sécurité, déploiement
database.sql    schéma complet + 28 titres de départ
```

## Base de données
20 tables, reliées par clés étrangères (sauf le cache) : `users`, `genres`, `user_genres`, `tracks`, `swipes`, `playlists`, `playlist_tracks`, `email_tokens`, `friendships`, `messages`, `message_reactions`, `streaks`, `api_cache`, `custom_playlists`, `custom_playlist_tracks`, `challenge_wins`, `listens`, `followed_artists`, `search_history`, `saved_albums`. Schéma, relations et règles d'accès : [`data-model.md`](data-model.md) ; règles métier dans [`PROJECT.md`](PROJECT.md#6-entités-métier-et-relations-mysql).

## Sécurité
- Mots de passe hachés (`password_hash` / `password_verify`), limite de 5 tentatives de connexion puis blocage 5 minutes
- Requêtes préparées PDO uniquement (anti-injection SQL)
- Échappement des sorties `htmlspecialchars` (anti-XSS), en-têtes HTTP de sécurité (CSP, anti-clickjacking) et jeton CSRF sur tous les POST
- Chaque lecture / modification / suppression filtrée par `$_SESSION['user_id']` côté serveur (équivalent de la RLS)
- Fichiers internes (`includes/`, `migrations/`, `scripts/`, `tests/`, `docs/`, `node_modules/`, `*.sql`, `*.md`, `*.json`, `*.sh`, `config*.php`) inaccessibles par URL (`.htaccess`, sous Apache)
- Aucun secret versionné (`config.local.php` dans `.gitignore`) ; erreurs PHP masquées en production (`APP_DEBUG`)
- Audit complet et plan de test à 2 comptes : [`docs/security-audit.md`](docs/security-audit.md)

## Déploiement
Vercel n'exécutant pas PHP + MySQL, l'application est déployée sur un hébergeur PHP 8 / MySQL : **PlanetHoster** (serveur LiteSpeed, HTTPS), à l'adresse https://vishnujan-paraneetharan.mds-melun.yt/MusicSwipe/. Procédure, piège de `APP_URL` et tests en production : [`docs/DEPLOY.md`](docs/DEPLOY.md).

En local, ajouter `define('APP_DEBUG', true);` dans `config.local.php` pour voir les erreurs PHP à l'écran (sinon elles vont uniquement dans les logs).

## Documentation du projet
| Fichier | Contenu |
|---|---|
| [`PROJECT.md`](PROJECT.md) | Problème, persona, MVP MoSCoW, hors périmètre, entités, user flow, user stories |
| [`DESIGN.md`](DESIGN.md) | Tokens CSS, composants, états d'écran, accessibilité, maquettes |
| [`AGENTS.md`](AGENTS.md) / [`CLAUDE.md`](CLAUDE.md) | Règles techniques, sécurité, workflow Git et agent, tickets |
| [`AI-LOG.md`](AI-LOG.md) | Journal des décisions prises avec l'IA |
| [`docs/security-audit.md`](docs/security-audit.md) | Audit de sécurité et plan de test à 2 comptes |
| [`recette.md`](recette.md) | Recette : scénarios tirés des critères d'acceptation, cas limites, anomalies |
| [`docs/bugs/`](docs/bugs/) | Rapports de bug (reproduction, hypothèses, correction, vérification) |
| [`data-model.md`](data-model.md) | Modèle de données : tables, relations, règles d'accès |
| [`soutenance.md`](soutenance.md) | Plan de soutenance : démo, choix techniques, méthode IA, plan B |
| [`docs/DEPLOY.md`](docs/DEPLOY.md) | Procédure de déploiement |

## Limites connues
- **Mise à jour manuelle de la production :** pas de déploiement automatique à chaque push ni d'URL de preview par branche (hébergement PHP classique) ; chaque branche est vérifiée en local avant fusion, puis les fichiers sont envoyés sur PlanetHoster.
- **Limites de tentatives en session :** connexion, codes amis et imports Deezer sont comptés dans la session : une nouvelle connexion remet le compteur à zéro. Piste : une table des tentatives en base.
- **Hors ligne sur un appareil partagé :** dans l'application installée, les copies de « Mes likes » restent lisibles si on la ferme sans se déconnecter.
- **Dépendance à Deezer :** si Deezer est lent ou refuse une requête, la recherche et certaines pages affichent un message d'erreur ; le catalogue déjà en base reste utilisable.
- **TypeScript partiellement strict :** `strictNullChecks` et `noImplicitAny` sont désactivés (environ 1 100 erreurs à corriger, script par script).
- Dette détaillée : [`docs/security-audit.md`](docs/security-audit.md) (§4 et §5.4) et anomalies restantes dans [`recette.md`](recette.md).

## Méthode IA
Le projet a été construit avec Claude Code, piloté par des fichiers de contexte : [`PROJECT.md`](PROJECT.md) (quoi et pourquoi), [`DESIGN.md`](DESIGN.md) (interface), [`AGENTS.md`](AGENTS.md) (règles techniques, sécurité, workflow). Chaque ticket suit le même cycle : plan proposé puis validé, une branche, modifications minimales, vérifications (lint, tests, navigateur à 390 et 1440 px, test à 2 comptes), relecture du diff, commit en Conventional Commits. En séance 5, le code a aussi été relu par une seconde IA en rôle de relecteur ; ses 12 remarques ont été triées (corrigées, reportées ou rejetées). Trois sous-agents Claude Code rendent cette méthode réutilisable : [`code-reviewer`](.claude/agents/code-reviewer.md) (revue S1 à S4 en lecture seule), [`bug-fixer`](.claude/agents/bug-fixer.md) (reproduire, hypothèses, correction minimale, test de non-régression) et [`test-writer`](.claude/agents/test-writer.md) (tests tirés des critères d'acceptation, prouvés par la casse volontaire) ; mode d'emploi dans `AGENTS.md`. Les décisions, les propositions refusées et les vérifications sont consignées dans [`AI-LOG.md`](AI-LOG.md).

## Contexte
Projet réalisé dans le cadre du module « NoCode AI / Vibe Coding — De l'idée au MVP avec l'IA » (MDS B2), avec Claude Code comme agent de développement.
