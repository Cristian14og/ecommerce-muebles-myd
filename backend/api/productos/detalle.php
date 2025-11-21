<?php
//  Descripción: Endpoint para obtener detalles de un producto

// Headers CORS
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With');

// Manejar preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../../conexion/db_conexion.php';
require_once __DIR__ . '/../../controladores/ProductoController.php';

try {
    // Obtener la conexión a la base de datos
    $pdo = $GLOBALS['pdo'];

    // Instanciar el controlador con la conexión PDO
    $controller = new ProductoController($pdo);
    $controller->detalle();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'estado' => 'error',
        'mensaje' => 'Error del servidor: ' . $e->getMessage()
    ]);
}
?>