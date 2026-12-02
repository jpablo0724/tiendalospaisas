<?php
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/ia.php';
$user = require_login();

$acceso = estado_acceso($user);
$bloqueado = $acceso['estado'] !== 'activo';
$uso = ia_estado($user);

// Imagen del banco preseleccionada desde la vista ampliada (?ruta=navidad/archivo.png)
$ruta = (string)($_GET['ruta'] ?? '');
if (!preg_match('#^(navidad|black-friday)/[^/\\\\]+\.(jpe?g|png|webp)$#i', $ruta) || str_contains($ruta, '..') || !is_file(STORAGE . '/banco/' . $ruta)) $ruta = '';

$pronto = !ia_activo() && !es_super($user);
render('editor', compact('user', 'acceso', 'bloqueado', 'uso', 'ruta', 'pronto'));
