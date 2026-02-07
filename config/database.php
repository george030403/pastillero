<?php
// =============================================
// CONFIGURACIÓN DE BASE DE DATOS
// =============================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'pastillero_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Conexión PDO
function getConnection() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        return new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        die("Error de conexión: " . $e->getMessage());
    }
}

// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Funciones de autenticación
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin';
}

function isPaciente() {
    return isset($_SESSION['rol']) && $_SESSION['rol'] === 'paciente';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /login.php');
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: /patient/index.php');
        exit;
    }
}

function requirePaciente() {
    requireLogin();
    if (!isPaciente()) {
        header('Location: /admin/index.php');
        exit;
    }
}

// Función para obtener el usuario actual
function getCurrentUser() {
    if (!isLoggedIn()) return null;
    
    $db = getConnection();
    $stmt = $db->prepare("SELECT * FROM usuarios WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

// Colores de los compartimentos
$COMPARTMENT_COLORS = [
    1 => '#FFC1CC',
    2 => '#AEC6CF',
    3 => '#B4E7CE',
    4 => '#FDFD96',
    5 => '#E0BBE4',
    6 => '#FFD1A4',
    7 => '#B5EAD7',
    8 => '#FF9999',
    9 => '#A7C7E7'
];

// Días de la semana
$DIAS_SEMANA = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
