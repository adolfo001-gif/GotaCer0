<?php
require_once __DIR__ . '/includes/auth.php';

$lockFile = __DIR__ . '/config/.installed';
$sqlFile  = __DIR__ . '/sql/db.sql';

/* ¿Ya está instalado? (archivo de bloqueo o usuarios existentes en la base) */
$yaInstalado = is_file($lockFile);
if (!$yaInstalado) {
    try {
        $yaInstalado = (int)db_conectar(true, true)->query('SELECT COUNT(*) FROM usuarios')->fetchColumn() > 0;
    } catch (Throwable $e) {
        // La base o la tabla todavía no existen: es una instalación nueva.
    }
}
if ($yaInstalado && !tiene_rol('admin')) {
    denegar_acceso('El sistema ya está instalado. Elimina install.php o inicia sesión como administrador.');
}

$credenciales = [];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    try {
        // En local se crea la base. En un MySQL en la nube la base ya viene creada y el usuario
        // normalmente no tiene permiso para crearla: si falla, se continúa con la existente.
        try {
            $nombreBase = str_replace('`', '', DB_NAME);
            db_conectar(false, true)->exec("CREATE DATABASE IF NOT EXISTS `{$nombreBase}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        } catch (Throwable $ignorado) {
            // se usa la base ya existente
        }
        $pdo = db_conectar(true, true);

        // Se ejecuta sql/db.sql sentencia por sentencia (sin CREATE DATABASE / USE: ya se usa DB_NAME).
        $sql = (string)file_get_contents($sqlFile);
        $sql = preg_replace('/^\s*--.*$/m', '', $sql);
        foreach (preg_split('/;\s*(?:\r?\n|$)/', $sql) as $sentencia) {
            $sentencia = trim($sentencia);
            if ($sentencia === '' || preg_match('/^(CREATE\s+DATABASE|USE)\b/i', $sentencia)) {
                continue;
            }
            $pdo->exec($sentencia);
        }

        // Cuentas base con contraseña aleatoria (se muestra una sola vez).
        $users = [
            ['Administrador',  'admin@simcra.mx',          'admin'],
            ['Mantenimiento',  'mantenimiento@simcra.mx',  'mantenimiento'],
            ['Dirección',      'direccion@simcra.mx',      'direccion'],
            ['Administración', 'administracion@simcra.mx', 'administracion'],
        ];
        $existe = $pdo->prepare('SELECT COUNT(*) FROM usuarios WHERE correo = ?');
        $insert = $pdo->prepare('INSERT INTO usuarios (nombre, correo, contrasena, rol) VALUES (?,?,?,?)');
        foreach ($users as [$nombre, $correo, $rol]) {
            $existe->execute([$correo]);
            if ((int)$existe->fetchColumn() === 0) {
                $clave = bin2hex(random_bytes(5));
                $insert->execute([$nombre, $correo, password_hash($clave, PASSWORD_DEFAULT), $rol]);
                $credenciales[] = [$correo, $clave];
            }
        }
        @file_put_contents($lockFile, 'installed:' . date('c') . PHP_EOL);
    } catch (Throwable $e) {
        error_log('install.php: ' . $e->getMessage());
        $error = APP_DEBUG ? $e->getMessage() : 'No se pudo completar la instalación. Revisa config/db.php y los permisos de MySQL.';
    }
}

$tituloPagina = 'Instalación';
include __DIR__ . '/includes/header.php';
?>
<div class="card glass-card instalador">
<?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === ''): ?>
  <h2>Instalación completada</h2>
  <p>Base de datos, tablas y cisternas iniciales listas. Se creó <span class="mono">config/.installed</span> para bloquear reinstalaciones.</p>
  <?php if ($credenciales): ?>
    <p><strong>Contraseñas iniciales</strong> (se muestran solo ahora, guárdalas y cámbialas tras el primer acceso):</p>
    <div class="tabla-wrap">
    <table class="tabla">
      <thead><tr><th>Correo</th><th>Contraseña</th></tr></thead>
      <tbody>
      <?php foreach ($credenciales as [$correo, $clave]): ?>
        <tr><td class="email"><?= e($correo) ?></td><td class="mono"><?= e($clave) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  <?php else: ?>
    <p>Las cuentas base ya existían, no se modificó ninguna contraseña.</p>
  <?php endif; ?>
  <p><strong>Importante:</strong> elimina <span class="mono">install.php</span> del servidor.</p>
  <a href="login.php" class="btn primary"><i class="bi bi-box-arrow-in-right"></i> Ir al login</a>
<?php else: ?>
  <h2>Instalar Gota Cero</h2>
  <?php if ($error !== ''): ?><div class="flash error" role="alert"><i class="bi bi-exclamation-triangle"></i> <?= e($error) ?></div><?php endif; ?>
  <p>Crea la base de datos <span class="mono"><?= e(DB_NAME) ?></span>, sus tablas y las cuentas iniciales. Es seguro repetirlo: no borra datos.</p>
  <form method="post">
    <?= campo_csrf() ?>
    <button class="btn primary"><i class="bi bi-database-add"></i> Instalar ahora</button>
  </form>
<?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
