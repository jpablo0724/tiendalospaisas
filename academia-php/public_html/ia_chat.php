<?php
// Endpoint del chat de textos con IA (JSON). No consume créditos de imagen: tiene su propio tope diario de mensajes.
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/ia.php';
header('Content-Type: application/json; charset=utf-8');

function out(int $code, array $data): never {
    if (!headers_sent()) http_response_code($code);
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
session_write_close();

// Historial de la conversación (lo guarda el navegador): máx. 12 mensajes, el último es el del usuario.
$msgs = json_decode((string)($_POST['mensajes'] ?? ''), true);
if (!is_array($msgs) || !$msgs) out(400, ['error' => 'Escribe un mensaje.']);
$hist = [];
foreach (array_slice($msgs, -12) as $m) {
    $rol = $m['role'] ?? '';
    $txt = trim((string)($m['content'] ?? ''));
    if (!in_array($rol, ['user', 'assistant'], true) || $txt === '') continue;
    $hist[] = ['role' => $rol, 'content' => mb_substr($txt, 0, 4000)];
}
if (!$hist || end($hist)['role'] !== 'user') out(400, ['error' => 'Escribe un mensaje.']);
$ultimo = end($hist)['content'];
if (mb_strlen($ultimo) > 2000) out(400, ['error' => 'El mensaje es demasiado largo (máximo 2000 caracteres).']);

// Tope diario de mensajes de texto (los super admin no tienen límite).
$tope = (int)ia_cfg('ia_chat_diarios', 40);
$pdo = db();
$usados = 0;
if (!es_super($user)) {
    $st = $pdo->prepare("SELECT COUNT(*) FROM ia_usos WHERE user_id = ? AND estado = 'chat' AND DATE(creado_en) = CURDATE()");
    $st->execute([$user['id']]);
    $usados = (int)$st->fetchColumn();
    if ($usados >= $tope) out(429, ['error' => 'Alcanzaste el límite de mensajes de hoy. Vuelve mañana.']);
}

$key = (string)ia_cfg('openai_key', '');
if ($key === '') out(503, ['error' => 'El asistente no está disponible en este momento.']);

ignore_user_abort(true);
set_time_limit(200);
while (ob_get_level()) ob_end_clean();
header('X-Accel-Buffering: no');

$sys = 'Eres un asistente de redacción para emprendedores y dueños de tiendas en Latinoamérica. Ayudas a escribir y mejorar textos: '
    . 'descripciones de productos, publicaciones y guiones para redes sociales, mensajes de WhatsApp, anuncios, correos, slogans, respuestas a clientes y cualquier otro texto de negocio. '
    . 'Responde siempre en español, con un tono cercano y profesional, claro y listo para copiar y usar. '
    . 'Si falta información clave (producto, público, tono), haz una sola pregunta breve o propón una versión y ofrece ajustarla. '
    . 'Puedes usar formato simple (negritas con **, listas con - y títulos con ##). No inventes datos como precios, promociones o cifras que la persona no te dio. '
    . 'Si te piden algo ajeno a escribir textos, responde con amabilidad que aquí ayudas con textos y redacción.';

$base = [
    'model' => (string)ia_cfg('ia_chat_modelo', 'gpt-5.4-mini'),
    'messages' => array_merge([['role' => 'system', 'content' => $sys]], $hist),
];
$respuesta = null; $detalle = '';
// Razonamiento bajo para responder rápido; si el modelo no admite los parámetros, se reintenta sin ellos.
foreach ([['reasoning_effort' => 'low', 'max_completion_tokens' => 4000], []] as $extra) {
    $ch = curl_init('https://api.openai.com/v1/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 150, CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_NOPROGRESS => false, CURLOPT_PROGRESSFUNCTION => ia_latido(),
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $key, 'Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode($base + $extra, JSON_UNESCAPED_UNICODE),
    ]);
    $res = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($res !== false && $code === 200) {
        $j = json_decode($res, true);
        $r = trim((string)($j['choices'][0]['message']['content'] ?? ''));
        if ($r !== '') { $respuesta = $r; break; }
        $detalle = 'respuesta vacía';
        continue;
    }
    $detalle = "HTTP $code " . substr((string)$res, 0, 160);
    if ($code !== 400) break;
}

$pdo = db(true); // la conexión pudo cerrarse durante la espera
if ($respuesta === null) {
    try { $pdo->prepare("INSERT INTO ia_usos (user_id, estado, prompt, origen, error) VALUES (?, 'error', ?, 'chat', ?)")
        ->execute([$user['id'], mb_substr($ultimo, 0, 500), substr($detalle, 0, 250)]); } catch (Throwable $e) {}
    out(502, ['error' => 'No pudimos generar la respuesta. Inténtalo de nuevo.']);
}
try { $pdo->prepare("INSERT INTO ia_usos (user_id, estado, prompt, origen) VALUES (?, 'chat', ?, 'chat')")
    ->execute([$user['id'], mb_substr($ultimo, 0, 500)]); } catch (Throwable $e) {}

out(200, ['respuesta' => $respuesta, 'quedan' => es_super($user) ? null : max(0, $tope - $usados - 1)]);
