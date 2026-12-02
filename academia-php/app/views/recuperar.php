<?php
$title = 'Recuperar contraseña'; $heading = 'Recupera tu contraseña';
$sub = 'Escribe tu correo y te enviaremos un enlace para elegir una contraseña nueva.';
require __DIR__ . '/auth_layout_top.php';
?>
<form method="post" novalidate>
  <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
  <div class="field">
    <label for="email">Correo electrónico</label>
    <input id="email" type="email" name="email" required autofocus autocomplete="email" placeholder="tu@correo.com" value="<?= e($email ?? '') ?>">
  </div>
  <button type="submit" class="btn">Enviar enlace</button>
</form>
<p class="alt"><a href="/login.php">Volver a iniciar sesión</a></p>
<?php require __DIR__ . '/auth_layout_bottom.php'; ?>
