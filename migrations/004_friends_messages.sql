-- Migration 004 — Amis et messages (ticket T9)
-- À exécuter une seule fois dans phpMyAdmin sur une base créée avant ce ticket.

ALTER TABLE `users`
  ADD COLUMN `friend_code` VARCHAR(16) COLLATE utf8mb4_general_ci NULL DEFAULT NULL,
  ADD UNIQUE KEY `friend_code` (`friend_code`);

-- Une seule ligne par paire : user_low < user_high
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
  `created_at` datetime NOT NULL,
  `read_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_messages_thread` (`friendship_id`,`id`),
  KEY `idx_messages_sender` (`sender_id`,`created_at`),
  CONSTRAINT `fk_messages_friendship` FOREIGN KEY (`friendship_id`) REFERENCES `friendships` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_messages_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
