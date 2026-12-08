<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requerir_rol(['admin', 'direccion']);

$pdo            = db();
$periodo_actual = date('Y-m');
$periodo_previo = date('Y-m', strtotime('first day of last month'));

$consumoMes = $pdo->prepare("SELECT COALESCE(SUM(litros),0) FROM consumo WHERE DATE_FORMAT(fecha, '%Y-%m') = ?");
$consumoMes->execute([$periodo_previo]);
$consumo_previo = (float)$consumoMes->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $porcentaje = numero_o_null($_POST['porcentaje'] ?? '');
    $objetivo   = numero_o_null($_POST['objetivo'] ?? '');

    if ($porcentaje === null || $porcentaje < 1 || $porcentaje > 100) {
        flash('error', 'El porcentaje de reducción debe estar entre 1 y 100.');
    } else {
        // Si no se escribe un objetivo, se calcula: consumo del mes anterior menos el % de reducción.
        if ($objetivo === null && trim((string)($_POST['objetivo'] ?? '')) === '') {
            $objetivo = $consumo_previo > 0 ? round($consumo_previo * (1 - $porcentaje / 100), 2) : null;
            if ($objetivo === null) {
                flash('error', "No hay consumo registrado en {$periodo_previo} para calcular el objetivo. Escríbelo manualmente.");
                redirigir('metas.php');
            }
        }
        if ($objetivo === null || $objetivo < 100 || $objetivo > 9999999999) {
            flash('error', 'El consumo objetivo debe ser de al menos 100 litros.');
        } else {
            $pdo->prepare("INSERT INTO metas (periodo, porcentaje_reduccion, consumo_objetivo) VALUES (?,?,?)")
                ->execute([$periodo_actual, $porcentaje, $objetivo]);
            registrar_bitacora("Estableció nueva meta para el periodo {$periodo_actual}");
            flash('ok', 'Meta establecida');
        }
    }
    redirigir('metas.php');
}

$stmt = $pdo->prepare("SELECT * FROM metas WHERE periodo = ? ORDER BY id_meta DESC LIMIT 1");
$stmt->execute([$periodo_actual]);
$meta = $stmt->fetch();

$consumoMes->execute([$periodo_actual]);
$consumo_real = (float)$consumoMes->fetchColumn();

$progreso = ($meta && (float)$meta['consumo_objetivo'] > 0)
    ? ($consumo_real / (float)$meta['consumo_objetivo']) * 100
    : 0.0;

$proyeccion = $consumo_real / max((int)date('j'), 1) * (int)date('t');

$tituloPagina = 'Metas';
include __DIR__ . '/includes/header.php';
?>
<h1>Metas de ahorro y recomendaciones</h1>
<div class="grid2 parejo">
  <div class="card glass-card">
    <h2>Meta del mes (<?= e($periodo_actual) ?>)</h2>
    <?php if ($meta): ?>
      <p>Objetivo: <strong><?= number_format((float)$meta['consumo_objetivo'], 0) ?> L</strong> <small>(−<?= e(rtrim(rtrim(number_format((float)$meta['porcentaje_reduccion'], 1, '.', ''), '0'), '.')) ?>%)</small></p>
      <p>Consumo real: <strong><?= number_format($consumo_real, 0) ?> L</strong></p>
      <p>Proyección al cierre del mes: <strong><?= number_format($proyeccion, 0) ?> L</strong></p>
      <?php $excedido = $progreso > 100; $ancho = min(max($progreso, 0), 100); ?>
      <div class="progress" role="progressbar" aria-valuenow="<?= (int)round($progreso) ?>" aria-valuemin="0" aria-valuemax="100">
        <div class="progress-bar<?= $excedido ? ' excedido' : '' ?>" style="width:<?= number_format($ancho, 1, '.', '') ?>%;"><?= round($progreso) ?>%</div>
      </div>
      <p class="nota">
        <?php if ($excedido): ?>Meta superada, revisa el consumo.
        <?php elseif ($proyeccion > (float)$meta['consumo_objetivo']): ?>Vas dentro del objetivo, pero al ritmo actual lo superarás antes de fin de mes.
        <?php else: ?>Vas dentro del objetivo.<?php endif; ?>
      </p>
    <?php else: ?><p>No hay meta establecida para este mes.</p><?php endif; ?>
    <hr>
    <form method="post">
      <h3>Establecer nueva meta</h3>
      <?= campo_csrf() ?>
      <label>Porcentaje de reducción (%) <input type="number" name="porcentaje" required min="1" max="100" step="0.1" value="15" inputmode="decimal"></label>
      <label>Consumo objetivo (litros) <input type="number" name="objetivo" min="100" step="1" inputmode="numeric" placeholder="<?= $consumo_previo > 0 ? 'Vacío = ' . number_format($consumo_previo, 0) . ' L del mes anterior − %' : 'Escríbelo (no hay mes anterior)' ?>"></label>
      <button class="btn primary"><i class="bi bi-check2"></i> Guardar meta</button>
    </form>
  </div>
  <div class="card glass-card">
    <h2>Recomendaciones de ahorro</h2>
    <ul class="tip-list">
      <li>Revisar que las llaves de los lavabos cierren perfectamente.</li>
      <li>Reportar inmediatamente cualquier fuga en los baños.</li>
      <li>No usar el agua de los bebederos para limpiar pisos.</li>
      <li>Considerar la instalación de captación de agua de lluvia.</li>
      <li>Revisar semanalmente las gráficas del Dashboard.</li>
    </ul>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
