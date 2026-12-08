<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requerir_rol(['admin']);

$logs = db()->query("SELECT b.*, u.nombre AS usuario FROM bitacora b LEFT JOIN usuarios u ON b.id_usuario = u.id_usuario ORDER BY b.fecha DESC, b.id_bitacora DESC LIMIT 100")->fetchAll();
$tituloPagina = 'Bitácora';
include __DIR__ . '/includes/header.php';
?>
<h1>Bitácora de auditoría</h1>
<p class="lead">Registro de las últimas 100 acciones realizadas en el sistema.</p>
<div class="card glass-card">
  <div class="tabla-wrap">
  <table class="tabla">
    <thead><tr><th>Fecha y hora</th><th>Usuario</th><th>Acción</th></tr></thead>
    <tbody>
    <?php foreach ($logs as $l): ?>
      <tr>
        <td><?= e(date('d/m/Y H:i:s', strtotime((string)$l['fecha']))) ?></td>
        <td><strong><?= e($l['usuario'] ?? 'Sistema') ?></strong></td>
        <td><?= e($l['accion']) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$logs): ?><tr><td colspan="3" class="vacio">La bitácora está vacía.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
