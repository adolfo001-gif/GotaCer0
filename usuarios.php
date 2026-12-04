<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requerir_rol(['admin']);

$pdo = db();
$rolesPermitidos = ['alumno', 'docente', 'mantenimiento', 'administracion', 'direccion', 'admin'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $op = (string)($_POST['op'] ?? '');

    if ($op === 'crear') {
        $nombre = trim((string)($_POST['nombre'] ?? ''));
        $correo = trim((string)($_POST['correo'] ?? ''));
        $pass   = (string)($_POST['contrasena'] ?? '');
        $rol    = (string)($_POST['rol'] ?? '');

        if ($nombre === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($pass) < 8 || !in_array($rol, $rolesPermitidos, true)) {
            flash('error', 'Revisa los datos del usuario (correo válido, contraseña de 8+ caracteres y rol válido).');
        } else {
            try {
                $pdo->prepare("INSERT INTO usuarios (nombre, correo, contrasena, rol) VALUES (?,?,?,?)")
                    ->execute([mb_substr($nombre, 0, 100), $correo, password_hash($pass, PASSWORD_DEFAULT), $rol]);
                registrar_bitacora("Creó usuario {$correo} con rol {$rol}");
                flash('ok', 'Usuario creado correctamente');
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    flash('error', 'Ese correo ya está registrado (si estaba desactivado, usa «Reactivar»).');
                } else {
                    error_log('usuarios.php: ' . $e->getMessage());
                    flash('error', 'No se pudo crear el usuario.');
                }
            }
        }
    } elseif ($op === 'eliminar' || $op === 'reactivar') {
        $idTarget = (int)($_POST['id'] ?? 0);
        $activar  = $op === 'reactivar';
        if ($idTarget > 0 && ($activar || $idTarget !== (int)usuario_actual()['id'])) {
            $pdo->prepare("UPDATE usuarios SET estado=? WHERE id_usuario=?")->execute([$activar ? 1 : 0, $idTarget]);
            registrar_bitacora(($activar ? 'Reactivó' : 'Desactivó') . " usuario ID {$idTarget}");
            flash('ok', $activar ? 'Usuario reactivado' : 'Usuario desactivado');
        }
    }
    redirigir('usuarios.php');
}

$usuarios = $pdo->query("SELECT id_usuario, nombre, correo, rol, estado FROM usuarios ORDER BY estado DESC, nombre")->fetchAll();
$tituloPagina = 'Usuarios';
include __DIR__ . '/includes/header.php';
?>
<h1>Gestión de usuarios</h1>
<div class="grid2 usuarios">
  <form class="card glass-card" method="post">
    <h2>Nuevo usuario</h2>
    <?= campo_csrf() ?>
    <input type="hidden" name="op" value="crear">
    <label>Nombre completo <input type="text" name="nombre" maxlength="100" required></label>
    <label>Correo electrónico <input type="email" name="correo" maxlength="120" required autocomplete="off"></label>
    <label>Contraseña (mínimo 8 caracteres) <input type="password" name="contrasena" required minlength="8" autocomplete="new-password"></label>
    <label>Rol en el sistema
      <select name="rol" required>
        <?php foreach ($rolesPermitidos as $r): ?>
          <option value="<?= e($r) ?>"><?= e(ucfirst($r)) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <button class="btn primary"><i class="bi bi-person-plus"></i> Registrar usuario</button>
  </form>
  <div class="card glass-card">
    <h2>Usuarios</h2>
    <div class="tabla-wrap">
    <table class="tabla">
      <thead><tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Acciones</th></tr></thead>
      <tbody>
      <?php foreach ($usuarios as $u):
        $esYo   = ((int)$u['id_usuario'] === (int)usuario_actual()['id']);
        $activo = (int)$u['estado'] === 1;
      ?>
        <tr<?= $activo ? '' : ' class="inactivo"' ?>>
          <td><?= e($u['nombre']) ?> <?= $esYo ? '<small>(Tú)</small>' : '' ?></td>
          <td class="email"><?= e($u['correo']) ?></td>
          <td><?= badge(ucfirst((string)$u['rol'])) ?><?= $activo ? '' : ' ' . badge('Inactivo', 'danger') ?></td>
          <td>
            <?php if (!$esYo): ?>
              <form method="post" onsubmit="return confirm('<?= $activo ? '¿Desactivar este usuario?' : '¿Reactivar este usuario?' ?>')">
                <?= campo_csrf() ?>
                <input type="hidden" name="op" value="<?= $activo ? 'eliminar' : 'reactivar' ?>">
                <input type="hidden" name="id" value="<?= (int)$u['id_usuario'] ?>">
                <button class="link<?= $activo ? ' danger' : '' ?>"><?= $activo ? 'Desactivar' : 'Reactivar' ?></button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
