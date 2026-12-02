<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> · Tienda Los Paisas</title>
  <link rel="stylesheet" href="/assets/tokens.css">
  <link rel="stylesheet" href="/assets/auth.css">
</head>
<body class="auth">
  <aside class="hero">
    <div class="hero-inner">
      <img class="logo-img" src="/assets/logo.png" alt="Academia Los Paisas">
      <span class="rule" aria-hidden="true"></span>
      <h2>Más clientes. Más ventas. Un negocio que crece.</h2>
      <p>Te acompañamos para que vendas más y le saques el mejor provecho a tu negocio. Entra a tu espacio y empieza a dar el siguiente paso.</p>
    </div>
  </aside>
  <main class="panel">
    <div class="form-wrap">
      <img class="logo-sm" src="/assets/logo.png" alt="Academia Los Paisas">
      <h2 class="title"><?= e($heading) ?></h2>
      <p class="sub"><?= e($sub) ?></p>
      <?php foreach (take_flash() as [$cat, $msg]): ?>
        <div class="flash <?= e($cat) ?>" role="alert"><?= e($msg) ?></div>
      <?php endforeach; ?>
