<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (isset($_GET['reset'])) {
    destruir_sesion();
    redirigir('login.php');
}
if (esta_logueado()) {
    redirigir('dashboard.php');
}

$_SESSION['login_attempts'] ??= ['count' => 0, 'until' => 0];
$error = isset($_GET['expirada']) ? 'Tu sesión expiró por inactividad. Inicia sesión de nuevo.' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    if (time() < (int)$_SESSION['login_attempts']['until']) {
        $error = 'Demasiados intentos fallidos. Espera un minuto e inténtalo de nuevo.';
    } else {
        $correo = trim((string)($_POST['correo'] ?? ''));
        $pass   = (string)($_POST['contrasena'] ?? '');
        $u      = false;
        if (filter_var($correo, FILTER_VALIDATE_EMAIL) && $pass !== '') {
            $stmt = db()->prepare('SELECT id_usuario, nombre, correo, contrasena, rol FROM usuarios WHERE correo = ? AND estado = 1 LIMIT 1');
            $stmt->execute([$correo]);
            $u = $stmt->fetch();
            if (!$u) {
                // Mismo coste de CPU que una verificación real: no revela si el correo existe.
                password_hash($pass, PASSWORD_DEFAULT);
            }
            if ($u && password_verify($pass, (string)$u['contrasena'])) {
                if (password_needs_rehash((string)$u['contrasena'], PASSWORD_DEFAULT)) {
                    db()->prepare('UPDATE usuarios SET contrasena = ? WHERE id_usuario = ?')
                        ->execute([password_hash($pass, PASSWORD_DEFAULT), $u['id_usuario']]);
                }
                session_regenerate_id(true);
                $_SESSION['usuario'] = [
                    'id'     => (int)$u['id_usuario'],
                    'nombre' => (string)$u['nombre'],
                    'correo' => (string)$u['correo'],
                    'rol'    => (string)$u['rol'],
                ];
                $_SESSION['ultima_actividad'] = time();
                $_SESSION['login_attempts']   = ['count' => 0, 'until' => 0];
                registrar_bitacora('Inició sesión en el sistema');
                redirigir('dashboard.php');
            }
        }
        $_SESSION['login_attempts']['count']++;
        if ($_SESSION['login_attempts']['count'] >= 5) {
            $_SESSION['login_attempts']['until'] = time() + 60;
            $_SESSION['login_attempts']['count'] = 0;
        }
        $error = 'Correo o contraseña incorrectos';
    }
}
$tituloPagina = 'Iniciar sesión';
include __DIR__ . '/includes/header.php';
?>
<div class="card glass-card login-card">
  <h2>Iniciar sesión</h2>
  <?php if ($error): ?><div class="flash error" role="alert"><i class="bi bi-exclamation-triangle"></i> <?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <?= campo_csrf() ?>
    <label>Correo <input type="email" name="correo" required autocomplete="username" autofocus value="<?= e($_POST['correo'] ?? '') ?>"></label>
    <label>Contraseña <input type="password" name="contrasena" required autocomplete="current-password"></label>
    <button class="btn primary"><i class="bi bi-box-arrow-in-right"></i> Entrar</button>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
