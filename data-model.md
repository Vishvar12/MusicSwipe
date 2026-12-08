# data-model.md — MusicSwipe

> Fiche des données (séance 4), écrite à partir de [`database.sql`](database.sql) au 8 décembre 2026. C'est `database.sql` qui fait foi : en cas d'écart, corriger ce fichier.
> MySQL 8, moteur InnoDB, `utf8mb4`. Pas de Supabase : la « sécurité par ligne » (RLS) est faite en PHP, par un filtre sur le propriétaire dans chaque requête (règles d'`AGENTS.md`, section Sécurité).

## Tableaux

**Socle du MVP (US-01 à US-10)**
- `users` : un compte, créé à l'inscription. Il sert aussi de profil (pseudo, photo, réglages) : pas de table de profils à part.
- `genres` : catalogue partagé des genres musicaux.
- `user_genres` : genres préférés d'un utilisateur (plusieurs-à-plusieurs).
- `tracks` : catalogue partagé des morceaux (28 titres de départ, puis import Deezer).
- `swipes` : décisions j'aime / je passe d'un utilisateur sur un morceau.
- `playlists` : la playlist « Mes likes », une par compte, créée à l'inscription.
- `playlist_tracks` : morceaux de « Mes likes », avec la note personnelle (plusieurs-à-plusieurs).

**Ajouts après le MVP (T8 à T28)**
- `email_tokens` : liens de confirmation d'email et de mot de passe oublié.
- `friendships`, `messages`, `message_reactions`, `streaks` : amis, discussion à deux, réactions, flammes.
- `custom_playlists`, `custom_playlist_tracks` : playlists personnelles privées.
- `challenge_wins` : défis du jour réussis.
- `listens` : historique d'écoute privé.
- `followed_artists`, `saved_albums`, `search_history` : artistes suivis, albums enregistrés, recherches récentes.
- `api_cache` : réponses Deezer gardées en cache (aucune donnée personnelle).

## Colonnes

| Table | Colonnes (type, contrainte) |
|---|---|
| `users` | `id` (entier, auto) · `email` (texte 255, unique, obligatoire) · `password_hash` (texte, haché par `password_hash`) · `pseudo` (texte 100, obligatoire) · `avatar_url` (texte, facultatif, chemin généré par le serveur) · `created_at` · `email_verified_at` (date, vide tant que l'email n'est pas confirmé) · `session_version` (entier, change pour déconnecter les autres appareils) · `friend_code` (texte 16, unique) · `share_taste`, `share_listening` (oui/non, « non » par défaut) · `theme` (texte, « rose » par défaut) |
| `genres` | `id` · `name` (texte 50, unique) · `deezer_genre_id` (entier, facultatif) |
| `user_genres` | `user_id` · `genre_id` — clé primaire sur les deux (pas de doublon) |
| `tracks` | `id` · `title`, `artist` (texte 255, obligatoires) · `cover_url`, `preview_url` (adresses) · `genre_id` (obligatoire) · `created_at` · `deezer_id` (unique, facultatif) · `artist_id`, `album`, `album_id` (facultatifs) · `popularity` (entier, 0 par défaut) · `release_year` (année, facultative) |
| `swipes` | `id` · `user_id` · `track_id` · `action` (`like` ou `dislike`) · `is_super` (oui/non) · `created_at` — unique sur (`user_id`, `track_id`) |
| `playlists` | `id` · `user_id` · `name` (« Mes likes » par défaut) · `created_at` |
| `playlist_tracks` | `playlist_id` · `track_id` · `added_at` · `personal_note` (texte 255, facultatif) — clé primaire sur les deux |
| `email_tokens` | `id` · `user_id` · `purpose` (`verify` ou `reset`) · `token_hash` (empreinte SHA-256, unique : le jeton en clair n'est jamais stocké) · `created_at` · `expires_at` · `used_at` |
| `friendships` | `id` · `user_low`, `user_high` (les deux comptes, le plus petit identifiant d'abord) · `requested_by` · `status` (`pending`, `accepted`, `blocked`) · `blocked_by` · `created_at` — unique sur la paire |
| `messages` | `id` · `friendship_id` · `sender_id` · `body` (texte 500, facultatif) · `track_id` (son envoyé, facultatif) · `created_at` · `read_at` |
| `message_reactions` | `message_id` · `user_id` · `reaction` (liste blanche de 6 réactions) — une réaction par personne et par message |
| `streaks` | `friendship_id` (clé) · `count` · `best` · `last_day`, `low_day`, `high_day` (dates) |
| `custom_playlists` | `id` · `user_id` · `name` (texte 60) · `description` (texte 200) · `cover_track_id` (facultatif) · `created_at` |
| `custom_playlist_tracks` | `playlist_id` · `track_id` · `position` · `added_at` — clé primaire sur les deux |
| `challenge_wins` | `user_id` · `day` — un défi réussi par jour au plus |
| `listens` | `id` · `user_id` · `track_id` · `seconds` (3 à 30) · `listened_at` |
| `followed_artists` | `user_id` · `artist_id` (Deezer) · `name` · `picture` · `created_at` |
| `saved_albums` | `user_id` · `album_id` (Deezer) · `title` · `artist` · `cover` · `created_at` |
| `search_history` | `id` · `user_id` · `q` (texte 100) — unique sur (`user_id`, `q`) |
| `api_cache` | `cache_key` (empreinte de la requête) · `payload` (réponse JSON) · `expires_at` |

## Liens entre tableaux

- Un compte a **une** playlist « Mes likes » (`playlists.user_id` → `users`), des swipes, des genres préférés, des playlists privées, des écoutes, des artistes suivis, des albums et des recherches (`user_id` → `users`, suppression en cascade).
- Plusieurs-à-plusieurs, chacun par une table intermédiaire sans doublon : compte ↔ genre (`user_genres`), « Mes likes » ↔ morceau (`playlist_tracks`), playlist privée ↔ morceau (`custom_playlist_tracks`).
- Un morceau appartient à un genre (`tracks.genre_id` → `genres`, **RESTRICT** : on ne peut pas supprimer un genre qui a des morceaux).
- Une amitié relie deux comptes (`friendships.user_low` / `user_high` → `users`) ; ses messages et sa flamme en dépendent (cascade). Un message peut contenir un morceau (`messages.track_id` → `tracks`, mis à vide si le morceau disparaît).
- Supprimer un compte supprime toutes ses données personnelles (cascade sur chaque table).

## Règles métier

- Un morceau n'est proposé qu'une fois par compte (unique sur `swipes`) ; un like l'ajoute à « Mes likes ».
- Retirer un morceau de « Mes likes » efface la ligne de `playlist_tracks` (et sa note) mais garde le swipe : le morceau n'est pas reproposé et le taux de like ne change pas.
- Le dernier swipe s'annule une seule fois, dans la minute, et seulement s'il n'a pas changé depuis.
- Un super like par jour (`swipes.is_super`).
- Note personnelle : 255 caractères au plus. Message : 500 caractères. Playlists privées : 50 au plus, 300 titres chacune, nom de 60 caractères.
- Liens par email : confirmation valable 24 h, mot de passe oublié 1 h, à usage unique ; 1 envoi par minute et 5 par heure et par compte.
- Écoute comptée de 3 à 30 s, 20 par minute au plus. Messages : 30 par minute. Demandes d'ami en attente : 20 au plus.
- Imports de nouveaux titres Deezer : 60 par session et par tranche de 10 minutes.

## Règles d'accès (équivalent RLS)

L'utilisateur courant vient toujours de `$_SESSION['user_id']`, jamais du formulaire, de l'URL ou du corps JSON. Toute valeur passe par une requête préparée PDO.

| Table | Voir | Ajouter | Modifier | Supprimer |
|---|---|---|---|---|
| `users` | Ses propres données ; d'un ami accepté : pseudo et photo seulement | Inscription | Son pseudo, sa photo, ses réglages (`WHERE id = :uid`) | — |
| `genres`, `tracks` | Tout compte connecté (catalogue partagé) | Serveur seulement (import Deezer) | Serveur seulement | — |
| `user_genres` | Les siens | Les siens | — | Les siens |
| `swipes` | Les siens | Les siens | Le sien, par `like_track` | Le dernier, par annulation |
| `playlists`, `playlist_tracks` | Les siens (jointure `playlists.user_id = :uid`) | Les siens | Sa note (`rowCount()` vérifié : 404 sinon) | Les siens (`rowCount()` vérifié : 404 sinon) |
| `custom_playlists`, `custom_playlist_tracks` | Les siennes | Les siennes | Les siennes (propriétaire vérifié dans chaque fonction) | Les siennes |
| `friendships` | Celles où il est `user_low` ou `user_high` | Demande par code ami | Accepter, bloquer (seulement s'il fait partie de la paire) | Refuser, annuler, retirer, débloquer (même condition) |
| `messages`, `message_reactions`, `streaks` | Seulement dans une amitié acceptée dont il fait partie (sinon 404) | Idem ; réaction réservée au destinataire du son | — | — |
| `listens`, `search_history` | Les siens | Les siens (bornés) | — | Les siens (effacer l'historique) |
| `followed_artists`, `saved_albums` | Les siens | Les siens | — | Les siens |
| `challenge_wins` | Les siens | Serveur, quand le défi est réussi | — | Cascade |
| `email_tokens` | Personne (lu seulement par son empreinte) | Serveur | Serveur (`used_at`) | Cascade |
| `api_cache` | Serveur seulement | Serveur | Serveur | Serveur (entrées expirées) |

Partage entre amis : les likes, les matchs, la compatibilité et le mix à deux exigent une amitié acceptée **et** `share_taste = 1` chez les deux comptes ; l'écoute en ce moment exige `share_listening = 1` chez les deux. Ces deux réglages sont désactivés par défaut.

Vérification : plan de test à 2 comptes d'[`AGENTS.md`](AGENTS.md), [`recette.md`](recette.md) §4 et [`docs/security-audit.md`](docs/security-audit.md) §3 et §5.1.

## Points ouverts

- Les limites en session (tentatives de connexion, codes amis, imports Deezer) se remettent à zéro à la reconnexion : une table des tentatives serait plus solide.
- `tracks` ne dit pas qui a importé un morceau : un titre importé par un compte peut être proposé à tous dans le swipe.
- Pas de suppression de compte en libre-service : les cascades sont prêtes, l'écran n'existe pas.
