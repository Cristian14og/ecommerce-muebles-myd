<?php
// Endpoint público para filtrar productos: backend/api/productos/filtrar.php

header('Content-Type: application/json');

// 1. Inclusiones necesarias
require_once __DIR__ . '/../../conexion/db_conexion.php'; 
require_once __DIR__ . '/../../controladores/ProductoController.php';
// Asume que funciones de utilidad como generarRespuesta están en funciones.php o sesion.php
require_once __DIR__ . '/../../includes/funciones.php'; 

// 2. Validar método HTTP (el controlador también lo valida, pero es una buena práctica)
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    // Asume que generarRespuesta existe y maneja la salida.
    generarRespuesta('error', 'Método no permitido. Use GET.');
}

// 3. Inyección de Dependencia
// Obtener la conexión a la base de datos
 $pdo = $GLOBALS['pdo'];

try {
    // Instanciar el controlador con la conexión PDO
    $productoController = new ProductoController($pdo); 

    // 4. Llamar al método del controlador que maneja el listado/filtrado.
    // ProductoController::listar() ya lee todos los parámetros de filtrado desde $_GET.
    $productoController->listar(); 

    // NOTA: ProductoController::listar() llama a generarRespuesta() y termina la ejecución (exit).

} catch (Exception $e) {
    // Si algo falla al instanciar el controlador
    generarRespuesta('error', 'Error interno del servidor: ' . $e->getMessage(), [], 500);
}
?>