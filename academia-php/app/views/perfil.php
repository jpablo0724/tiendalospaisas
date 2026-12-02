<?php
$titulo = 'Mi perfil'; $active = 'perfil';
require __DIR__ . '/shell_top.php';
?>
      <section class="welcome">
        <h1>Mi perfil</h1>
        <p>Actualiza tus datos y cambia tu contraseña.</p>
      </section>

      <section class="card form-card">
        <h2>Datos personales</h2>
        <form method="post" class="stack">
          <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="accion" value="datos">
          <label class="fld">Nombre completo
            <input type="text" name="nombre" required maxlength="120" autocomplete="name" value="<?= e($user['nombre']) ?>">
          </label>
          <label class="fld">Correo electrónico
            <input type="email" name="email" id="p-email" required maxlength="190" autocomplete="email" value="<?= e($user['email']) ?>">
          </label>
          <label class="fld" id="p-actual-wrap" hidden>Contraseña actual <small>(necesaria para cambiar el correo)</small>
            <input type="password" name="actual" autocomplete="current-password">
          </label>
          <button type="submit" class="dl">Guardar cambios</button>
        </form>
      </section>

      <section class="card form-card">
        <h2>Cambiar contraseña</h2>
        <form method="post" class="stack">
          <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="accion" value="password">
          <label class="fld">Contraseña actual
            <input type="password" name="actual" required autocomplete="current-password">
          </label>
          <label class="fld">Contraseña nueva <small>(mínimo 8 caracteres)</small>
            <input type="password" name="nueva" required minlength="8" autocomplete="new-password">
          </label>
          <label class="fld">Confirmar contraseña nueva
            <input type="password" name="confirmar" required minlength="8" autocomplete="new-password">
          </label>
          <button type="submit" class="dl">Actualizar contraseña</button>
        </form>
      </section>
<?php require __DIR__ . '/shell_bottom.php'; ?>
  <script>
    (function () {
      var email = document.getElementById('p-email'), wrap = document.getElementById('p-actual-wrap'), orig = email.value;
      email.addEventListener('input', function () {
        var cambia = email.value.trim().toLowerCase() !== orig;
        wrap.hidden = !cambia; wrap.querySelector('input').required = cambia;
      });
    })();
  </script>
</body>
</html>
