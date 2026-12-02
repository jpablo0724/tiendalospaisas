<?php
require __DIR__ . '/../app/bootstrap.php';
$user = require_login();
header('Content-Type: application/json; charset=utf-8');

function out(int $code, array $data): never { http_response_code($code); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(405, ['error' => 'Método no permitido']);
if (!es_super($user)) out(403, ['error' => 'Solo el super admin puede editar nombres']);
$t = $_SESSION['_csrf'] ?? '';
if ($t === '' || !hash_equals($t, (string)($_POST['_csrf'] ?? ''))) out(400, ['error' => 'Sesión inválida, recarga la página']);

$ruta = (string)($_POST['ruta'] ?? '');
$titulo = trim(preg_replace('/\s+/u', ' ', (string)($_POST['titulo'] ?? '')));

// La ruta debe ser un archivo existente dentro de banco/<categoria>/.
if (!preg_match('#^(navidad|black-friday)/[^/\\\\]+$#', $ruta) || !is_file(STORAGE . '/banco/' . $ruta)) out(400, ['error' => 'Archivo no válido']);
if ($titulo === '' || mb_strlen($titulo) > 80) out(400, ['error' => 'El nombre debe tener entre 1 y 80 caracteres']);

db()->prepare('INSERT INTO banco_titulos (ruta, titulo) VALUES (?, ?) ON DUPLICATE KEY UPDATE titulo = VALUES(titulo)')->execute([$ruta, $titulo]);
out(200, ['titulo' => $titulo]);
