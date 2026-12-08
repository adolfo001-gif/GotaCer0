<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requerir_login();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $op = (string)($_POST['op'] ?? 'reportar');

    if ($op === 'reportar') {
        $ubicacion   = trim((string)($_POST['ubicacion'] ?? ''));
        $descripcion = trim((string)($_POST['descripcion'] ?? ''));
        $prioridad   = (string)($_POST['prioridad'] ?? 'media');

        if ($ubicacion === '' || $descripcion === '' || !isset(PRIORIDADES_FUGA[$prioridad])) {
            flash('error', 'Completa ubicación, descripción y una prioridad válida.');
            redirigir('fugas.php');
        }
        $ubicacion = mb_substr($ubicacion, 0, 150);

        $foto = null;
        $arch = $_FILES['foto'] ?? null;
        if ($arch && (int)$arch['error'] !== UPLOAD_ERR_NO_FILE) {
            if ((int)$arch['error'] !== UPLOAD_ERR_OK) {
                flash('error', 'Error al subir la fotografía (puede superar el límite del servidor).');
                redirigir('fugas.php');
            }
            if ((int)$arch['size'] > 3 * 1024 * 1024) {
                flash('error', 'La fotografía no puede superar los 3 MB.');
                redirigir('fugas.php');
            }

            $tmpName = (string)$arch['tmp_name'];
            $mime    = (new finfo(FILEINFO_MIME_TYPE))->file($tmpName);
            $mimeMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

            if (!isset($mimeMap[$mime]) || @getimagesize($tmpName) === false) {
                flash('error', 'Solo se permiten imágenes JPG, PNG o WEBP válidas.');
                redirigir('fugas.php');
            }

            $uploadDir = __DIR__ . '/uploads';
            if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
                flash('error', 'No se pudo crear el directorio de evidencias.');
                redirigir('fugas.php');
            }

            $nombreArchivo = 'fuga_' . bin2hex(random_bytes(8)) . '.' . $mimeMap[$mime];
            if (!move_uploaded_file($tmpName, $uploadDir . '/' . $nombreArchivo)) {
                flash('error', 'No se pudo guardar la fotografía.');
                redirigir('fugas.php');
            }
            $foto = 'uploads/' . $nombreArchivo;
        }

        $pdo->prepare("INSERT INTO fugas (ubicacion, descripcion, fotografia, fecha_reporte, prioridad, id_usuario) VALUES (?,?,?,NOW(),?,?)")
            ->execute([$ubicacion, $descripcion, $foto, $prioridad, (int)usuario_actual()['id']]);
        registrar_bitacora("Reportó fuga en {$ubicacion} (prioridad {$prioridad})");
        flash('ok', 'Reporte de fuga enviado (estado: pendiente)');
    } elseif ($op === 'estado' && tiene_rol('admin', 'mantenimiento')) {
        $nuevoEstado = (string)($_POST['estado'] ?? '');
        $idFuga      = (int)($_POST['id_fuga'] ?? 0);
        if ($idFuga > 0 && isset(ESTADOS_FUGA[$nuevoEstado])) {
            $pdo->prepare("UPDATE fugas SET estado=?, fecha_atencion=IF(?='atendida',NOW(),fecha_atencion) WHERE id_fuga=?")
                ->execute([$nuevoEstado, $nuevoEstado, $idFuga]);
            registrar_bitacora("Cambió estado de fuga ID {$idFuga} a {$nuevoEstado}");
            flash('ok', 'Estado de la fuga actualizado');
        }
    }
    redirigir('fugas.php');
}

$fugas = $pdo->query("SELECT f.*, u.nombre AS usuario FROM fugas f LEFT JOIN usuarios u ON f.id_usuario = u.id_usuario ORDER BY f.fecha_reporte DESC, f.id_fuga DESC LIMIT 100")->fetchAll();
$tituloPagina = 'Fugas';
include __DIR__ . '/includes/header.php';
?>
<h1>Reporte de fugas</h1>
<div class="grid2">
  <form class="card glass-card" method="post" enctype="multipart/form-data">
    <h2>Reportar nueva fuga</h2>
    <?= campo_csrf() ?>
    <input type="hidden" name="op" value="reportar">
    <label>Ubicación exacta <input type="text" name="ubicacion" maxlength="150" required placeholder="Ej. Baño Edificio B, lavabo 2"></label>
    <label>Descripción <textarea name="descripcion" rows="3" required></textarea></label>
    <label>Prioridad
      <select name="prioridad" required>
        <?php foreach (PRIORIDADES_FUGA as $val => [$txt, $cls]): ?>
          <option value="<?= e($val) ?>"<?= $val === 'media' ? ' selected' : '' ?>><?= e($txt) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Fotografía (opcional, JPG/PNG/WEBP, máx. 3 MB) <input type="file" name="foto" accept="image/jpeg,image/png,image/webp"></label>
    <button class="btn primary"><i class="bi bi-send"></i> Enviar reporte</button>
  </form>
  <div class="card glass-card">
    <h2>Fugas reportadas</h2>
    <div class="tabla-wrap">
    <table class="tabla">
      <thead><tr><th>Fecha</th><th>Ubicación</th><th>Prioridad</th><th>Estado</th><th>Acciones</th></tr></thead>
      <tbody>
      <?php foreach ($fugas as $f):
        $estadoActual = (string)$f['estado'];
        [$estTxt, $estCls] = ESTADOS_FUGA[$estadoActual] ?? [ucfirst($estadoActual), ''];
        [$priTxt, $priCls] = PRIORIDADES_FUGA[(string)$f['prioridad']] ?? [ucfirst((string)$f['prioridad']), ''];
        $desc = (string)($f['descripcion'] ?? '');
      ?>
        <tr>
          <td><?= e(date('d/m/Y', strtotime((string)$f['fecha_reporte']))) ?></td>
          <td>
            <?= e($f['ubicacion']) ?><br>
            <?php if ($desc !== ''): ?><small><?= e(mb_strimwidth($desc, 0, 90, '…')) ?></small><br><?php endif; ?>
            <small>Por: <?= e($f['usuario'] ?? 'N/A') ?></small>
            <?php if (!empty($f['fotografia']) && strpos((string)$f['fotografia'], 'uploads/') === 0): ?>
              · <a href="<?= e($f['fotografia']) ?>" target="_blank" rel="noopener noreferrer"><small>Ver foto</small></a>
            <?php endif; ?>
          </td>
          <td><?= badge($priTxt, $priCls) ?></td>
          <td><?= badge($estTxt, $estCls) ?></td>
          <td>
            <?php if (tiene_rol('admin', 'mantenimiento') && $estadoActual !== 'atendida'): ?>
              <form method="post">
                <?= campo_csrf() ?>
                <input type="hidden" name="op" value="estado">
                <input type="hidden" name="id_fuga" value="<?= (int)$f['id_fuga'] ?>">
                <select name="estado" aria-label="Cambiar estado" onchange="if (this.value) this.form.submit()">
                  <option value="">Cambiar estado...</option>
                  <?php if ($estadoActual === 'pendiente'): ?><option value="en_proceso">En proceso</option><?php endif; ?>
                  <option value="atendida">Atendida</option>
                </select>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$fugas): ?><tr><td colspan="5" class="vacio">No hay fugas reportadas. ¡Todo en orden!</td></tr><?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
