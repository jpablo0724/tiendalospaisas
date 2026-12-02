<?php
$title = 'Iniciar sesión'; $heading = 'Bienvenido de nuevo';
$sub = 'Ingresa con tu correo y contraseña para continuar.';
require __DIR__ . '/auth_layout_top.php';
?>
<form method="post" novalidate>
  <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
  <div class="field">
    <label for="email">Correo electrónico</label>
    <input id="email" type="email" name="email" required autofocus autocomplete="email" placeholder="tu@correo.com" value="<?= e($email ?? '') ?>">
  </div>
  <div class="field">
    <label for="password">Contraseña</label>
    <div class="pw">
      <input id="password" type="password" name="password" required autocomplete="current-password" placeholder="Tu contraseña">
      <button type="button" class="toggle" data-toggle="password" aria-pressed="false">Mostrar</button>
    </div>
    <a class="forgot" href="/recuperar.php">¿Olvidaste tu contraseña?</a>
  </div>
  <button type="submit" class="btn">Entrar</button>
</form>
<?php if (!empty($noVerificado)): ?>
<form method="post" action="/reenviar.php" style="margin-top:14px">
  <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
  <input type="hidden" name="email" value="<?= e($email) ?>">
  <button type="submit" class="btn">Reenviar enlace de confirmación</button>
</form>
<?php endif; ?>
<p class="alt">¿No tienes cuenta? <a href="/registro.php">Regístrate</a></p>
<?php require __DIR__ . '/auth_layout_bottom.php'; ?>
