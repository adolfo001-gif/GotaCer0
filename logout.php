<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

// Solo se cierra sesión por POST con token CSRF (un enlace externo no puede forzar el cierre).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    registrar_bitacora('Cerró sesión en el sistema');
    destruir_sesion();
}
redirigir('login.php');
