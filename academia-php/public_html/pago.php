<?php
require __DIR__ . '/../app/bootstrap.php';
$user = require_login();
if (es_super($user)) redirect('/admin.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $estado = estado_acceso($user)['estado'];
    $f = $_FILES['comprobante'] ?? null;
    if ($estado === 'pendiente') {
        flash('Ya tienes un comprobante en revisión.');
    } elseif (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) {
        flash('Selecciona el archivo del comprobante.');
    } elseif ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 5 * 1024 * 1024) {
        flash('El archivo es demasiado grande (máximo 5 MB).');
    } else {
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'][$mime] ?? null;
        $dir = STORAGE . '/comprobantes';
        if (!$ext) {
            flash('Formato no permitido. Sube una imagen (JPG, PNG, WEBP) o un PDF.');
        } elseif ((!is_dir($dir) && !mkdir($dir, 0750, true)) || !move_uploaded_file($f['tmp_name'], $dir . '/' . ($nombre = bin2hex(random_bytes(16)) . '.' . $ext))) {
            flash('No pudimos guardar el archivo. Inténtalo de nuevo.');
        } else {
            db()->prepare('INSERT INTO pagos (user_id, archivo) VALUES (?, ?)')->execute([$user['id'], $nombre]);
            flash('Comprobante enviado. Lo revisaremos y habilitaremos tu acceso.', 'ok');
        }
    }
    redirect('/pago.php');
}

$acceso = estado_acceso($user);
$st = db()->prepare('SELECT estado, nota, creado_en FROM pagos WHERE user_id = ? ORDER BY id DESC LIMIT 10');
$st->execute([$user['id']]);
$historial = $st->fetchAll();
$instrucciones = (string)($cfg['pago_instrucciones'] ?? '');
render('pago', compact('user', 'acceso', 'historial', 'instrucciones'));
