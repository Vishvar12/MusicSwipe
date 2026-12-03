<?php
/**
 * En-tête commun.
 * Variables attendues (optionnelles) avant l'include :
 *   $pageTitle (string)  titre de l'onglet
 *   $activeNav (?string) 'swipe' | 'likes' | 'profil' — null sur les pages publiques (pas de navigation)
 *   $lightMood (string)  intensité de la lumière du fond : 'calm' | 'normal' | 'vivid' (light.js)
 */
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/themes.php';
$theme = function_exists('current_user_id') ? user_theme($GLOBALS['pdo'], current_user_id()) : 'rose';

$pageTitle = $pageTitle ?? 'Accueil';
$activeNav = $activeNav ?? null;
$lightMood = $lightMood ?? 'normal';
?>
<!DOCTYPE html>
<html lang="fr" data-theme="<?= e($theme) ?>" data-light="<?= e($lightMood) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="MusicSwipe — swipe, découvre, crée ta playlist.">
    <title><?= e($pageTitle) ?> · MusicSwipe</title>
    <?php if (function_exists('csrf_token') && session_status() === PHP_SESSION_ACTIVE): ?>
        <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <?php endif; ?>
    <link rel="manifest" href="manifest.php">
    <link rel="icon" href="assets/img/icon-192.png" type="image/png">
    <link rel="apple-touch-icon" href="assets/img/icon-192.png">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="MusicSwipe">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Anybody:wdth,wght@50..150,100..900&amp;family=Instrument+Sans:wdth,wght@75..100,400..700&amp;display=swap">
    <link rel="stylesheet" href="<?= e(asset('assets/css/tokens.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/base.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/components.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/pages.css')) ?>">
    <script src="<?= e(asset('assets/js/boot.js')) ?>"></script>
    <script src="<?= e(asset('assets/js/sound.js')) ?>" defer></script>
    <script src="<?= e(asset('assets/js/light.js')) ?>" defer></script>
    <script src="<?= e(asset('assets/js/fx.js')) ?>" defer></script>
</head>
<body class="<?= $activeNav !== null ? 'has-nav' : '' ?>">
    <a class="skip-link" href="#contenu">Aller au contenu</a>
    <?php if ($activeNav !== null) {
        require __DIR__ . '/nav.php';
    } ?>
    <main id="contenu" class="page">
