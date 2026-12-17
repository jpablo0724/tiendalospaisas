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

// Mensajes de texto restantes hoy (null = sin límite). No consumen créditos de imagen.
$chatTope = (int)ia_cfg('ia_chat_diarios', 40);
$chatQuedan = null;
if (!es_super($user) && !$pronto && !$bloqueado) {
    $st = db()->prepare("SELECT COUNT(*) FROM ia_usos WHERE user_id = ? AND estado = 'chat' AND DATE(creado_en) = CURDATE()");
    $st->execute([$user['id']]);
    $chatQuedan = max(0, $chatTope - (int)$st->fetchColumn());
}
$tab = ($_GET['tab'] ?? '') === 'texto' ? 'texto' : 'imagen';
render('editor', compact('user', 'acceso', 'bloqueado', 'uso', 'ruta', 'pronto', 'chatQuedan', 'tab'));
