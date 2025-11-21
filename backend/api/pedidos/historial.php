<?php
// =====================================================
// ARCHIVO 3: /backend/api/pedidos/historial.php - CORREGIDO
// =====================================================
/**
 * Endpoint para obtener historial de pedidos del usuario
 * Cambios:
 * - Agregada inyección de dependencias ($pdo)
 * - Agregada validación de sesión
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../conexion/db_conexion.php';
require_once __DIR__ . '/../../controladores/PedidoController.php';
require_once __DIR__ . '/../../includes/sesion.php';

// Validar método HTTP
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'estado' => 'error',
        'mensaje' => 'Método no permitido. Use GET.'
    ]);
    exit;
}

// Validar sesión de usuario
if (!verificarSesion()) {
    http_response_code(401);
    echo json_encode([
        'estado' => 'error',
        'mensaje' => 'Debe iniciar sesión para ver el historial'
    ]);
    exit;
}

try {
    // Obtener conexión PDO
    $pdo = $GLOBALS['pdo'];
    
    // Instanciar controlador con inyección de dependencias
    $controller = new PedidoController($pdo);
    
    // Ejecutar método (historial usa el mismo método que listar)
    $controller->historial();
    
} catch (Exception $e) {
    error_log("Error en historial.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'estado' => 'error',
        'mensaje' => 'Error interno del servidor'
    ]);
}
?>