<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requerir_rol(['admin', 'mantenimiento']);

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $idCisterna = (int)($_POST['id_cisterna'] ?? 0);
    $fechaRaw   = str_replace('T', ' ', trim((string)($_POST['fecha'] ?? '')));
    $nivel      = numero_o_null($_POST['nivel'] ?? '');

    $dt = DateTime::createFromFormat('Y-m-d H:i', $fechaRaw) ?: DateTime::createFromFormat('Y-m-d H:i:s', $fechaRaw);
    $chk = $pdo->prepare("SELECT COUNT(*) FROM cisternas WHERE id_cisterna = ? AND estado = 1");
    $chk->execute([$idCisterna]);

    if (!(int)$chk->fetchColumn()) {
        flash('error', 'Selecciona una cisterna activa.');
    } elseif (!$dt || $dt->getTimestamp() > time() + 300) {
        flash('error', 'La fecha de la lectura no es válida o está en el futuro.');
    } elseif ($nivel === null || $nivel < 0 || $nivel > 100) {
        flash('error', 'El nivel debe estar entre 0% y 100%.');
    } else {
        $pdo->prepare("INSERT INTO lecturas (id_cisterna, fecha, nivel_porcentaje, id_usuario) VALUES (?,?,?,?)")
            ->execute([$idCisterna, $dt->format('Y-m-d H:i:s'), $nivel, (int)usuario_actual()['id']]);
        registrar_bitacora("Registró lectura de {$nivel}% en cisterna ID {$idCisterna}");
        generar_alertas(); // si el nivel quedó bajo el mínimo, la alerta se crea al instante
        flash('ok', 'Lectura registrada correctamente');
    }
    redirigir('lecturas.php');
}

$cisternas = $pdo->query("SELECT id_cisterna, nombre FROM cisternas WHERE estado=1 ORDER BY nombre")->fetchAll();
$lecturas  = $pdo->query("SELECT l.*, c.nombre AS cisterna, c.nivel_minimo, u.nombre AS usuario FROM lecturas l JOIN cisternas c ON l.id_cisterna = c.id_cisterna LEFT JOIN usuarios u ON l.id_usuario = u.id_usuario ORDER BY l.fecha DESC, l.id_lectura DESC LIMIT 20")->fetchAll();
$tituloPagina = 'Lecturas';
include __DIR__ . '/includes/header.php';
?>
<h1>Lecturas de cisternas</h1>
<div class="grid2">
  <form class="card glass-card" method="post">
    <h2>Nueva lectura</h2>
    <?= campo_csrf() ?>
    <label>Cisterna
      <select name="id_cisterna" required>
        <option value="">Selecciona...</option>
        <?php foreach ($cisternas as $c): ?>
          <option value="<?= (int)$c['id_cisterna'] ?>"><?= e($c['nombre']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Fecha y hora <input type="datetime-local" name="fecha" required max="<?= date('Y-m-d\TH:i') ?>" value="<?= date('Y-m-d\TH:i') ?>"></label>
    <label>Nivel (%) <input type="number" step="0.1" name="nivel" min="0" max="100" required inputmode="decimal"></label>
    <button class="btn primary"><i class="bi bi-check2"></i> Guardar lectura</button>
  </form>
  <div class="card glass-card">
    <h2>Últimas lecturas</h2>
    <div class="tabla-wrap">
    <table class="tabla">
      <thead><tr><th>Fecha</th><th>Cisterna</th><th>Nivel</th><th>Registró</th></tr></thead>
      <tbody>
      <?php foreach ($lecturas as $l): $bajo = (float)$l['nivel_porcentaje'] <= (float)$l['nivel_minimo']; ?>
        <tr>
          <td><?= e(date('d/m/Y H:i', strtotime((string)$l['fecha']))) ?></td>
          <td><?= e($l['cisterna']) ?></td>
          <td>
            <div class="nivel-cell">
              <div class="meter<?= $bajo ? ' bajo' : '' ?>"><span style="width:<?= number_format(min(max((float)$l['nivel_porcentaje'], 0), 100), 1, '.', '') ?>%"></span></div>
              <strong><?= e($l['nivel_porcentaje']) ?>%</strong>
            </div>
          </td>
          <td><?= e($l['usuario'] ?? 'N/A') ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$lecturas): ?><tr><td colspan="4" class="vacio">Todavía no hay lecturas registradas.</td></tr><?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
