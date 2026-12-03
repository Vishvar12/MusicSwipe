-- Migration 013 — Année de sortie (ticket T26). À exécuter une seule fois, puis lancer scripts/fill_years.php.
ALTER TABLE `tracks` ADD COLUMN `release_year` smallint UNSIGNED DEFAULT NULL, ADD KEY `idx_tracks_year` (`release_year`);
