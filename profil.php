<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/genres.php';
require __DIR__ . '/includes/stats.php';
require_once __DIR__ . '/includes/avatar.php';
require_once __DIR__ . '/includes/wrapped.php';
require_once __DIR__ . '/includes/themes.php';

$userId = require_login();

$errors = [];
$pseudo = (string) ($_SESSION['pseudo'] ?? '');
$selected = [];

// --- Modification du profil (US-10) : identité tirée de la session uniquement ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? 'profile';

    // Photo de profil : formulaire séparé du pseudo et des genres
    if ($action === 'listening') {
        try {
            $stmt = $pdo->prepare('UPDATE users SET share_listening = :share WHERE id = :uid');
            $stmt->execute(['share' => ($_POST['share'] ?? '') === '1' ? 1 : 0, 'uid' => $userId]);
            $_SESSION['flash'] = ($_POST['share'] ?? '') === '1' ? 'Écoute en ce moment activée' : 'Écoute en ce moment désactivée';
            redirect('profil.php');
        } catch (PDOException $e) {
            error_log('MusicSwipe écoute en ce moment : ' . $e->getMessage());
            $errors['form'] = 'Une erreur est survenue. Réessaie dans un instant.';
        }
    }
    if ($action === 'share') {
        try {
            $stmt = $pdo->prepare('UPDATE users SET share_taste = :share WHERE id = :uid');
            $stmt->execute(['share' => ($_POST['share'] ?? '') === '1' ? 1 : 0, 'uid' => $userId]);
            $_SESSION['flash'] = ($_POST['share'] ?? '') === '1' ? 'Tes amis peuvent voir tes goûts' : 'Tes goûts sont privés';
            redirect('profil.php');
        } catch (PDOException $e) {
            error_log('MusicSwipe partage : ' . $e->getMessage());
            $errors['form'] = 'Une erreur est survenue. Réessaie dans un instant.';
        }
    }

    if ($action === 'theme') {
        $theme = is_string($_POST['theme'] ?? null) && isset(THEMES[$_POST['theme']]) ? $_POST['theme'] : null;
        try {
            if ($theme !== null) {
                $stmt = $pdo->prepare('UPDATE users SET theme = :theme WHERE id = :uid');
                $stmt->execute(['theme' => $theme, 'uid' => $userId]);
                $_SESSION['flash'] = 'Thème ' . THEMES[$theme] . ' activé';
            }
            redirect('profil.php');
        } catch (PDOException $e) {
            error_log('MusicSwipe thème : ' . $e->getMessage());
            $errors['form'] = 'Une erreur est survenue. Réessaie dans un instant.';
        }
    }

    if ($action === 'avatar' || $action === 'avatar_delete') {
        try {
            if ($action === 'avatar') {
                $errors['avatar'] = save_avatar($pdo, $userId, $_FILES['avatar'] ?? null);
                $done = 'Photo de profil mise à jour';
            } else {
                delete_avatar($pdo, $userId);
                $done = 'Photo de profil supprimée';
            }
            if (!isset($errors['avatar'])) {
                $_SESSION['flash'] = $done;
                redirect('profil.php');
            }
        } catch (PDOException $e) {
            error_log('MusicSwipe avatar : ' . $e->getMessage());
            $errors['avatar'] = 'Une erreur est survenue. Réessaie dans un instant.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'profile') {
    $pseudo = is_string($_POST['pseudo'] ?? null) ? trim($_POST['pseudo']) : '';
    $selected = filter_valid_genre_ids($pdo, $_POST['genres'] ?? []);

    $length = mb_strlen($pseudo);
    if ($length < 2 || $length > 30) {
        $errors['pseudo'] = 'Le pseudo doit contenir entre 2 et 30 caractères.';
    }
    if ($selected === []) {
        $errors['genres'] = 'Choisis au moins un genre.';
    }

    if (!$errors) {
        try {
            // Pseudo + genres : tout ou rien
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('UPDATE users SET pseudo = :pseudo WHERE id = :uid');
            $stmt->execute(['pseudo' => $pseudo, 'uid' => $userId]);
            save_user_genres($pdo, $userId, $selected);
            $pdo->commit();

            $_SESSION['pseudo'] = $pseudo;
            $_SESSION['flash'] = 'Profil mis à jour';
            redirect('profil.php'); // Post/Redirect/Get : un rechargement ne renvoie pas le formulaire
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('MusicSwipe profil : ' . $e->getMessage());
            $errors['form'] = 'Une erreur est survenue. Réessaie dans un instant.';
        }
    }
}

// --- Lecture du dashboard (US-09) ---
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$stats = $progress = null;
$genres = [];
$loadError = false;
$avatarUrl = null;
$shareTaste = $shareListening = false;
try {
    $stats = get_user_stats($pdo, $userId);
    $progress = get_progress($pdo, $userId);
    $genres = get_choosable_genres($pdo);
    $avatarUrl = get_avatar_url($pdo, $userId);
    $stmt = $pdo->prepare('SELECT share_taste, share_listening FROM users WHERE id = :uid');
    $stmt->execute(['uid' => $userId]);
    [$shareTaste, $shareListening] = array_map('boolval', $stmt->fetch(PDO::FETCH_NUM));
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $action !== 'profile') {
        $selected = get_user_genre_ids($pdo, $userId);
    }
} catch (PDOException $e) {
    error_log('MusicSwipe profil (lecture) : ' . $e->getMessage());
    $loadError = true;
}

$displayPseudo = (string) ($_SESSION['pseudo'] ?? '');

$pageTitle = 'Profil';
$activeNav = 'profil';
$pageScripts = ['assets/js/avatar.js', 'assets/js/onboarding.js', 'assets/js/forms.js'];
require __DIR__ . '/includes/header.php';
?>
<section class="profile" aria-labelledby="page-title">
    <header class="profile__header">
        <form class="avatar-form" method="post" action="profil.php" enctype="multipart/form-data"
              data-avatar-form data-loading-text="Envoi…">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="avatar">
            <label class="avatar-form__picker">
                <span class="visually-hidden">Changer ma photo de profil (JPG, PNG ou WebP, 5 Mo maximum)</span>
                <input class="visually-hidden" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" required>
                <span class="profile__disc" data-beat><?= avatar_html($displayPseudo, $avatarUrl, 'avatar profile__avatar') ?></span>
                <span class="avatar-form__badge"><?= icon('camera', 16) ?></span>
            </label>
            <button class="btn btn--primary btn--sm" type="submit">Enregistrer la photo</button>
            <p class="field__error" data-avatar-error role="alert" <?= isset($errors['avatar']) ? '' : 'hidden' ?>>
                <?= icon('alert', 16) ?><span><?= e($errors['avatar'] ?? '') ?></span>
            </p>
        </form>
        <div class="profile__intro">
            <h1 id="page-title" class="eq" data-eq><?= e($displayPseudo) ?></h1>
            <?php if ($stats !== null): ?>
                <p>Membre depuis <?= e($stats['member_since']) ?></p>
            <?php endif; ?>
            <?php if ($avatarUrl !== null): ?>
                <form method="post" action="profil.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="avatar_delete">
                    <button class="link-btn text-small" type="submit">Supprimer la photo</button>
                </form>
            <?php endif; ?>
        </div>
    </header>

    <?php if ($flash !== null): ?>
        <p class="alert alert--success" role="status"><?= icon('check', 20) ?><span><?= e($flash) ?></span></p>
    <?php endif; ?>

    <?php if ($loadError): ?>
        <!-- État : erreur -->
        <div class="state-block" role="alert">
            <span class="state-block__icon state-block__icon--error"><?= icon('alert', 32) ?></span>
            <h2 class="subtitle">Impossible de charger ton profil</h2>
            <p class="text-secondary">Vérifie ta connexion puis réessaie.</p>
            <a class="btn btn--secondary" href="profil.php"><?= icon('refresh', 18) ?><span>Réessayer</span></a>
        </div>
    <?php else: ?>
        <!-- Dashboard -->
        <section class="profile__section profile__section--wide" aria-labelledby="stats-title">
            <h2 id="stats-title" class="visually-hidden">Mes statistiques</h2>
            <dl class="stats">
                <div class="stat-card">
                    <dt class="stat-card__label">Swipes</dt>
                    <dd class="stat-card__value" data-count-up="<?= $stats['swipes'] ?>"><?= $stats['swipes'] ?></dd>
                </div>
                <div class="stat-card">
                    <dt class="stat-card__label">Likes</dt>
                    <dd class="stat-card__value" data-count-up="<?= $stats['likes'] ?>"><?= $stats['likes'] ?></dd>
                </div>
                <div class="stat-card">
                    <dt class="stat-card__label">Dislikes</dt>
                    <dd class="stat-card__value" data-count-up="<?= $stats['dislikes'] ?>"><?= $stats['dislikes'] ?></dd>
                </div>
                <div class="stat-card">
                    <dt class="stat-card__label">Taux de like</dt>
                    <dd class="stat-card__value"><?= $stats['like_rate'] === null ? '—' : $stats['like_rate'] . ' %' ?></dd>
                </div>
            </dl>

            <?php if ($stats['swipes'] === 0): ?>
                <!-- État : vide -->
                <div class="profile__empty">
                    <p class="text-secondary">Tu n'as encore rien swipé. Tes statistiques apparaîtront ici.</p>
                    <a class="btn btn--primary btn--block" href="swipe.php">Commencer à swiper</a>
                </div>
            <?php endif; ?>

            <dl class="profile__facts">
                <div>
                    <dt class="text-secondary">Genre le plus liké</dt>
                    <dd><?= $stats['top_genre'] === null ? '<span class="text-secondary">—</span>' : '<span class="badge">' . e($stats['top_genre']) . '</span>' ?></dd>
                </div>
                <div>
                    <dt class="text-secondary">Genres préférés</dt>
                    <dd class="profile__badges">
                        <?php foreach ($stats['preferred_genres'] as $name): ?>
                            <span class="badge"><?= e($name) ?></span>
                        <?php endforeach; ?>
                        <?php if ($stats['preferred_genres'] === []): ?>
                            <span class="text-secondary">—</span>
                        <?php endif; ?>
                    </dd>
                </div>
            </dl>
        </section>

        <section class="profile__section profile__section--wide" aria-labelledby="level-title">
            <h2 id="level-title" class="subtitle">Niveau et badges</h2>
            <?= level_html($progress) ?>
            <ul class="badges">
                <?php foreach ($progress['badges'] as [$emoji, $name, $goal, $value, $target]): ?>
                    <li class="badge-card<?= $value >= $target ? '' : ' badge-card--locked' ?>">
                        <span class="gold<?= $value >= $target ? '' : ' gold--locked' ?>" aria-hidden="true"><span class="badge-card__icon"><?= e($emoji) ?></span></span>
                        <strong><?= e($name) ?></strong>
                        <span class="text-small text-secondary"><?= e($goal) ?></span>
                        <?php if ($value >= $target): ?>
                            <span class="text-small">Débloqué</span>
                        <?php else: ?>
                            <progress class="badge-card__bar" max="<?= (int) $target ?>" value="<?= (int) $value ?>" aria-hidden="true"></progress>
                            <span class="text-small"><?= $value . ' sur ' . $target ?></span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
            <a class="profile__wrapped" href="wrapped.php"><strong>Voir mon Wrapped</strong><span>Tes morceaux, tes artistes et tes heures d'écoute, en images</span></a>
        </section>

        <section class="profile__section profile__section--wide" aria-labelledby="theme-title">
            <h2 id="theme-title" class="subtitle">Thème</h2>
            <form class="themes" method="post" action="profil.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="theme">
                <?php $currentTheme = user_theme($pdo, $userId); ?>
                <?php foreach (THEMES as $key => $label): ?>
                    <button class="theme" type="submit" name="theme" value="<?= e($key) ?>" data-theme="<?= e($key) ?>" aria-pressed="<?= $key === $currentTheme ? 'true' : 'false' ?>"><span><?= e($label) ?></span></button>
                <?php endforeach; ?>
            </form>
            <p class="text-secondary">Rose suit les couleurs de la pochette en cours. Les autres thèmes gardent leur couleur sur toutes les pages.</p>
        </section>

        <section class="profile__section profile__section--panel" aria-labelledby="share-title">
            <h2 id="share-title" class="subtitle">Partager mes goûts</h2>
            <p class="text-secondary"><?= $shareTaste ? 'Activé' : 'Désactivé' ?> : <?= $shareTaste
                ? 'tes amis acceptés peuvent voir vos likes en commun et votre compatibilité.'
                : "personne ne voit tes likes. Active pour découvrir vos matchs entre amis." ?></p>
            <form method="post" action="profil.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="share">
                <input type="hidden" name="share" value="<?= $shareTaste ? '0' : '1' ?>">
                <button class="btn btn--secondary" type="submit"><?= $shareTaste ? 'Désactiver' : 'Activer' ?></button>
            </form>
        </section>

        <section class="profile__section profile__section--panel" aria-labelledby="listening-title">
            <h2 id="listening-title" class="subtitle">Écoute en ce moment</h2>
            <p class="text-secondary"><?= $shareListening ? 'Activé : tes amis qui l\'ont aussi activé voient le titre que tu écoutes.' : 'Désactivé : personne ne voit ce que tu écoutes.' ?></p>
            <form method="post" action="profil.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="listening">
                <input type="hidden" name="share" value="<?= $shareListening ? '0' : '1' ?>">
                <button class="btn btn--secondary" type="submit"><?= $shareListening ? 'Désactiver' : 'Activer' ?></button>
            </form>
        </section>

        <!-- Modification du profil (Update) -->
        <section class="profile__section profile__section--wide profile__section--panel" aria-labelledby="edit-title">
            <h2 id="edit-title" class="subtitle">Modifier mon profil</h2>

            <?php if (isset($errors['form'])): ?>
                <p class="alert alert--error" role="alert"><?= icon('alert', 20) ?><span><?= e($errors['form']) ?></span></p>
            <?php endif; ?>

            <form class="form" method="post" action="profil.php" data-loading-text="Enregistrement…" data-genre-form>
                <?= csrf_field() ?>
                <?= form_field('pseudo', 'Pseudo', 'text', $pseudo, $errors['pseudo'] ?? null,
                    'required minlength="2" maxlength="30" autocomplete="nickname"') ?>

                <p class="field__label" id="genres-label">Genres préférés</p>
                <?php
                $genreError = $errors['genres'] ?? null;
                $genreLegend = 'Genres préférés';
                require __DIR__ . '/includes/genre_picker.php';
                ?>

                <button class="btn btn--primary btn--block" type="submit">Enregistrer les modifications</button>
            </form>
        </section>
    <?php endif; ?>

    <form action="logout.php" method="post" class="profile__logout">
        <?= csrf_field() ?>
        <button class="btn btn--ghost btn--block" type="submit"><?= icon('logout', 18) ?><span>Se déconnecter</span></button>
    </form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
