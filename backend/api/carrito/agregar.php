<?php
// =====================================================
// ARCHIVO 1: /backend/api/carrito/agregar.php 
// =====================================================
/**
 * Endpoint para agregar productos al carrito
 * Cambios:
 * - Agregada inyección de dependencias ($pdo)
 * - Agregada validación de sesión
 * - Validación de datos mejorada
 */

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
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
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'estado' => 'error',
        'mensaje' => 'Método no permitido. Use POST.'
    ]);
    exit;
}

// Validar sesión de usuario
if (!haySesionActiva()) {
    http_response_code(401);
    echo json_encode([
        'estado' => 'error',
        'mensaje' => 'Debe iniciar sesión para agregar productos al carrito'
    ]);
    exit;
}

try {
    // Obtener conexión PDO
    $pdo = $GLOBALS['pdo'];
    
    // Instanciar controlador con inyección de dependencias
    $controller = new CarritoController($pdo);
    
    // Ejecutar método
    $controller->agregar();
    
} catch (Exception $e) {
    error_log("Error en agregar.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'estado' => 'error',
        'mensaje' => 'Error interno del servidor'
    ]);
}
?>