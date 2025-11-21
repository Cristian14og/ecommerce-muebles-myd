<?php
// =====================================================
// ARCHIVO 1: /backend/api/pedidos/crear.php 
// =====================================================
/**
 * Endpoint para crear un nuevo pedido
 * Cambios:
 * - Agregada inyección de dependencias ($pdo)
 * - Agregada validación de sesión
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../conexion/db_conexion.php';
require_once __DIR__ . '/../../controladores/PedidoController.php';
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
if (!verificarSesion()) {
    http_response_code(401);
    echo json_encode([
        'estado' => 'error',
        'mensaje' => 'Debe iniciar sesión para crear un pedido'
    ]);
    exit;
}

try {
    // Obtener conexión PDO
    $pdo = $GLOBALS['pdo'];
    
    // Instanciar controlador con inyección de dependencias
    $controller = new PedidoController($pdo);
    
    // Ejecutar método
    $controller->crear();
    
} catch (Exception $e) {
    error_log("Error en crear.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'estado' => 'error',
        'mensaje' => 'Error interno del servidor'
    ]);
}
?>
