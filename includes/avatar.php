<?php
declare(strict_types=1);

/**
 * Photo de profil : l'image reçue est décodée puis réencodée en JPEG carré.
 * Les métadonnées (position GPS) et tout contenu caché dans le fichier disparaissent.
 */
const AVATAR_MAX_BYTES = 5 * 1024 * 1024;
const AVATAR_MAX_PIXELS = 20_000_000;
const AVATAR_SIZE = 512;
const AVATAR_PATTERN = '#\Auploads/avatars/[a-f0-9]{32}\.jpg\z#';

/**
 * Avatar affiché : photo si elle existe, sinon initiale du pseudo (décoratif : le pseudo est écrit à côté).
 */
function avatar_html(string $pseudo, ?string $url, string $class = 'avatar'): string
{
    $initial = e(mb_strtoupper(mb_substr($pseudo, 0, 1)));
    $photo = is_valid_avatar_url($url) ? '<img src="' . e($url) . '" alt="" width="512" height="512">' : '';
    return '<span class="' . e($class) . '" aria-hidden="true"><span>' . $initial . '</span>' . $photo . '</span>';
}

function is_valid_avatar_url(?string $url): bool
{
    return $url !== null && preg_match(AVATAR_PATTERN, $url) === 1;
}

function get_avatar_url(PDO $pdo, int $userId): ?string
{
    $stmt = $pdo->prepare('SELECT avatar_url FROM users WHERE id = :uid');
    $stmt->execute(['uid' => $userId]);
    $url = $stmt->fetchColumn();
    return is_string($url) && is_valid_avatar_url($url) ? $url : null;
}

/**
 * Remplace la photo de l'utilisateur connecté. Retourne un message d'erreur, ou null si tout va bien.
 */
function save_avatar(PDO $pdo, int $userId, mixed $file): ?string
{
    $error = is_array($file) ? ($file['error'] ?? null) : null;
    if ($error === UPLOAD_ERR_NO_FILE || $error === null) {
        return 'Choisis une photo.';
    }
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
        return 'La photo ne doit pas dépasser 5 Mo.';
    }
    if ($error !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])) {
        return "La photo n'a pas pu être envoyée. Réessaie.";
    }
    if (filesize($file['tmp_name']) > AVATAR_MAX_BYTES) {
        return 'La photo ne doit pas dépasser 5 Mo.';
    }

    try {
        $jpeg = encode_avatar($file['tmp_name']);
    } catch (Throwable $e) { // image piégée ou GD en échec : message générique, détail journalisé (revue T35)
        error_log('MusicSwipe avatar : ' . $e->getMessage());
        return "La photo n'a pas pu être traitée. Essaie une autre image.";
    }
    if ($jpeg === null) {
        return 'Choisis une image JPG, PNG ou WebP valide.';
    }

    $old = get_avatar_url($pdo, $userId);
    $url = 'uploads/avatars/' . bin2hex(random_bytes(16)) . '.jpg';
    if (@file_put_contents(__DIR__ . '/../' . $url, $jpeg, LOCK_EX) !== strlen($jpeg)) {
        error_log('MusicSwipe avatar : écriture impossible dans uploads/avatars');
        return "La photo n'a pas pu être enregistrée. Réessaie.";
    }
    try {
        $stmt = $pdo->prepare('UPDATE users SET avatar_url = :url WHERE id = :uid');
        $stmt->execute(['url' => $url, 'uid' => $userId]);
    } catch (PDOException $e) {
        remove_avatar_file($url);
        throw $e;
    }
    remove_avatar_file($old);
    return null;
}

function delete_avatar(PDO $pdo, int $userId): void
{
    $old = get_avatar_url($pdo, $userId);
    $stmt = $pdo->prepare('UPDATE users SET avatar_url = NULL WHERE id = :uid');
    $stmt->execute(['uid' => $userId]);
    remove_avatar_file($old);
}

function remove_avatar_file(?string $url): void
{
    if (is_valid_avatar_url($url)) {
        @unlink(__DIR__ . '/../' . $url);
    }
}

/**
 * Décode, redresse, recadre au centre et réencode. Retourne null si le fichier n'est pas une image acceptée.
 */
function encode_avatar(string $path): ?string
{
    // Type lu dans le contenu, jamais dans le nom ou l'en-tête envoyés par le client
    $info = @getimagesize($path);
    $loaders = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp'];
    if ($info === false || !isset($loaders[$info[2]]) || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > AVATAR_MAX_PIXELS) {
        return null;
    }
    ini_set('memory_limit', '256M');
    $source = @$loaders[$info[2]]($path);
    if ($source === false) {
        return null;
    }

    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $orientation = (int) ((@exif_read_data($path))['Orientation'] ?? 1);
        $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;
        if ($angle !== 0) {
            $source = imagerotate($source, $angle, 0);
            if ($source === false) {
                return null;
            }
        }
    }

    $width = imagesx($source);
    $height = imagesy($source);
    $side = min($width, $height);
    $target = imagecreatetruecolor(AVATAR_SIZE, AVATAR_SIZE);
    imagefill($target, 0, 0, imagecolorallocate($target, 255, 255, 255)); // fond des images transparentes
    imagecopyresampled($target, $source, 0, 0, intdiv($width - $side, 2), intdiv($height - $side, 2),
        AVATAR_SIZE, AVATAR_SIZE, $side, $side);

    ob_start();
    $ok = imagejpeg($target, null, 85);
    $jpeg = (string) ob_get_clean();
    return $ok && $jpeg !== '' ? $jpeg : null;
}
