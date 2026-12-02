-- Migration 012 — Albums enregistrés, description, couverture et ordre des playlists (ticket T23). À exécuter une seule fois.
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
