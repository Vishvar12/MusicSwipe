<?php
/**
 * Navigation des pages privées.
 * - Mobile (< 1024 px) : pastille de verre flottante en bas.
 * - Desktop (≥ 1024 px) : pastille de verre en haut, logo à gauche et déconnexion à droite.
 * L'onglet actif est signalé par aria-current, un texte en gras et un indicateur (pas seulement la couleur).
 */
$navItems = [
    'accueil' => ['href' => 'accueil.php', 'label' => 'Accueil', 'icon' => 'home'],
    'swipe'  => ['href' => 'swipe.php',  'label' => 'Découvrir', 'icon' => 'cards'],
    'likes'  => ['href' => 'likes.php',  'label' => 'Mes likes', 'icon' => 'heart'],
    'amis'   => ['href' => 'amis.php',   'label' => 'Amis',      'icon' => 'users'],
    'profil' => ['href' => 'profil.php', 'label' => 'Profil',    'icon' => 'user'],
];

require_once __DIR__ . '/friends.php';
$friendAlerts = 0;
try {
    $friendAlerts = count_friend_alerts($GLOBALS['pdo'], (int) current_user_id());
} catch (PDOException $e) {
    error_log('MusicSwipe nav : ' . $e->getMessage());
}
$navBadge = static fn (string $key): string => $key === 'amis' && $friendAlerts > 0
    ? '<span class="count-badge">' . ($friendAlerts > 99 ? '99+' : $friendAlerts) . '<span class="visually-hidden"> nouveautés</span></span>'
    : '';
?>
<header class="site-header">
    <a class="logo" href="accueil.php">
        <span class="logo__mark"><?= icon('logo', 24) ?></span>
        <span class="logo__text">MusicSwipe</span>
    </a>
    <nav class="site-header__nav" aria-label="Navigation principale">
        <?php foreach ($navItems as $key => $item): ?>
            <a class="nav-link<?= $key === $activeNav ? ' is-active' : '' ?>" href="<?= e($item['href']) ?>"
               <?= $key === $activeNav ? 'aria-current="page"' : '' ?>>
                <?= icon($item['icon'], 20) ?>
                <span><?= e($item['label']) ?></span><?= $navBadge($key) ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <form class="site-header__logout" action="logout.php" method="post">
        <?= csrf_field() ?>
        <button class="btn btn--ghost btn--sm" type="submit">
            <?= icon('logout', 18) ?>
            <span>Se déconnecter</span>
        </button>
    </form>
</header>

<nav class="tabbar" aria-label="Navigation principale (mobile)">
    <?php foreach ($navItems as $key => $item): ?>
        <a class="tabbar__item<?= $key === $activeNav ? ' is-active' : '' ?>" href="<?= e($item['href']) ?>"
           <?= $key === $activeNav ? 'aria-current="page"' : '' ?>>
            <?= icon($item['icon'], 22) ?>
            <span><?= e($item['label']) ?></span><?= $navBadge($key) ?>
        </a>
    <?php endforeach; ?>
</nav>
