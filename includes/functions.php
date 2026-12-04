<?php
require_once __DIR__ . '/auth.php';

/* Catálogos de etiquetas: [texto visible, clase del badge] */
const ESTADOS_FUGA = [
    'pendiente'  => ['Pendiente',  'danger'],
    'en_proceso' => ['En proceso', 'warn'],
    'atendida'   => ['Atendida',   'ok'],
];
const PRIORIDADES_FUGA = [
    'baja'  => ['Baja',  'ok'],
    'media' => ['Media', 'warn'],
    'alta'  => ['Alta',  'danger'],
];

function badge(string $texto, string $clase = ''): string {
    return '<span class="badge' . ($clase !== '' ? ' ' . e($clase) : '') . '">' . e($texto) . '</span>';
}

/* ---------- Validación ---------- */

function fecha_valida(string $fecha): bool {
    $dt = DateTime::createFromFormat('!Y-m-d', $fecha);
    return $dt !== false && $dt->format('Y-m-d') === $fecha;
}

/** Devuelve el número o null si el texto no es numérico (así "" no cuenta como 0). */
function numero_o_null($valor): ?float {
    if (!is_scalar($valor)) {
        return null;
    }
    $s = trim((string)$valor);
    return is_numeric($s) ? (float)$s : null;
}

/* ---------- Alertas y KPIs ---------- */

function generar_alertas(): void {
    $pdo  = db();
    $rows = $pdo->query("
        SELECT c.id_cisterna, c.nombre, c.nivel_minimo,
          (SELECT l.nivel_porcentaje FROM lecturas l WHERE l.id_cisterna = c.id_cisterna ORDER BY l.fecha DESC, l.id_lectura DESC LIMIT 1) AS nivel
        FROM cisternas c WHERE c.estado = 1
    ")->fetchAll();

    $existe = $pdo->prepare("SELECT 1 FROM alertas WHERE tipo = 'nivel_bajo' AND DATE(fecha) = CURDATE() AND mensaje LIKE ? LIMIT 1");
    $nueva  = $pdo->prepare("INSERT INTO alertas (tipo, mensaje, fecha) VALUES (?, ?, NOW())");

    foreach ($rows as $r) {
        if ($r['nivel'] !== null && (float)$r['nivel'] <= (float)$r['nivel_minimo']) {
            $prefijo = 'Nivel bajo en ' . $r['nombre'] . ': ';
            // addcslashes: el nombre de la cisterna puede contener % o _ (comodines de LIKE)
            $existe->execute([addcslashes($prefijo, '%_\\') . '%']);
            if (!$existe->fetchColumn()) {
                $nueva->execute(['nivel_bajo', $prefijo . $r['nivel'] . '%']);
            }
        }
    }

    // Consumo diario de hoy vs. promedio de los 7 días anteriores (promedio de TOTALES diarios)
    $hoy  = (float)$pdo->query("SELECT COALESCE(SUM(litros),0) FROM consumo WHERE periodo = 'diario' AND fecha = CURDATE()")->fetchColumn();
    $prom = (float)$pdo->query("
        SELECT COALESCE(AVG(t.total), 0) FROM (
            SELECT SUM(litros) AS total FROM consumo
            WHERE periodo = 'diario' AND fecha >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) AND fecha < CURDATE()
            GROUP BY fecha
        ) t
    ")->fetchColumn();

    if ($prom > 0 && $hoy > $prom * 1.5) {
        $chk = $pdo->query("SELECT COUNT(*) FROM alertas WHERE tipo = 'consumo_alto' AND DATE(fecha) = CURDATE()");
        if (!(int)$chk->fetchColumn()) {
            $nueva->execute(['consumo_alto', 'Consumo anómalo: hoy ' . number_format($hoy, 0) . ' L vs promedio ' . number_format($prom, 0) . ' L']);
        }
    }
}

function kpis(): array {
    $pdo = db();
    return [
        'consumo_hoy'    => (float)$pdo->query("SELECT COALESCE(SUM(litros),0) FROM consumo WHERE periodo = 'diario' AND fecha = CURDATE()")->fetchColumn(),
        'consumo_mes'    => (float)$pdo->query("SELECT COALESCE(SUM(litros),0) FROM consumo WHERE YEAR(fecha) = YEAR(CURDATE()) AND MONTH(fecha) = MONTH(CURDATE())")->fetchColumn(),
        'pipas_mes'      => $pdo->query("SELECT COUNT(*) AS n, COALESCE(SUM(costo),0) AS gasto FROM pipas WHERE YEAR(fecha) = YEAR(CURDATE()) AND MONTH(fecha) = MONTH(CURDATE())")->fetch(),
        'fugas_abiertas' => (int)$pdo->query("SELECT COUNT(*) FROM fugas WHERE estado <> 'atendida'")->fetchColumn(),
        'alertas'        => $pdo->query("SELECT * FROM alertas WHERE leida = 0 ORDER BY fecha DESC, id_alerta DESC LIMIT 5")->fetchAll(),
    ];
}

function marcar_alertas_leidas(): void {
    db()->exec("UPDATE alertas SET leida = 1 WHERE leida = 0");
}

/* ---------- Bitácora ---------- */

function registrar_bitacora(string $accion): void {
    if (esta_logueado()) {
        $texto = function_exists('mb_substr') ? mb_substr($accion, 0, 250) : substr($accion, 0, 250);
        db()->prepare("INSERT INTO bitacora (id_usuario, accion) VALUES (?, ?)")
            ->execute([(int)$_SESSION['usuario']['id'], $texto]);
    }
}
