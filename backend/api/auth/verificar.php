<?php
// =====================================================
// ARCHIVO 4: /backend/api/auth/verificar.php - CORREGIDO
// =====================================================
/**
 * Endpoint para verificar sesión activa
 * Cambios: Agregada inyección de dependencias ($pdo)
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../conexion/db_conexion.php';
require_once __DIR__ . '/../../controladores/AuthController.php';

// Validar método HTTP
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'estado' => 'error',
        'mensaje' => 'Método no permitido. Use GET.'
    ]);
    exit;
}

try {
    // Obtener conexión PDO
    $pdo = $GLOBALS['pdo'];
    
    // Instanciar controlador con inyección de dependencias
    $controller = new AuthController($pdo);
    
    // Ejecutar método
    $controller->verificar();
    
} catch (Exception $e) {
    error_log("Error en verificar.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'estado' => 'error',
        'mensaje' => 'Error interno del servidor'
    ]);
}
?>