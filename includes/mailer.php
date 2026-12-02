<?php
declare(strict_types=1);

/**
 * Client SMTP minimal (sans librairie) : STARTTLS ou TLS direct, AUTH LOGIN, message HTML + texte.
 * Retourne false en cas d'échec ; le détail va dans les logs, jamais à l'écran.
 */
function send_email(string $to, string $subject, string $html, string $text): bool
{
    $socket = null;
    try {
        foreach (['APP_URL', 'SMTP_HOST', 'SMTP_PORT', 'SMTP_SECURE', 'SMTP_USER', 'SMTP_PASS', 'MAIL_FROM'] as $name) {
            if (!defined($name)) {
                throw new RuntimeException($name . ' absent de config.local.php');
            }
        }
        $from = MAIL_FROM !== '' ? MAIL_FROM : SMTP_USER;
        foreach ([$from, $to] as $address) {
            if (filter_var($address, FILTER_VALIDATE_EMAIL) === false || preg_match('/[\s<>"\x00-\x1f]/', $address)) {
                throw new RuntimeException('adresse expéditeur ou destinataire invalide');
            }
        }
        // Jamais d'envoi en clair vers un serveur distant
        $isLocal = in_array(SMTP_HOST, ['127.0.0.1', 'localhost', '::1'], true);
        if (!in_array(SMTP_SECURE, ['tls', 'ssl'], true) && !$isLocal) {
            throw new RuntimeException('SMTP_SECURE doit valoir tls ou ssl');
        }

        $errno = 0;
        $errstr = '';
        $context = stream_context_create(['ssl' => ['peer_name' => SMTP_HOST, 'verify_peer' => true, 'verify_peer_name' => true]]);
        $socket = @stream_socket_client(
            (SMTP_SECURE === 'ssl' ? 'ssl://' : 'tcp://') . SMTP_HOST . ':' . SMTP_PORT,
            $errno, $errstr, 10, STREAM_CLIENT_CONNECT, $context
        );
        if ($socket === false) {
            throw new RuntimeException('connexion impossible : ' . $errstr);
        }
        stream_set_timeout($socket, 10);

        $appHost = (string) (parse_url(APP_URL, PHP_URL_HOST) ?: 'localhost');
        smtp_command($socket, null, 220);
        smtp_command($socket, 'EHLO ' . $appHost, 250);
        if (SMTP_SECURE === 'tls') {
            smtp_command($socket, 'STARTTLS', 220);
            if (@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT) !== true) {
                throw new RuntimeException('chiffrement TLS refusé');
            }
            smtp_command($socket, 'EHLO ' . $appHost, 250);
        }
        if (SMTP_USER !== '') {
            smtp_command($socket, 'AUTH LOGIN', 334);
            smtp_command($socket, base64_encode(SMTP_USER), 334);
            // Google affiche le mot de passe d'application par groupes de 4, avec des espaces
            smtp_command($socket, base64_encode(str_replace(' ', '', SMTP_PASS)), 235);
        }
        smtp_command($socket, 'MAIL FROM:<' . $from . '>', 250);
        smtp_command($socket, 'RCPT TO:<' . $to . '>', 250);
        smtp_command($socket, 'DATA', 354);
        smtp_command($socket, build_email_message($from, $to, $subject, $html, $text, $appHost) . "\r\n.", 250);
        @fwrite($socket, "QUIT\r\n");
        return true;
    } catch (RuntimeException $e) {
        error_log('MusicSwipe email : ' . $e->getMessage());
        return false;
    } finally {
        if (is_resource($socket)) {
            fclose($socket);
        }
    }
}

/**
 * Envoie une commande (ou lit seulement la réponse si null) et vérifie le code retourné.
 */
function smtp_command($socket, ?string $command, int $expected): void
{
    if ($command !== null) {
        $data = $command . "\r\n";
        while ($data !== '') {
            $written = @fwrite($socket, $data);
            if ($written === false || $written === 0) {
                throw new RuntimeException('connexion SMTP interrompue');
            }
            $data = substr($data, $written);
        }
    }
    do {
        $line = fgets($socket, 1024);
        if ($line === false) {
            throw new RuntimeException('aucune réponse du serveur SMTP');
        }
    } while (isset($line[3]) && $line[3] === '-');

    if ((int) substr($line, 0, 3) !== $expected) {
        throw new RuntimeException('réponse SMTP inattendue : ' . trim($line));
    }
}

/**
 * Message MIME multipart/alternative. Corps et objet en base64 : aucun en-tête ne peut être injecté.
 */
function build_email_message(string $from, string $to, string $subject, string $html, string $text, string $appHost): string
{
    $boundary = 'ms_' . bin2hex(random_bytes(12));
    $headers = [
        'Date: ' . date(DATE_RFC2822),
        'From: MusicSwipe <' . $from . '>',
        'To: <' . $to . '>',
        'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
        'Message-ID: <' . bin2hex(random_bytes(16)) . '@' . $appHost . '>',
        'MIME-Version: 1.0',
        'Auto-Submitted: auto-generated',
        'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
    ];
    $body = '';
    foreach (['text/plain' => $text, 'text/html' => $html] as $type => $content) {
        $body .= '--' . $boundary . "\r\n"
            . 'Content-Type: ' . $type . "; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($content));
    }
    return implode("\r\n", $headers) . "\r\n\r\n" . $body . '--' . $boundary . '--';
}
