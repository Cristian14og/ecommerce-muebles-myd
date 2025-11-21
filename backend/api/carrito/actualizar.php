<?php
// =====================================================
// ARCHIVO 3: /backend/api/carrito/actualizar.php 
// =====================================================
/**
 * Endpoint para actualizar cantidad de productos en el carrito
 * Cambios:
 * - Agregada inyección de dependencias ($pdo)
 * - Agregada validación de sesión
 */

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: PUT, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With');

// Manejar preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../conexion/db_conexion.php';
require_once __DIR__ . '/../../controladores/CarritoController.php';
require_once __DIR__ . '/../../includes/sesion.php';

// Validar método HTTP
if (!in_array($_SERVER['REQUEST_METHOD'], ['PUT', 'POST'])) {
    http_response_code(405);
    echo json_encode([
        'estado' => 'error',
        'mensaje' => 'Método no permitido. Use PUT o POST.'
    ]);
    exit;
}

// Validar sesión de usuario
if (!haySesionActiva()) {
    http_response_code(401);
    echo json_encode([
        'estado' => 'error',
        'mensaje' => 'Debe iniciar sesión para actualizar el carrito'
    ]);
    exit;
}

try {
    // Obtener conexión PDO
    $pdo = $GLOBALS['pdo'];
    
    // Instanciar controlador con inyección de dependencias
    $controller = new CarritoController($pdo);
    
    // Ejecutar método
    $controller->actualizar();
    
} catch (Exception $e) {
    error_log("Error en actualizar.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'estado' => 'error',
        'mensaje' => 'Error interno del servidor'
    ]);
}
?>