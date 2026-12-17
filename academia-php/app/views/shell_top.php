<?php
// Marco común del área privada. Variables: $titulo, $active ('banco'|'pago'|'admin'), $user.
$super = es_super($user);
require_once __DIR__ . '/../ia.php';
$ia_vivo = ia_activo() || $super;
$pendientes = $super ? (int)db()->query("SELECT COUNT(*) FROM pagos WHERE estado = 'pendiente'")->fetchColumn() : 0;
?><!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titulo) ?> · Academia Los Paisas</title>
  <link rel="stylesheet" href="/assets/tokens.css?v=<?= (int)@filemtime(__DIR__ . '/../../public_html/assets/tokens.css') ?>">
  <link rel="stylesheet" href="/assets/dashboard.css?v=<?= (int)@filemtime(__DIR__ . '/../../public_html/assets/dashboard.css') ?>">
</head>
<body class="app">
  <div class="scrim" data-menu="close" aria-hidden="true"></div>
  <aside class="side" id="side">
    <div class="brand">
      <img class="logo" src="/assets/logo.png" alt="Academia Los Paisas">
      <span>Academia Los Paisas</span>
      <button type="button" class="side-close" data-menu="close" aria-label="Cerrar menú">
        <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
      </button>
    </div>

    <nav aria-label="Principal">
      <a href="/dashboard.php" <?= $active === 'banco' ? 'class="on" aria-current="page"' : '' ?>>
        <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
        Banco de imágenes
      </a>
      <?php if ($ia_vivo): ?>
      <?php $tabIa = $tab ?? 'imagen'; ?>
      <details class="grp" <?= $active === 'ia' ? 'open' : '' ?>>
        <summary class="<?= $active === 'ia' ? 'on' : '' ?>">
          <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9z"/><path d="M19 15l.7 1.8 1.8.7-1.8.7L19 20l-.7-1.8-1.8-.7 1.8-.7z"/></svg>
          Editor con IA
          <?php if (!ia_activo()): ?><span class="soon">Pronto</span><?php endif; ?>
          <svg class="ic chev" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
        </summary>
        <div class="sub">
          <a href="/editor.php" data-sub="imagen" <?= $active === 'ia' && $tabIa === 'imagen' ? 'class="on" aria-current="page"' : '' ?>>Imagen</a>
          <a href="/editor.php?tab=texto" data-sub="texto" <?= $active === 'ia' && $tabIa === 'texto' ? 'class="on" aria-current="page"' : '' ?>>Texto</a>
        </div>
      </details>
      <?php else: ?>
      <span class="nav-off" aria-disabled="true" title="Disponible pronto">
        <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9z"/><path d="M19 15l.7 1.8 1.8.7-1.8.7L19 20l-.7-1.8-1.8-.7 1.8-.7z"/></svg>
        Editor con IA
        <span class="soon">Pronto</span>
      </span>
      <?php endif; ?>
      <?php if ($super): ?>
      <a href="/admin.php" <?= $active === 'admin' ? 'class="on" aria-current="page"' : '' ?>>
        <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9"/><path d="M16 3.1a4 4 0 0 1 0 7.8"/></svg>
        Pagos y estudiantes
        <?php if ($pendientes): ?><span class="nav-badge"><?= $pendientes ?></span><?php endif; ?>
      </a>
      <?php else: ?>
      <a href="/pago.php" <?= $active === 'pago' ? 'class="on" aria-current="page"' : '' ?>>
        <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
        Mi pago
      </a>
      <?php endif; ?>
      <a href="/perfil.php" <?= $active === 'perfil' ? 'class="on" aria-current="page"' : '' ?>>
        <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/></svg>
        Mi perfil
      </a>
    </nav>

    <div class="account">
      <strong><?= e($user['nombre']) ?></strong>
      <span><?= e($user['email']) ?></span>
      <span class="role"><?= $super ? 'Super admin' : 'Estudiante' ?></span>
      <form method="post" action="/logout.php">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <button type="submit" class="logout">
          <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
          Cerrar sesión
        </button>
      </form>
    </div>
  </aside>

  <div class="main">
    <header class="top">
      <button class="menu" aria-label="Abrir menú" data-menu="open" aria-controls="side">
        <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
      </button>
    </header>

    <main class="content">
      <?php foreach (take_flash() as [$cat, $msg]): ?>
        <div class="notice <?= $cat === 'ok' ? 'ok' : 'error' ?>" role="alert"><?= e($msg) ?></div>
      <?php endforeach; ?>
