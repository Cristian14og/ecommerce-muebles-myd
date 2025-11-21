<?php
// =====================================================
// ARCHIVO 4: /backend/api/pedidos/estado.php - CORREGIDO
// =====================================================
/**
 * Endpoint para consultar/actualizar estado de pedido
 * Cambios:
 * - Agregada inyección de dependencias ($pdo)
 * - Agregada validación de sesión
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../conexion/db_conexion.php';
require_once __DIR__ . '/../../controladores/PedidoController.php';
require_once __DIR__ . '/../../includes/sesion.php';

// Validar método HTTP
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'])) {
    http_response_code(405);
    echo json_encode([
        'estado' => 'error',
        'mensaje' => 'Método no permitido. Use GET o POST.'
    ]);
    exit;
}

// Validar sesión de usuario
if (!verificarSesion()) {
    http_response_code(401);
    echo json_encode([
        'estado' => 'error',
        'mensaje' => 'Debe iniciar sesión para consultar el estado del pedido'
    ]);
    exit;
}

try {
    // Obtener conexión PDO
    $pdo = $GLOBALS['pdo'];
    
    // Instanciar controlador con inyección de dependencias
    $controller = new PedidoController($pdo);
    
    // Ejecutar método
    $controller->estado();
    
} catch (Exception $e) {
    error_log("Error en estado.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'estado' => 'error',
        'mensaje' => 'Error interno del servidor'
    ]);
}
?>