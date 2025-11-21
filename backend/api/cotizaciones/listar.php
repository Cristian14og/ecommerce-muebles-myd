<?php
// =====================================================
// ARCHIVO 6: /backend/api/cotizaciones/listar.php - CORREGIDO
// =====================================================
/**
 * Endpoint para listar cotizaciones (solo admin)
 * Cambios: 
 * - Agregada inyección de dependencias ($pdo)
 * - Agregada validación de rol admin
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../conexion/db_conexion.php';
require_once __DIR__ . '/../../controladores/CotizacionController.php';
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

// Validar sesión y rol de administrador
if (!verificarSesion() || !esAdmin()) {
    http_response_code(403);
    echo json_encode([
        'estado' => 'error',
        'mensaje' => 'Acceso denegado. Se requiere rol de administrador.'
    ]);
    exit;
}

try {
    // Obtener conexión PDO
    $pdo = $GLOBALS['pdo'];
    
    // Instanciar controlador con inyección de dependencias
    $controller = new CotizacionController($pdo);
    
    // Ejecutar método
    $controller->listar();
    
} catch (Exception $e) {
    error_log("Error en listar.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'estado' => 'error',
        'mensaje' => 'Error interno del servidor'
    ]);
}

?>