<?php
$esCli = PHP_SAPI === 'cli';
if (!$esCli) {
    require_once __DIR__ . '/includes/auth.php';
    require_once __DIR__ . '/includes/functions.php';
    requerir_rol(['admin']);
} else {
    require_once __DIR__ . '/config/db.php';
}

/** Inserta datos de demostración (consumo, pipas, fugas y lecturas). */
function sembrar_datos(PDO $pdo, ?int $uid): void {
    $pdo->beginTransaction();
    try {
        $insConsumo = $pdo->prepare("INSERT INTO consumo (fecha, litros, periodo, observaciones, id_usuario) VALUES (?, ?, 'diario', 'Dato de prueba', ?)");
        for ($i = 7; $i >= 1; $i--) {
            $insConsumo->execute([date('Y-m-d', strtotime("-$i days")), random_int(800, 1500) + random_int(0, 99) / 100, $uid]);
        }

        $insPipa = $pdo->prepare("INSERT INTO pipas (fecha, litros, costo, proveedor, responsable, id_usuario) VALUES (?, 10000, ?, 'Aguas de la Región', 'Administración', ?)");
        for ($i = 1; $i <= 3; $i++) {
            $insPipa->execute([date('Y-m-15', strtotime("first day of -$i month")), random_int(1500, 2500), $uid]);
        }

        $pdo->prepare("INSERT INTO fugas (ubicacion, descripcion, fecha_reporte, prioridad, estado, id_usuario) VALUES
            ('Baño Edificio A', 'Llave goteando', NOW(), 'media', 'pendiente', ?),
            ('Patio central', 'Tubería rota', DATE_SUB(NOW(), INTERVAL 2 DAY), 'alta', 'en_proceso', ?),
            ('Bebedero Edificio B', 'Fuga leve', DATE_SUB(NOW(), INTERVAL 5 DAY), 'baja', 'atendida', ?)")
            ->execute([$uid, $uid, $uid]);

        // Tres lecturas por cisterna activa, bajando de nivel (la última queda cerca del mínimo)
        $insLectura = $pdo->prepare("INSERT INTO lecturas (id_cisterna, fecha, nivel_porcentaje, id_usuario) VALUES (?, ?, ?, ?)");
        foreach ($pdo->query("SELECT id_cisterna, nivel_minimo FROM cisternas WHERE estado = 1")->fetchAll() as $c) {
            $nivel = (float)$c['nivel_minimo'] + random_int(0, 2) * 8 + 10;
            for ($d = 3; $d >= 1; $d--) {
                $insLectura->execute([$c['id_cisterna'], date('Y-m-d H:i:s', strtotime("-$d days")), min(100, $nivel + $d * 7), $uid]);
            }
            $insLectura->execute([$c['id_cisterna'], date('Y-m-d H:i:s'), min(100, $nivel), $uid]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

if ($esCli) {
    sembrar_datos(db(), null);
    echo "Datos de prueba generados.\n";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    sembrar_datos(db(), (int)usuario_actual()['id']);
    registrar_bitacora('Generó datos de prueba');
    flash('ok', 'Datos de prueba generados');
    redirigir('dashboard.php');
}

$tituloPagina = 'Datos de prueba';
include __DIR__ . '/includes/header.php';
?>
<div class="card glass-card instalador">
  <h2>Generar datos de prueba</h2>
  <p>Añade 7 días de consumo, 3 pipas, 3 fugas y lecturas de cada cisterna. Cada ejecución agrega datos nuevos, así que úsalo solo en entornos de demostración.</p>
  <form method="post">
    <?= campo_csrf() ?>
    <button class="btn primary"><i class="bi bi-magic"></i> Generar datos</button>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
