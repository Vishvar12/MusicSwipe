-- Migration 010 — Historique d'écoute privé (ticket T21). À exécuter une seule fois.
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
