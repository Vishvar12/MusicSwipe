-- Migration 003 — Mot de passe oublié et confirmation d'email
-- À exécuter une seule fois dans phpMyAdmin (onglet SQL) sur une base créée avant cette évolution.
-- Une installation neuve via database.sql contient déjà ces éléments.

ALTER TABLE `users`
  ADD COLUMN `email_verified_at` DATETIME NULL DEFAULT NULL AFTER `created_at`,
  ADD COLUMN `session_version` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `email_verified_at`;

-- Les comptes déjà existants sont considérés comme confirmés
UPDATE `users` SET `email_verified_at` = NOW();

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
