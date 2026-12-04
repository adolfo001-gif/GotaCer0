<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
// Antes cualquier usuario con sesión (incluso alumnos) podía descargar todos los datos.
requerir_rol(['admin', 'direccion', 'administracion', 'mantenimiento']);

$tipo = (string)($_GET['tipo'] ?? '');
$consultas = [
    'consumo' => [
        ['ID', 'Fecha', 'Litros', 'Periodo', 'Observaciones'],
        "SELECT id_consumo, fecha, litros, periodo, observaciones FROM consumo ORDER BY fecha DESC, id_consumo DESC",
    ],
    'pipas' => [
        ['ID', 'Fecha', 'Litros', 'Costo', 'Proveedor', 'Responsable'],
        "SELECT id_pipa, fecha, litros, costo, proveedor, responsable FROM pipas ORDER BY fecha DESC, id_pipa DESC",
    ],
    'fugas' => [
        ['ID', 'Fecha reporte', 'Ubicación', 'Prioridad', 'Estado', 'Fecha atención'],
        "SELECT id_fuga, fecha_reporte, ubicacion, prioridad, estado, fecha_atencion FROM fugas ORDER BY fecha_reporte DESC, id_fuga DESC",
    ],
];
if (!isset($consultas[$tipo])) {
    http_response_code(400);
    exit('Tipo de reporte no válido.');
}

/** Neutraliza fórmulas (=, +, -, @) para evitar inyección de CSV en Excel. */
function escapar_csv(array $fila): array {
    return array_map(static function ($val): string {
        $str = (string)($val ?? '');
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            $str = "'" . $str;
        }
        return $str;
    }, $fila);
}

[$encabezados, $sql] = $consultas[$tipo];

// La bitácora se guarda antes de enviar el archivo (después de la salida ya no es fiable).
registrar_bitacora("Exportó reporte CSV de {$tipo}");

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="reporte_' . $tipo . '_' . date('Y-m-d') . '.csv"');

$output = fopen('php://output', 'w');
fwrite($output, "\xEF\xBB\xBF"); // BOM para que Excel lea bien los acentos
fputcsv($output, $encabezados, ';', '"', '');
$stmt = db()->query($sql);
while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
    fputcsv($output, escapar_csv($row), ';', '"', '');
}
fclose($output);
exit;
