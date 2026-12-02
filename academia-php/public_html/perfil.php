<?php
require __DIR__ . '/../app/bootstrap.php';
$user = require_login();

/** Verifica la contraseña actual con el mismo límite de intentos fallidos que el login. */
function confirmar_password(array $user, string $actual): bool {
    $ip = client_ip();
    $st = db()->prepare('SELECT COUNT(*) FROM login_intentos WHERE ip = ? AND creado_en > (NOW() - INTERVAL 15 MINUTE)');
    $st->execute([$ip]);
    if ((int)$st->fetchColumn() >= 5) { flash('Demasiados intentos. Espera unos minutos e inténtalo de nuevo.'); return false; }
    $st = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
    $st->execute([$user['id']]);
    if (!password_verify($actual, (string)$st->fetchColumn())) {
        db()->prepare('INSERT INTO login_intentos (ip, email) VALUES (?, ?)')->execute([$ip, $user['email']]);
        flash('La contraseña actual no es correcta.');
        return false;
    }
    return true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $accion = (string)($_POST['accion'] ?? '');

    if ($accion === 'datos') {
        $nombre = trim((string)($_POST['nombre'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $dominio = substr(strrchr($email, '@') ?: '', 1);
        if ($nombre === '' || mb_strlen($nombre) > 120) {
            flash('El nombre es obligatorio.');
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            flash('Correo electrónico inválido.');
        } elseif ($email !== $user['email'] && in_array($dominio, require __DIR__ . '/../app/disposable.php', true)) {
            flash('No se permiten correos temporales.');
        } elseif ($email !== $user['email'] && !checkdnsrr($dominio, 'MX') && !checkdnsrr($dominio, 'A')) {
            flash('El dominio de ese correo no existe.');
        } elseif ($email !== $user['email'] && !confirmar_password($user, (string)($_POST['actual'] ?? ''))) {
            // confirmar_password ya dejó el mensaje de error
        } else {
            try {
                db()->prepare('UPDATE users SET nombre = ?, email = ? WHERE id = ?')->execute([$nombre, $email, $user['id']]);
                flash('Datos actualizados.', 'ok');
            } catch (PDOException $ex) {
                if ($ex->getCode() !== '23000') throw $ex;
                flash('Ya existe una cuenta con ese correo.');
            }
        }
    } elseif ($accion === 'password') {
        $nueva = (string)($_POST['nueva'] ?? '');
        if (strlen($nueva) < 8) {
            flash('La contraseña nueva debe tener al menos 8 caracteres.');
        } elseif ($nueva !== (string)($_POST['confirmar'] ?? '')) {
            flash('Las contraseñas no coinciden.');
        } elseif (confirmar_password($user, (string)($_POST['actual'] ?? ''))) {
            db()->prepare('UPDATE users SET password_hash = ?, reset_hash = NULL, reset_expira = NULL WHERE id = ?')
                ->execute([password_hash($nueva, PASSWORD_DEFAULT), $user['id']]);
            session_regenerate_id(true);
            flash('Contraseña actualizada.', 'ok');
        }
    }
    redirect('/perfil.php');
}

render('perfil', compact('user'));
