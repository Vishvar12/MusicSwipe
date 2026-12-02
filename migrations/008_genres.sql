-- Migration 008 — Nouveaux genres (ticket T15). À exécuter une seule fois, puis : php scripts/import_deezer.php
ALTER TABLE `genres` ADD COLUMN `deezer_genre_id` int UNSIGNED DEFAULT NULL;
INSERT IGNORE INTO `genres` (`name`) VALUES
('Alternative'), ('Blues'), ('Chanson française'), ('Country'), ('Dance'), ('Films & jeux vidéo'), ('Folk'), ('Metal'),
('Musique arabe'), ('Musique asiatique'), ('Musique brésilienne'), ('Musique indienne'), ('Reggae'), ('Soul & Funk');
UPDATE `genres` SET `deezer_genre_id` = CASE `name`
  WHEN 'Pop' THEN 132 WHEN 'Rap' THEN 116 WHEN 'R&B' THEN 165 WHEN 'Rock' THEN 152 WHEN 'Électro' THEN 106 WHEN 'Jazz' THEN 129
  WHEN 'Afro' THEN 2 WHEN 'Classique' THEN 98 WHEN 'Reggaeton' THEN 197 WHEN 'Alternative' THEN 85 WHEN 'Blues' THEN 153
  WHEN 'Chanson française' THEN 52 WHEN 'Country' THEN 84 WHEN 'Dance' THEN 113 WHEN 'Films & jeux vidéo' THEN 173
  WHEN 'Folk' THEN 466 WHEN 'Metal' THEN 464 WHEN 'Musique arabe' THEN 12 WHEN 'Musique asiatique' THEN 16
  WHEN 'Musique brésilienne' THEN 75 WHEN 'Musique indienne' THEN 81 WHEN 'Reggae' THEN 144 WHEN 'Soul & Funk' THEN 169 END;
