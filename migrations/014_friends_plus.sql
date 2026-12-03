-- Migration 014 — Écoute en ce moment (désactivée par défaut) et réactions aux sons reçus (ticket T28). À exécuter une seule fois.
ALTER TABLE `users` ADD COLUMN `share_listening` tinyint UNSIGNED NOT NULL DEFAULT 0;
CREATE TABLE `message_reactions` (
  `message_id` int UNSIGNED NOT NULL,
  `user_id` int UNSIGNED NOT NULL,
  `reaction` varchar(10) COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`message_id`,`user_id`),
  KEY `idx_reactions_user` (`user_id`),
  CONSTRAINT `fk_reactions_message` FOREIGN KEY (`message_id`) REFERENCES `messages` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reactions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
