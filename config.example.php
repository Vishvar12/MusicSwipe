<?php
// Dupliquez ce fichier en "config.local.php" et mettez vos vrais identifiants.
// Ne mettez JAMAIS vos vrais mots de passe ici.

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '8889');      // MAMP utilise souvent 8889 (ou 3306 selon vos réglages)
define('DB_NAME', 'musicswipe');
define('DB_USER', 'root');
define('DB_PASS', 'root');      // Sur MAMP par défaut : 'root' (sur XAMPP : '')

// true en local uniquement : affiche les erreurs PHP à l'écran.
// En production : false (les erreurs vont dans les logs, jamais à l'écran). Valeur par défaut si absent : false.
define('APP_DEBUG', true);

// --- Envoi des emails (confirmation de compte, mot de passe oublié) ---
// Adresse publique du site, sans « / » final : sert à construire les liens des emails.
define('APP_URL', 'http://localhost:8888/MusicSwipe');

// Gmail : utiliser un « mot de passe d'application » Google, jamais le mot de passe du compte.
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_SECURE', 'tls');   // 'tls' (port 587), 'ssl' (port 465) ; '' uniquement pour un serveur de test local
define('SMTP_USER', '');        // ex. mon.adresse@gmail.com
define('SMTP_PASS', '');        // mot de passe d'application (16 caractères)
define('MAIL_FROM', '');        // vide = SMTP_USER
