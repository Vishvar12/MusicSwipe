-- Migration 005 — Sons du jour et flammes (ticket T10)
-- À exécuter une seule fois dans phpMyAdmin sur une base créée avant ce ticket.

ALTER TABLE `messages`
  ADD COLUMN `track_id` int UNSIGNED NULL DEFAULT NULL AFTER `body`,
  ADD KEY `idx_messages_track` (`track_id`),
  ADD CONSTRAINT `fk_messages_track` FOREIGN KEY (`track_id`) REFERENCES `tracks` (`id`) ON DELETE SET NULL;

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
