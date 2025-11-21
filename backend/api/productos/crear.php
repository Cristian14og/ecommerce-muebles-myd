<?php
// Endpoint para crear producto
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

// Obtener la conexión a la base de datos
$pdo = $GLOBALS['pdo'];

// Instanciar el controlador con la conexión PDO
$controller = new ProductoController($pdo);

// Obtener datos del POST
$datos = [
    'nombre' => $_POST['nombre'] ?? '',
    'descripcion' => $_POST['descripcion'] ?? '',
    'precio' => $_POST['precio'] ?? 0,
    'stock' => $_POST['stock'] ?? 0,
    'id_categoria' => $_POST['id_categoria'] ?? 0,
    'sku' => $_POST['sku'] ?? '',
    'destacado' => $_POST['destacado'] ?? 0
];

// Manejar imagen si se sube
if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
    $datos['imagen'] = $_FILES['imagen'];
}

$resultado = $controller->crear($datos);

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