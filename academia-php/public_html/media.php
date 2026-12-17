<?php
// Entrega los archivos del banco solo a usuarios con acceso vigente (soporta Range para video).
require __DIR__ . '/../app/bootstrap.php';
$u = require_login();
// Solo la vista previa desenfocada es pública para cualquier usuario con sesión; todo lo demás exige acceso vigente.
$soloBlur = ($_GET['s'] ?? '') === 'blur' && empty($_GET['d']);
if (!$soloBlur && !tiene_acceso($u)) { http_response_code(403); exit('Acceso bloqueado'); }
session_write_close();

$ruta = (string)($_GET['f'] ?? '');
if (!preg_match('#^(navidad|black-friday)/[^/\\\\]+$#', $ruta) || str_contains($ruta, '..')) { http_response_code(404); exit; }
$path = STORAGE . '/banco/' . $ruta;
$ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
$tipos = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif',
          'mp4' => 'video/mp4', 'webm' => 'video/webm', 'mov' => 'video/quicktime'];
if (!isset($tipos[$ext]) || !is_file($path)) { http_response_code(404); exit; }

// Variante ligera (miniatura o vista) para no mover los originales pesados en la galería.
$maxAge = 3600;
if (empty($_GET['d']) && ($_GET['s'] ?? '') === 'poster') {
    $path = STORAGE . '/portadas/' . $ruta . '.jpg';
    if (!is_file($path)) { http_response_code(404); exit; }
    $ext = 'jpg'; $maxAge = 604800;
} elseif (empty($_GET['d']) && isset($_GET['s'])) {
    require __DIR__ . '/../app/thumbs.php';
    $v = variante($path, $ruta, (string)$_GET['s']);
    if ($v) { $path = $v; $ext = 'webp'; $maxAge = 604800; }
    elseif ($soloBlur) { http_response_code(404); exit; } // nunca devolver el original a quien no tiene acceso
}

$size = filesize($path);
$start = 0; $end = $size - 1; $code = 200;
if (isset($_SERVER['HTTP_RANGE']) && preg_match('/^bytes=(\d*)-(\d*)$/', $_SERVER['HTTP_RANGE'], $m) && ($m[1] !== '' || $m[2] !== '')) {
    if ($m[1] === '') { $start = max(0, $size - (int)$m[2]); }
    else { $start = (int)$m[1]; if ($m[2] !== '') $end = min($end, (int)$m[2]); }
    if ($start > $end || $start >= $size) {
        http_response_code(416); header("Content-Range: bytes */$size"); exit;
    }
    $code = 206;
}

while (ob_get_level()) ob_end_clean();
http_response_code($code);
header('Content-Type: ' . $tipos[$ext]);
header('Accept-Ranges: bytes');
header('Content-Length: ' . ($end - $start + 1));
header("Cache-Control: private, max-age=$maxAge");
header('X-Content-Type-Options: nosniff');
if ($code === 206) header("Content-Range: bytes $start-$end/$size");
if (!empty($_GET['d'])) {
    $base = basename($path);
    $ascii = preg_replace('/[^A-Za-z0-9._-]+/', '_', $base);
    header("Content-Disposition: attachment; filename=\"$ascii\"; filename*=UTF-8''" . rawurlencode($base));
}

$fp = fopen($path, 'rb');
fseek($fp, $start);
$left = $end - $start + 1;
while ($left > 0 && !feof($fp)) {
    $buf = fread($fp, min(65536, $left));
    if ($buf === false || $buf === '') break;
    echo $buf;
    $left -= strlen($buf);
    flush();
}
fclose($fp);
