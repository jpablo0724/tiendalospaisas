<?php
require __DIR__ . '/../app/bootstrap.php';

$token = (string)($_GET['token'] ?? '');
if (preg_match('/^[a-f0-9]{64}$/', $token)) {
    $st = db()->prepare('UPDATE users SET verificado = 1, token_hash = NULL, token_expira = NULL
                         WHERE token_hash = ? AND token_expira > NOW()');
    $st->execute([hash('sha256', $token)]);
    if ($st->rowCount() === 1) {
        flash('Correo confirmado. Ya puedes iniciar sesión.', 'ok');
        redirect('/login.php');
    }
}
flash('El enlace no es válido o ya venció. Inicia sesión para pedir uno nuevo.');
redirect('/login.php');
