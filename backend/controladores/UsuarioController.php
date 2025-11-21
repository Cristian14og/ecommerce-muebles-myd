<?php
// Controlador de Usuario
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';

class UsuarioController {
    private $db;
    
    public function __construct($pdo) {
        $this->db = $pdo;
    }
    
    /**
     * Registrar nuevo usuario
     */
    public function registrar($datos) {
        try {
            // Validar campos obligatorios
            if (empty($datos['nombre']) || empty($datos['email']) || empty($datos['password'])) {
                return ['success' => false, 'message' => 'Nombre, email y contraseña son obligatorios'];
            }
            
            // Validar email
            if (!filter_var($datos['email'], FILTER_VALIDATE_EMAIL)) {
                return ['success' => false, 'message' => 'Email inválido'];
            }
            
            // Verificar si el email ya existe
            $sql = "SELECT id FROM usuarios WHERE email = :email";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':email' => $datos['email']]);
            
            if ($stmt->rowCount() > 0) {
                return ['success' => false, 'message' => 'El email ya está registrado'];
            }
            
            // Encriptar contraseña
            $password_hash = password_hash($datos['password'], PASSWORD_DEFAULT);
            
            // Insertar usuario
            $sql = "INSERT INTO usuarios (nombre, email, password, telefono, rol_id, fecha_registro, estado) 
                    VALUES (:nombre, :email, :password, :telefono, :rol_id, NOW(), :estado)";
            
            $stmt = $this->db->prepare($sql);
            $resultado = $stmt->execute([
                ':nombre' => $datos['nombre'],
                ':email' => $datos['email'],
                ':password' => $password_hash,
                ':telefono' => $datos['telefono'] ?? null,
                ':rol_id' => $datos['rol_id'] ?? ROL_CLIENTE,
                ':estado' => USUARIO_ACTIVO
            ]);
            
            if ($resultado) {
                return [
                    'success' => true, 
                    'message' => 'Usuario registrado correctamente',
                    'data' => ['id' => $this->db->lastInsertId()]
                ];
            } else {
                return ['success' => false, 'message' => 'Error al registrar usuario'];
            }
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error en la base de datos: ' . $e->getMessage()];
        }
    }
    
    /**
     * Iniciar sesión
     */
    public function login($email, $password) {
        try {
            $sql = "SELECT u.*, r.nombre as rol_nombre 
                    FROM usuarios u 
                    JOIN roles r ON u.rol_id = r.id 
                    WHERE u.email = :email AND u.estado = :estado";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':email' => $email,
                ':estado' => USUARIO_ACTIVO
            ]);
            
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($usuario && password_verify($password, $usuario['password'])) {
                // Actualizar último login
                $sql_update = "UPDATE usuarios SET ultimo_login = NOW() WHERE id = :id";
                $stmt_update = $this->db->prepare($sql_update);
                $stmt_update->execute([':id' => $usuario['id']]);
                
                // Crear sesión
                $_SESSION['usuario_id'] = $usuario['id'];
                $_SESSION['usuario_nombre'] = $usuario['nombre'];
                $_SESSION['usuario_email'] = $usuario['email'];
                $_SESSION['rol_id'] = $usuario['rol_id'];
                $_SESSION['rol_nombre'] = $usuario['rol_nombre'];
                
                return [
                    'success' => true,
                    'message' => 'Inicio de sesión exitoso',
                    'data' => [
                        'id' => $usuario['id'],
                        'nombre' => $usuario['nombre'],
                        'email' => $usuario['email'],
                        'rol' => $usuario['rol_nombre']
                    ]
                ];
            } else {
                return ['success' => false, 'message' => 'Email o contraseña incorrectos'];
            }
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error en la base de datos: ' . $e->getMessage()];
        }
    }
    
    /**
     * Obtener perfil de usuario
     */
    public function obtenerPerfil($id_usuario) {
        try {
            $sql = "SELECT u.*, r.nombre as rol_nombre 
                    FROM usuarios u 
                    JOIN roles r ON u.rol_id = r.id 
                    WHERE u.id = :id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $id_usuario]);
            
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($usuario) {
                // Eliminar contraseña de la respuesta
                unset($usuario['password']);
                return [
                    'success' => true,
                    'message' => 'Perfil obtenido correctamente',
                    'data' => $usuario
                ];
            } else {
                return ['success' => false, 'message' => 'Usuario no encontrado'];
            }
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error en la base de datos: ' . $e->getMessage()];
        }
    }
    
    /**
     * Actualizar perfil de usuario
     */
    public function actualizarPerfil($id_usuario, $datos) {
        try {
            $sql = "UPDATE usuarios SET 
                    nombre = :nombre, 
                    telefono = :telefono, 
                    email = :email 
                    WHERE id = :id";
            
            $stmt = $this->db->prepare($sql);
            $resultado = $stmt->execute([
                ':nombre' => $datos['nombre'],
                ':telefono' => $datos['telefono'] ?? null,
                ':email' => $datos['email'],
                ':id' => $id_usuario
            ]);
            
            if ($resultado) {
                return ['success' => true, 'message' => 'Perfil actualizado correctamente'];
            } else {
                return ['success' => false, 'message' => 'Error al actualizar perfil'];
            }
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error en la base de datos: ' . $e->getMessage()];
        }
    }
    
    /**
     * Cambiar contraseña
     */
    public function cambiarPassword($id_usuario, $password_actual, $password_nuevo) {
        try {
            // Verificar contraseña actual
            $sql = "SELECT password FROM usuarios WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $id_usuario]);
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$usuario || !password_verify($password_actual, $usuario['password'])) {
                return ['success' => false, 'message' => 'Contraseña actual incorrecta'];
            }
            
            // Actualizar contraseña
            $password_hash = password_hash($password_nuevo, PASSWORD_DEFAULT);
            $sql_update = "UPDATE usuarios SET password = :password WHERE id = :id";
            $stmt_update = $this->db->prepare($sql_update);
            $resultado = $stmt_update->execute([
                ':password' => $password_hash,
                ':id' => $id_usuario
            ]);
            
            if ($resultado) {
                return ['success' => true, 'message' => 'Contraseña actualizada correctamente'];
            } else {
                return ['success' => false, 'message' => 'Error al actualizar contraseña'];
            }
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error en la base de datos: ' . $e->getMessage()];
        }
    }
    
    /**
     * Cerrar sesión
     */
    public function logout() {
        session_destroy();
        return ['success' => true, 'message' => 'Sesión cerrada correctamente'];
    }
    
    /**
     * Listar todos los usuarios (solo admin)
     */
    public function listarUsuarios($pagina = 1, $limite = 10) {
        try {
            $offset = ($pagina - 1) * $limite;
            
            $sql = "SELECT u.id, u.nombre, u.email, u.telefono, u.rol_id, u.estado, 
                           u.fecha_registro, u.ultimo_login, r.nombre as rol_nombre
                    FROM usuarios u 
                    JOIN roles r ON u.rol_id = r.id 
                    ORDER BY u.fecha_registro DESC 
                    LIMIT :limit OFFSET :offset";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':limit', $limite, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Obtener total
            $sql_total = "SELECT COUNT(*) as total FROM usuarios";
            $stmt_total = $this->db->prepare($sql_total);
            $stmt_total->execute();
            $total = $stmt_total->fetch(PDO::FETCH_ASSOC)['total'];
            
            return [
                'success' => true,
                'message' => 'Usuarios obtenidos correctamente',
                'data' => [
                    'usuarios' => $usuarios,
                    'total' => $total,
                    'pagina' => $pagina,
                    'total_paginas' => ceil($total / $limite)
                ]
            ];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error en la base de datos: ' . $e->getMessage()];
        }
    }
    
    /**
     * Cambiar estado de usuario (solo admin)
     */
    public function cambiarEstado($id_usuario, $estado) {
        try {
            $sql = "UPDATE usuarios SET estado = :estado WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $resultado = $stmt->execute([
                ':estado' => $estado,
                ':id' => $id_usuario
            ]);
            
            if ($resultado) {
                return ['success' => true, 'message' => 'Estado actualizado correctamente'];
            } else {
                return ['success' => false, 'message' => 'Error al actualizar estado'];
            }
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error en la base de datos: ' . $e->getMessage()];
        }
    }
}
?>