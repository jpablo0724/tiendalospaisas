<?php
// Endpoint del editor con IA (JSON). Valida, reserva crédito, llama a OpenAI y guarda el resultado.
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/ia.php';
header('Content-Type: application/json; charset=utf-8');

function out(int $code, array $data): never {
    if (!headers_sent()) http_response_code($code); // si ya enviamos latidos, el error viaja en el cuerpo
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

$user = current_user();
if (!$user) out(401, ['error' => 'Tu sesión expiró. Vuelve a iniciar sesión.']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(405, ['error' => 'Método no permitido']);
$t = $_SESSION['_csrf'] ?? '';
if ($t === '' || !hash_equals($t, (string)($_POST['_csrf'] ?? ''))) out(400, ['error' => 'Sesión inválida, recarga la página.']);
if (!ia_activo() && !es_super($user)) out(403, ['error' => 'El editor con IA estará disponible muy pronto.']);
if (!tiene_acceso($user)) out(403, ['error' => 'El editor se habilita con tu pago aprobado.']);
session_write_close(); // la llamada a la IA es larga: no bloquear el resto de la sesión

// --- Validar entrada (barato) antes de reservar crédito ---
$prompt = trim(preg_replace('/\s+/u', ' ', (string)($_POST['prompt'] ?? '')));
if (mb_strlen($prompt) < 3) out(400, ['error' => 'Describe qué quieres cambiar.']);
if (mb_strlen($prompt) > 400) out(400, ['error' => 'La instrucción es demasiado larga (máximo 400 caracteres).']);

$origen = null; $fuente = null;
$ruta = (string)($_POST['ruta'] ?? '');
if ($ruta !== '') {
    if (!preg_match('#^(navidad|black-friday)/[^/\\\\]+$#', $ruta) || str_contains($ruta, '..')) out(400, ['error' => 'Imagen no válida.']);
    $fuente = STORAGE . '/banco/' . $ruta;
    if (!is_file($fuente)) out(400, ['error' => 'Imagen no válida.']);
    $origen = $ruta;
} else {
    $f = $_FILES['imagen'] ?? null;
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) out(400, ['error' => 'Sube una imagen o elige una del banco.']);
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 8 * 1024 * 1024) out(400, ['error' => 'La imagen es demasiado grande (máximo 8 MB).']);
    $fuente = $f['tmp_name'];
    $origen = 'subida';
}
$iter = !empty($_POST['iteracion']);
if ($iter) $origen = 'iteración';
$png = ia_preparar_imagen($fuente, 1536);
if (!$png) out(400, ['error' => 'Formato no válido. Usa una imagen JPG, PNG o WEBP.']);

// Imágenes de referencia opcionales (hasta 3): logotipo, producto o muestra de lo que se quiere añadir.
$refs = [];
$limpiar = function () use ($png, &$refs) { @unlink($png); foreach ($refs as $r) @unlink($r); };
$rf = $_FILES['refs'] ?? null;
if ($rf && is_array($rf['name'])) {
    $n = 0;
    foreach (array_keys($rf['name']) as $i) {
        if ($rf['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
        if (++$n > 3) { $limpiar(); out(400, ['error' => 'Puedes adjuntar hasta 3 imágenes de referencia.']); }
        if ($rf['error'][$i] !== UPLOAD_ERR_OK || $rf['size'][$i] > 8 * 1024 * 1024) { $limpiar(); out(400, ['error' => 'Una imagen de referencia es demasiado grande (máximo 8 MB).']); }
        $p = ia_preparar_imagen($rf['tmp_name'][$i], 768);
        if (!$p) { $limpiar(); out(400, ['error' => 'Las referencias deben ser imágenes JPG, PNG o WEBP.']); }
        $refs[] = $p;
    }
}
if ($refs) $origen .= ' +' . count($refs) . ' ref.';

// A partir de aquí hay esperas largas: sin buffers, sin abortar si el navegador se desconecta y con tiempo de sobra.
ignore_user_abort(true);
set_time_limit(300);
while (ob_get_level()) ob_end_clean();
header('X-Accel-Buffering: no');

// --- Paso previo: el Director de Arte interpreta la petición (no consume crédito) ---
$hist = [];
foreach ((array)($_POST['hist'] ?? []) as $h) { if (is_string($h) && trim($h) !== '' && count($hist) < 5) $hist[] = mb_substr(trim($h), 0, 200); }
$previa = null;
$pq = mb_substr(trim((string)($_POST['previa_peticion'] ?? '')), 0, 400);
$pa = mb_substr(trim((string)($_POST['previa_pregunta'] ?? '')), 0, 400);
if ($pq !== '' && $pa !== '') $previa = ['q' => $pq, 'a' => $pa];

if (!ia_consulta_permitida($user)) { $limpiar(); out(429, ['error' => 'Hiciste muchas consultas hoy. Vuelve mañana.']); }
$dir = ia_director($prompt, $iter, count($refs), $hist, $previa, $png, $refs);
$pdo = db(true); // la conexión pudo cerrarse durante la espera
try {
    $pdo->prepare("INSERT INTO ia_usos (user_id, estado, prompt, origen, error) VALUES (?, 'consulta', ?, ?, ?)")
        ->execute([$user['id'], $prompt, $origen, $dir ? $dir['tipo'] : substr('director no disponible: ' . ($GLOBALS['ia_director_error'] ?? ''), 0, 250)]);
} catch (Throwable $e) {}

if ($dir && $dir['tipo'] !== 'editar_imagen') {
    $limpiar();
    out(200, ['aviso' => ['tipo' => $dir['tipo'], 'mensaje' => $dir['mensaje_usuario'] ?: 'No pude procesar esa petición. Intenta describirla de otra forma.']]);
}
$instruccion = $dir['instruccion'] ?? $prompt; // si el Director falla, se usa la petición tal cual
$pulida = $dir !== null;
$size = $dir ? ia_size($dir['formato_sugerido']) : 'auto';
$nota = $dir['mensaje_usuario'] ?? '';

// --- Reservar crédito (atómico) ---
[$id, $motivo] = ia_reservar($user, $prompt, $origen);
if (!$id) { $limpiar(); out(429, ['error' => $motivo]); }

ignore_user_abort(true);
set_time_limit(300);
while (ob_get_level()) ob_end_clean();
header('X-Accel-Buffering: no');
[$bytes, $msg, $detalle] = ia_openai_editar($png, $instruccion, $refs, $iter, $pulida, $size);
$limpiar();

// La conexión a la base de datos pudo cerrarse durante la espera: abrimos una nueva.
$pdo = db(true);

if ($bytes === null) {
    try { $pdo->prepare("UPDATE ia_usos SET estado = 'error', error = ? WHERE id = ?")->execute([substr((string)$detalle, 0, 250), $id]); } catch (Throwable $e) {}
    out(502, ['error' => $msg]);
}

// La imagen NO se guarda en el servidor: viaja directo al navegador para verla y descargarla ahora.
try { $pdo->prepare("UPDATE ia_usos SET estado = 'ok' WHERE id = ?")->execute([$id]); } catch (Throwable $e) {}

$uso = ['mes' => 0, 'cupo' => null, 'hoy' => 0, 'tope' => null];
try { $e = ia_estado($user); $uso = ['mes' => $e['mes'], 'cupo' => $e['cupo'], 'hoy' => $e['hoy'], 'tope' => $e['tope']]; } catch (Throwable $e) {}
out(200, ['imagen' => 'data:image/png;base64,' . base64_encode($bytes), 'uso' => $uso, 'nota' => $nota]);
