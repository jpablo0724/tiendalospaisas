<?php
require __DIR__ . '/../app/bootstrap.php';
$user = require_login();

// Los archivos viven en app/storage/banco/<carpeta>/ (fuera de la web) y se sirven por media.php.
$carpetas = ['navidad' => 'Navidad', 'black-friday' => 'Black Friday'];
$categorias = array_values($carpetas);
$titulos = db()->query('SELECT ruta, titulo FROM banco_titulos')->fetchAll(PDO::FETCH_KEY_PAIR);
$es_super = es_super($user);
$acceso = estado_acceso($user);
$bloqueado = $acceso['estado'] !== 'activo';
$imagenes = [];
foreach ($carpetas as $dir => $nombre) {
    $files = glob(STORAGE . "/banco/$dir/*.{jpg,jpeg,png,webp,gif,mp4,webm,mov}", GLOB_BRACE) ?: [];
    natcasesort($files);
    foreach ($files as $f) {
        $base = basename($f);
        $ext = strtolower(pathinfo($base, PATHINFO_EXTENSION));
        $url = '/media.php?f=' . rawurlencode($dir . '/' . $base);
        $imagenes[] = [
            'ruta' => $dir . '/' . $base,
            'titulo' => $titulos[$dir . '/' . $base] ?? ucfirst(trim(preg_replace('/[-_]+/', ' ', pathinfo($base, PATHINFO_FILENAME)))),
            'categoria' => $nombre,
            'formato' => strtoupper($ext === 'jpeg' ? 'jpg' : $ext),
            'url' => $url,
            'descarga' => $url . '&d=1',
            'miniatura' => $url . '&s=thumb',
            'vista' => $url . '&s=view',
            'borrosa' => $url . '&s=blur',
            'archivo' => $base,
            'video' => in_array($ext, ['mp4', 'webm', 'mov'], true),
            'reproducible' => in_array($ext, ['mp4', 'webm'], true),
        ];
    }
}
require __DIR__ . '/../app/ia.php';
$ia_visible = ia_activo() || $es_super;
$instrucciones = (string)($cfg['pago_instrucciones'] ?? '');
render('dashboard', compact('user', 'categorias', 'imagenes', 'es_super', 'acceso', 'bloqueado', 'instrucciones', 'ia_visible'));
