<?php
$titulo = 'Editor con IA'; $active = 'ia';
$super = es_super($user);
$sinCupo = !$super && ($uso['quedan_mes'] <= 0 || $uso['quedan_hoy'] <= 0);
$pct = ($uso['cupo'] ?? 0) > 0 ? min(100, (int)round($uso['mes'] * 100 / $uso['cupo'])) : 0;
require __DIR__ . '/shell_top.php';
?>
      <section class="welcome">
        <h1>Editor con IA</h1>
        <p>Sube una imagen o elige una del banco, describe el cambio y la IA la edita por ti.</p>
      </section>

      <?php if ($pronto): ?>
      <section class="card coming">
        <span class="soon big">Pronto</span>
        <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9z"/><path d="M19 15l.7 1.8 1.8.7-1.8.7L19 20l-.7-1.8-1.8-.7 1.8-.7z"/></svg>
        <h2>Muy pronto podrás editar tus imágenes con IA</h2>
        <p class="muted">Cambia fondos, mejora la luz y adapta tus piezas a cada campaña con solo describir lo que quieres. Estamos terminando los últimos detalles.</p>
      </section>
      <?php elseif ($bloqueado): ?>
      <div class="status <?= e($acceso['estado']) ?>">
        <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
        <div><strong>Editor bloqueado</strong><span>Se habilita cuando tu pago esté aprobado.</span></div>
        <a class="dl" href="/pago.php">Ir a mi pago</a>
      </div>
      <?php else: ?>
      <?php if (!ia_activo()): ?><p class="notice ok">Vista previa solo para ti: los estudiantes todavía ven «Pronto».</p><?php endif; ?>

      <div class="meter" id="meter">
        <?php if ($super): ?>
          <strong>Sin límite personal</strong><span>Has hecho <b id="m-mes"><?= (int)$uso['mes'] ?></b> ediciones este mes.</span>
        <?php else: ?>
          <div class="meter-txt"><strong><span id="m-resta"><?= (int)$uso['quedan_mes'] ?></span> créditos disponibles este mes</strong>
            <span>Usaste <b id="m-mes"><?= (int)$uso['mes'] ?></b> de <?= (int)$uso['cupo'] ?> · Hoy: <b id="m-hoy"><?= (int)$uso['hoy'] ?></b> de <?= (int)$uso['tope'] ?></span></div>
          <div class="bar" aria-hidden="true"><i id="m-bar" style="width:<?= $pct ?>%"></i></div>
        <?php endif; ?>
      </div>

      <div class="ia-grid">
        <section class="card">
          <form id="ia-form" class="stack" enctype="multipart/form-data">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="ruta" id="ia-ruta" value="<?= e($ruta) ?>">

            <h2>1. Elige la imagen</h2>
            <div class="drop" id="drop">
              <img id="ia-prev" alt="" <?= $ruta ? 'src="/media.php?f=' . e(urlencode($ruta)) . '&s=thumb"' : 'hidden' ?>>
              <div id="drop-txt" <?= $ruta ? 'hidden' : '' ?>>
                <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/></svg>
                <strong>Haz clic para subir una imagen</strong>
                <span>JPG, PNG o WEBP · máx. 8 MB</span>
              </div>
              <input type="file" name="imagen" id="ia-file" accept="image/jpeg,image/png,image/webp">
            </div>
            <button type="button" class="linkbtn" id="reset" hidden>Empezar con otra imagen</button>
            <p class="muted" id="ia-src"><?= $ruta ? 'Usando una imagen del banco. Si subes otra, la reemplaza.' : 'O abre una imagen del banco y pulsa «Editar con IA».' ?></p>

            <h2>2. ¿Qué quieres cambiar?</h2>
            <div class="chips presets" role="group" aria-label="Ejemplos">
              <button type="button" class="chip" data-p="Cambia el fondo por un fondo navideño con luces y adornos rosados">Fondo navideño</button>
              <button type="button" class="chip" data-p="Cambia el fondo por un fondo blanco limpio, estilo foto de catálogo">Fondo blanco</button>
              <button type="button" class="chip" data-p="Cambia el fondo por un ambiente de Black Friday, negro con detalles dorados">Black Friday</button>
              <button type="button" class="chip" data-p="Mejora la iluminación y los colores para que se vea más profesional">Mejorar luz</button>
            </div>
            <div class="composer">
              <textarea name="prompt" id="ia-prompt" rows="4" maxlength="400" required placeholder="Ej: cambia el fondo por una playa al atardecer, o agrega mi logo en la esquina"></textarea>
              <div class="comp-bar">
                <button type="button" class="attach" id="attach" title="Adjuntar imágenes de referencia">
                  <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="m21.4 11.1-8.5 8.5a5.5 5.5 0 0 1-7.8-7.8l8.5-8.5a3.7 3.7 0 0 1 5.2 5.2l-8.5 8.5a1.8 1.8 0 0 1-2.6-2.6l7.8-7.8"/></svg>
                  Adjuntar referencia
                </button>
                <span class="muted" id="ref-hint">Logo, producto o muestra · hasta 3</span>
                <small class="muted comp-count"><span id="ia-count">0</span>/400</small>
              </div>
              <div class="refs" id="refs"></div>
              <input type="file" id="ref-file" accept="image/jpeg,image/png,image/webp" multiple hidden>
            </div>

            <button type="submit" class="dl" id="ia-go" <?= $sinCupo ? 'disabled' : '' ?>>Generar edición · 1 crédito</button>
            <p class="notice error" id="ia-err" hidden></p>
            <p class="notice ok" id="ia-aviso" hidden></p>
            <?php if ($sinCupo): ?><p class="notice error">Alcanzaste tu límite. <?= $uso['quedan_mes'] <= 0 ? 'Tus créditos se renuevan el próximo mes.' : 'Vuelve mañana.' ?></p><?php endif; ?>
          </form>
        </section>

        <section class="card ia-out" id="ia-out">
          <h2>Resultado</h2>
          <div class="out-box" id="out-box">
            <p class="muted" id="out-empty">Aquí aparecerá tu imagen editada.</p>
            <div class="spin" id="out-spin" hidden><i></i><span>Generando… puede tardar hasta un minuto.</span></div>
            <img id="out-img" alt="Imagen editada" hidden>
          </div>
          <div class="vers" id="vers" hidden></div>
          <a class="dl" id="out-dl" href="#" download="edicion-ia.png" hidden>
            <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/></svg>
            Descargar
          </a>
          <p class="muted nota-dir" id="out-nota" hidden></p>
          <p class="muted ai-note" id="out-note">Imagen generada con inteligencia artificial.</p>
          <p class="muted ai-note" id="out-warn" hidden><strong>Descárgala ahora:</strong> no se guarda en la academia y desaparece al salir de esta página.</p>
        </section>
      </div>

      <?php endif; ?>
<?php require __DIR__ . '/shell_bottom.php'; ?>
<?php if (!$bloqueado && !$pronto): ?>
  <script>
    (function () {
      var $ = function (id) { return document.getElementById(id); };
      var form = $('ia-form'), file = $('ia-file'), prev = $('ia-prev'), prompt = $('ia-prompt'), err = $('ia-err'), go = $('ia-go');
      var super_ = <?= $super ? 'true' : 'false' ?>, cupo = <?= (int)($uso['cupo'] ?? 0) ?>, tope = <?= (int)($uso['tope'] ?? 0) ?>;
      var srcInicial = $('ia-src').textContent, phInicial = prompt.placeholder;
      var LABEL = 'Generar edición · 1 crédito', LABEL2 = 'Aplicar cambio · 1 crédito', MAX = 8;
      var versions = [], cur = -1, bloqueadoPorLimite = false, previa = null;

      function modo() {
        var it = versions.length > 0;
        $('reset').hidden = !it;
        if (!bloqueadoPorLimite && !go.dataset.busy) go.textContent = it ? LABEL2 : LABEL;
        prompt.placeholder = it ? 'Escribe otro cambio sobre esta imagen. Ej: hazla más brillante, o quita el texto de arriba' : phInicial;
        $('ia-src').textContent = it ? 'Los cambios se aplican sobre la versión v' + (cur + 1) + '. Elige otra abajo para volver atrás.' : srcInicial;
      }
      function pintarVersiones() {
        var box = $('vers'); box.innerHTML = ''; box.hidden = !versions.length;
        versions.forEach(function (v, i) {
          var b = document.createElement('button'); b.type = 'button'; b.className = 'ver' + (i === cur ? ' on' : ''); b.title = v.label;
          var im = document.createElement('img'); im.src = v.url; im.alt = '';
          var sp = document.createElement('span'); sp.textContent = 'v' + (i + 1);
          b.appendChild(im); b.appendChild(sp);
          b.addEventListener('click', function () { elegir(i); });
          box.appendChild(b);
        });
      }
      function elegir(i) {
        cur = i;
        $('out-img').src = versions[i].url; $('out-img').hidden = false; $('out-empty').hidden = true;
        $('out-dl').href = versions[i].url; $('out-dl').setAttribute('download', 'edicion-ia-v' + (i + 1) + '.png'); $('out-dl').hidden = false;
        $('out-warn').hidden = false;
        prev.src = versions[i].url; prev.hidden = false; $('drop-txt').hidden = true;
        pintarVersiones(); modo();
      }
      function limpiarSalida() {
        $('out-img').hidden = true; $('out-dl').hidden = true; $('out-warn').hidden = true; $('out-empty').hidden = false;
      }
      function empezarDeCero() {
        versions.forEach(function (v) { URL.revokeObjectURL(v.url); });
        versions = []; cur = -1; file.value = ''; $('ia-ruta').value = '';
        prev.hidden = true; prev.removeAttribute('src'); $('drop-txt').hidden = false;
        refs = []; pintarRefs(); limpiarSalida(); pintarVersiones(); modo();
      }

      file.addEventListener('change', function () {
        var f = file.files[0]; if (!f) return;
        var hubo = versions.length > 0;
        versions.forEach(function (v) { URL.revokeObjectURL(v.url); }); versions = []; cur = -1;
        $('ia-ruta').value = '';
        prev.src = URL.createObjectURL(f); prev.hidden = false; $('drop-txt').hidden = true;
        srcInicial = f.name;
        if (hubo) limpiarSalida();
        pintarVersiones(); modo();
      });
      $('reset').addEventListener('click', empezarDeCero);
      prompt.addEventListener('input', function () { $('ia-count').textContent = prompt.value.length; });
      document.querySelectorAll('.presets .chip').forEach(function (b) {
        b.addEventListener('click', function () { prompt.value = b.dataset.p; prompt.dispatchEvent(new Event('input')); prompt.focus(); });
      });

      // Imágenes de referencia (hasta 3): se mantienen en un arreglo y se añaden al envío.
      var refs = [], refFile = $('ref-file');
      function pintarRefs() {
        var box = $('refs'); box.innerHTML = '';
        refs.forEach(function (f, i) {
          var d = document.createElement('div'); d.className = 'ref';
          var im = document.createElement('img'); im.src = URL.createObjectURL(f); im.alt = f.name;
          var x = document.createElement('button'); x.type = 'button'; x.textContent = '×'; x.setAttribute('aria-label', 'Quitar ' + f.name);
          x.addEventListener('click', function () { refs.splice(i, 1); pintarRefs(); });
          d.appendChild(im); d.appendChild(x); box.appendChild(d);
        });
        $('ref-hint').textContent = refs.length ? refs.length + ' de 3 adjuntas' : 'Logo, producto o muestra · hasta 3';
        $('attach').disabled = refs.length >= 3;
      }
      $('attach').addEventListener('click', function () { refFile.click(); });
      refFile.addEventListener('change', function () {
        Array.prototype.forEach.call(refFile.files, function (f) { if (refs.length < 3) refs.push(f); });
        refFile.value = ''; pintarRefs();
      });

      function fallo(m) { err.textContent = m; err.hidden = false; }
      form.addEventListener('submit', function (e) {
        e.preventDefault(); err.hidden = true; $('ia-aviso').hidden = true;
        var it = versions.length > 0;
        if (!it && !file.files[0] && !$('ia-ruta').value) return fallo('Sube una imagen o elige una del banco.');
        var instruccion = prompt.value;
        go.dataset.busy = '1'; go.disabled = true; go.textContent = 'Generando…';
        $('out-empty').hidden = true; $('out-img').hidden = true; $('out-dl').hidden = true; $('out-warn').hidden = true; $('out-spin').hidden = false;
        $('ia-out').scrollIntoView({ behavior: 'smooth', block: 'nearest' });

        var fd = new FormData(form); refs.forEach(function (f) { fd.append('refs[]', f); });
        versions.slice(-5).forEach(function (v) { fd.append('hist[]', v.label); });
        if (previa) { fd.append('previa_peticion', previa.q); fd.append('previa_pregunta', previa.a); }
        previa = null;
        if (it) { fd.delete('imagen'); fd.delete('ruta'); fd.append('imagen', versions[cur].blob, 'base.png'); fd.append('iteracion', '1'); }

        fetch('/ia_editar.php', { method: 'POST', body: fd, credentials: 'same-origin' })
          .then(function (r) { return r.json().then(function (j) { return { ok: r.ok && !j.error, j: j }; }, function () { return { ok: false, j: { error: 'Respuesta inesperada del servidor.' } }; }); })
          .then(function (r) {
            $('out-spin').hidden = true;
            if (r.ok && r.j.aviso) { // el Director de Arte responde sin generar (aclaración, video, fuera de alcance): no se gasta crédito
              if (versions.length) elegir(cur); else $('out-empty').hidden = false;
              $('ia-aviso').textContent = r.j.aviso.mensaje; $('ia-aviso').hidden = false;
              if (r.j.aviso.tipo === 'aclarar') { previa = { q: instruccion, a: r.j.aviso.mensaje }; prompt.value = ''; prompt.dispatchEvent(new Event('input')); prompt.focus(); }
              return;
            }
            if (!r.ok) { if (versions.length) elegir(cur); else $('out-empty').hidden = false; return fallo(r.j.error || 'No se pudo generar la edición.'); }
            return fetch(r.j.imagen).then(function (x) { return x.blob(); }).then(function (blob) {
              if (versions.length >= MAX) { URL.revokeObjectURL(versions[0].url); versions.shift(); }
              versions.push({ blob: blob, url: URL.createObjectURL(blob), label: instruccion });
              prompt.value = ''; prompt.dispatchEvent(new Event('input')); refs = []; pintarRefs();
              elegir(versions.length - 1);
              $('out-nota').textContent = r.j.nota ? 'Director de arte: ' + r.j.nota : ''; $('out-nota').hidden = !r.j.nota;
              if ($('m-mes')) $('m-mes').textContent = r.j.uso.mes;
              if ($('m-hoy')) $('m-hoy').textContent = r.j.uso.hoy;
              if (!super_) {
                $('m-resta').textContent = Math.max(0, cupo - r.j.uso.mes);
                $('m-bar').style.width = Math.min(100, Math.round(r.j.uso.mes * 100 / cupo)) + '%';
                if (r.j.uso.mes >= cupo || r.j.uso.hoy >= tope) { bloqueadoPorLimite = true; go.textContent = 'Límite alcanzado'; }
              }
            });
          })
          .catch(function () { $('out-spin').hidden = true; if (versions.length) elegir(cur); else $('out-empty').hidden = false; fallo('Error de conexión. Inténtalo de nuevo.'); })
          .then(function () { delete go.dataset.busy; if (!bloqueadoPorLimite) { go.disabled = false; modo(); } });
      });
    })();
  </script>
<?php endif; ?>
</body>
</html>
