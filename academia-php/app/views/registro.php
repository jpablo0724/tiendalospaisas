<?php
$title = 'Registro'; $heading = 'Crea tu cuenta'; $sub = 'Empieza en menos de un minuto.';
require __DIR__ . '/auth_layout_top.php';
?>
<form method="post">
  <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
  <div style="position:absolute;left:-9999px" aria-hidden="true">
    <label for="web">No llenes este campo</label>
    <input id="web" type="text" name="web" tabindex="-1" autocomplete="off">
  </div>
  <div class="field">
    <label for="nombre">Nombre completo</label>
    <input id="nombre" type="text" name="nombre" required autofocus autocomplete="name" placeholder="Tu nombre" value="<?= e($nombre ?? '') ?>">
  </div>
  <div class="field">
    <label for="email">Correo electrónico</label>
    <input id="email" type="email" name="email" required autocomplete="email" placeholder="tu@correo.com" value="<?= e($email ?? '') ?>">
  </div>
  <div class="field">
    <label for="password">Contraseña <small>(mín. 8 caracteres)</small></label>
    <div class="pw">
      <input id="password" type="password" name="password" required minlength="8" autocomplete="new-password">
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
  <button type="submit" class="btn">Crear cuenta</button>
</form>
<p class="alt">¿Ya tienes cuenta? <a href="/login.php">Inicia sesión</a></p>
<?php require __DIR__ . '/auth_layout_bottom.php'; ?>
