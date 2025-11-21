<?php
// Endpoint para actualizar producto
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

// Obtener datos del POST
 $datos = [
    'id_producto' => $_POST['id_producto'],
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

 $resultado = $controller->actualizar($datos);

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