<?php
$titulo = 'Pagos y estudiantes'; $active = 'admin';
$etiquetas = ['activo' => 'Activo', 'pendiente' => 'En revisión', 'rechazado' => 'Rechazado', 'vencido' => 'Vencido', 'sin_pago' => 'Sin pago'];
$meses = ['', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
$etq_pago = ['pendiente' => 'En revisión', 'aprobado' => 'Aprobado', 'rechazado' => 'Rechazado'];
require __DIR__ . '/shell_top.php';
?>
      <section class="welcome">
        <h1>Pagos y estudiantes</h1>
        <p>Revisa los comprobantes y administra el acceso de cada estudiante.</p>
      </section>

      <section class="card">
        <h2>Comprobantes por revisar <span class="pill pendiente"><?= count($porRevisar) ?></span></h2>
        <?php if (!$porRevisar): ?>
          <p class="muted">No hay comprobantes pendientes.</p>
        <?php endif; ?>
        <?php foreach ($porRevisar as $p): ?>
        <div class="review">
          <div class="who">
            <strong><?= e($p['nombre']) ?></strong>
            <span><?= e($p['email']) ?> · <?= e(date('d/m/Y H:i', strtotime($p['creado_en']))) ?></span>
            <a href="/comprobante.php?id=<?= (int)$p['id'] ?>" target="_blank" rel="noopener">Ver comprobante</a>
          </div>
          <form method="post" class="row-form">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
            <input type="hidden" name="accion" value="aprobar">
            <label>Días de acceso <input type="number" name="dias" value="30" min="1" max="730" required></label>
            <button type="submit" class="btn-ok">Aprobar</button>
          </form>
          <form method="post" class="row-form">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
            <input type="hidden" name="accion" value="rechazar">
            <input type="text" name="nota" maxlength="255" placeholder="Motivo (opcional)" aria-label="Motivo del rechazo">
            <button type="submit" class="btn-no">Rechazar</button>
          </form>
        </div>
        <?php endforeach; ?>
      </section>

      <section class="card">
        <h2>Editor con IA</h2>
        <p class="muted">Ediciones hoy en toda la academia: <strong><?= (int)$ia_global ?></strong> de <?= (int)$ia_tope_global ?> (tope global diario). El cupo por defecto es de <?= (int)$ia_cupo_def ?> ediciones al mes por estudiante; en la tabla puedes fijar uno distinto (vacío = por defecto).</p>
      </section>

      <section class="card">
        <h2>Estudiantes <span class="pill"><?= count($estudiantes) ?></span></h2>
        <?php if (!$estudiantes): ?><p class="muted">Aún no hay estudiantes registrados.</p><?php else: ?>
        <div class="tbl-wrap">
        <table class="tbl">
          <thead><tr><th>Nombre</th><th>Estado</th><th>Acceso hasta</th><th>Historial de pagos</th><th>Dar acceso manual</th><th>Editor IA (este mes)</th></tr></thead>
          <tbody>
          <?php foreach ($estudiantes as $s): ?>
            <tr>
              <td><strong><?= e($s['nombre']) ?></strong><br><span class="muted"><?= e($s['email']) ?></span></td>
              <td><span class="pill <?= e($s['acceso']['estado']) ?>"><?= e($etiquetas[$s['acceso']['estado']]) ?></span></td>
              <td><?= e(fecha_es($s['acceso_hasta'])) ?: '—' ?></td>
              <td>
                <?php if (!$s['historial']): ?>
                  <span class="muted">Sin comprobantes</span>
                <?php else: ?>
                <details>
                  <summary><?= array_sum(array_map('count', $s['historial'])) ?> comprobante(s)</summary>
                  <?php foreach ($s['historial'] as $ym => $pagos): [$y, $m] = explode('-', $ym); ?>
                    <div style="margin-top:.5rem"><strong><?= e($meses[(int)$m] . ' ' . $y) ?></strong></div>
                    <?php foreach ($pagos as $p): ?>
                    <div style="font-size:.85em;margin:.2rem 0">
                      <?= e(date('d/m H:i', strtotime($p['creado_en']))) ?>
                      <span class="pill <?= e($p['estado']) ?>"><?= e($etq_pago[$p['estado']] ?? $p['estado']) ?></span>
                      <?php if ($p['dias']): ?><span class="muted"><?= (int)$p['dias'] ?> días</span><?php endif; ?>
                      <a href="/comprobante.php?id=<?= (int)$p['id'] ?>" target="_blank" rel="noopener">Ver comprobante</a>
                      <?php if ($p['nota']): ?><br><span class="muted">Motivo: <?= e($p['nota']) ?></span><?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                  <?php endforeach; ?>
                </details>
                <?php endif; ?>
              </td>
              <td>
                <form method="post" class="row-form">
                  <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="accion" value="dar_acceso">
                  <input type="hidden" name="user_id" value="<?= (int)$s['id'] ?>">
                  <input type="number" name="dias" value="30" min="1" max="730" required aria-label="Días">
                  <button type="submit" class="btn-no">Dar días</button>
                </form>
              </td>
              <td>
                <form method="post" class="row-form">
                  <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="accion" value="cupo_ia">
                  <input type="hidden" name="user_id" value="<?= (int)$s['id'] ?>">
                  <span class="muted"><?= (int)$s['ia_mes'] ?> /</span>
                  <input type="number" name="cupo" min="0" max="1000" value="<?= $s['ia_cupo'] === null ? '' : (int)$s['ia_cupo'] ?>" placeholder="<?= (int)$ia_cupo_def ?>" aria-label="Cupo mensual de ediciones">
                  <button type="submit" class="btn-no">Fijar</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        </div>
        <?php endif; ?>
      </section>
<?php require __DIR__ . '/shell_bottom.php'; ?>
</body>
</html>
