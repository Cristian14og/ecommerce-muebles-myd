<?php
// Endpoint para obtener productos destacados
require_once __DIR__ . '/../../conexion/db_conexion.php';
require_once __DIR__ . '/../../controladores/ProductoController.php';

// Validar método HTTP
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode([
        'estado' => 'error',
        'mensaje' => 'Método no permitido'
    ]);
    exit;
}

// Obtener la conexión a la base de datos
 $pdo = $GLOBALS['pdo'];

// Instanciar el controlador con la conexión PDO
 $controller = new ProductoController($pdo);
 $resultado = $controller->obtenerDestacados();

echo json_encode([
    'estado' => 'success',
    'mensaje' => 'Productos destacados obtenidos correctamente',
    'datos' => $resultado
]);
?>