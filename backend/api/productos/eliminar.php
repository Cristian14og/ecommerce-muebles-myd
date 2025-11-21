<?php
// Endpoint para eliminar producto
require_once __DIR__ . '/../../conexion/db_conexion.php';
require_once __DIR__ . '/../../controladores/ProductoController.php';
require_once __DIR__ . '/../../includes/sesion.php';

// Validar método HTTP
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'estado' => 'error',
        'mensaje' => 'Método no permitido'
    ]);
    exit;
}

// Validar sesión de administrador
if (!esAdmin()) {
    echo json_encode([
        'estado' => 'error',
        'mensaje' => 'Acceso denegado. Se requiere rol de administrador'
    ]);
    exit;
}

// Validar ID del producto
if (!isset($_POST['id_producto']) || empty($_POST['id_producto'])) {
    echo json_encode([
        'estado' => 'error',
        'mensaje' => 'ID de producto es obligatorio'
    ]);
    exit;
}

// Obtener la conexión a la base de datos
$pdo = $GLOBALS['pdo'];

// Instanciar el controlador con la conexión PDO
$controller = new ProductoController($pdo);
$resultado = $controller->eliminar($_POST['id_producto']);

if ($resultado['success']) {
    echo json_encode([
        'estado' => 'success',
        'mensaje' => $resultado['message'],
        'datos' => $resultado['data']
    ]);
} else {
    echo json_encode([
        'estado' => 'error',
        'mensaje' => $resultado['message']
    ]);
}
?>