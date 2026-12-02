-- Migration 009 — Playlists privées, thème et défi du jour (ticket T18). À exécuter une seule fois.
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
