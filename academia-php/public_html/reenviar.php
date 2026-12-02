<?php
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/mail.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/login.php');
check_csrf();

$email = strtolower(trim($_POST['email'] ?? ''));
if (recent_attempts('reenvio') >= 3) {
    flash('Demasiadas solicitudes. Inténtalo de nuevo en una hora.');
    redirect('/login.php');
}
log_attempt('reenvio');

if (mail_enabled() && filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $st = db()->prepare('SELECT id, nombre FROM users WHERE email = ? AND verificado = 0');
    $st->execute([$email]);
    if ($u = $st->fetch()) send_verification((int)$u['id'], $u['nombre'], $email);
}
// Misma respuesta exista o no la cuenta, para no revelar qué correos están registrados.
flash('Si la cuenta existe y falta confirmarla, te enviamos un nuevo enlace.', 'ok');
redirect('/login.php');
