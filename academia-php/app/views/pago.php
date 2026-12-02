<?php
$titulo = 'Mi pago'; $active = 'pago';
$e = $acceso['estado'];
$msgs = [
    'sin_pago'  => ['Contenido bloqueado', 'Para acceder al banco de imágenes realiza tu pago y sube el comprobante.'],
    'pendiente' => ['Comprobante en revisión', 'Recibimos tu comprobante. En cuanto lo aprobemos se habilitará tu contenido.'],
    'rechazado' => ['Comprobante rechazado', $acceso['nota'] ? 'Motivo: ' . $acceso['nota'] . '. Sube un nuevo comprobante.' : 'Sube un nuevo comprobante.'],
    'vencido'   => ['Tu acceso venció', 'Venció el ' . fecha_es($acceso['hasta']) . '. Sube el comprobante de tu nuevo pago para renovarlo.'],
    'activo'    => ['Acceso activo', 'Tienes acceso hasta el ' . fecha_es($acceso['hasta']) . '. Puedes subir un nuevo comprobante para renovarlo.'],
];
[$h, $p] = $msgs[$e];
$etiquetas = ['pendiente' => 'En revisión', 'aprobado' => 'Aprobado', 'rechazado' => 'Rechazado'];
require __DIR__ . '/shell_top.php';
?>
      <section class="welcome">
        <h1>Mi pago</h1>
        <p>Sube tu comprobante para habilitar el contenido de la academia.</p>
      </section>

      <div class="status <?= e($e) ?>">
        <strong><?= e($h) ?></strong>
        <span><?= e($p) ?></span>
      </div>

      <?php if ($instrucciones !== ''): ?>
      <section class="card">
        <h2>Cómo pagar</h2>
        <p class="pre"><?= e($instrucciones) ?></p>
      </section>
      <?php endif; ?>

      <section class="card">
        <h2>Subir comprobante</h2>
        <?php if ($e === 'pendiente'): ?>
          <p class="muted">Ya enviaste un comprobante. Podrás subir otro cuando lo hayamos revisado.</p>
        <?php else: ?>
        <form method="post" enctype="multipart/form-data" class="upload">
          <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
          <input type="file" name="comprobante" accept="image/jpeg,image/png,image/webp,application/pdf" required aria-label="Comprobante de pago">
          <p class="muted">Imagen (JPG, PNG, WEBP) o PDF. Máximo 5 MB.</p>
          <button type="submit" class="dl">Enviar comprobante</button>
        </form>
        <?php endif; ?>
      </section>

      <?php if ($historial): ?>
      <section class="card">
        <h2>Historial</h2>
        <table class="tbl">
          <thead><tr><th>Fecha</th><th>Estado</th><th>Nota</th></tr></thead>
          <tbody>
          <?php foreach ($historial as $h): ?>
            <tr><td><?= e(date('d/m/Y H:i', strtotime($h['creado_en']))) ?></td><td><span class="pill <?= e($h['estado']) ?>"><?= e($etiquetas[$h['estado']] ?? $h['estado']) ?></span></td><td><?= e($h['nota'] ?? '') ?></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </section>
      <?php endif; ?>
<?php require __DIR__ . '/shell_bottom.php'; ?>
</body>
</html>
