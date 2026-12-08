<?php
// ---------- Configuración ----------
// Cada valor se puede definir como variable de entorno (Render, Docker...).
// Si no existe, se usan los valores por defecto de XAMPP para trabajar en local.
function env_valor(string $clave, string $defecto = ''): string {
    $v = getenv($clave);
    return ($v === false || $v === '') ? $defecto : (string)$v;
}

define('DB_HOST', env_valor('DB_HOST', 'localhost'));
define('DB_PORT', env_valor('DB_PORT', '3306'));
define('DB_NAME', env_valor('DB_NAME', 'simcra'));
define('DB_USER', env_valor('DB_USER', 'root'));
define('DB_PASS', env_valor('DB_PASS', ''));
// Muchos MySQL en la nube exigen conexión cifrada: DB_SSL=1
define('DB_SSL', in_array(strtolower(env_valor('DB_SSL', '0')), ['1', 'true', 'yes', 'on'], true));
define('ALUMNOS', (int)env_valor('ALUMNOS', '1200'));
define('APP_TZ', env_valor('APP_TZ', 'America/Mexico_City'));

// El detalle de los errores solo se muestra en local (o por consola).
define('APP_DEBUG', PHP_SAPI === 'cli' || in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true));

// PHP y MySQL deben usar la misma zona horaria: si no, CURDATE()/NOW() de MySQL
// y date() de PHP pueden discrepar y los consumos "de hoy" salen vacíos.
date_default_timezone_set(APP_TZ);

/**
 * Certificado de la autoridad (CA) para la conexión cifrada.
 * - DB_SSL_CA_PEM: contenido del certificado (para pegarlo en una variable de entorno)
 * - DB_SSL_CA: ruta a un archivo (por defecto, los certificados públicos del sistema)
 */
function ruta_ca_ssl(): string {
    $pem = env_valor('DB_SSL_CA_PEM');
    if ($pem !== '') {
        $ruta = sys_get_temp_dir() . '/simcra-db-ca.pem';
        if (!is_file($ruta)) {
            file_put_contents($ruta, str_replace('\\n', "\n", $pem));
        }
        return $ruta;
    }
    return env_valor('DB_SSL_CA', '/etc/ssl/certs/ca-certificates.crt');
}

/**
 * Crea una conexión PDO.
 * $conBase = false  → conecta solo al servidor (lo usa install.php para crear la base).
 * $silencioso = true → lanza la excepción en vez de terminar la petición.
 */
function db_conectar(bool $conBase = true, bool $silencioso = false): PDO {
    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ($conBase ? ';dbname=' . DB_NAME : '') . ';charset=utf8mb4';
    $opciones = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    if (DB_SSL) {
        $opciones[PDO::MYSQL_ATTR_SSL_CA] = ruta_ca_ssl();
    }
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $opciones);
        $pdo->exec("SET time_zone = '" . date('P') . "'");
        return $pdo;
    } catch (PDOException $e) {
        if ($silencioso) {
            throw $e;
        }
        error_log('DB connection error: ' . $e->getMessage());
        http_response_code(500);
        exit(APP_DEBUG
            ? 'Error de conexión: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
              . '<br>¿Ya creaste la base de datos? Abre install.php para crearla.'
            : 'Error interno de base de datos.');
    }
}

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = db_conectar();
    }
    return $pdo;
}
