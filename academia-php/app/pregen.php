<?php
// Uso (por SSH): php app/pregen.php  -> genera miniaturas y vistas de todo el banco.
if (PHP_SAPI !== 'cli') exit;
require __DIR__ . '/thumbs.php';
const STORAGE = __DIR__ . '/storage';
foreach (glob(STORAGE . '/banco/*/*') as $f) {
    $ruta = basename(dirname($f)) . '/' . basename($f);
    foreach (array_keys(VARIANTES) as $t) {
        $r = variante($f, $ruta, $t);
        echo $r ? "ok  " : "--  ", $t, ' ', $ruta, PHP_EOL;
    }
}
