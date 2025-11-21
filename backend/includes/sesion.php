<?php

/**
 * Gestión de Sesiones
 * /backend/includes/sesion.php
 */ 

// Iniciar sesión si no está iniciada (ya se hace en config.php, pero por seguridad)
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

/**
 * Verificar si hay sesión activa
 * @return bool
 */
function haySesionActiva() {
    return isset($_SESSION['usuario_id']) && isset($_SESSION['logueado']) && $_SESSION['logueado'] === true;
}

/**
 * Verificar sesión (redirige si no hay sesión)
 * @param string $redirect_url URL de redirección
 */
function verificarSesion($redirect_url = null) {
    if (!haySesionActiva()) {
        if ($redirect_url === null) {
            $redirect_url = BASE_URL . '/frontend/login.html';
        }
        header("Location: " . $redirect_url);
        exit;
    }
    
    // Renovar tiempo de sesión
    $_SESSION['ultimo_acceso'] = time();
    
    return $_SESSION['usuario_id'];
}

/**
 * Verificar rol de usuario
 * @param int $rol_requerido ID del rol requerido
 * @param string $redirect_url URL de redirección si no tiene el rol
 */
function verificarRol($rol_requerido, $redirect_url = null) {
    verificarSesion(); // Primero verificar que haya sesión
    
    if (!isset($_SESSION['usuario_rol']) || $_SESSION['usuario_rol'] != $rol_requerido) {
        if ($redirect_url === null) {
            $redirect_url = BASE_URL . '/frontend/index.html';
        }
        
        http_response_code(403);
        header("Location: " . $redirect_url);
        exit;
    }
    
    return true;
}

/**
 * Verificar si el usuario es administrador
 * @return bool
 */
function esAdministrador() {
    return haySesionActiva() && isset($_SESSION['usuario_rol']) && $_SESSION['usuario_rol'] == ROL_ADMINISTRADOR;
}

/**
 * Obtener ID del usuario actual
 * @return int|null
 */
function obtenerIdUsuario() {
    return haySesionActiva() ? $_SESSION['usuario_id'] : null;
}

/**
 * Verificar si es cliente
 */
if (!function_exists('esCliente')) {
    function esCliente() {
        return isset($_SESSION['rol_id']) && $_SESSION['rol_id'] == ROL_CLIENTE;
    }
}

/**
 * Verificar si es vendedor
 */
if (!function_exists('esVendedor')) {
    function esVendedor() {
        return isset($_SESSION['rol_id']) && $_SESSION['rol_id'] == ROL_VENDEDOR;
    }
}



/**
 * Obtener nombre de usuario actual
 */
if (!function_exists('getUsuarioNombre')) {
    function getUsuarioNombre() {
        return $_SESSION['usuario_nombre'] ?? null;
    }
}

/**
 * Obtener email de usuario actual
 */
if (!function_exists('getUsuarioEmail')) {
    function getUsuarioEmail() {
        return $_SESSION['usuario_email'] ?? null;
    }
}

/**
 * Obtener rol de usuario actual
 */
if (!function_exists('getUsuarioRol')) {
    function getUsuarioRol() {
        return $_SESSION['rol_id'] ?? null;
    }
}

/**
 * Iniciar sesión de usuario
 */
if (!function_exists('iniciarSesion')) {
    function iniciarSesion($usuario) {
        $_SESSION['usuario_id'] = $usuario['id'];
        $_SESSION['usuario_nombre'] = $usuario['nombre'];
        $_SESSION['usuario_email'] = $usuario['email'];
        $_SESSION['rol_id'] = $usuario['rol_id'];
        $_SESSION['rol_nombre'] = $usuario['rol_nombre'];
        
        // Actualizar último login
        try {
            $database = new Database();
            $conn = $database->getConnection();
            $sql = "UPDATE usuarios SET ultimo_login = NOW() WHERE id = :id";
            $stmt = $conn->prepare($sql);
            $stmt->execute([':id' => $usuario['id']]);
        } catch (Exception $e) {
            // Silencioso, no es crítico
        }
    }
}

/**
 * Cerrar sesión
 */
if (!function_exists('cerrarSesion')) {
    function cerrarSesion() {
        session_destroy();
        header('Location: ../../login.php');
        exit;
    }
}

/**
 * Verificar método HTTP (ya existe en db_conexion.php, pero la protegemos aquí también)
 */
if (!function_exists('validarMetodo')) {
    function validarMetodo($metodo_permitido) {
        if ($_SERVER['REQUEST_METHOD'] !== $metodo_permitido) {
            jsonRespuesta('error', 'Método HTTP no permitido');
        }
    }
}

/**
 * Obtener datos POST JSON
 */
if (!function_exists('obtenerPostJSON')) {
    function obtenerPostJSON() {
        $input = file_get_contents('php://input');
        $datos = json_decode($input, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            jsonRespuesta('error', 'JSON inválido');
        }
        
        return $datos;
    }
}

/**
 * Generar token CSRF
 */
if (!function_exists('generarTokenCSRF')) {
    function generarTokenCSRF() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

/**
 * Verificar token CSRF
 */
if (!function_exists('verificarTokenCSRF')) {
    function verificarTokenCSRF($token) {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
}

/**
 * Verificar si el usuario está logueado (para AJAX)
 */
if (!function_exists('estaLogueado')) {
    function estaLogueado() {
        return isset($_SESSION['usuario_id']);
    }
}

/**
 * Obtener datos de usuario para respuesta JSON
 */
if (!function_exists('getUsuarioDatos')) {
    function getUsuarioDatos() {
        if (!estaLogueado()) {
            return null;
        }
        
        return [
            'id' => $_SESSION['usuario_id'],
            'nombre' => $_SESSION['usuario_nombre'],
            'email' => $_SESSION['usuario_email'],
            'rol_id' => $_SESSION['rol_id'],
            'rol_nombre' => $_SESSION['rol_nombre']
        ];
    }
}

/**
 * Proteger contra ataques de sesión fija
 */
if (!function_exists('regenerarIdSesion')) {
    function regenerarIdSesion() {
        session_regenerate_id(true);
    }
}

/**
 * Establecer tiempo de expiración de sesión
 */
if (!function_exists('setTiempoExpiracionSesion')) {
    function setTiempoExpiracionSesion($minutos = 120) {
        $_SESSION['tiempo_expiracion'] = time() + ($minutos * 60);
    }
}

/**
 * Verificar si la sesión ha expirado
 */
if (!function_exists('sesionExpirada')) {
    function sesionExpirada() {
        return isset($_SESSION['tiempo_expiracion']) && time() > $_SESSION['tiempo_expiracion'];
    }
}

/**
 * Refrescar tiempo de expiración de sesión
 */
if (!function_exists('refrescarTiempoSesion')) {
    function refrescarTiempoSesion($minutos = 120) {
        $_SESSION['tiempo_expiracion'] = time() + ($minutos * 60);
    }
}

/**
 * Verificar sesión y expiración
 */
if (!function_exists('verificarSesionYExpiracion')) {
    function verificarSesionYExpiracion() {
        if (!estaLogueado()) {
            jsonRespuesta('error', 'No hay sesión activa');
        }
        
        if (sesionExpirada()) {
            session_destroy();
            jsonRespuesta('error', 'Sesión expirada');
        }
        
        refrescarTiempoSesion();
    }
}

/**
 * Mensaje para respuesta JSON
 */
if (!function_exists('jsonRespuesta')) {
    function jsonRespuesta($estado, $mensaje, $datos = null) {
        $respuesta = [
            'estado' => $estado,
            'mensaje' => $mensaje
        ];
        
        if ($datos !== null) {
            $respuesta['datos'] = $datos;
        }
        
        header('Content-Type: application/json');
        echo json_encode($respuesta);
        exit;
    }
}

// Verificar expiración en cada carga
if (estaLogueado() && sesionExpirada()) {
    session_destroy();
    if (!strpos($_SERVER['REQUEST_URI'], 'api')) {
        header('Location: ../../login.php?expirado=1');
    } else {
        jsonRespuesta('error', 'Sesión expirada');
    }
    exit;
}

// Refrescar tiempo si hay sesión activa
if (estaLogueado()) {
    refrescarTiempoSesion();
}
?>