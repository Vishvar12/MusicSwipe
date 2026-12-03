<?php
declare(strict_types=1);

/**
 * Modèles des emails. Les messageries ignorent les variables CSS : les couleurs sont lues
 * dans tokens.css (source unique) et écrites en style inline, avec une mise en page en tableaux.
 */
function design_token(string $name): string
{
    static $css = null;
    $css ??= (string) file_get_contents(__DIR__ . '/../assets/css/tokens.css');
    return preg_match('/--' . preg_quote($name, '/') . ':\s*([^;]+);/', $css, $m) ? trim($m[1]) : 'inherit';
}

/**
 * Gabarit commun. Retourne [html, texte]. Tous les textes sont échappés ici.
 * $steps : lignes [titre, description] affichées sous le bouton.
 */
function render_email(string $preheader, string $title, array $paragraphs, string $button, string $url, array $steps, string $validity, string $footer): array
{
    $bg = design_token('bg-main');
    $surface = design_token('bg-surface');
    $cream = design_token('text-primary');
    $muted = design_token('text-secondary');
    $primary = design_token('primary');
    $onPrimary = design_token('primary-text');
    $accent = design_token('accent');
    $font = "font-family:'Instrument Sans','Segoe UI',Helvetica,Arial,sans-serif;";
    $link = e($url);

    $content = '';
    foreach ($paragraphs as $paragraph) {
        $content .= '<p style="margin:0 0 16px;' . $font . 'font-size:16px;line-height:1.6;color:' . $cream . ';">' . e($paragraph) . '</p>';
    }

    $list = '';
    foreach ($steps as $i => [$stepTitle, $stepText]) {
        $list .= '<tr><td width="48" valign="top" style="padding:8px 0;">'
            . '<table role="presentation" cellpadding="0" cellspacing="0"><tr><td width="32" height="32" align="center" valign="middle" bgcolor="' . $accent . '" style="border-radius:16px;' . $font . 'font-size:14px;font-weight:700;color:' . $onPrimary . ';">' . ($i + 1) . '</td></tr></table></td>'
            . '<td valign="top" style="padding:8px 0;' . $font . 'font-size:14px;line-height:1.5;color:' . $muted . ';"><strong style="color:' . $cream . ';">' . e($stepTitle) . '</strong><br>' . e($stepText) . '</td></tr>';
    }
    if ($list !== '') {
        $list = '<tr><td style="padding:0 32px 24px;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0">' . $list . '</table></td></tr>';
    }

    $html = '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="color-scheme" content="dark"><title>' . e($title) . '</title></head>'
        . '<body style="margin:0;padding:0;background:' . $bg . ';">'
        . '<div style="display:none;max-height:0;overflow:hidden;opacity:0;">' . e($preheader) . '</div>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" bgcolor="' . $bg . '"><tr><td align="center" style="padding:32px 12px;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" bgcolor="' . $surface . '" style="max-width:560px;border-radius:28px;overflow:hidden;">'
        // Bandeau
        . '<tr><td align="center" bgcolor="' . $primary . '" style="padding:32px;background:' . $primary . ';background-image:linear-gradient(135deg,' . $primary . ',' . $accent . ');">'
        . '<div style="' . $font . 'font-size:40px;line-height:1;color:' . $onPrimary . ';">&#9835;</div>'
        . '<div style="' . $font . 'padding-top:8px;font-size:24px;font-weight:700;color:' . $onPrimary . ';">MusicSwipe</div>'
        . '<div style="' . $font . 'padding-top:4px;font-size:14px;color:' . $onPrimary . ';">Swipe, découvre, crée ta playlist.</div></td></tr>'
        // Contenu
        . '<tr><td style="padding:32px 32px 8px;"><h1 style="margin:0 0 16px;' . $font . 'font-size:24px;line-height:1.25;color:' . $accent . ';">' . e($title) . '</h1>' . $content . '</td></tr>'
        . '<tr><td align="center" style="padding:8px 32px 24px;"><table role="presentation" cellpadding="0" cellspacing="0"><tr><td align="center" bgcolor="' . $primary . '" style="border-radius:26px;">'
        . '<a href="' . $link . '" style="display:inline-block;padding:16px 32px;' . $font . 'font-size:16px;font-weight:700;color:' . $onPrimary . ';text-decoration:none;">' . e($button) . '</a></td></tr></table>'
        . '<p style="margin:16px 0 0;' . $font . 'font-size:14px;color:' . $muted . ';">' . e($validity) . '</p></td></tr>'
        . $list
        . '<tr><td bgcolor="' . $bg . '" style="padding:16px 24px;' . $font . 'font-size:12px;line-height:1.5;color:' . $muted . ';">Le bouton ne fonctionne pas ? Copie ce lien dans ton navigateur :<br>'
        . '<a href="' . $link . '" style="color:' . $primary . ';word-break:break-all;">' . $link . '</a></td></tr>'
        . '<tr><td align="center" bgcolor="' . $bg . '" style="padding:8px 24px 24px;' . $font . 'font-size:12px;line-height:1.5;color:' . $muted . ';">' . e($footer) . '</td></tr>'
        . '</table></td></tr></table></body></html>';

    $text = $title . "\n\n" . implode("\n\n", $paragraphs) . "\n\n" . $button . " :\n" . $url . "\n\n" . $validity . "\n";
    foreach ($steps as $i => [$stepTitle, $stepText]) {
        $text .= "\n" . ($i + 1) . '. ' . $stepTitle . ' : ' . $stepText;
    }
    return [$html, $text . "\n\n" . $footer . "\n"];
}

/** Retourne [objet, html, texte]. */
function verify_email_template(string $pseudo, string $url): array
{
    return ['Bienvenue sur MusicSwipe, confirme ton email', ...render_email(
        'Merci de nous avoir choisis ! Plus qu’un clic pour activer ton compte.',
        'Bienvenue ' . $pseudo . ' !',
        [
            'Merci de nous avoir choisis. Ton compte est créé et on a hâte de te faire découvrir de nouveaux morceaux.',
            'Confirme ton adresse email pour activer ton compte et commencer à swiper.',
        ],
        'Confirmer mon email',
        $url,
        [
            ['Choisis tes genres', 'On te propose des morceaux qui te ressemblent.'],
            ['Écoute et swipe', '30 secondes pour décider : j’aime ou je passe.'],
            ['Retrouve tes coups de cœur', 'Ils t’attendent dans ta playlist « Mes likes ».'],
        ],
        'Ce lien est valable 24 heures.',
        'Tu n’as pas créé de compte MusicSwipe ? Ignore cet email : le compte ne sera pas activé.'
    )];
}

/** Retourne [objet, html, texte]. */
function reset_email_template(string $pseudo, string $url): array
{
    return ['Réinitialise ton mot de passe MusicSwipe', ...render_email(
        'Choisis un nouveau mot de passe pour retrouver ta playlist.',
        'Mot de passe oublié, ' . $pseudo . ' ?',
        [
            'Ça arrive à tout le monde. Clique sur le bouton pour choisir un nouveau mot de passe et retrouver ta playlist.',
            'Pour ta sécurité, tous tes appareils seront déconnectés après le changement.',
        ],
        'Choisir un nouveau mot de passe',
        $url,
        [],
        'Ce lien est valable 1 heure et ne fonctionne qu’une fois.',
        'Tu n’as rien demandé ? Ignore cet email : ton mot de passe ne change pas.'
    )];
}
