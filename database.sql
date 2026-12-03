-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : localhost:8889
-- Généré le : jeu. 26 nov. 2026 à 18:09
-- Version du serveur : 8.0.40
-- Version de PHP : 8.3.14

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `musicswipe`
--

-- --------------------------------------------------------

--
-- Structure de la table `genres`
--

CREATE TABLE `genres` (
  `id` int UNSIGNED NOT NULL,
  `name` varchar(50) COLLATE utf8mb4_general_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `genres`
--

INSERT INTO `genres` (`id`, `name`) VALUES
(7, 'Afro'),
(8, 'Classique'),
(5, 'Électro'),
(9, 'Indie'),
(6, 'Jazz'),
(1, 'Pop'),
(3, 'R&B'),
(2, 'Rap'),
(10, 'Reggaeton'),
(4, 'Rock');

-- --------------------------------------------------------

--
-- Structure de la table `playlists`
--

CREATE TABLE `playlists` (
  `id` int UNSIGNED NOT NULL,
  `user_id` int UNSIGNED NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Mes likes',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `playlist_tracks`
--

CREATE TABLE `playlist_tracks` (
  `playlist_id` int UNSIGNED NOT NULL,
  `track_id` int UNSIGNED NOT NULL,
  `added_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `personal_note` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `swipes`
--

CREATE TABLE `swipes` (
  `id` int UNSIGNED NOT NULL,
  `user_id` int UNSIGNED NOT NULL,
  `track_id` int UNSIGNED NOT NULL,
  `action` enum('like','dislike') COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `is_super` tinyint UNSIGNED NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `tracks`
--

CREATE TABLE `tracks` (
  `id` int UNSIGNED NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `artist` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `cover_url` varchar(500) COLLATE utf8mb4_general_ci NOT NULL,
  `preview_url` varchar(500) COLLATE utf8mb4_general_ci NOT NULL,
  `genre_id` int UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `deezer_id` bigint UNSIGNED DEFAULT NULL,
  `artist_id` bigint UNSIGNED DEFAULT NULL,
  `album` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `album_id` bigint UNSIGNED DEFAULT NULL,
  `popularity` int UNSIGNED NOT NULL DEFAULT 0,
  `release_year` smallint UNSIGNED DEFAULT NULL,
  KEY `idx_tracks_year` (`release_year`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `tracks`
--

INSERT INTO `tracks` (`id`, `title`, `artist`, `cover_url`, `preview_url`, `genre_id`, `created_at`) VALUES
(1, 'Midnight City', 'M83', 'https://picsum.photos/seed/m83/500/500', 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-1.mp3', 5, '2026-11-26 18:09:02'),
(2, 'Blinding Lights', 'The Weeknd', 'https://picsum.photos/seed/weeknd/500/500', 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-2.mp3', 1, '2026-11-26 18:09:02'),
(3, 'Nikes', 'Frank Ocean', 'https://picsum.photos/seed/frank/500/500', 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-3.mp3', 3, '2026-11-26 18:09:02'),
(4, 'Do I Wanna Know?', 'Arctic Monkeys', 'https://picsum.photos/seed/arctic/500/500', 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-4.mp3', 4, '2026-11-26 18:09:02'),
(5, 'Essence', 'Wizkid ft. Tems', 'https://picsum.photos/seed/wizkid/500/500', 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-5.mp3', 7, '2026-11-26 18:09:02'),
(6, 'Les Étoiles Vagabondes', 'Nekfeu', 'https://picsum.photos/seed/nekfeu/500/500', 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-6.mp3', 2, '2026-11-26 18:09:02'),
(7, 'Take Five', 'Dave Brubeck', 'https://picsum.photos/seed/brubeck/500/500', 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-7.mp3', 6, '2026-11-26 18:09:02'),
(8, 'The Less I Know The Better', 'Tame Impala', 'https://picsum.photos/seed/tame/500/500', 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-8.mp3', 9, '2026-11-26 18:09:02'),
(9, 'Save Your Tears', 'The Weeknd', 'https://picsum.photos/seed/weeknd2/500/500', 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-9.mp3', 1, '2026-11-26 21:30:00'),
(10, 'Levitating', 'Dua Lipa', 'https://picsum.photos/seed/dualipa/500/500', 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-10.mp3', 1, '2026-11-26 21:30:00'),
(11, 'HUMBLE.', 'Kendrick Lamar', 'https://picsum.photos/seed/kendrick/500/500', 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-11.mp3', 2, '2026-11-26 21:30:00'),
(12, 'Bolide allemand', 'SDM', 'https://picsum.photos/seed/sdm/500/500', 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-12.mp3', 2, '2026-11-26 21:30:00'),
(13, 'Kiss of Life', 'Sade', 'https://picsum.photos/seed/sade/500/500', 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-13.mp3', 3, '2026-11-26 21:30:00'),
(14, 'Thinkin Bout You', 'Frank Ocean', 'https://picsum.photos/seed/frank2/500/500', 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-14.mp3', 3, '2026-11-26 21:30:00'),
(15, 'Seven Nation Army', 'The White Stripes', 'https://picsum.photos/seed/stripes/500/500', 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-15.mp3', 4, '2026-11-26 21:30:00'),
(16, 'Mr. Brightside', 'The Killers', 'https://picsum.photos/seed/killers/500/500', 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-16.mp3', 4, '2026-11-26 21:30:00'),
(17, 'One More Time', 'Daft Punk', 'https://picsum.photos/seed/daftpunk/500/500', 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-17.mp3', 5, '2026-11-26 21:30:00'),
(18, 'Opus', 'Eric Prydz', 'https://picsum.photos/seed/prydz/500/500', 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-1.mp3', 5, '2026-11-26 21:30:00'),
(19, 'So What', 'Miles Davis', 'https://picsum.photos/seed/miles/500/500', 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-2.mp3', 6, '2026-11-26 21:30:00'),
(20, 'Feeling Good', 'Nina Simone', 'https://picsum.photos/seed/nina/500/500', 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-3.mp3', 6, '2026-11-26 21:30:00'),
(21, 'Calm Down', 'Rema', 'https://picsum.photos/seed/rema/500/500', 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-4.mp3', 7, '2026-11-26 21:30:00'),
(22, 'Ye', 'Burna Boy', 'https://picsum.photos/seed/burna/500/500', 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-5.mp3', 7, '2026-11-26 21:30:00'),
(23, 'Clair de lune', 'Claude Debussy', 'https://picsum.photos/seed/debussy/500/500', 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-6.mp3', 8, '2026-11-26 21:30:00'),
(24, 'Les Quatre Saisons : Printemps', 'Antonio Vivaldi', 'https://picsum.photos/seed/vivaldi/500/500', 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-7.mp3', 8, '2026-11-26 21:30:00'),
(25, 'Space Song', 'Beach House', 'https://picsum.photos/seed/beachhouse/500/500', 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-8.mp3', 9, '2026-11-26 21:30:00'),
(26, 'Notion', 'The Rare Occasions', 'https://picsum.photos/seed/rare/500/500', 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-9.mp3', 9, '2026-11-26 21:30:00'),
(27, 'Despacito', 'Luis Fonsi', 'https://picsum.photos/seed/fonsi/500/500', 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-10.mp3', 10, '2026-11-26 21:30:00'),
(28, 'Tusa', 'Karol G', 'https://picsum.photos/seed/karolg/500/500', 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-11.mp3', 10, '2026-11-26 21:30:00');

-- --------------------------------------------------------

--
-- Structure de la table `users`
--

CREATE TABLE `users` (
  `id` int UNSIGNED NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `pseudo` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `avatar_url` varchar(500) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `email_verified_at` datetime DEFAULT NULL,
  `session_version` int UNSIGNED NOT NULL DEFAULT '0',
  `friend_code` varchar(16) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `share_taste` tinyint UNSIGNED NOT NULL DEFAULT '0',
  `share_listening` tinyint UNSIGNED NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `user_genres`
--

CREATE TABLE `user_genres` (
  `user_id` int UNSIGNED NOT NULL,
  `genre_id` int UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `genres`
--
ALTER TABLE `genres`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Index pour la table `playlists`
--
ALTER TABLE `playlists`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_playlists_user` (`user_id`);

--
-- Index pour la table `playlist_tracks`
--
ALTER TABLE `playlist_tracks`
  ADD PRIMARY KEY (`playlist_id`,`track_id`),
  ADD KEY `fk_playlist_tracks_track` (`track_id`);

--
-- Index pour la table `swipes`
--
ALTER TABLE `swipes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_user_track_swipe` (`user_id`,`track_id`),
  ADD KEY `fk_swipes_track` (`track_id`);

--
-- Index pour la table `tracks`
--
ALTER TABLE `tracks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_tracks_genre` (`genre_id`),
  ADD UNIQUE KEY `deezer_id` (`deezer_id`),
  ADD KEY `idx_tracks_artist` (`artist_id`);

--
-- Index pour la table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `friend_code` (`friend_code`);

--
-- Index pour la table `user_genres`
--
ALTER TABLE `user_genres`
  ADD PRIMARY KEY (`user_id`,`genre_id`),
  ADD KEY `fk_user_genres_genre` (`genre_id`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `genres`
--
ALTER TABLE `genres`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT pour la table `playlists`
--
ALTER TABLE `playlists`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `swipes`
--
ALTER TABLE `swipes`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `tracks`
--
ALTER TABLE `tracks`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT pour la table `users`
--
ALTER TABLE `users`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `playlists`
--
ALTER TABLE `playlists`
  ADD CONSTRAINT `fk_playlists_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `playlist_tracks`
--
ALTER TABLE `playlist_tracks`
  ADD CONSTRAINT `fk_playlist_tracks_playlist` FOREIGN KEY (`playlist_id`) REFERENCES `playlists` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_playlist_tracks_track` FOREIGN KEY (`track_id`) REFERENCES `tracks` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `swipes`
--
ALTER TABLE `swipes`
  ADD CONSTRAINT `fk_swipes_track` FOREIGN KEY (`track_id`) REFERENCES `tracks` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_swipes_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `tracks`
--
ALTER TABLE `tracks`
  ADD CONSTRAINT `fk_tracks_genre` FOREIGN KEY (`genre_id`) REFERENCES `genres` (`id`) ON DELETE RESTRICT;

--
-- Contraintes pour la table `user_genres`
--
ALTER TABLE `user_genres`
  ADD CONSTRAINT `fk_user_genres_genre` FOREIGN KEY (`genre_id`) REFERENCES `genres` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_user_genres_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Structure de la table `email_tokens` (confirmation d'email, mot de passe oublié)
--
CREATE TABLE `email_tokens` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` int UNSIGNED NOT NULL,
  `purpose` enum('verify','reset') COLLATE utf8mb4_general_ci NOT NULL,
  `token_hash` char(64) COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` datetime NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `token_hash` (`token_hash`),
  KEY `idx_email_tokens_user` (`user_id`,`purpose`,`created_at`),
  CONSTRAINT `fk_email_tokens_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Amis et messages
--
CREATE TABLE `friendships` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_low` int UNSIGNED NOT NULL,
  `user_high` int UNSIGNED NOT NULL,
  `requested_by` int UNSIGNED NOT NULL,
  `status` enum('pending','accepted','blocked') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'pending',
  `blocked_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pair` (`user_low`,`user_high`),
  KEY `idx_friendships_high` (`user_high`),
  KEY `idx_friendships_requested` (`requested_by`),
  KEY `idx_friendships_blocked` (`blocked_by`),
  CONSTRAINT `fk_friendships_low` FOREIGN KEY (`user_low`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_friendships_high` FOREIGN KEY (`user_high`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_friendships_requested` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_friendships_blocked` FOREIGN KEY (`blocked_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `messages` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `friendship_id` int UNSIGNED NOT NULL,
  `sender_id` int UNSIGNED NOT NULL,
  `body` varchar(500) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `track_id` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `read_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_messages_thread` (`friendship_id`,`id`),
  KEY `idx_messages_sender` (`sender_id`,`created_at`),
  KEY `idx_messages_track` (`track_id`),
  CONSTRAINT `fk_messages_track` FOREIGN KEY (`track_id`) REFERENCES `tracks` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_messages_friendship` FOREIGN KEY (`friendship_id`) REFERENCES `friendships` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_messages_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Une réaction par personne à un son reçu
CREATE TABLE `message_reactions` (
  `message_id` int UNSIGNED NOT NULL,
  `user_id` int UNSIGNED NOT NULL,
  `reaction` varchar(10) COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`message_id`,`user_id`),
  KEY `idx_reactions_user` (`user_id`),
  CONSTRAINT `fk_reactions_message` FOREIGN KEY (`message_id`) REFERENCES `messages` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reactions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- low_day / high_day : dernier jour (heure de Paris) où chaque ami a envoyé un son
CREATE TABLE `streaks` (
  `friendship_id` int UNSIGNED NOT NULL,
  `count` int UNSIGNED NOT NULL DEFAULT 0,
  `best` int UNSIGNED NOT NULL DEFAULT 0,
  `last_day` date DEFAULT NULL,
  `low_day` date DEFAULT NULL,
  `high_day` date DEFAULT NULL,
  PRIMARY KEY (`friendship_id`),
  CONSTRAINT `fk_streaks_friendship` FOREIGN KEY (`friendship_id`) REFERENCES `friendships` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Réponses Deezer gardées quelque temps (aucune donnée personnelle)
CREATE TABLE `api_cache` (
  `cache_key` char(64) COLLATE utf8mb4_general_ci NOT NULL,
  `payload` mediumtext COLLATE utf8mb4_general_ci NOT NULL,
  `expires_at` datetime NOT NULL,
  PRIMARY KEY (`cache_key`),
  KEY `idx_api_cache_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `genres` (`name`) VALUES ('Autre');

ALTER TABLE `genres` ADD COLUMN `deezer_genre_id` int UNSIGNED DEFAULT NULL;
INSERT IGNORE INTO `genres` (`name`) VALUES
('Alternative'), ('Blues'), ('Chanson française'), ('Country'), ('Dance'), ('Films & jeux vidéo'), ('Folk'), ('Metal'),
('Musique arabe'), ('Musique asiatique'), ('Musique brésilienne'), ('Musique indienne'), ('Reggae'), ('Soul & Funk');
UPDATE `genres` SET `deezer_genre_id` = CASE `name`
  WHEN 'Pop' THEN 132 WHEN 'Rap' THEN 116 WHEN 'R&B' THEN 165 WHEN 'Rock' THEN 152 WHEN 'Électro' THEN 106 WHEN 'Jazz' THEN 129
  WHEN 'Afro' THEN 2 WHEN 'Classique' THEN 98 WHEN 'Reggaeton' THEN 197 WHEN 'Alternative' THEN 85 WHEN 'Blues' THEN 153
  WHEN 'Chanson française' THEN 52 WHEN 'Country' THEN 84 WHEN 'Dance' THEN 113 WHEN 'Films & jeux vidéo' THEN 173
  WHEN 'Folk' THEN 466 WHEN 'Metal' THEN 464 WHEN 'Musique arabe' THEN 12 WHEN 'Musique asiatique' THEN 16
  WHEN 'Musique brésilienne' THEN 75 WHEN 'Musique indienne' THEN 81 WHEN 'Reggae' THEN 144 WHEN 'Soul & Funk' THEN 169 END;
ALTER TABLE `users` ADD COLUMN `theme` varchar(20) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'rose';

-- Séparées de « Mes likes » : elles n'influencent ni les statistiques ni les matchs
CREATE TABLE `custom_playlists` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` int UNSIGNED NOT NULL,
  `name` varchar(60) COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_custom_playlists_user` (`user_id`),
  CONSTRAINT `fk_custom_playlists_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `custom_playlist_tracks` (
  `playlist_id` int UNSIGNED NOT NULL,
  `track_id` int UNSIGNED NOT NULL,
  `added_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`playlist_id`,`track_id`),
  KEY `idx_custom_playlist_tracks_track` (`track_id`),
  CONSTRAINT `fk_cpt_playlist` FOREIGN KEY (`playlist_id`) REFERENCES `custom_playlists` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cpt_track` FOREIGN KEY (`track_id`) REFERENCES `tracks` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Défis réussis : un par jour au maximum
CREATE TABLE `challenge_wins` (
  `user_id` int UNSIGNED NOT NULL,
  `day` date NOT NULL,
  PRIMARY KEY (`user_id`,`day`),
  CONSTRAINT `fk_challenge_wins_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `listens` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` int UNSIGNED NOT NULL,
  `track_id` int UNSIGNED NOT NULL,
  `seconds` tinyint UNSIGNED NOT NULL,
  `listened_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_listens_user_date` (`user_id`,`listened_at`),
  KEY `idx_listens_track` (`track_id`),
  CONSTRAINT `fk_listens_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_listens_track` FOREIGN KEY (`track_id`) REFERENCES `tracks` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `followed_artists` (
  `user_id` int UNSIGNED NOT NULL,
  `artist_id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `picture` varchar(500) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`,`artist_id`),
  CONSTRAINT `fk_followed_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `search_history` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` int UNSIGNED NOT NULL,
  `q` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_search_user_q` (`user_id`,`q`),
  CONSTRAINT `fk_search_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `saved_albums` (
  `user_id` int UNSIGNED NOT NULL,
  `album_id` bigint UNSIGNED NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `artist` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `cover` varchar(500) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`,`album_id`),
  CONSTRAINT `fk_saved_albums_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `custom_playlists`
  ADD COLUMN `description` varchar(200) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  ADD COLUMN `cover_track_id` int UNSIGNED DEFAULT NULL,
  ADD CONSTRAINT `fk_custom_playlists_cover` FOREIGN KEY (`cover_track_id`) REFERENCES `tracks` (`id`) ON DELETE SET NULL;

ALTER TABLE `custom_playlist_tracks` ADD COLUMN `position` int UNSIGNED NOT NULL DEFAULT 0;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
