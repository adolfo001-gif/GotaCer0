<?php
require_once __DIR__.'/config/db.php';

$pdo = db();

// Lista de usuarios a los que les vamos a restaurar la contraseña
$usuarios = [
    ['admin@simcra.mx', 'admin123'],
    ['mantenimiento@simcra.mx', 'mant123'],
    ['direccion@simcra.mx', 'dir123'],
    ['administracion@simcra.mx', 'adm123']
];

foreach ($usuarios as $u) {
    $correo = $u[0];
    $nueva_pass = $u[1];
    
    // Encriptamos la nueva contraseña
    $hash = password_hash($nueva_pass, PASSWORD_DEFAULT);
    
    // Actualizamos la contraseña en la base de datos de TiDB
    $stmt = $pdo->prepare("UPDATE usuarios SET contrasena = ? WHERE correo = ?");
    $stmt->execute([$hash, $correo]);
}

echo "✅ Contraseñas restablecidas con éxito. <br><br>";
echo "<a href='login.php'>👉 Ir al Login</a>";