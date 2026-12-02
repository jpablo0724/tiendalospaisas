<?php
declare(strict_types=1);

/** ¿Está configurado el correo saliente? Si no, no se exige verificación. */
function mail_enabled(): bool {
    global $cfg;
    return !empty($cfg['smtp_pass']) && !empty($cfg['smtp_user']);
}

/** Lee una respuesta SMTP (puede ser multilínea) y devuelve el código. */
function smtp_read($fp): int {
    $code = 0;
    while (($line = fgets($fp, 515)) !== false) {
        $code = (int)substr($line, 0, 3);
        if (isset($line[3]) && $line[3] === ' ') break;
    }
    return $code;
}

function smtp_cmd($fp, string $cmd, array $ok): bool {
    fwrite($fp, $cmd . "\r\n");
    return in_array(smtp_read($fp), $ok, true);
}

/** Envía un correo HTML por SMTP (SSL). Devuelve true si el servidor lo aceptó. */
function send_mail(string $to, string $subject, string $html): bool {
    global $cfg;
    if (!mail_enabled() || !filter_var($to, FILTER_VALIDATE_EMAIL)) return false;

    $fp = @stream_socket_client("ssl://{$cfg['smtp_host']}:{$cfg['smtp_port']}", $en, $es, 15);
    if (!$fp) return false;
    stream_set_timeout($fp, 15);

    try {
        if (smtp_read($fp) !== 220) return false;
        if (!smtp_cmd($fp, 'EHLO academialospaisas.com', [250])) return false;
        if (!smtp_cmd($fp, 'AUTH LOGIN', [334])) return false;
        if (!smtp_cmd($fp, base64_encode($cfg['smtp_user']), [334])) return false;
        if (!smtp_cmd($fp, base64_encode($cfg['smtp_pass']), [235])) return false;
        if (!smtp_cmd($fp, "MAIL FROM:<{$cfg['smtp_user']}>", [250])) return false;
        if (!smtp_cmd($fp, "RCPT TO:<$to>", [250, 251])) return false;
        if (!smtp_cmd($fp, 'DATA', [354])) return false;

        $fromName = '=?UTF-8?B?' . base64_encode($cfg['mail_from_name'] ?? 'Academia') . '?=';
        $headers = [
            "From: $fromName <{$cfg['smtp_user']}>",
            "To: <$to>",
            'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
            'Date: ' . date('r'),
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@academialospaisas.com>',
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ];
        $body = chunk_split(base64_encode($html));
        fwrite($fp, implode("\r\n", $headers) . "\r\n\r\n" . $body . "\r\n.\r\n");
        $ok = smtp_read($fp) === 250;
        smtp_cmd($fp, 'QUIT', [221]);
        return $ok;
    } finally {
        fclose($fp);
    }
}

/** Genera un token, guarda su hash en el usuario y envía el enlace de confirmación. */
function send_verification(int $userId, string $nombre, string $email): bool {
    global $cfg;
    $token = bin2hex(random_bytes(32));
    db()->prepare('UPDATE users SET token_hash = ?, token_expira = DATE_ADD(NOW(), INTERVAL 24 HOUR) WHERE id = ?')
        ->execute([hash('sha256', $token), $userId]);

    $link = rtrim($cfg['base_url'], '/') . '/verificar.php?token=' . $token;
    $html = '<div style="font-family:Arial,sans-serif;max-width:480px;margin:auto;color:#111">'
        . '<h2>Hola, ' . e($nombre) . '</h2>'
        . '<p>Gracias por registrarte en la Academia Los Paisas. Confirma tu correo para activar tu cuenta:</p>'
        . '<p><a href="' . e($link) . '" style="display:inline-block;background:#111;color:#fff;padding:12px 20px;border-radius:6px;text-decoration:none">Confirmar mi correo</a></p>'
        . '<p style="font-size:13px;color:#555">El enlace vence en 24 horas. Si no creaste esta cuenta, ignora este mensaje.</p>'
        . '</div>';
    return send_mail($email, 'Confirma tu correo · Academia Los Paisas', $html);
}

/** Genera un token de recuperación (vence en 1 hora) y envía el enlace para elegir una contraseña nueva. */
function send_reset(int $userId, string $nombre, string $email): bool {
    global $cfg;
    $token = bin2hex(random_bytes(32));
    db()->prepare('UPDATE users SET reset_hash = ?, reset_expira = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE id = ?')
        ->execute([hash('sha256', $token), $userId]);

    $link = rtrim($cfg['base_url'], '/') . '/restablecer.php?token=' . $token;
    $html = '<div style="font-family:Arial,sans-serif;max-width:480px;margin:auto;color:#111">'
        . '<h2>Hola, ' . e($nombre) . '</h2>'
        . '<p>Recibimos una solicitud para restablecer la contraseña de tu cuenta en la Academia Los Paisas.</p>'
        . '<p><a href="' . e($link) . '" style="display:inline-block;background:#111;color:#fff;padding:12px 20px;border-radius:6px;text-decoration:none">Elegir una contraseña nueva</a></p>'
        . '<p style="font-size:13px;color:#555">El enlace vence en 1 hora. Si no fuiste tú, ignora este mensaje: tu contraseña no cambiará.</p>'
        . '</div>';
    return send_mail($email, 'Restablece tu contraseña · Academia Los Paisas', $html);
}
