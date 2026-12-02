<?php
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/mail.php';
if (current_user()) redirect('/dashboard.php');

const MAX_REGISTROS_POR_HORA = 3;
const SEGUNDOS_MINIMOS_FORM = 3;

$nombre = $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    // Campo trampa: los humanos no lo ven. Si viene lleno, es un bot: se simula éxito sin hacer nada.
    if (!empty($_POST['web'])) {
        flash('Cuenta creada. Ya puedes iniciar sesión.', 'ok');
        redirect('/login.php');
    }

    $nombre = trim($_POST['nombre'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirmar = (string)($_POST['confirmar'] ?? '');
    $dominio = substr(strrchr($email, '@') ?: '', 1);

    $error = null;
    if (recent_attempts('registro') >= MAX_REGISTROS_POR_HORA) {
        $error = 'Demasiados registros desde tu red. Inténtalo de nuevo en una hora.';
    } elseif (time() - (int)($_SESSION['_form_t'] ?? 0) < SEGUNDOS_MINIMOS_FORM) {
        $error = 'Enviaste el formulario demasiado rápido. Inténtalo de nuevo.';
    } elseif ($nombre === '' || mb_strlen($nombre) > 120) {
        $error = 'El nombre es obligatorio.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        $error = 'Correo electrónico inválido.';
    } elseif (in_array($dominio, require __DIR__ . '/../app/disposable.php', true)) {
        $error = 'No se permiten correos temporales. Usa tu correo personal o de trabajo.';
    } elseif (!checkdnsrr($dominio, 'MX') && !checkdnsrr($dominio, 'A')) {
        $error = 'El dominio de ese correo no existe.';
    } elseif (strlen($password) < 8) {
        $error = 'La contraseña debe tener al menos 8 caracteres.';
    } elseif ($password !== $confirmar) {
        $error = 'Las contraseñas no coinciden.';
    }

    if ($error === null) {
        log_attempt('registro');
        $verificar = mail_enabled();
        try {
            db()->prepare('INSERT INTO users (nombre, email, password_hash, verificado) VALUES (?, ?, ?, ?)')
                ->execute([$nombre, $email, password_hash($password, PASSWORD_DEFAULT), $verificar ? 0 : 1]);
            $id = (int)db()->lastInsertId();
            if ($verificar) {
                if (send_verification($id, $nombre, $email)) {
                    flash('Cuenta creada. Te enviamos un correo para confirmarla; revisa también la carpeta de spam.', 'ok');
                } else {
                    flash('Cuenta creada, pero no pudimos enviar el correo. Inicia sesión para pedir uno nuevo.', 'ok');
                }
            } else {
                flash('Cuenta creada. Ya puedes iniciar sesión.', 'ok');
            }
            redirect('/login.php');
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') throw $ex;
            $error = 'Ya existe una cuenta con ese correo.';
        }
    }
    flash($error);
}
$_SESSION['_form_t'] = time();
render('registro', ['nombre' => $nombre, 'email' => $email]);
