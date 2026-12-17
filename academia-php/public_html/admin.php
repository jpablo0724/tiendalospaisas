<?php
require __DIR__ . '/../app/bootstrap.php';
$user = require_super();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $accion = (string)($_POST['accion'] ?? '');
    $dias = (int)($_POST['dias'] ?? 0);
    $hoy = date('Y-m-d');
    $nuevaFecha = function (?string $actual, int $dias) use ($hoy): string {
        $base = ($actual && $actual > $hoy) ? $actual : $hoy;
        return date('Y-m-d', strtotime("$base +$dias days"));
    };
    $pdo = db();

    if ($accion === 'aprobar' && $dias >= 1 && $dias <= 730) {
        $pdo->beginTransaction();
        $st = $pdo->prepare("SELECT user_id FROM pagos WHERE id = ? AND estado = 'pendiente' FOR UPDATE");
        $st->execute([(int)($_POST['id'] ?? 0)]);
        $uid = $st->fetchColumn();
        if ($uid) {
            $st = $pdo->prepare('SELECT acceso_hasta FROM users WHERE id = ?');
            $st->execute([$uid]);
            $hasta = $nuevaFecha($st->fetchColumn() ?: null, $dias);
            $pdo->prepare("UPDATE pagos SET estado = 'aprobado', dias = ?, revisado_en = NOW(), revisado_por = ? WHERE id = ?")->execute([$dias, $user['id'], (int)$_POST['id']]);
            $pdo->prepare('UPDATE users SET acceso_hasta = ? WHERE id = ?')->execute([$hasta, $uid]);
            flash('Pago aprobado. Acceso hasta el ' . fecha_es($hasta) . '.', 'ok');
        } else {
            flash('Ese pago ya fue revisado.');
        }
        $pdo->commit();
    } elseif ($accion === 'rechazar') {
        $nota = mb_substr(trim((string)($_POST['nota'] ?? '')), 0, 255);
        $st = $pdo->prepare("UPDATE pagos SET estado = 'rechazado', nota = ?, revisado_en = NOW(), revisado_por = ? WHERE id = ? AND estado = 'pendiente'");
        $st->execute([$nota !== '' ? $nota : null, $user['id'], (int)($_POST['id'] ?? 0)]);
        flash($st->rowCount() ? 'Comprobante rechazado.' : 'Ese pago ya fue revisado.', $st->rowCount() ? 'ok' : 'error');
    } elseif ($accion === 'dar_acceso' && $dias >= 1 && $dias <= 730) {
        $st = $pdo->prepare("SELECT id, acceso_hasta FROM users WHERE id = ? AND rol = 'estudiante'");
        $st->execute([(int)($_POST['user_id'] ?? 0)]);
        if ($u = $st->fetch()) {
            $hasta = $nuevaFecha($u['acceso_hasta'], $dias);
            $pdo->prepare('UPDATE users SET acceso_hasta = ? WHERE id = ?')->execute([$hasta, $u['id']]);
            flash('Acceso concedido hasta el ' . fecha_es($hasta) . '.', 'ok');
        }
    } elseif ($accion === 'cupo_ia') {
        $raw = trim((string)($_POST['cupo'] ?? ''));
        $cupo = $raw === '' ? null : max(0, min(1000, (int)$raw));
        $pdo->prepare("UPDATE users SET ia_cupo = ? WHERE id = ? AND rol = 'estudiante'")->execute([$cupo, (int)($_POST['user_id'] ?? 0)]);
        flash($cupo === null ? 'Cupo de IA restablecido al valor por defecto.' : "Cupo de IA fijado en $cupo ediciones al mes.", 'ok');
    } else {
        flash('Acción no válida.');
    }
    redirect('/admin.php');
}

$porRevisar = db()->query("SELECT p.id, p.creado_en, u.nombre, u.email FROM pagos p JOIN users u ON u.id = p.user_id WHERE p.estado = 'pendiente' ORDER BY p.id")->fetchAll();
$estudiantes = db()->query("SELECT u.id, u.nombre, u.email, u.rol, u.acceso_hasta, u.ia_cupo, u.creado_en,
    (SELECT COUNT(*) FROM ia_usos i WHERE i.user_id = u.id AND i.estado = 'ok' AND i.creado_en >= DATE_FORMAT(NOW(), '%Y-%m-01')) AS ia_mes
    FROM users u WHERE u.rol = 'estudiante' ORDER BY u.id DESC")->fetchAll();
require __DIR__ . '/../app/ia.php';
$ia_global = ia_global_hoy();
$ia_tope_global = (int)ia_cfg('ia_tope_global_diario', 100);
$ia_cupo_def = (int)ia_cfg('ia_cupo_mensual', 20);
// Historial de pagos por estudiante, agrupado mes a mes (más reciente primero).
$historial = [];
foreach (db()->query('SELECT id, user_id, estado, dias, nota, creado_en FROM pagos ORDER BY id DESC')->fetchAll() as $p) {
    $historial[$p['user_id']][date('Y-m', strtotime($p['creado_en']))][] = $p;
}
foreach ($estudiantes as &$s) { $s['acceso'] = estado_acceso($s); $s['historial'] = $historial[$s['id']] ?? []; }
unset($s);
render('admin', compact('user', 'porRevisar', 'estudiantes', 'ia_global', 'ia_tope_global', 'ia_cupo_def'));
