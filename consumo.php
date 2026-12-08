<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requerir_rol(['admin', 'mantenimiento', 'administracion']);

$pdo = db();
$periodosValidos = ['diario', 'semanal', 'mensual'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $fecha   = (string)($_POST['fecha'] ?? '');
    $litros  = numero_o_null($_POST['litros'] ?? '');
    $periodo = (string)($_POST['periodo'] ?? '');
    $obs     = trim((string)($_POST['observaciones'] ?? ''));

    if (!fecha_valida($fecha) || $fecha > date('Y-m-d')) {
        flash('error', 'La fecha no es válida o es posterior a hoy.');
    } elseif ($litros === null || $litros < 0 || $litros > 99999999) {
        flash('error', 'Escribe una cantidad de litros válida (0 o más).');
    } elseif (!in_array($periodo, $periodosValidos, true)) {
        flash('error', 'Selecciona un periodo válido.');
    } else {
        $pdo->prepare("INSERT INTO consumo (fecha, litros, periodo, observaciones, id_usuario) VALUES (?,?,?,?,?)")
            ->execute([$fecha, $litros, $periodo, $obs !== '' ? mb_substr($obs, 0, 255) : null, (int)usuario_actual()['id']]);
        registrar_bitacora("Registró consumo de {$litros} L ({$periodo})");
        flash('ok', 'Consumo registrado');
    }
    redirigir('consumo.php');
}

$consumos = $pdo->query("SELECT c.*, u.nombre AS usuario FROM consumo c LEFT JOIN usuarios u ON c.id_usuario = u.id_usuario ORDER BY c.fecha DESC, c.id_consumo DESC LIMIT 20")->fetchAll();
$tituloPagina = 'Consumo';
include __DIR__ . '/includes/header.php';
?>
<h1>Registro de consumo</h1>
<div class="grid2">
  <form class="card glass-card" method="post">
    <h2>Nuevo registro</h2>
    <?= campo_csrf() ?>
    <label>Fecha <input type="date" name="fecha" required max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>"></label>
    <label>Litros consumidos <input type="number" step="0.01" name="litros" min="0" required inputmode="decimal"></label>
    <label>Periodo
      <select name="periodo" required>
        <option value="diario">Diario</option>
        <option value="semanal">Semanal</option>
        <option value="mensual">Mensual</option>
      </select>
    </label>
    <label>Observaciones (opcional) <textarea name="observaciones" rows="2" maxlength="255"></textarea></label>
    <button class="btn primary"><i class="bi bi-check2"></i> Guardar consumo</button>
  </form>
  <div class="card glass-card">
    <h2>Últimos consumos</h2>
    <div class="tabla-wrap">
    <table class="tabla">
      <thead><tr><th>Fecha</th><th>Litros</th><th>Periodo</th><th>Observaciones</th></tr></thead>
      <tbody>
      <?php foreach ($consumos as $c): ?>
        <tr>
          <td><?= e(date('d/m/Y', strtotime((string)$c['fecha']))) ?></td>
          <td><?= number_format((float)$c['litros'], 2) ?> L</td>
          <td><?= e(ucfirst((string)$c['periodo'])) ?></td>
          <td><?= e($c['observaciones'] ?? '-') ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$consumos): ?><tr><td colspan="4" class="vacio">Todavía no hay consumos registrados.</td></tr><?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
