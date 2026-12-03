<?php
declare(strict_types=1);

/**
 * Échappe une valeur pour un affichage HTML sûr (protection XSS).
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * URL d'un fichier statique avec sa date de modification (?v=...) :
 * le navigateur recharge le fichier dès qu'il change au lieu d'utiliser une version en cache.
 */
function asset(string $path): string
{
    $file = __DIR__ . '/../' . $path;
    return $path . (is_file($file) ? '?v=' . filemtime($file) : '');
}

/**
 * Redirige vers une page interne puis arrête le script.
 */
function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

/**
 * Erreurs d'un nouveau mot de passe et de sa confirmation (tableau vide si tout est valide).
 */
function new_password_errors(string $password, string $confirm): array
{
    $errors = [];
    if (strlen($password) < 8) {
        $errors['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
    } elseif (strlen($password) > 72) {
        $errors['password'] = 'Le mot de passe ne doit pas dépasser 72 caractères.';
    }
    if ($confirm !== $password) {
        $errors['password_confirm'] = 'Les deux mots de passe ne correspondent pas.';
    }
    return $errors;
}

/**
 * Redirige tout de suite le navigateur puis exécute une tâche (envoi d'email).
 * Le délai d'envoi ne révèle donc pas si un compte existe.
 */
function redirect_then(string $path, callable $task): never
{
    ignore_user_abort(true);
    session_write_close();
    header('Location: ' . $path);
    header('Content-Length: 0');
    header('Connection: close');
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    flush();
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    }
    try {
        $task();
    } catch (Throwable $e) {
        error_log('MusicSwipe tâche après réponse : ' . $e->getMessage());
    }
    exit;
}

/**
 * Envoie une réponse JSON { ok, data|error } avec le code HTTP donné puis arrête le script.
 */
function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Champ de formulaire accessible (label, aide, message d'erreur relié par aria-describedby).
 * $attrs : attributs HTML supplémentaires déjà sûrs (ex. 'required minlength="8"').
 */
function form_field(string $name, string $label, string $type, string $value, ?string $error, string $attrs = '', ?string $hint = null): string
{
    $id = 'f-' . $name;
    $describedBy = [];
    $html = '<div class="field' . ($error !== null ? ' is-invalid' : '') . '">';
    $html .= '<label class="field__label" for="' . e($id) . '">' . e($label) . '</label>';

    $extra = '';
    if ($hint !== null) {
        $describedBy[] = $id . '-hint';
    }
    if ($error !== null) {
        $describedBy[] = $id . '-error';
        $extra .= ' aria-invalid="true"';
    }
    if ($describedBy) {
        $extra .= ' aria-describedby="' . e(implode(' ', $describedBy)) . '"';
    }

    $html .= '<input class="field__input" id="' . e($id) . '" name="' . e($name) . '" type="' . e($type) . '"'
        . ($type === 'password' ? '' : ' value="' . e($value) . '"')
        . ' ' . $attrs . $extra . '>';

    if ($hint !== null) {
        $html .= '<p class="field__hint" id="' . e($id) . '-hint">' . e($hint) . '</p>';
    }
    if ($error !== null) {
        $html .= '<p class="field__error" id="' . e($id) . '-error">' . icon('alert', 16) . '<span>' . e($error) . '</span></p>';
    }
    return $html . '</div>';
}

/**
 * Retourne une icône SVG inline (couleur héritée via currentColor).
 * Icônes décoratives : aria-hidden, le texte accessible est porté par l'élément parent.
 */
function icon(string $name, int $size = 24): string
{
    $paths = [
        'heart'  => '<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>',
        'x'      => '<path d="M18 6 6 18M6 6l12 12"/>',
        'play'   => '<path d="M6 3l14 9-14 9V3z"/>',
        'pause'  => '<path d="M6 4h4v16H6zM14 4h4v16h-4z"/>',
        'logo'   => '<path d="M6 9v6"/><path d="M12 5v14"/><path d="M18 8v8"/>',
        'music'  => '<path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/>',
        'user'   => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'cards'  => '<rect x="6" y="3" width="12" height="18" rx="2"/>',
        'list'   => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'alert'  => '<circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/>',
        'search' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'chevronLeft'  => '<path d="m15 18-6-6 6-6"/>',
        'chevronRight' => '<path d="m9 18 6-6-6-6"/>',
        'pencil' =>'<path d="M21.17 6.81a1 1 0 0 0-3.98-3.98L3.84 16.17a2 2 0 0 0-.5.83l-1.32 4.35a.5.5 0 0 0 .62.62l4.35-1.32a2 2 0 0 0 .83-.5z"/>',
        'trash'  => '<path d="M3 6h18M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>',
        'users'  => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/><circle cx="9" cy="7" r="4"/>',
        'send'   => '<path d="m22 2-7 20-4-9-9-4ZM22 2 11 13"/>',
        'more'   => '<circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/>',
        'star'   => '<path d="m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.8-6.2-3.2L5.8 21 7 14.2 2 9.3l6.9-1z"/>',
        'repeat' => '<path d="m17 2 4 4-4 4M3 11v-1a4 4 0 0 1 4-4h14M7 22l-4-4 4-4M21 13v1a4 4 0 0 1-4 4H3"/>',
        'moon'   => '<path d="M21 13A9 9 0 1 1 11 3a7 7 0 0 0 10 10z"/>',
        'clock'  => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'up'     => '<path d="m18 15-6-6-6 6"/>',
        'down'   => '<path d="m6 9 6 6 6-6"/>',
        'undo'   => '<path d="M9 14 4 9l5-5M4 9h11a5 5 0 0 1 0 10h-3"/>',
        'shuffle' => '<path d="M16 3h5v5M4 20 21 3M21 16v5h-5M15 15l6 6M4 4l5 5"/>',
        'volume' => '<path d="M11 5 6 9H2v6h4l5 4zM15.5 8.5a5 5 0 0 1 0 7M19 5a10 10 0 0 1 0 14"/>',
        'plus'   => '<path d="M12 5v14M5 12h14"/>',
        'home'   => '<path d="M3 10.5 12 3l9 7.5V21h-6v-6H9v6H3z"/>',
        'camera' => '<path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3z"/><circle cx="12" cy="13" r="3"/>',
        'check'  => '<path d="M20 6 9 17l-5-5"/>',
        'refresh' => '<path d="M3 12a9 9 0 0 1 15-6.7L21 8M21 3v5h-5M21 12a9 9 0 0 1-15 6.7L3 16M3 21v-5h5"/>',
    ];
    $filled = in_array($name, ['heart', 'play', 'pause', 'star'], true);
    $body = $paths[$name] ?? '';

    return sprintf(
        '<svg class="icon" width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="%2$s" stroke="currentColor" '
        . 'stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%3$s</svg>',
        $size,
        $filled ? 'currentColor' : 'none',
        $body
    );
}
