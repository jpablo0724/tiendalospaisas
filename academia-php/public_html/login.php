<?php
require __DIR__ . '/../app/bootstrap.php';
if (current_user()) redirect('/dashboard.php');

$email = '';
$noVerificado = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $ip = client_ip();

    // Límite: 5 intentos fallidos por IP en 15 minutos.
    $st = db()->prepare('SELECT COUNT(*) FROM login_intentos WHERE ip = ? AND creado_en > (NOW() - INTERVAL 15 MINUTE)');
    $st->execute([$ip]);
    if ((int)$st->fetchColumn() >= 5) {
        flash('Demasiados intentos. Espera unos minutos e inténtalo de nuevo.');
    } else {
        $st = db()->prepare('SELECT id, password_hash, verificado FROM users WHERE email = ?');
        $st->execute([$email]);
        $u = $st->fetch();
        // Si el correo no existe, se verifica contra un hash válido para igualar el tiempo de respuesta.
        $hash = $u['password_hash'] ?? password_hash('dummy-password', PASSWORD_DEFAULT);
        if (password_verify($password, $hash) && $u) {
            if (!(int)$u['verificado']) {
                $noVerificado = true;
                flash('Debes confirmar tu correo antes de entrar. Revisa tu bandeja o pide un enlace nuevo.');
            } else {
                db()->prepare('DELETE FROM login_intentos WHERE ip = ?')->execute([$ip]);
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$u['id'];
                redirect(safe_next($_GET['next'] ?? null));
            }
        } else {
            db()->prepare('INSERT INTO login_intentos (ip, email) VALUES (?, ?)')->execute([$ip, $email]);
            flash('Correo o contraseña incorrectos.');
        }
    }
}
render('login', ['email' => $email, 'noVerificado' => $noVerificado]);
