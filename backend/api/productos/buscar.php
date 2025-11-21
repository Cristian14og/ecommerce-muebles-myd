<?php
// Descripción: Endpoint para buscar productos

require_once __DIR__ . '/../../conexion/db_conexion.php';
require_once __DIR__ . '/../../controladores/ProductoController.php';

// Obtener la conexión a la base de datos
 $pdo = $GLOBALS['pdo'];

// Instanciar el controlador con la conexión PDO
 $controller = new ProductoController($pdo);
 $controller->buscar();
?>