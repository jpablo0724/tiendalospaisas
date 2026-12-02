<?php
// Muestra un comprobante de pago. Solo el super admin.
require __DIR__ . '/../app/bootstrap.php';
require_super();
session_write_close();

$st = db()->prepare('SELECT archivo FROM pagos WHERE id = ?');
$st->execute([(int)($_GET['id'] ?? 0)]);
$archivo = $st->fetchColumn();
$tipos = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf'];
$path = $archivo ? STORAGE . '/comprobantes/' . basename($archivo) : '';
$ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
if (!$archivo || !isset($tipos[$ext]) || !is_file($path)) { http_response_code(404); exit('No encontrado'); }

header('Content-Type: ' . $tipos[$ext]);
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($path);
