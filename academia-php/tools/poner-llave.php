<?php
// Se ejecuta en el servidor (lo sube guardar-llave-openai.ps1). Lee la llave por STDIN y la añade a config.php
// de forma segura: respalda, valida la sintaxis y solo entonces reemplaza el archivo.
$f = $argv[1] ?? (__DIR__ . '/config.php');
$key = trim((string)stream_get_contents(STDIN));
if (!preg_match('/^sk-[A-Za-z0-9_\-]{20,}$/', $key)) { fwrite(STDERR, "Llave invalida\n"); exit(1); }

$s = file_get_contents($f);
$linea = "    'openai_key' => " . var_export($key, true) . ",\n";
if (preg_match("/^\\s*'openai_key'\\s*=>.*$\\n?/m", $s)) {
    $nuevo = preg_replace("/^\\s*'openai_key'\\s*=>.*$\\n?/m", addcslashes($linea, '\\$'), $s, 1);
} else {
    $pos = strrpos($s, ');');
    if ($pos === false) { fwrite(STDERR, "Formato de config.php inesperado\n"); exit(1); }
    $nuevo = substr($s, 0, $pos) . $linea . substr($s, $pos);
}

// Valida la sintaxis sin ejecutar nada (exec() está desactivado en el hosting).
try { token_get_all($nuevo, TOKEN_PARSE); }
catch (ParseError $e) { fwrite(STDERR, "El resultado tenia errores; no se modifico nada
"); exit(1); }
$tmp = $f . '.nuevo.php';
file_put_contents($tmp, $nuevo);

copy($f, $f . '.bak');
rename($tmp, $f);
$c = require $f;
echo (($c['openai_key'] ?? '') === $key) ? "OK\n" : "No se pudo verificar\n";
