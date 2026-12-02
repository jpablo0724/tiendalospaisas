<?php
declare(strict_types=1);

$cfg = require __DIR__ . '/config.php';
date_default_timezone_set('America/Bogota');
const STORAGE = __DIR__ . '/storage'; // fuera de public_html: banco/ y comprobantes/

ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => !empty($_SERVER['HTTPS']),
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

function db(bool $nueva = false): PDO {
    static $pdo = null;
    global $cfg;
    if ($nueva) $pdo = null; // tras esperas largas la conexión puede haberse cerrado
    if ($pdo === null) {
        $pdo = new PDO(
            "mysql:host={$cfg['db_host']};dbname={$cfg['db_name']};charset=utf8mb4",
            $cfg['db_user'], $cfg['db_pass'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
    }
    return $pdo;
}

function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function csrf_token(): string {
    return $_SESSION['_csrf'] ??= bin2hex(random_bytes(16));
}

function check_csrf(): void {
    $t = $_SESSION['_csrf'] ?? '';
    if ($t === '' || !hash_equals($t, (string)($_POST['_csrf'] ?? ''))) {
        http_response_code(400);
        exit('Token CSRF inválido');
    }
}

function flash(string $msg, string $cat = 'error'): void { $_SESSION['_flash'][] = [$cat, $msg]; }
function take_flash(): array { $f = $_SESSION['_flash'] ?? []; unset($_SESSION['_flash']); return $f; }

function redirect(string $to): never { header("Location: $to"); exit; }

function current_user(): ?array {
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['user_id'])) {
            $st = db()->prepare('SELECT id, nombre, email, rol, acceso_hasta, ia_cupo FROM users WHERE id = ?');
            $st->execute([$_SESSION['user_id']]);
            $user = $st->fetch() ?: null;
        }
    }
    return $user;
}

function require_login(): array {
    $u = current_user();
    if (!$u) redirect('/login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? '/dashboard.php'));
    return $u;
}

function es_super(array $u): bool { return $u['rol'] === 'superadmin'; }

function require_super(): array {
    $u = require_login();
    if (!es_super($u)) { http_response_code(403); exit('Acceso restringido'); }
    return $u;
}

/** Estado del acceso al contenido: activo | pendiente | rechazado | vencido | sin_pago. */
function estado_acceso(array $u): array {
    if (es_super($u)) return ['estado' => 'activo', 'hasta' => null, 'nota' => null];
    $hasta = $u['acceso_hasta'] ?? null;
    if ($hasta && $hasta >= date('Y-m-d')) return ['estado' => 'activo', 'hasta' => $hasta, 'nota' => null];
    $st = db()->prepare('SELECT estado, nota FROM pagos WHERE user_id = ? ORDER BY id DESC LIMIT 1');
    $st->execute([$u['id']]);
    $p = $st->fetch();
    if ($p && $p['estado'] === 'pendiente') return ['estado' => 'pendiente', 'hasta' => $hasta, 'nota' => null];
    if ($p && $p['estado'] === 'rechazado') return ['estado' => 'rechazado', 'hasta' => $hasta, 'nota' => $p['nota']];
    if ($hasta) return ['estado' => 'vencido', 'hasta' => $hasta, 'nota' => null];
    return ['estado' => 'sin_pago', 'hasta' => null, 'nota' => null];
}

function tiene_acceso(array $u): bool { return estado_acceso($u)['estado'] === 'activo'; }

function fecha_es(?string $d): string { return $d ? date('d/m/Y', strtotime($d)) : ''; }

function safe_next(?string $t): string {
    return ($t && $t[0] === '/' && !str_starts_with($t, '//') && !str_contains($t, '\\')) ? $t : '/dashboard.php';
}

/** IP del cliente. Solo REMOTE_ADDR: las cabeceras X-Forwarded-For las puede falsificar cualquiera. */
function client_ip(): string { return substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45); }

/** Cuántos intentos de este tipo hizo la IP en la última hora. */
function recent_attempts(string $tipo): int {
    $st = db()->prepare('SELECT COUNT(*) FROM registro_intentos WHERE ip = ? AND tipo = ? AND creado_en > (NOW() - INTERVAL 1 HOUR)');
    $st->execute([client_ip(), $tipo]);
    return (int)$st->fetchColumn();
}

function log_attempt(string $tipo): void {
    db()->prepare('INSERT INTO registro_intentos (ip, tipo) VALUES (?, ?)')->execute([client_ip(), $tipo]);
    db()->exec('DELETE FROM registro_intentos WHERE creado_en < (NOW() - INTERVAL 1 DAY)');
}

function render(string $view, array $vars = []): void {
    extract($vars);
    require __DIR__ . "/views/$view.php";
}
