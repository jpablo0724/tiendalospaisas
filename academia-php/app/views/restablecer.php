<?php
$title = 'Nueva contraseña'; $heading = 'Elige una contraseña nueva';
$sub = 'Mínimo 8 caracteres.';
require __DIR__ . '/auth_layout_top.php';
?>
<form method="post">
  <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
  <input type="hidden" name="token" value="<?= e($token) ?>">
  <div class="field">
    <label for="password">Contraseña nueva</label>
    <div class="pw">
      <input id="password" type="password" name="password" required minlength="8" autofocus autocomplete="new-password">
      <button type="button" class="toggle" data-toggle="password" aria-pressed="false">Mostrar</button>
    </div>
  </div>
  <div class="field">
    <label for="confirmar">Confirmar contraseña</label>
    <div class="pw">
      <input id="confirmar" type="password" name="confirmar" required minlength="8" autocomplete="new-password">
      <button type="button" class="toggle" data-toggle="confirmar" aria-pressed="false">Mostrar</button>
    </div>
  </div>
  <button type="submit" class="btn">Guardar contraseña</button>
</form>
<?php require __DIR__ . '/auth_layout_bottom.php'; ?>
