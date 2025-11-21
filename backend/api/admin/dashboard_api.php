<?php
/**
 * API JSON para Dashboard del Administrador
 * Retorna datos en formato JSON para el frontend
 */

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With');

// Manejar preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../../conexion/db_conexion.php';
require_once __DIR__ . '/../../includes/sesion.php';
require_once __DIR__ . '/../../controladores/AdminController.php';

// Verificar sesión y rol
if (!haySesionActiva()) {
    http_response_code(401);
    echo json_encode([
        'estado' => 'error',
        'mensaje' => 'Debe iniciar sesión'
    ]);
    exit;
}

// Verificar que sea administrador
if (!isset($_SESSION['usuario_rol']) || $_SESSION['usuario_rol'] != 1) {
    http_response_code(403);
    echo json_encode([
        'estado' => 'error',
        'mensaje' => 'Acceso denegado. Solo administradores.'
    ]);
    exit;
}

try {
    $pdo = $GLOBALS['pdo'];
    $adminController = new AdminController($pdo);
    $dashboard = $adminController->obtenerDashboard();
    
    if ($dashboard['success']) {
        echo json_encode([
            'estado' => 'success',
            'datos' => $dashboard['data']
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'estado' => 'error',
            'mensaje' => $dashboard['message'] ?? 'Error al obtener datos del dashboard'
        ]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'estado' => 'error',
        'mensaje' => 'Error del servidor: ' . $e->getMessage()
    ]);
}
?>

