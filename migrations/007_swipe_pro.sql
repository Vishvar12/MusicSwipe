-- Migration 007 — Super like et partage des goûts (ticket T12). À exécuter une seule fois.
ALTER TABLE `swipes` ADD COLUMN `is_super` tinyint UNSIGNED NOT NULL DEFAULT 0;
-- Désactivé par défaut : les goûts ne sont visibles des amis qu'après accord
ALTER TABLE `users` ADD COLUMN `share_taste` tinyint UNSIGNED NOT NULL DEFAULT 0;
