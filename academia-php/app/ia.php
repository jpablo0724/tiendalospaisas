<?php
// Editor con IA: límites por cuenta, reserva atómica de créditos y llamada a OpenAI.
// Un crédito = una edición. Solo las ediciones 'ok' consumen crédito; si la IA falla, no se cobra.

function ia_cfg(string $k, $def) { global $cfg; return $cfg[$k] ?? $def; }

/** Mientras esperamos a OpenAI enviamos un espacio cada 5 s para que el hosting no corte la petición (~55 s). */
function ia_latido(): Closure {
    return function () { static $t = 0; if (time() - $t >= 5) { $t = time(); echo ' '; @flush(); } return 0; };
}

/** Interruptor general: mientras sea false, los estudiantes ven «Pronto». El super admin sí puede usarlo. */
function ia_activo(): bool { return (bool)ia_cfg('ia_activo', false); }

const IA_FILTRO_VALIDAS = "(estado = 'ok' OR (estado = 'procesando' AND creado_en > NOW() - INTERVAL 3 MINUTE))";

/** Uso y límites de un usuario. Los super admin no tienen límite personal. */
function ia_estado(array $u): array {
    $super = es_super($u);
    $cupo = $super ? null : (int)($u['ia_cupo'] ?? ia_cfg('ia_cupo_mensual', 20));
    $tope = $super ? null : (int)ia_cfg('ia_tope_diario', 5);
    $st = db()->prepare("SELECT COUNT(*) AS mes, COALESCE(SUM(DATE(creado_en) = CURDATE()), 0) AS hoy
                         FROM ia_usos WHERE user_id = ? AND creado_en >= DATE_FORMAT(NOW(), '%Y-%m-01') AND " . IA_FILTRO_VALIDAS);
    $st->execute([$u['id']]);
    $r = $st->fetch();
    $mes = (int)$r['mes']; $hoy = (int)$r['hoy'];
    return [
        'mes' => $mes, 'hoy' => $hoy, 'cupo' => $cupo, 'tope' => $tope,
        'quedan_mes' => $cupo === null ? null : max(0, $cupo - $mes),
        'quedan_hoy' => $tope === null ? null : max(0, $tope - $hoy),
    ];
}

function ia_global_hoy(): int {
    return (int)db()->query("SELECT COUNT(*) FROM ia_usos WHERE DATE(creado_en) = CURDATE() AND " . IA_FILTRO_VALIDAS)->fetchColumn();
}

/** Reserva un crédito de forma atómica. Devuelve [id, null] o [null, mensaje]. */
function ia_reservar(array $u, string $prompt, ?string $origen): array {
    $pdo = db();
    $pdo->query("SELECT GET_LOCK('ia_reserva', 5)")->fetchAll();
    try {
        if (!es_super($u)) {
            $e = ia_estado($u);
            if ($e['quedan_mes'] <= 0) return [null, 'Ya usaste todos tus créditos de este mes.'];
            if ($e['quedan_hoy'] <= 0) return [null, 'Alcanzaste el límite de ediciones de hoy. Vuelve mañana.'];
            if (ia_global_hoy() >= (int)ia_cfg('ia_tope_global_diario', 100)) {
                return [null, 'El editor está en pausa por alta demanda. Inténtalo de nuevo más tarde.'];
            }
        }
        $st = $pdo->prepare("SELECT COUNT(*) FROM ia_usos WHERE user_id = ? AND estado = 'procesando' AND creado_en > NOW() - INTERVAL 3 MINUTE");
        $st->execute([$u['id']]);
        if ((int)$st->fetchColumn() > 0) return [null, 'Ya tienes una edición en proceso. Espera a que termine.'];

        $pdo->prepare('INSERT INTO ia_usos (user_id, prompt, origen) VALUES (?, ?, ?)')->execute([$u['id'], $prompt, $origen]);
        return [(int)$pdo->lastInsertId(), null];
    } finally {
        $pdo->query("SELECT RELEASE_LOCK('ia_reserva')")->fetchAll();
    }
}

/** Reduce la imagen a 1024 px máx. y la convierte a PNG. Devuelve la ruta temporal o null. */
function ia_preparar_imagen(string $src, int $max = 1024): ?string {
    $info = @getimagesize($src);
    if (!$info || $info[0] * $info[1] > 40_000_000) return null;
    $crear = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp'][$info[2]] ?? null;
    if (!$crear) return null;
    $im = @$crear($src);
    if (!$im) return null;
    [$w, $h] = [imagesx($im), imagesy($im)];
    $esc = min(1, $max / max($w, $h));
    $nw = max(1, (int)round($w * $esc)); $nh = max(1, (int)round($h * $esc));
    $dst = imagecreatetruecolor($nw, $nh);
    imagealphablending($dst, false); imagesavealpha($dst, true);
    imagecopyresampled($dst, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
    $tmp = tempnam(sys_get_temp_dir(), 'ia_') . '.png';
    $ok = imagepng($dst, $tmp, 6);
    imagedestroy($im); imagedestroy($dst);
    return $ok ? $tmp : null;
}

/** Construye un cuerpo multipart/form-data (permite repetir el campo image[]). */
function ia_multipart(array $campos, array $archivos): array {
    $b = '----ia' . bin2hex(random_bytes(12));
    $body = '';
    foreach ($campos as $k => $v) {
        $body .= "--$b\r\nContent-Disposition: form-data; name=\"$k\"\r\n\r\n$v\r\n";
    }
    foreach ($archivos as [$campo, $nombre, $mime, $ruta]) {
        $body .= "--$b\r\nContent-Disposition: form-data; name=\"$campo\"; filename=\"$nombre\"\r\nContent-Type: $mime\r\n\r\n"
               . file_get_contents($ruta) . "\r\n";
    }
    return [$body . "--$b--\r\n", $b];
}

/**
 * Llama a OpenAI. $png es la imagen a editar; $refs son imágenes de referencia opcionales (logo, producto, estilo).
 * Devuelve [bytesPNG|null, mensajeParaElUsuario|null, detalleTecnico|null].
 */
function ia_openai_editar(string $png, string $instruccion, array $refs = [], bool $iter = false, bool $pulida = false, string $size = 'auto'): array {
    $key = (string)ia_cfg('openai_key', '');
    if ($key === '') return [null, 'El editor no está disponible en este momento.', 'sin openai_key'];

    if ($pulida) {
        // La instrucción ya viene de dirección de arte profesional: solo reforzamos lo esencial.
        $prompt = 'Ejecuta con precisión la siguiente dirección de arte profesional. Conserva exactamente el producto principal, su envase, sus logotipos y los textos de las etiquetas, salvo que se pida cambiarlos. ';
    } else {
        $prompt = 'Actúa como un retocador y director de arte profesional de publicidad y e-commerce. Entrega una imagen final de calidad de estudio: '
            . 'composición equilibrada, iluminación realista y coherente, sombras y reflejos naturales, bordes limpios y recortes precisos, colores fieles y vivos, '
            . 'máxima nitidez, sin artefactos ni deformaciones. Conserva exactamente el producto principal, su envase, sus logotipos y los textos de las etiquetas '
            . '(sin alterar ni inventar palabras), salvo que la instrucción pida cambiarlos. Todo texto nuevo debe estar en español, con ortografía correcta y tipografía profesional. '
            . 'No añadas marcas de agua ni elementos que no se pidan. ';
    }
    if ($iter) {
        $prompt .= 'La primera imagen es el resultado de la edición anterior: aplica ÚNICAMENTE el cambio que se pide ahora y mantén todo lo demás exactamente igual. ';
    }
    if ($refs) {
        $prompt .= 'La primera imagen es la que debes editar; las demás (' . count($refs) . ') son imágenes de referencia: úsalas como muestra de lo que hay que añadir o imitar (por ejemplo un logotipo, un producto o un estilo), según la instrucción. ';
    }
    $prompt .= 'Instrucción: ' . $instruccion;

    $archivos = [['image[]', 'imagen.png', 'image/png', $png]];
    foreach ($refs as $i => $r) $archivos[] = ['image[]', 'referencia' . ($i + 1) . '.png', 'image/png', $r];
    [$body, $boundary] = ia_multipart([
        'model' => (string)ia_cfg('ia_modelo', 'gpt-image-2.5-sunburst'),
        'prompt' => $prompt,
        'size' => $size,
        'quality' => (string)ia_cfg('ia_calidad', 'high'),
        'n' => '1',
    ], $archivos);

    $ch = curl_init('https://api.openai.com/v1/images/edits');
    curl_setopt_array($ch, [
        CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 290, CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $key, 'Content-Type: multipart/form-data; boundary=' . $boundary],
        CURLOPT_POSTFIELDS => $body,
        // Mientras OpenAI trabaja, enviamos un espacio cada 5 s para que el hosting no corte la petición (~55 s).
        CURLOPT_NOPROGRESS => false,
        CURLOPT_PROGRESSFUNCTION => ia_latido(),
    ]);
    $res = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $cerr = curl_error($ch);
    curl_close($ch);

    if ($res === false) return [null, 'No pudimos conectar con el servicio de IA. Inténtalo de nuevo.', 'curl: ' . $cerr];
    $j = json_decode($res, true);
    if ($code === 200 && !empty($j['data'][0]['b64_json'])) {
        $bytes = base64_decode($j['data'][0]['b64_json'], true);
        if ($bytes !== false) return [$bytes, null, null];
    }
    $msg = (string)($j['error']['message'] ?? 'respuesta inesperada');
    $cod = (string)($j['error']['code'] ?? '');
    $detalle = "HTTP $code $cod: " . substr($msg, 0, 200);
    if ($size !== 'auto' && $code === 400 && stripos($msg, 'size') !== false) {
        return ia_openai_editar($png, $instruccion, $refs, $iter, $pulida, 'auto'); // tamaño no admitido: reintento automático
    }
    if (str_contains($cod, 'moderation') || str_contains($cod, 'content_policy') || stripos($msg, 'safety') !== false) {
        return [null, 'No pudimos procesar esa imagen o instrucción por las políticas de contenido. Prueba con otra descripción.', $detalle];
    }
    if ($code === 429 || str_contains($cod, 'quota') || str_contains($cod, 'billing')) {
        return [null, 'El servicio está saturado en este momento. Inténtalo de nuevo en unos minutos.', $detalle];
    }
    return [null, 'No se pudo generar la edición. No se descontó ningún crédito; inténtalo de nuevo.', $detalle];
}

/** Tamaño de salida según el formato que sugiere el Director de Arte. */
function ia_size(string $fmt): string {
    return ['1:1' => '1024x1024', '4:5' => '1024x1280', '9:16' => '864x1536'][$fmt] ?? 'auto';
}

/** Máximo de consultas al Director por usuario y día (no consumen crédito, pero tienen un costo mínimo). */
function ia_consulta_permitida(array $u): bool {
    if (es_super($u)) return true;
    $st = db()->prepare("SELECT COUNT(*) FROM ia_usos WHERE user_id = ? AND estado = 'consulta' AND DATE(creado_en) = CURDATE()");
    $st->execute([$u['id']]);
    return (int)$st->fetchColumn() < (int)ia_cfg('ia_consultas_diarias', 40);
}

/** Versión ligera (JPEG) de una imagen preparada, como data URL, para que el Director de Arte la vea. */
function ia_data_url(string $png, int $max): ?string {
    $im = @imagecreatefrompng($png);
    if (!$im) return null;
    [$w, $h] = [imagesx($im), imagesy($im)];
    $esc = min(1, $max / max($w, $h));
    $nw = max(1, (int)round($w * $esc)); $nh = max(1, (int)round($h * $esc));
    $dst = imagecreatetruecolor($nw, $nh);
    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255)); // transparencias sobre blanco
    imagecopyresampled($dst, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
    ob_start(); imagejpeg($dst, null, 85); $jpg = ob_get_clean();
    imagedestroy($im); imagedestroy($dst);
    return $jpg ? 'data:image/jpeg;base64,' . base64_encode($jpg) : null;
}

/**
 * Paso previo: el "Director de Arte" (modelo de texto con visión) mira la imagen, interpreta la petición y la convierte
 * en órdenes de edición concretas, o decide aclarar / rechazar / avisar que un video no se puede editar.
 * Devuelve null si falla (el editor seguirá con la petición tal cual).
 */
function ia_director(string $peticion, bool $iter, int $nRefs, array $hist, ?array $previa, ?string $png = null, array $refs = []): ?array {
    $key = (string)ia_cfg('openai_key', '');
    $sys = (string)@file_get_contents(__DIR__ . '/prompts/director-arte.md');
    if ($key === '' || $sys === '') return null;

    $u = '';
    if ($previa) {
        $u .= "Conversación previa: la persona pidió «{$previa['q']}» y tú preguntaste: «{$previa['a']}».\nSu respuesta ahora es:\n";
    }
    $u .= "Petición: " . $peticion . "\n\nContexto técnico:\n"
        . '- Edición sobre un resultado anterior: ' . ($iter ? 'sí' : 'no') . "\n"
        . '- Imágenes de referencia adjuntas: ' . $nRefs . "\n";
    if ($hist) $u .= '- Cambios anteriores pedidos (del más antiguo al más reciente): ' . json_encode($hist, JSON_UNESCAPED_UNICODE) . "\n";
    $u .= "\nLa primera imagen adjunta es la imagen base; las siguientes (si hay) son referencias. Responde solo con el JSON indicado.";

    $contenido = [['type' => 'text', 'text' => $u]];
    if ($png && ($d = ia_data_url($png, 1024))) {
        $contenido[] = ['type' => 'image_url', 'image_url' => ['url' => $d, 'detail' => 'high']];
    }
    foreach ($refs as $r) {
        if ($d = ia_data_url($r, 512)) $contenido[] = ['type' => 'image_url', 'image_url' => ['url' => $d, 'detail' => 'low']];
    }

    $base = [
        'model' => (string)ia_cfg('ia_director_modelo', 'gpt-5.4-mini'),
        'messages' => [['role' => 'system', 'content' => $sys], ['role' => 'user', 'content' => $contenido]],
        'response_format' => ['type' => 'json_object'],
    ];
    $j = null;
    // Razonamiento bajo: la visión ya aporta la comprensión y así responde más rápido; si el modelo no admite el parámetro, se reintenta sin él.
    foreach ([['reasoning_effort' => (string)ia_cfg('ia_director_razonamiento', 'low'), 'max_completion_tokens' => 5000], []] as $extra) {
        $ch = curl_init('https://api.openai.com/v1/chat/completions');
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 90, CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_NOPROGRESS => false, CURLOPT_PROGRESSFUNCTION => ia_latido(),
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $key, 'Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($base + $extra, JSON_UNESCAPED_UNICODE),
        ]);
        $res = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($res !== false && $code === 200) { $j = json_decode($res, true); break; }
        $GLOBALS['ia_director_error'] = "HTTP $code " . substr((string)$res, 0, 160);
        if ($code !== 400) return null;
    }
    $out = json_decode((string)($j['choices'][0]['message']['content'] ?? ''), true);
    if (!is_array($out) || !in_array($out['tipo'] ?? '', ['editar_imagen', 'video', 'aclarar', 'fuera_de_alcance'], true)) {
        $GLOBALS['ia_director_error'] = 'respuesta no válida del director';
        return null;
    }
    $lista = fn($v) => array_values(array_filter(array_map(fn($x) => mb_substr(trim((string)$x), 0, 400), is_array($v) ? $v : []), fn($x) => $x !== ''));
    $out['analisis'] = mb_substr(trim((string)($out['analisis'] ?? '')), 0, 400);
    $out['mensaje_usuario'] = mb_substr(trim((string)($out['mensaje_usuario'] ?? '')), 0, 400);
    $out['formato_sugerido'] = in_array($out['formato_sugerido'] ?? '', ['1:1', '4:5', '9:16'], true) ? $out['formato_sugerido'] : 'sin_cambio';

    // Instrucción final para el motor de imágenes, armada con las órdenes del Director (órdenes numeradas = más obediencia).
    $cambios = $lista($out['cambios'] ?? []);
    $conservar = $lista($out['conservar'] ?? []);
    $acabado = mb_substr(trim((string)($out['acabado'] ?? '')), 0, 400);
    $ins = '';
    if ($cambios) {
        if ($out['analisis'] !== '') $ins .= 'IMAGEN BASE: ' . $out['analisis'] . "\n\n";
        $ins .= "CAMBIOS A REALIZAR (ejecuta todos, de forma clara y visible):\n";
        foreach ($cambios as $i => $c) $ins .= ($i + 1) . '. ' . $c . "\n";
        if ($conservar) { $ins .= "\nCONSERVAR EXACTAMENTE IGUAL:\n"; foreach ($conservar as $c) $ins .= '- ' . $c . "\n"; }
        if ($acabado !== '') $ins .= "\nACABADO: " . $acabado . "\n";
    } elseif (!empty($out['instruccion'])) {
        $ins = mb_substr(trim((string)$out['instruccion']), 0, 2500);
    }
    $out['instruccion'] = mb_substr(trim($ins), 0, 3000);
    if ($out['tipo'] === 'editar_imagen' && $out['instruccion'] === '') return null;
    return $out;
}
