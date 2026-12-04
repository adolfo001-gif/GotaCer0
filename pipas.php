<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requerir_rol(['admin', 'administracion']);

$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $fecha       = (string)($_POST['fecha'] ?? '');
    $litrosRaw   = trim((string)($_POST['litros'] ?? ''));
    $costo       = numero_o_null($_POST['costo'] ?? '');
    $proveedor   = trim((string)($_POST['proveedor'] ?? ''));
    $responsable = trim((string)($_POST['responsable'] ?? ''));

    if (!fecha_valida($fecha) || $fecha > date('Y-m-d')) {
        flash('error', 'La fecha no es válida o es posterior a hoy.');
    } elseif (!ctype_digit($litrosRaw) || (int)$litrosRaw < 1 || (int)$litrosRaw > 2000000) {
        flash('error', 'Los litros deben ser un número entero mayor que 0.');
    } elseif ($costo === null || $costo < 0 || $costo > 99999999) {
        flash('error', 'Escribe un costo válido.');
    } elseif ($proveedor === '' || $responsable === '') {
        flash('error', 'Indica proveedor y responsable.');
    } else {
        $litros = (int)$litrosRaw;
        $pdo->prepare("INSERT INTO pipas (fecha, litros, costo, proveedor, responsable, id_usuario) VALUES (?,?,?,?,?,?)")
            ->execute([$fecha, $litros, $costo, mb_substr($proveedor, 0, 100), mb_substr($responsable, 0, 100), (int)usuario_actual()['id']]);
        registrar_bitacora("Registró pipa de {$litros} L ({$proveedor})");
        flash('ok', 'Pipa registrada');
    }
    redirigir('pipas.php');
}

$pipas = $pdo->query("SELECT p.*, u.nombre AS usuario FROM pipas p LEFT JOIN usuarios u ON p.id_usuario = u.id_usuario ORDER BY p.fecha DESC, p.id_pipa DESC LIMIT 20")->fetchAll();
$tituloPagina = 'Pipas';
include __DIR__ . '/includes/header.php';
?>
<h1>Abastecimiento con pipas</h1>
<div class="grid2">
  <form class="card glass-card" method="post">
    <h2>Registrar pipa</h2>
    <?= campo_csrf() ?>
    <label>Fecha <input type="date" name="fecha" required max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>"></label>
    <label>Litros <input type="number" name="litros" min="1" step="1" required inputmode="numeric"></label>
    <label>Costo ($) <input type="number" step="0.01" name="costo" min="0" required inputmode="decimal"></label>
    <label>Proveedor <input type="text" name="proveedor" maxlength="100" required></label>
    <label>Responsable <input type="text" name="responsable" maxlength="100" required></label>
    <button class="btn primary"><i class="bi bi-check2"></i> Guardar pipa</button>
  </form>
  <div class="card glass-card">
    <h2>Últimas pipas</h2>
    <div class="tabla-wrap">
    <table class="tabla">
      <thead><tr><th>Fecha</th><th>Litros</th><th>Costo</th><th>Proveedor</th></tr></thead>
      <tbody>
      <?php foreach ($pipas as $p): ?>
        <tr>
          <td><?= e(date('d/m/Y', strtotime((string)$p['fecha']))) ?></td>
          <td><?= number_format((int)$p['litros']) ?> L</td>
          <td>$<?= number_format((float)$p['costo'], 2) ?></td>
          <td><?= e($p['proveedor']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$pipas): ?><tr><td colspan="4" class="vacio">Todavía no hay pipas registradas.</td></tr><?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
