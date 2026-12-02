<?php
require __DIR__ . '/../app/bootstrap.php';
if (current_user()) redirect('/perfil.php');

$token = (string)($_GET['token'] ?? $_POST['token'] ?? '');
$usuario = null;
if (preg_match('/^[a-f0-9]{64}$/', $token)) {
    $st = db()->prepare('SELECT id FROM users WHERE reset_hash = ? AND reset_expira > NOW()');
    $st->execute([hash('sha256', $token)]);
    $usuario = $st->fetch() ?: null;
}
if (!$usuario) {
    flash('El enlace no es válido o ya venció. Pide uno nuevo.');
    redirect('/recuperar.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $password = (string)($_POST['password'] ?? '');
    if (strlen($password) < 8) {
        flash('La contraseña debe tener al menos 8 caracteres.');
    } elseif ($password !== (string)($_POST['confirmar'] ?? '')) {
        flash('Las contraseñas no coinciden.');
    } else {
        // Al usar el enlace se demuestra que el correo es suyo: también queda verificado.
        db()->prepare('UPDATE users SET password_hash = ?, verificado = 1, reset_hash = NULL, reset_expira = NULL WHERE id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), $usuario['id']]);
        flash('Contraseña actualizada. Ya puedes iniciar sesión.', 'ok');
        redirect('/login.php');
    }
}
render('restablecer', ['token' => $token]);
