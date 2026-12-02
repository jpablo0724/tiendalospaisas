<?php
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/mail.php';
if (current_user()) redirect('/perfil.php');

$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    if (recent_attempts('recuperar') >= 3) {
        flash('Demasiadas solicitudes. Inténtalo de nuevo en una hora.');
    } else {
        log_attempt('recuperar');
        if (mail_enabled() && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $st = db()->prepare('SELECT id, nombre FROM users WHERE email = ?');
            $st->execute([$email]);
            if ($u = $st->fetch()) send_reset((int)$u['id'], $u['nombre'], $email);
        }
        // Misma respuesta exista o no la cuenta, para no revelar qué correos están registrados.
        flash('Si el correo está registrado, te enviamos un enlace para restablecer tu contraseña. Revisa también el spam.', 'ok');
        redirect('/login.php');
    }
}
render('recuperar', ['email' => $email]);
