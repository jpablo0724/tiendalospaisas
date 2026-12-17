<?php
$titulo = 'Banco de imágenes'; $active = 'banco';
$avisos = [
    'sin_pago'  => ['Contenido bloqueado', 'Realiza tu pago y sube el comprobante para desbloquear todo el contenido.', 'Subir comprobante'],
    'pendiente' => ['Comprobante en revisión', 'Recibimos tu comprobante. Habilitaremos tu contenido en cuanto lo aprobemos.', 'Ver estado'],
    'rechazado' => ['Comprobante rechazado', $acceso['nota'] ? 'Motivo: ' . $acceso['nota'] : 'Sube un nuevo comprobante para desbloquear el contenido.', 'Subir nuevo comprobante'],
    'vencido'   => ['Tu acceso venció', 'Venció el ' . fecha_es($acceso['hasta']) . '. Sube el comprobante de tu nuevo pago para renovarlo.', 'Renovar acceso'],
];
require __DIR__ . '/shell_top.php';
?>
      <section class="welcome">
        <h1>Banco de imágenes</h1>
        <p>Encuentra y descarga imágenes para tus ventas y publicaciones.</p>
      </section>

      <?php if ($bloqueado): [$ah, $ap, $ab] = $avisos[$acceso['estado']]; ?>
      <div class="status <?= e($acceso['estado']) ?>">
        <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
        <div><strong><?= e($ah) ?></strong><span><?= e($ap) ?></span></div>
        <a class="dl" href="/pago.php"><?= e($ab) ?></a>
        <?php if ($instrucciones !== '' && $acceso['estado'] !== 'pendiente'): ?>
        <div class="pay"><span class="pay-t">Cómo pagar</span><p><?= e($instrucciones) ?></p></div>
        <?php endif; ?>
      </div>
      <?php elseif (!$es_super && $acceso['hasta']): ?>
      <p class="until">Acceso activo hasta el <?= e(fecha_es($acceso['hasta'])) ?></p>
      <?php endif; ?>

      <section class="tools">
        <div class="search">
          <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
          <input id="q" type="search" placeholder="Buscar por nombre o categoría" aria-label="Buscar imágenes">
        </div>
        <div class="filters">
          <div class="chips" role="group" aria-label="Categorías">
            <button type="button" class="chip on" data-cat="">Todas <small><?= count($imagenes) ?></small></button>
            <?php foreach ($categorias as $c): $n = count(array_filter($imagenes, fn($i) => $i['categoria'] === $c)); ?><button type="button" class="chip" data-cat="<?= e($c) ?>"><?= e($c) ?> <small><?= $n ?></small></button><?php endforeach; ?>
          </div>
          <span class="count" id="count" aria-live="polite"><?= count($imagenes) ?> imágenes</span>
        </div>
      </section>

      <section class="gallery" id="gallery">
        <?php foreach ($imagenes as $im): ?>
        <article class="img-card<?= $bloqueado ? ' locked' : '' ?>" data-ruta="<?= e($im['ruta']) ?>" data-cat="<?= e($im['categoria']) ?>" data-title="<?= e(mb_strtolower($im['titulo'])) ?>">
          <?php if ($bloqueado): ?>
          <div class="thumb lock-thumb">
            <?php if (!$im['video']): ?><img class="blur" src="<?= e($im['borrosa']) ?>" alt="" loading="lazy" decoding="async"><?php endif; ?>
            <span class="lock-ic"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg></span>
            <span class="badge cat"><?= e($im['categoria']) ?></span>
            <span class="badge kind"><?= $im['video'] ? 'Video' : 'Imagen' ?></span>
          </div>
          <div class="body">
            <div class="meta">
              <h3><?= e($im['titulo']) ?></h3>
              <p><?= e($im['formato']) ?></p>
            </div>
            <a class="dl alt" href="/pago.php">Desbloquear</a>
          </div>
          <?php else: ?>
          <button type="button" class="thumb" data-open aria-label="Ver <?= e($im['titulo']) ?>"
                  data-ruta="<?= e($im['ruta']) ?>" data-url="<?= e($im['url']) ?>" data-view="<?= e($im['vista']) ?>" data-title="<?= e($im['titulo']) ?>" data-cat="<?= e($im['categoria']) ?>"
                  data-fmt="<?= e($im['formato']) ?>" data-file="<?= e($im['archivo']) ?>" data-dl="<?= e($im['descarga']) ?>" data-video="<?= $im['reproducible'] ? '1' : '0' ?>" data-poster="<?= e($im['portada']) ?>">
            <?php if ($im['portada']): ?>
            <img src="<?= e($im['portada']) ?>" alt="" loading="lazy" decoding="async">
            <?php if ($im['reproducible']): ?><span class="play"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg></span><?php endif; ?>
            <?php elseif ($im['reproducible']): ?>
            <video src="<?= e($im['url']) ?>#t=0.1" preload="metadata" muted playsinline></video>
            <span class="play"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg></span>
            <?php elseif ($im['video']): ?>
            <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m10 9 5 3-5 3z"/></svg>
            <?php else: ?>
            <img src="<?= e($im['miniatura']) ?>" alt="" loading="lazy" decoding="async">
            <?php endif; ?>
            <span class="badge cat"><?= e($im['categoria']) ?></span>
            <span class="badge kind"><?= $im['video'] ? 'Video' : 'Imagen' ?></span>
          </button>
          <div class="body">
            <div class="meta">
              <h3><?= e($im['titulo']) ?></h3>
              <p><?= e($im['formato']) ?></p>
            </div>
            <?php if ($es_super): ?>
            <form class="edit-form" hidden>
              <input type="text" name="titulo" maxlength="80" value="<?= e($im['titulo']) ?>" aria-label="Nombre">
              <div class="edit-actions">
                <button type="submit" class="btn-save">Guardar</button>
                <button type="button" class="btn-cancel">Cancelar</button>
              </div>
              <p class="edit-err" hidden></p>
            </form>
            <?php endif; ?>
            <a class="dl" href="<?= e($im['descarga']) ?>" aria-label="Descargar <?= e($im['titulo']) ?>">
              <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/></svg>
              Descargar
            </a>
            <?php if ($es_super): ?>
            <button type="button" class="btn-edit">
              <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
              Editar nombre
            </button>
            <?php endif; ?>
          </div>
          <?php endif; ?>
        </article>
        <?php endforeach; ?>
        <p class="empty" id="empty" hidden>No encontramos imágenes con ese criterio.</p>
      </section>
<?php require __DIR__ . '/shell_bottom.php'; ?>

  <?php if (!$bloqueado): ?>
  <dialog class="viewer" id="viewer" aria-label="Vista ampliada">
    <div class="v-wrap">
      <button type="button" class="v-close" id="vclose" aria-label="Cerrar"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg></button>
      <div class="v-media" id="vmedia"></div>
      <div class="v-info">
        <div class="v-tags"><span id="vcat"></span><span id="vfmt"></span></div>
        <h2 id="vtitle"></h2>
        <a class="dl" id="vdl" href="#">
          <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/></svg>
          Descargar
        </a>
        <?php if ($ia_visible): ?>
        <a class="dl alt" id="vedit" href="#" hidden>
          <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9z"/></svg>
          Editar con IA
        </a>
        <?php endif; ?>
      </div>
    </div>
  </dialog>
  <script>
    (function () {
      var dlg = document.getElementById('viewer'), media = document.getElementById('vmedia');
      function close() { media.innerHTML = ''; if (dlg.open) dlg.close(); }
      document.querySelectorAll('[data-open]').forEach(function (b) {
        b.addEventListener('click', function () {
          var d = b.dataset, el;
          if (d.video === '1') { el = document.createElement('video'); el.controls = true; el.autoplay = true; el.playsInline = true; if (d.poster) el.poster = d.poster; el.src = d.url; }
          else if (/\.mov$/i.test(d.file)) { el = document.createElement('p'); el.style.color = '#fff'; el.style.padding = '1rem'; el.textContent = 'Este formato no se puede previsualizar. Descárgalo para verlo.'; }
          else { el = document.createElement('img'); el.alt = d.title; el.src = d.view; }
          media.innerHTML = ''; media.appendChild(el);
          document.getElementById('vtitle').textContent = d.title;
          document.getElementById('vcat').textContent = d.cat;
          document.getElementById('vfmt').textContent = d.fmt;
          document.getElementById('vdl').href = d.dl;
          var ed = document.getElementById('vedit'); if (ed) ed.hidden = d.video === '1' || /\.(mov|mp4|webm|gif)$/i.test(d.file); if (ed) ed.href = '/editor.php?ruta=' + encodeURIComponent(d.ruta);
          dlg.showModal();
        });
      });
      document.getElementById('vclose').addEventListener('click', close);
      dlg.addEventListener('click', function (e) { if (e.target === dlg) close(); });
      dlg.addEventListener('close', function () { media.innerHTML = ''; });
    })();
  </script>
  <?php endif; ?>
  <script>
    (function () {
      var cat = '', q = document.getElementById('q');
      function apply() {
        var n = 0, t = q.value.trim().toLowerCase();
        document.querySelectorAll('.img-card').forEach(function (c) {
          var ok = (!cat || c.dataset.cat === cat) && (!t || c.dataset.title.indexOf(t) > -1 || c.dataset.cat.toLowerCase().indexOf(t) > -1);
          c.hidden = !ok; if (ok) n++;
        });
        document.getElementById('empty').hidden = n > 0;
        document.getElementById('count').textContent = n + (n === 1 ? ' imagen' : ' imágenes');
      }
      q.addEventListener('input', apply);
      document.querySelectorAll('.chip').forEach(function (b) {
        b.addEventListener('click', function () {
          document.querySelectorAll('.chip').forEach(function (x) { x.classList.remove('on'); });
          b.classList.add('on'); cat = b.dataset.cat; apply();
        });
      });
    })();
  </script>
  <?php if ($es_super): ?>
  <script>
    (function () {
      var csrf = <?= json_encode(csrf_token()) ?>;
      document.querySelectorAll('.img-card').forEach(function (card) {
        var form = card.querySelector('.edit-form'), meta = card.querySelector('.meta'),
            btn = card.querySelector('.btn-edit'), input = form.titulo, err = form.querySelector('.edit-err'),
            h3 = card.querySelector('h3'), thumb = card.querySelector('.thumb'), save = form.querySelector('.btn-save');
        function open(on) { form.hidden = !on; meta.hidden = on; btn.hidden = on; if (on) { err.hidden = true; input.focus(); input.select(); } }
        btn.addEventListener('click', function () { open(true); });
        form.querySelector('.btn-cancel').addEventListener('click', function () { input.value = h3.textContent; open(false); });
        input.addEventListener('keydown', function (e) { if (e.key === 'Escape') form.querySelector('.btn-cancel').click(); });
        form.addEventListener('submit', function (e) {
          e.preventDefault();
          var fd = new FormData(); fd.append('_csrf', csrf); fd.append('ruta', card.dataset.ruta); fd.append('titulo', input.value);
          save.disabled = true;
          fetch('/renombrar.php', { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
            .then(function (r) {
              if (!r.ok) { err.textContent = r.j.error || 'No se pudo guardar'; err.hidden = false; return; }
              h3.textContent = r.j.titulo; input.value = r.j.titulo;
              card.dataset.title = r.j.titulo.toLowerCase(); thumb.dataset.title = r.j.titulo;
              thumb.setAttribute('aria-label', 'Ver ' + r.j.titulo); open(false);
            })
            .catch(function () { err.textContent = 'Error de conexión'; err.hidden = false; })
            .then(function () { save.disabled = false; });
        });
      });
    })();
  </script>
  <?php endif; ?>
</body>
</html>
