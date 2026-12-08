<?php
require_once __DIR__ . '/includes/auth.php';
redirigir(esta_logueado() ? 'dashboard.php' : 'login.php');
