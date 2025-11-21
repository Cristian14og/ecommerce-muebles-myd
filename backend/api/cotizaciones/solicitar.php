<?php
// =====================================================
// ARCHIVO 5: /backend/api/cotizaciones/solicitar.php - CORREGIDO
// =====================================================
/**
 * Endpoint para solicitar cotización (público, no requiere sesión)
 * Cambios: Agregada inyección de dependencias ($pdo)
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../conexion/db_conexion.php';
require_once __DIR__ . '/../../controladores/CotizacionController.php';

// Validar método HTTP
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'estado' => 'error',
        'mensaje' => 'Método no permitido. Use POST.'
    ]);
    exit;
}

try {
    // Obtener conexión PDO
    $pdo = $GLOBALS['pdo'];
    
    // Instanciar controlador con inyección de dependencias
    $controller = new CotizacionController($pdo);
    
    // Ejecutar método
    $controller->solicitar();
    
} catch (Exception $e) {
    error_log("Error en solicitar.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'estado' => 'error',
        'mensaje' => 'Error interno del servidor'
    ]);
}
?>