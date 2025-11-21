<?php
// =====================================================
// ARCHIVO 2: /backend/api/auth/registro.php - CORREGIDO
// =====================================================
/**
 * Endpoint para registrar nuevo usuario
 * Cambios: Agregada inyección de dependencias ($pdo)
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../conexion/db_conexion.php';
require_once __DIR__ . '/../../controladores/AuthController.php';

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
    $controller = new AuthController($pdo);
    
    // Ejecutar método
    $controller->registrar();
    
} catch (Exception $e) {
    error_log("Error en registro.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'estado' => 'error',
        'mensaje' => 'Error interno del servidor'
    ]);
}
?>