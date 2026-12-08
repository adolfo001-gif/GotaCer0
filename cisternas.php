<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requerir_rol(['admin', 'mantenimiento']);

$pdo    = db();
$idEdit = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $op = (string)($_POST['op'] ?? '');

    if ($op === 'crear' || $op === 'editar') {
        $nombre     = trim((string)($_POST['nombre'] ?? ''));
        $ubicacion  = trim((string)($_POST['ubicacion'] ?? ''));
        $capRaw     = trim((string)($_POST['capacidad_litros'] ?? ''));
        $nivelMin   = numero_o_null($_POST['nivel_minimo'] ?? '20');
        $targetEdit = (int)($_POST['id_cisterna'] ?? 0);

        if ($nombre === '' || !ctype_digit($capRaw) || (int)$capRaw < 1 || $nivelMin === null || $nivelMin < 0 || $nivelMin > 100) {
            flash('error', 'Datos de cisterna inválidos (nombre, capacidad en litros y nivel mínimo entre 0 y 100).');
            redirigir('cisternas.php' . ($targetEdit > 0 ? '?id=' . $targetEdit : ''));
        }
        $capacidad = (int)$capRaw;
        $ubic      = $ubicacion !== '' ? mb_substr($ubicacion, 0, 150) : null;
        $nombre    = mb_substr($nombre, 0, 100);

        if ($op === 'crear') {
            $pdo->prepare("INSERT INTO cisternas (nombre,ubicacion,capacidad_litros,nivel_minimo) VALUES (?,?,?,?)")
                ->execute([$nombre, $ubic, $capacidad, $nivelMin]);
            registrar_bitacora("Registró cisterna {$nombre}");
            flash('ok', 'Cisterna registrada');
        } elseif ($targetEdit > 0) {
            $pdo->prepare("UPDATE cisternas SET nombre=?,ubicacion=?,capacidad_litros=?,nivel_minimo=? WHERE id_cisterna=?")
                ->execute([$nombre, $ubic, $capacidad, $nivelMin, $targetEdit]);
            registrar_bitacora("Editó cisterna ID {$targetEdit}");
            flash('ok', 'Cisterna actualizada');
        }
    } elseif ($op === 'eliminar') {
        $idDel = (int)($_POST['id'] ?? 0);
        if ($idDel > 0) {
            $pdo->prepare("UPDATE cisternas SET estado=0 WHERE id_cisterna=?")->execute([$idDel]);
            registrar_bitacora("Desactivó cisterna ID {$idDel}");
            flash('ok', 'Cisterna desactivada');
        }
    }
    redirigir('cisternas.php');
}

$edit = null;
if ($idEdit > 0) {
    $s = $pdo->prepare("SELECT * FROM cisternas WHERE id_cisterna=? AND estado=1");
    $s->execute([$idEdit]);
    $edit = $s->fetch() ?: null;
}
$cisternas = $pdo->query("SELECT * FROM cisternas WHERE estado=1 ORDER BY nombre")->fetchAll();
$tituloPagina = 'Cisternas';
include __DIR__ . '/includes/header.php';
?>
<h1>Cisternas</h1>
<div class="grid2">
  <form class="card glass-card" method="post">
    <h2><?= $edit ? 'Editar' : 'Nueva' ?> cisterna</h2>
    <?= campo_csrf() ?>
    <input type="hidden" name="op" value="<?= $edit ? 'editar' : 'crear' ?>">
    <?php if ($edit): ?><input type="hidden" name="id_cisterna" value="<?= (int)$edit['id_cisterna'] ?>"><?php endif; ?>
    <label>Nombre <input name="nombre" maxlength="100" required value="<?= e($edit['nombre'] ?? '') ?>"></label>
    <label>Ubicación <input name="ubicacion" maxlength="150" value="<?= e($edit['ubicacion'] ?? '') ?>"></label>
    <label>Capacidad (L) <input type="number" name="capacidad_litros" min="1" step="1" required inputmode="numeric" value="<?= (int)($edit['capacidad_litros'] ?? 0) ?: '' ?>"></label>
    <label>Nivel mínimo de alerta (%) <input type="number" step="0.1" name="nivel_minimo" min="0" max="100" value="<?= e($edit['nivel_minimo'] ?? 20) ?>"></label>
    <button class="btn primary"><i class="bi bi-check2"></i> Guardar</button>
    <?php if ($edit): ?><a class="btn" href="cisternas.php">Cancelar</a><?php endif; ?>
  </form>
  <div class="card glass-card">
    <h2>Cisternas activas</h2>
    <div class="tabla-wrap">
    <table class="tabla">
      <thead><tr><th>Nombre</th><th>Ubicación</th><th>Capacidad</th><th>Mín.</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($cisternas as $c): ?>
        <tr>
          <td><?= e($c['nombre']) ?></td>
          <td><?= e($c['ubicacion'] ?? '') ?></td>
          <td><?= number_format((int)$c['capacidad_litros']) ?> L</td>
          <td><?= e($c['nivel_minimo']) ?>%</td>
          <td class="acciones-fila">
            <a href="?id=<?= (int)$c['id_cisterna'] ?>">Editar</a>
            <form method="post" onsubmit="return confirm('¿Desactivar esta cisterna?')">
              <?= campo_csrf() ?>
              <input type="hidden" name="op" value="eliminar">
              <input type="hidden" name="id" value="<?= (int)$c['id_cisterna'] ?>">
              <button class="link danger">Desactivar</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$cisternas): ?><tr><td colspan="5" class="vacio">No hay cisternas activas. Registra la primera.</td></tr><?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
