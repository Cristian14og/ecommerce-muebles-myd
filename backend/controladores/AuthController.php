<?php
/**
 * Controlador de Autenticación
 * /backend/controladores/AuthController.php
 * CORREGIDO: Ahora usa inyección de dependencias ($pdo)
 */

require_once __DIR__ . '/../modelos/Usuario.php';
require_once __DIR__ . '/../includes/funciones.php';

class AuthController {
    private $usuario;
    private $pdo;
    
    /**
     * Constructor con inyección de dependencias
     * @param PDO $pdo Conexión a la base de datos
     */
    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->usuario = new Usuario($pdo);
    }
    
    /**
     * Procesar login
     */
    public function login() {
        try {
            $datos = obtenerDatosPost();
            
            // Validar campos requeridos
            if (empty($datos['email']) || empty($datos['password'])) {
                generarRespuesta('error', 'Email y contraseña son obligatorios');
            }
            
            // Validar email
            if (!validarEmail($datos['email'])) {
                generarRespuesta('error', 'El email no es válido');
            }
            
            // Procesar login
            $resultado = $this->usuario->login($datos['email'], $datos['password']);
            
            if (isset($resultado['error'])) {
                generarRespuesta('error', $resultado['error']);
            }
            
            // Login exitoso - Configurar sesión
            $usuario = $resultado['usuario'];
            
            $_SESSION['usuario_id'] = $usuario['id_usuario'];
            $_SESSION['usuario_nombre'] = $usuario['nombre'] . ' ' . $usuario['apellido'];
            $_SESSION['usuario_email'] = $usuario['email'];
            $_SESSION['usuario_rol'] = $usuario['id_rol'];
            $_SESSION['nombre_rol'] = $usuario['nombre_rol'];
            $_SESSION['logueado'] = true;
            $_SESSION['ultimo_acceso'] = time();
            
            // Registrar en log
            registrarLog("Login exitoso: " . $usuario['email'], 'INFO');
            
            generarRespuesta('success', $resultado['success'], [
                'usuario' => [
                    'id' => $usuario['id_usuario'],
                    'nombre' => $usuario['nombre'],
                    'apellido' => $usuario['apellido'],
                    'email' => $usuario['email'],
                    'id_rol' => $usuario['id_rol'],
                    'nombre_rol' => $usuario['nombre_rol']
                ]
            ]);
            
        } catch (Exception $e) {
            error_log("Error en AuthController::login - " . $e->getMessage());
            generarRespuesta('error', 'Error interno del servidor');
        }
    }
    
    /**
     * Procesar registro
     */
    public function registrar() {
        try {
            $datos = obtenerDatosPost();
            
            // Validar campos requeridos
            if (empty($datos['nombre']) || empty($datos['apellido']) || 
                empty($datos['email']) || empty($datos['password'])) {
                generarRespuesta('error', 'Todos los campos son obligatorios');
            }
            
            // Validar email
            if (!validarEmail($datos['email'])) {
                generarRespuesta('error', 'El email no es válido');
            }
            
            // Validar contraseña
            if (strlen($datos['password']) < 6) {
                generarRespuesta('error', 'La contraseña debe tener al menos 6 caracteres');
            }
            
            // Verificar confirmación de contraseña
            if (isset($datos['confirm_password']) && $datos['password'] !== $datos['confirm_password']) {
                generarRespuesta('error', 'Las contraseñas no coinciden');
            }
            
            // Registrar usuario
            $resultado = $this->usuario->registrar($datos);
            
            if (isset($resultado['error'])) {
                generarRespuesta('error', $resultado['error']);
            }
            
            // Registro exitoso
            registrarLog("Nuevo usuario registrado: " . $datos['email'], 'INFO');
            
            generarRespuesta('success', $resultado['success'], [
                'usuario_id' => $resultado['id_usuario']
            ]);
            
        } catch (Exception $e) {
            error_log("Error en AuthController::registrar - " . $e->getMessage());
            generarRespuesta('error', 'Error interno del servidor');
        }
    }
    
    /**
     * Cerrar sesión
     */
    public function logout() {
        try {
            $email = $_SESSION['usuario_email'] ?? 'desconocido';
            
            // Limpiar sesión
            $_SESSION = array();
            
            // Destruir cookie de sesión
            if (isset($_COOKIE[session_name()])) {
                setcookie(session_name(), '', time() - 3600, '/');
            }
            
            // Destruir sesión
            session_destroy();
            
            registrarLog("Logout: " . $email, 'INFO');
            
            generarRespuesta('success', 'Sesión cerrada correctamente');
            
        } catch (Exception $e) {
            error_log("Error en AuthController::logout - " . $e->getMessage());
            generarRespuesta('error', 'Error al cerrar sesión');
        }
    }
    
    /**
     * Verificar sesión activa
     */
    public function verificar() {
        try {
            if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['logueado'])) {
                generarRespuesta('error', 'No hay sesión activa');
            }
            
            // Verificar tiempo de inactividad
            if (isset($_SESSION['ultimo_acceso'])) {
                $tiempo_inactivo = time() - $_SESSION['ultimo_acceso'];
                if ($tiempo_inactivo > SESSION_LIFETIME) {
                    $this->logout();
                    generarRespuesta('error', 'Sesión expirada');
                }
            }
            
            // Actualizar último acceso
            $_SESSION['ultimo_acceso'] = time();
            
            $usuario_data = [
                'id_usuario' => $_SESSION['usuario_id'],
                'nombre' => $_SESSION['usuario_nombre'],
                'email' => $_SESSION['usuario_email'],
                'id_rol' => $_SESSION['usuario_rol'],
                'nombre_rol' => $_SESSION['nombre_rol']
            ];
            
            generarRespuesta('success', 'Sesión activa', $usuario_data);
            
        } catch (Exception $e) {
            error_log("Error en AuthController::verificar - " . $e->getMessage());
            generarRespuesta('error', 'Error al verificar sesión');
        }
    }
    
    /**
     * Obtener perfil del usuario actual
     */
    public function perfil() {
        try {
            $id_usuario = validarSesion();
            
            $usuario = $this->usuario->obtenerPorId($id_usuario);
            
            if (!$usuario) {
                generarRespuesta('error', 'Usuario no encontrado');
            }
            
            // Eliminar contraseña de la respuesta
            unset($usuario['password']);
            
            generarRespuesta('success', 'Perfil obtenido correctamente', $usuario);
            
        } catch (Exception $e) {
            error_log("Error en AuthController::perfil - " . $e->getMessage());
            generarRespuesta('error', 'Error al obtener perfil');
        }
    }
    
    /**
     * Actualizar perfil del usuario
     */
    public function actualizarPerfil() {
        try {
            $id_usuario = validarSesion();
            $datos = obtenerDatosPost();
            
            // Validar campos requeridos
            if (empty($datos['nombre']) || empty($datos['apellido'])) {
                generarRespuesta('error', 'Nombre y apellido son obligatorios');
            }
            
            $resultado = $this->usuario->actualizar($id_usuario, $datos);
            
            if (isset($resultado['error'])) {
                generarRespuesta('error', $resultado['error']);
            }
            
            // Actualizar sesión
            $_SESSION['usuario_nombre'] = $datos['nombre'] . ' ' . $datos['apellido'];
            
            registrarLog("Perfil actualizado: usuario ID " . $id_usuario, 'INFO');
            
            generarRespuesta('success', $resultado['success']);
            
        } catch (Exception $e) {
            error_log("Error en AuthController::actualizarPerfil - " . $e->getMessage());
            generarRespuesta('error', 'Error al actualizar perfil');
        }
    }
    
    /**
     * Cambiar contraseña
     */
    public function cambiarPassword() {
        try {
            $id_usuario = validarSesion();
            $datos = obtenerDatosPost();
            
            // Validar campos requeridos
            if (empty($datos['password_actual']) || empty($datos['password_nuevo'])) {
                generarRespuesta('error', 'Contraseña actual y nueva son obligatorias');
            }
            
            // Validar nueva contraseña
            if (strlen($datos['password_nuevo']) < 6) {
                generarRespuesta('error', 'La nueva contraseña debe tener al menos 6 caracteres');
            }
            
            // Verificar confirmación
            if (isset($datos['confirm_password']) && $datos['password_nuevo'] !== $datos['confirm_password']) {
                generarRespuesta('error', 'Las contraseñas no coinciden');
            }
            
            $resultado = $this->usuario->cambiarPassword(
                $id_usuario, 
                $datos['password_actual'], 
                $datos['password_nuevo']
            );
            
            if (isset($resultado['error'])) {
                generarRespuesta('error', $resultado['error']);
            }
            
            registrarLog("Contraseña cambiada: usuario ID " . $id_usuario, 'INFO');
            
            generarRespuesta('success', $resultado['success']);
            
        } catch (Exception $e) {
            error_log("Error en AuthController::cambiarPassword - " . $e->getMessage());
            generarRespuesta('error', 'Error al cambiar contraseña');
        }
    }
}
?>