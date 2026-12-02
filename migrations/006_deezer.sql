-- Migration 006 — Catalogue Deezer (ticket T11). À exécuter une seule fois sur une base créée avant ce ticket.
ALTER TABLE `tracks`
  ADD COLUMN `deezer_id` bigint UNSIGNED DEFAULT NULL,
  ADD COLUMN `artist_id` bigint UNSIGNED DEFAULT NULL,
  ADD COLUMN `album` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  ADD COLUMN `album_id` bigint UNSIGNED DEFAULT NULL,
  ADD COLUMN `popularity` int UNSIGNED NOT NULL DEFAULT 0,
  ADD UNIQUE KEY `deezer_id` (`deezer_id`),
  ADD KEY `idx_tracks_artist` (`artist_id`);

-- Réponses Deezer gardées quelque temps (aucune donnée personnelle)
CREATE TABLE `api_cache` (
  `cache_key` char(64) COLLATE utf8mb4_general_ci NOT NULL,
  `payload` mediumtext COLLATE utf8mb4_general_ci NOT NULL,
  `expires_at` datetime NOT NULL,
  PRIMARY KEY (`cache_key`),
  KEY `idx_api_cache_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `genres` (`name`) VALUES ('Autre');
