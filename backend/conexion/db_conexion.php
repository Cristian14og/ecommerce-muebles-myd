<?php

/**
 * Conexión a la base de datos usando PDO
 * /backend/conexion/db_conexion.php
 */

//Descripción: Archivo principal de conexión a la base de datos
require_once __DIR__ . '/../config/config.php';

try {
    // Crear conexión PDO
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET
    ];
    
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    
    // Hacer la conexión disponible globalmente
    $GLOBALS['pdo'] = $pdo;
    
    if (DEBUG_MODE) {
        registrarLog("Conexión a base de datos establecida correctamente", 'INFO');
    }
    
} catch (PDOException $e) {
    // Registrar error
    error_log("Error de conexión PDO: " . $e->getMessage());
    registrarLog("Error de conexión: " . $e->getMessage(), 'ERROR');
    
    // Mostrar error según modo debug
    if (DEBUG_MODE) {
        die("Error de conexión a la base de datos: " . $e->getMessage());
    } else {
        die("Error al conectar con la base de datos. Por favor, contacte al administrador.");
    }
}

/**
 * Función auxiliar para obtener la conexión
 * @return PDO
 */
function getPDO() {
    return $GLOBALS['pdo'];
}

// Función para escapar datos
if (!function_exists('escapar')) {
    function escapar($dato) {
        return htmlspecialchars(strip_tags($dato), ENT_QUOTES, 'UTF-8');
    }
}

// Función para validar email
if (!function_exists('validarEmail')) {
    function validarEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL);
    }
}

// Función para generar token
if (!function_exists('generarToken')) {
    function generarToken($longitud = 32) {
        return bin2hex(random_bytes($longitud));
    }
}

// Función para encriptar contraseña
if (!function_exists('encriptarPassword')) {
    function encriptarPassword($password) {
        return password_hash($password, PASSWORD_DEFAULT);
    }
}

// Función para verificar contraseña
if (!function_exists('verificarPassword')) {
    function verificarPassword($password, $hash) {
        return password_verify($password, $hash);
    }
}

// Función para generar respuesta JSON
if (!function_exists('generarRespuesta')) {
    function generarRespuesta($estado, $mensaje, $datos = null, $codigo_http = null) {
        $respuesta = [
            'estado' => $estado,
            'mensaje' => $mensaje
        ];
        
        if ($datos !== null) {
            $respuesta['datos'] = $datos;
        }
        
        if ($codigo_http !== null) {
            http_response_code($codigo_http);
        }
        
        header('Content-Type: application/json');
        echo json_encode($respuesta);
        exit;
    }
}

// Función para validar método HTTP
if (!function_exists('validarMetodo')) {
    function validarMetodo($metodo_permitido) {
        if ($_SERVER['REQUEST_METHOD'] !== $metodo_permitido) {
            generarRespuesta('error', 'Método HTTP no permitido');
        }
    }
}

// Función para obtener datos POST
if (!function_exists('obtenerDatosPost')) {
    function obtenerDatosPost() {
        $datos = json_decode(file_get_contents('php://input'), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            generarRespuesta('error', 'Datos JSON inválidos');
        }
        return $datos;
    }
}

// Función para validar sesión
if (!function_exists('validarSesion')) {
    function validarSesion() {
        if (!isset($_SESSION['id_usuario'])) {
            generarRespuesta('error', 'No hay sesión activa');
        }
        return $_SESSION['id_usuario'];
    }
}

// Función para validar rol administrador
if (!function_exists('validarAdmin')) {
    function validarAdmin() {
        validarSesion();
        if ($_SESSION['id_rol'] != ROL_ADMINISTRADOR) {
            generarRespuesta('error', 'Acceso denegado. Se requiere rol de administrador');
        }
    }
}

// Función para subir archivo
if (!function_exists('subirArchivo')) {
    function subirArchivo($archivo, $directorio, $tipos_permitidos = []) {
        if (!isset($archivo) || $archivo['error'] !== UPLOAD_ERR_OK) {
            return ['error' => 'Error al subir el archivo'];
        }
        
        // Validar tamaño (5MB por defecto)
        $max_size = 5 * 1024 * 1024;
        if ($archivo['size'] > $max_size) {
            return ['error' => 'El archivo excede el tamaño máximo permitido'];
        }
        
        // Validar tipo
        $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
        if (!empty($tipos_permitidos) && !in_array($extension, $tipos_permitidos)) {
            return ['error' => 'Tipo de archivo no permitido'];
        }
        
        // Crear directorio si no existe
        if (!is_dir($directorio)) {
            mkdir($directorio, 0777, true);
        }
        
        // Generar nombre único
        $nombre_archivo = uniqid() . '.' . $extension;
        $ruta_completa = $directorio . '/' . $nombre_archivo;
        
        // Mover archivo
        if (move_uploaded_file($archivo['tmp_name'], $ruta_completa)) {
            return ['nombre' => $nombre_archivo, 'ruta' => $ruta_completa];
        } else {
            return ['error' => 'Error al guardar el archivo'];
        }
    }
}
?>