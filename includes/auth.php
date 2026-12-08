<?php
require_once __DIR__ . '/../config/db.php';

const SESION_INACTIVIDAD = 7200; // segundos sin actividad antes de pedir login otra vez (2 h)

/** ¿La petición original llegó por HTTPS? (Render termina el TLS y reenvía por HTTP con X-Forwarded-Proto.) */
function es_https(): bool {
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
        || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = es_https();

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header('Cache-Control: no-store');
    if (es_https()) {
        header('Strict-Transport-Security: max-age=15552000');
    }
}

/* ---------- Utilidades ---------- */

/** Escapa texto para HTML (siempre con comillas y UTF-8). */
function e($valor): string {
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** URL de un recurso estático con versión (cambia al editar el archivo → sin caché vieja). */
function asset(string $ruta): string {
    $abs = __DIR__ . '/../' . $ruta;
    $v   = is_file($abs) ? (string)filemtime($abs) : '1';
    return e($ruta . '?v=' . $v);
}

function redirigir(string $url): void {
    header('Location: ' . $url);
    exit;
}

/* ---------- Sesión y permisos ---------- */

function esta_logueado(): bool {
    return !empty($_SESSION['usuario']['id']);
}

function usuario_actual(): ?array {
    return $_SESSION['usuario'] ?? null;
}

function destruir_sesion(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/**
 * Exige sesión iniciada. Además comprueba (una vez por petición) que:
 *  - no haya caducado por inactividad,
 *  - el usuario siga activo en la base (si lo desactivan, se cierra su sesión),
 *  - el rol de la sesión sea el actual (si cambia el rol, aplica de inmediato).
 */
function requerir_login(): void {
    static $verificado = false;

    if (!esta_logueado()) {
        redirigir('login.php');
    }
    if ($verificado) {
        return;
    }

    $ahora  = time();
    $ultima = (int)($_SESSION['ultima_actividad'] ?? $ahora);
    if ($ahora - $ultima > SESION_INACTIVIDAD) {
        destruir_sesion();
        redirigir('login.php?expirada=1');
    }

    $st = db()->prepare('SELECT nombre, rol FROM usuarios WHERE id_usuario = ? AND estado = 1 LIMIT 1');
    $st->execute([(int)$_SESSION['usuario']['id']]);
    $fila = $st->fetch();
    if (!$fila) {
        destruir_sesion();
        redirigir('login.php');
    }

    $_SESSION['usuario']['nombre'] = (string)$fila['nombre'];
    $_SESSION['usuario']['rol']    = (string)$fila['rol'];
    $_SESSION['ultima_actividad']  = $ahora;
    $verificado = true;
}

function requerir_rol(array $roles): void {
    requerir_login();
    if (!in_array($_SESSION['usuario']['rol'] ?? '', $roles, true)) {
        denegar_acceso();
    }
}

function tiene_rol(string ...$roles): bool {
    return esta_logueado() && in_array($_SESSION['usuario']['rol'] ?? '', $roles, true);
}

/** Página 403 con el mismo diseño del sistema. */
function denegar_acceso(string $mensaje = 'No tienes permisos para esta sección.'): void {
    http_response_code(403);
    $tituloPagina = 'Acceso denegado';
    include __DIR__ . '/header.php';
    echo '<div class="card glass-card login-card"><h2>Acceso denegado</h2><p>' . e($mensaje) . '</p>';
    echo '<a class="btn primary" href="index.php"><i class="bi bi-house"></i> Volver al inicio</a></div>';
    include __DIR__ . '/footer.php';
    exit;
}

/* ---------- CSRF y mensajes ---------- */

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function campo_csrf(): string {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function verificar_csrf(): void {
    $t = (string)($_POST['csrf'] ?? '');
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $t)) {
        http_response_code(400);
        exit('Token CSRF inválido. Recarga la página e inténtalo de nuevo.');
    }
}

function flash(string $tipo, string $msg): void {
    $tipoSeguro = in_array($tipo, ['ok', 'error'], true) ? $tipo : 'ok';
    $_SESSION['flash'][] = ['tipo' => $tipoSeguro, 'msg' => $msg];
}

function obtener_flash(): array {
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}
