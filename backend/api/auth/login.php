<?php
/**
 * API de Login
 * Procesa el inicio de sesión y retorna información del usuario
 */

// Headers CORS
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With');

// Iniciar sesión
session_start();

// Incluir archivos necesarios
require_once __DIR__ . '/../../conexion/db_conexion.php';
require_once __DIR__ . '/../../modelos/Usuario.php';

// Verificar que sea POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'estado' => 'error',
        'mensaje' => 'Método no permitido'
    ]);
    exit;
}

try {
    // Obtener datos JSON
    $json = file_get_contents('php://input');
    $datos = json_decode($json, true);
    
    // Validar que llegaron los datos
    if (!$datos || !isset($datos['email']) || !isset($datos['password'])) {
        http_response_code(400);
        echo json_encode([
            'estado' => 'error',
            'mensaje' => 'Email y contraseña son requeridos'
        ]);
        exit;
    }
    
    // Limpiar datos
    $email = trim($datos['email']);
    $password = trim($datos['password']);
    
    // Validar email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode([
            'estado' => 'error',
            'mensaje' => 'Email inválido'
        ]);
        exit;
    }
    
    // Obtener conexión a la base de datos
    $pdo = $GLOBALS['pdo'];
    
    if (!$pdo) {
        throw new Exception('Error al conectar con la base de datos');
    }
    
    // Crear instancia del modelo Usuario
    $usuarioModel = new Usuario($pdo);
    
    // Intentar login
    $resultado = $usuarioModel->login($email, $password);
    
    if (isset($resultado['error'])) {
        http_response_code(401);
        echo json_encode([
            'estado' => 'error',
            'mensaje' => $resultado['error']
        ]);
        exit;
    }
    
    // Login exitoso
    $usuario = $resultado['usuario'];
    
    // Guardar en sesión
    $_SESSION['usuario_id'] = $usuario['id_usuario'];
    $_SESSION['usuario_nombre'] = $usuario['nombre'];
    $_SESSION['usuario_email'] = $usuario['email'];
    $_SESSION['usuario_rol'] = $usuario['id_rol'];
    $_SESSION['nombre_rol'] = $usuario['nombre_rol'];
    $_SESSION['logueado'] = true;
    
    // Respuesta exitosa
    http_response_code(200);
    echo json_encode([
        'estado' => 'success',
        'mensaje' => 'Inicio de sesión exitoso',
        'usuario' => [
            'id' => $usuario['id_usuario'],
            'nombre' => $usuario['nombre'],
            'apellido' => $usuario['apellido'],
            'email' => $usuario['email'],
            'id_rol' => $usuario['id_rol'],
            'nombre_rol' => $usuario['nombre_rol']
        ],
        'sesion_id' => session_id()
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'estado' => 'error',
        'mensaje' => 'Error del servidor: ' . $e->getMessage()
    ]);
}
?>