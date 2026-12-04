<?php
require_once __DIR__ . '/auth.php';

$paginaActual = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
$tituloDoc    = (isset($tituloPagina) && $tituloPagina !== '') ? $tituloPagina . ' · SIMCRA' : 'SIMCRA · CBTIS 166';

// [archivo, icono, texto, roles permitidos (null = todos los usuarios con sesión)]
$menu = [
    ['dashboard.php', 'bi-speedometer2',   'Dashboard', null],
    ['cisternas.php', 'bi-database',       'Cisternas', ['admin', 'mantenimiento']],
    ['lecturas.php',  'bi-clipboard-data', 'Lecturas',  ['admin', 'mantenimiento']],
    ['consumo.php',   'bi-graph-up',       'Consumo',   ['admin', 'mantenimiento', 'administracion']],
    ['pipas.php',     'bi-truck',          'Pipas',     ['admin', 'administracion']],
    ['fugas.php',     'bi-cone-striped',   'Fugas',     null],
    ['metas.php',     'bi-bullseye',       'Metas',     ['admin', 'direccion']],
    ['usuarios.php',  'bi-people',         'Usuarios',  ['admin']],
    ['bitacora.php',  'bi-journal-text',   'Bitácora',  ['admin']],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="color-scheme" content="dark">
<meta name="theme-color" content="#05070a">
<title><?= e($tituloDoc) ?></title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Cpath fill='%2370b8ff' d='M16 3c5 7 9 11.5 9 17a9 9 0 0 1-18 0c0-5.5 4-10 9-17z'/%3E%3C/svg%3E">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400&family=Playfair+Display:wght@400&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
<link rel="stylesheet" href="<?= asset('assets/css/styles.css') ?>">
<script src="<?= asset('assets/js/glass.js') ?>" defer></script>
</head>
<body>
<a class="skip-link" href="#contenido">Saltar al contenido</a>
<div class="glass-ambient" aria-hidden="true">
  <span class="orb orb-blue"></span>
  <span class="orb orb-violet"></span>
  <span class="orb orb-green"></span>
</div>
<header class="topbar glass-panel">
  <div class="brand"><i class="bi bi-droplet-half"></i> SIMCRA</div>
  <?php if (esta_logueado()): $u = usuario_actual(); ?>
  <nav class="nav-links" aria-label="Principal">
    <?php foreach ($menu as [$archivo, $icono, $texto, $roles]):
      if ($roles !== null && !tiene_rol(...$roles)) { continue; } ?>
      <a href="<?= e($archivo) ?>"<?= $archivo === $paginaActual ? ' aria-current="page"' : '' ?>><i class="bi <?= e($icono) ?>"></i> <?= e($texto) ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="user">
    <span><i class="bi bi-person-circle"></i> <?= e($u['nombre']) ?></span>
    <form method="post" action="logout.php" class="logout-form">
      <?= campo_csrf() ?>
      <button type="submit" class="btn-salir"><i class="bi bi-box-arrow-right"></i> Salir</button>
    </form>
  </div>
  <?php endif; ?>
</header>
<main class="container" id="contenido">
<?php foreach (obtener_flash() as $f): $cls = $f['tipo'] === 'error' ? 'flash error' : 'flash'; ?>
  <div class="<?= e($cls) ?> glass-panel" role="status"><i class="bi bi-info-circle"></i> <?= e($f['msg']) ?></div>
<?php endforeach; ?>
