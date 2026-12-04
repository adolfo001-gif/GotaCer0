<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requerir_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    if (($_POST['op'] ?? '') === 'leer_alertas') {
        marcar_alertas_leidas();
        registrar_bitacora('Marcó las alertas como leídas');
        flash('ok', 'Alertas marcadas como leídas');
    }
    redirigir('dashboard.php');
}

generar_alertas();
$k   = kpis();
$pdo = db();

$jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE;

// Últimos 7 días con consumo diario registrado (se suman varios registros del mismo día)
$consumos = array_reverse($pdo->query("SELECT fecha, SUM(litros) AS total FROM consumo WHERE periodo = 'diario' GROUP BY fecha ORDER BY fecha DESC LIMIT 7")->fetchAll());
$fechas_consumo = json_encode(array_map(static fn($r) => date('d/m', strtotime((string)$r['fecha'])), $consumos), $jsonFlags);
$litros_consumo = json_encode(array_map('floatval', array_column($consumos, 'total')), $jsonFlags);

// Últimos 6 meses (antes se mostraban los 6 más antiguos)
$pipas = $pdo->query("SELECT mes, total FROM (SELECT DATE_FORMAT(fecha, '%Y-%m') AS mes, SUM(costo) AS total FROM pipas GROUP BY mes ORDER BY mes DESC LIMIT 6) t ORDER BY mes ASC")->fetchAll();
$meses_pipas  = json_encode(array_column($pipas, 'mes'), $jsonFlags);
$gastos_pipas = json_encode(array_map('floatval', array_column($pipas, 'total')), $jsonFlags);

// Fugas por estado: etiqueta y color propios de cada estado
$coloresFuga = [
    'pendiente'  => 'rgba(255,149,146,0.85)',
    'en_proceso' => 'rgba(255,202,22,0.85)',
    'atendida'   => 'rgba(58,211,137,0.85)',
];
$etqFugas = [];
$cntFugas = [];
$colFugas = [];
foreach ($pdo->query("SELECT estado, COUNT(*) AS cantidad FROM fugas GROUP BY estado")->fetchAll() as $r) {
    $etqFugas[] = ESTADOS_FUGA[$r['estado']][0] ?? (string)$r['estado'];
    $cntFugas[] = (int)$r['cantidad'];
    $colFugas[] = $coloresFuga[$r['estado']] ?? 'rgba(168,174,181,0.7)';
}
if (!$cntFugas) {
    $etqFugas = ['Sin fugas'];
    $cntFugas = [1];
    $colFugas = ['rgba(168,174,181,0.35)'];
}
$estados_fugas  = json_encode($etqFugas, $jsonFlags);
$cantidad_fugas = json_encode($cntFugas, $jsonFlags);
$colores_fugas  = json_encode($colFugas, $jsonFlags);

$cisternas = $pdo->query("
    SELECT c.id_cisterna, c.nombre, c.capacidad_litros, c.nivel_minimo,
      (SELECT l.nivel_porcentaje FROM lecturas l WHERE l.id_cisterna = c.id_cisterna ORDER BY l.fecha DESC, l.id_lectura DESC LIMIT 1) AS nivel,
      (SELECT l.fecha FROM lecturas l WHERE l.id_cisterna = c.id_cisterna ORDER BY l.fecha DESC, l.id_lectura DESC LIMIT 1) AS fecha_lectura
    FROM cisternas c WHERE c.estado = 1 ORDER BY c.nombre
")->fetchAll();

$alumnos       = (defined('ALUMNOS') && ALUMNOS > 0) ? (int)ALUMNOS : 1;
$puedeExportar = tiene_rol('admin', 'direccion', 'administracion', 'mantenimiento');

$tituloPagina = 'Dashboard';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <h1>Dashboard</h1>
  <?php if ($puedeExportar): ?>
  <div class="acciones">
    <a href="exportar.php?tipo=consumo" class="btn primary"><i class="bi bi-file-earmark-excel"></i> Consumo</a>
    <a href="exportar.php?tipo=pipas" class="btn primary"><i class="bi bi-file-earmark-excel"></i> Pipas</a>
    <a href="exportar.php?tipo=fugas" class="btn primary"><i class="bi bi-file-earmark-excel"></i> Fugas</a>
  </div>
  <?php endif; ?>
</div>

<?php if (!empty($k['alertas'])): ?>
<ul class="alertas">
  <?php foreach ($k['alertas'] as $al): $tipoCls = in_array($al['tipo'], ['nivel_bajo', 'consumo_alto'], true) ? $al['tipo'] : ''; ?>
    <li class="glass-panel <?= e($tipoCls) ?>"><i class="bi bi-bell"></i> <?= e($al['mensaje']) ?></li>
  <?php endforeach; ?>
</ul>
<form method="post" class="alertas-accion">
  <?= campo_csrf() ?>
  <input type="hidden" name="op" value="leer_alertas">
  <button class="btn"><i class="bi bi-check2-all"></i> Marcar como leídas</button>
</form>
<?php endif; ?>

<div class="kpis">
  <div class="kpi glass-card"><span>Consumo hoy</span><strong><?= number_format((float)$k['consumo_hoy'], 0) ?> L</strong></div>
  <div class="kpi glass-card"><span>Litros / alumno hoy</span><strong><?= number_format((float)$k['consumo_hoy'] / $alumnos, 2) ?> L</strong></div>
  <div class="kpi glass-card"><span>Pipas este mes</span><strong><?= (int)$k['pipas_mes']['n'] ?></strong></div>
  <div class="kpi glass-card"><span>Gasto en pipas (mes)</span><strong>$<?= number_format((float)$k['pipas_mes']['gasto'], 2) ?></strong></div>
  <div class="kpi glass-card alerta"><span>Fugas abiertas</span><strong><?= (int)$k['fugas_abiertas'] ?></strong></div>
</div>

<div class="grid-dash">
  <div class="card glass-card"><h2>Consumo de agua (últimos 7 días)</h2><div class="chart-box"><canvas id="graficaConsumo"></canvas></div></div>
  <div class="card glass-card"><h2>Estado de fugas</h2><div class="chart-box"><canvas id="graficaFugas"></canvas></div></div>
</div>
<div class="card glass-card"><h2>Gasto en pipas por mes ($)</h2><div class="chart-box"><canvas id="graficaPipas"></canvas></div></div>

<div class="card glass-card">
  <h2>Estado de cisternas</h2>
  <div class="tabla-wrap">
  <table class="tabla">
    <thead><tr><th>Cisterna</th><th>Nivel actual</th><th>Última lectura</th><th>Estado</th></tr></thead>
    <tbody>
    <?php foreach ($cisternas as $c):
      $n    = $c['nivel'] !== null ? (float)$c['nivel'] : null;
      $bajo = $n !== null && $n <= (float)$c['nivel_minimo'];
    ?>
      <tr>
        <td><?= e($c['nombre']) ?></td>
        <td>
          <?php if ($n !== null): ?>
            <div class="nivel-cell">
              <div class="meter<?= $bajo ? ' bajo' : '' ?>" role="img" aria-label="Nivel <?= e($n) ?>%"><span style="width:<?= number_format(min(max($n, 0), 100), 1, '.', '') ?>%"></span></div>
              <span><?= e(rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.')) ?>% <small>≈ <?= number_format($n / 100 * (int)$c['capacidad_litros'], 0) ?> L</small></span>
            </div>
          <?php else: ?>Sin registro<?php endif; ?>
        </td>
        <td><?= $c['fecha_lectura'] ? e(date('d/m/Y H:i', strtotime((string)$c['fecha_lectura']))) : '—' ?></td>
        <td><?= $n === null ? badge('Sin datos') : ($bajo ? badge('Bajo', 'danger') : badge('OK', 'ok')) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$cisternas): ?><tr><td colspan="4" class="vacio">Aún no hay cisternas activas.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
(function () {
  if (!window.Chart) { return; }
  Chart.defaults.color = '#a8aeb5';
  Chart.defaults.borderColor = 'rgba(255,255,255,0.09)';
  Chart.defaults.font.family = "Inter, system-ui, sans-serif";
  Chart.defaults.plugins.tooltip.backgroundColor = 'rgba(10,14,20,0.88)';
  Chart.defaults.plugins.tooltip.borderColor = 'rgba(255,255,255,0.18)';
  Chart.defaults.plugins.tooltip.borderWidth = 1;
  Chart.defaults.plugins.tooltip.padding = 10;

  var base = { responsive: true, maintainAspectRatio: false };
  var ejeY = { beginAtZero: true, grid: { color: 'rgba(255,255,255,0.06)' } };
  var ejeX = { grid: { display: false } };

  var labelsConsumo = <?= $fechas_consumo ?>;
  var dataConsumo   = <?= $litros_consumo ?>;
  new Chart(document.getElementById('graficaConsumo'), {
    type: 'line',
    data: {
      labels: labelsConsumo.length ? labelsConsumo : ['Sin datos'],
      datasets: [{
        label: 'Litros consumidos',
        data: dataConsumo.length ? dataConsumo : [0],
        borderColor: '#70b8ff',
        backgroundColor: 'rgba(59,158,255,0.16)',
        pointBackgroundColor: '#70b8ff',
        fill: true,
        tension: 0.38
      }]
    },
    options: Object.assign({}, base, { scales: { x: ejeX, y: ejeY }, plugins: { legend: { display: false } } })
  });

  new Chart(document.getElementById('graficaFugas'), {
    type: 'doughnut',
    data: {
      labels: <?= $estados_fugas ?>,
      datasets: [{
        data: <?= $cantidad_fugas ?>,
        backgroundColor: <?= $colores_fugas ?>,
        borderColor: 'rgba(10,14,20,0.85)',
        borderWidth: 2
      }]
    },
    options: Object.assign({}, base, { cutout: '62%', plugins: { legend: { position: 'bottom' } } })
  });

  var labelsPipas = <?= $meses_pipas ?>;
  var dataPipas   = <?= $gastos_pipas ?>;
  new Chart(document.getElementById('graficaPipas'), {
    type: 'bar',
    data: {
      labels: labelsPipas.length ? labelsPipas : ['Sin datos'],
      datasets: [{
        label: 'Gasto ($)',
        data: dataPipas.length ? dataPipas : [0],
        backgroundColor: 'rgba(59,158,255,0.62)',
        borderColor: '#70b8ff',
        borderWidth: 1,
        borderRadius: 8
      }]
    },
    options: Object.assign({}, base, { scales: { x: ejeX, y: ejeY }, plugins: { legend: { display: false } } })
  });
})();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
