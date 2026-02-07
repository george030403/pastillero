<?php
session_start();

// Si ya está logueado, redirigir según rol
if (isset($_SESSION['usuario'])) {
    if ($_SESSION['usuario']['rol'] === 'admin') {
        header('Location: /admin/index.php');
    } else {
        header('Location: /patient/index.php');
    }
    exit;
}

// Si no está logueado, ir al login
header('Location: /login.php');
exit;
