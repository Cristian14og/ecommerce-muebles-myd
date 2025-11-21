<?php
/**
 * Modelo Usuario 
 * Gestiona todas las operaciones relacionadas con usuarios
 * 
 * Cambios aplicados:
 * - Constructor recibe $pdo como parámetro
 * - Eliminado Database::getInstance()
 * - Nombres de columnas correctos (id_usuario, id_rol)
 */

class Usuario {
    private $db;
    
    /**
     * Constructor
     * @param PDO $pdo Conexión a la base de datos
     */
    public function __construct($pdo) {
        $this->db = $pdo;
    }
    
    /**
     * Registrar nuevo usuario
     * @param array $datos Datos del usuario (nombre, apellido, email, password, telefono)
     * @return array ['success' => mensaje] o ['error' => mensaje]
     */
    public function registrar($datos) {
        try {
            // Verificar si el email ya existe
            if ($this->existeEmail($datos['email'])) {
                return ['error' => 'El email ya está registrado'];
            }
            
            // Encriptar contraseña
            $password_encriptado = password_hash($datos['password'], PASSWORD_BCRYPT);
            
            // Insertar usuario
            $sql = "INSERT INTO usuarios (nombre, apellido, email, password, telefono, id_rol) 
                    VALUES (:nombre, :apellido, :email, :password, :telefono, :id_rol)";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':nombre' => htmlspecialchars(strip_tags($datos['nombre'])),
                ':apellido' => htmlspecialchars(strip_tags($datos['apellido'])),
                ':email' => htmlspecialchars(strip_tags($datos['email'])),
                ':password' => $password_encriptado,
                ':telefono' => isset($datos['telefono']) ? htmlspecialchars(strip_tags($datos['telefono'])) : null,
                ':id_rol' => isset($datos['id_rol']) ? $datos['id_rol'] : 2 // 2 = cliente por defecto
            ]);
            
            return [
                'success' => 'Usuario registrado correctamente', 
                'id_usuario' => $this->db->lastInsertId()
            ];
            
        } catch (PDOException $e) {
            error_log("Error en Usuario::registrar - " . $e->getMessage());
            return ['error' => 'Error al registrar usuario: ' . $e->getMessage()];
        }
    }
    
    /**
     * Iniciar sesión
     * @param string $email Email del usuario
     * @param string $password Contraseña
     * @return array ['success' => mensaje, 'usuario' => datos] o ['error' => mensaje]
     */
    public function login($email, $password) {
        try {
            $sql = "SELECT u.*, r.nombre_rol 
                    FROM usuarios u 
                    JOIN roles r ON u.id_rol = r.id_rol 
                    WHERE u.email = :email AND u.estado = 'activo'";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':email' => $email]);
            
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($usuario && password_verify($password, $usuario['password'])) {
                // Actualizar último login
                $this->actualizarUltimoLogin($usuario['id_usuario']);
                
                // No incluir password en la respuesta
                unset($usuario['password']);
                
                return [
                    'success' => 'Inicio de sesión exitoso', 
                    'usuario' => $usuario
                ];
            } else {
                return ['error' => 'Email o contraseña incorrectos'];
            }
            
        } catch (PDOException $e) {
            error_log("Error en Usuario::login - " . $e->getMessage());
            return ['error' => 'Error al iniciar sesión: ' . $e->getMessage()];
        }
    }
    
    /**
     * Verificar si existe un email
     * @param string $email Email a verificar
     * @return bool true si existe, false si no
     */
    public function existeEmail($email) {
        try {
            $sql = "SELECT COUNT(*) as count FROM usuarios WHERE email = :email";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':email' => $email]);
            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
            return $resultado['count'] > 0;
        } catch (PDOException $e) {
            error_log("Error en Usuario::existeEmail - " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Actualizar último login del usuario
     * @param int $id_usuario ID del usuario
     */
    private function actualizarUltimoLogin($id_usuario) {
        try {
            $sql = "UPDATE usuarios SET ultimo_login = NOW() WHERE id_usuario = :id_usuario";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id_usuario' => $id_usuario]);
        } catch (PDOException $e) {
            // Silencioso, no es crítico
            error_log("Error al actualizar ultimo_login: " . $e->getMessage());
        }
    }
    
    /**
     * Obtener usuario por ID
     * @param int $id_usuario ID del usuario
     * @return array|null Datos del usuario o null si no existe
     */
    public function obtenerPorId($id_usuario) {
        try {
            $sql = "SELECT u.id_usuario, u.nombre, u.apellido, u.email, u.telefono, 
                           u.fecha_registro, u.ultimo_login, u.estado, u.email_verificado,
                           r.id_rol, r.nombre_rol 
                    FROM usuarios u 
                    JOIN roles r ON u.id_rol = r.id_rol 
                    WHERE u.id_usuario = :id_usuario";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id_usuario' => $id_usuario]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en Usuario::obtenerPorId - " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Actualizar datos del usuario
     * @param int $id_usuario ID del usuario
     * @param array $datos Datos a actualizar (nombre, apellido, telefono)
     * @return array ['success' => mensaje] o ['error' => mensaje]
     */
    public function actualizar($id_usuario, $datos) {
        try {
            $sql = "UPDATE usuarios SET 
                    nombre = :nombre, 
                    apellido = :apellido, 
                    telefono = :telefono 
                    WHERE id_usuario = :id_usuario";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':nombre' => htmlspecialchars(strip_tags($datos['nombre'])),
                ':apellido' => htmlspecialchars(strip_tags($datos['apellido'])),
                ':telefono' => isset($datos['telefono']) ? htmlspecialchars(strip_tags($datos['telefono'])) : null,
                ':id_usuario' => $id_usuario
            ]);
            
            return ['success' => 'Datos actualizados correctamente'];
            
        } catch (PDOException $e) {
            error_log("Error en Usuario::actualizar - " . $e->getMessage());
            return ['error' => 'Error al actualizar datos: ' . $e->getMessage()];
        }
    }
    
    /**
     * Cambiar contraseña
     * @param int $id_usuario ID del usuario
     * @param string $password_actual Contraseña actual
     * @param string $password_nuevo Nueva contraseña
     * @return array ['success' => mensaje] o ['error' => mensaje]
     */
    public function cambiarPassword($id_usuario, $password_actual, $password_nuevo) {
        try {
            // Verificar contraseña actual
            $sql = "SELECT password FROM usuarios WHERE id_usuario = :id_usuario";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id_usuario' => $id_usuario]);
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$usuario || !password_verify($password_actual, $usuario['password'])) {
                return ['error' => 'La contraseña actual es incorrecta'];
            }
            
            // Actualizar contraseña
            $password_encriptado = password_hash($password_nuevo, PASSWORD_BCRYPT);
            $sql = "UPDATE usuarios SET password = :password WHERE id_usuario = :id_usuario";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':password' => $password_encriptado,
                ':id_usuario' => $id_usuario
            ]);
            
            return ['success' => 'Contraseña actualizada correctamente'];
            
        } catch (PDOException $e) {
            error_log("Error en Usuario::cambiarPassword - " . $e->getMessage());
            return ['error' => 'Error al cambiar contraseña: ' . $e->getMessage()];
        }
    }
    
    /**
     * Obtener todos los usuarios (para admin)
     * @param int $pagina Número de página
     * @param int $por_pagina Usuarios por página
     * @return array ['usuarios' => array, 'total' => int, 'pagina' => int, etc.]
     */
    public function obtenerTodos($pagina = 1, $por_pagina = 10) {
        try {
            $offset = ($pagina - 1) * $por_pagina;
            
            $sql = "SELECT u.id_usuario, u.nombre, u.apellido, u.email, u.telefono,
                           u.fecha_registro, u.ultimo_login, u.estado, u.email_verificado,
                           r.nombre_rol 
                    FROM usuarios u 
                    JOIN roles r ON u.id_rol = r.id_rol 
                    ORDER BY u.fecha_registro DESC 
                    LIMIT :limit OFFSET :offset";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':limit', (int)$por_pagina, PDO::PARAM_INT);
            $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
            $stmt->execute();
            
            $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Obtener total
            $sql_total = "SELECT COUNT(*) as total FROM usuarios";
            $stmt_total = $this->db->prepare($sql_total);
            $stmt_total->execute();
            $total = $stmt_total->fetch(PDO::FETCH_ASSOC)['total'];
            
            return [
                'usuarios' => $usuarios,
                'total' => $total,
                'pagina' => $pagina,
                'por_pagina' => $por_pagina,
                'total_paginas' => ceil($total / $por_pagina)
            ];
            
        } catch (PDOException $e) {
            error_log("Error en Usuario::obtenerTodos - " . $e->getMessage());
            return ['error' => 'Error al obtener usuarios: ' . $e->getMessage()];
        }
    }
    
    /**
     * Cambiar estado del usuario (admin)
     * @param int $id_usuario ID del usuario
     * @param string $estado Nuevo estado ('activo', 'inactivo', 'suspendido')
     * @return array ['success' => mensaje] o ['error' => mensaje]
     */
    public function cambiarEstado($id_usuario, $estado) {
        try {
            // Validar estado
            $estados_validos = ['activo', 'inactivo', 'suspendido'];
            if (!in_array($estado, $estados_validos)) {
                return ['error' => 'Estado no válido'];
            }
            
            $sql = "UPDATE usuarios SET estado = :estado WHERE id_usuario = :id_usuario";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':estado' => $estado,
                ':id_usuario' => $id_usuario
            ]);
            
            return ['success' => 'Estado actualizado correctamente'];
            
        } catch (PDOException $e) {
            error_log("Error en Usuario::cambiarEstado - " . $e->getMessage());
            return ['error' => 'Error al cambiar estado: ' . $e->getMessage()];
        }
    }
    
    /**
     * Buscar usuarios por email o nombre (admin)
     * @param string $termino Término de búsqueda
     * @return array Lista de usuarios encontrados
     */
    public function buscar($termino) {
        try {
            $sql = "SELECT u.id_usuario, u.nombre, u.apellido, u.email, u.telefono,
                           u.estado, r.nombre_rol 
                    FROM usuarios u 
                    JOIN roles r ON u.id_rol = r.id_rol 
                    WHERE u.nombre LIKE :termino 
                       OR u.apellido LIKE :termino 
                       OR u.email LIKE :termino
                    ORDER BY u.nombre ASC
                    LIMIT 20";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':termino' => '%' . $termino . '%']);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Error en Usuario::buscar - " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obtener estadísticas de usuarios (admin)
     * @return array Estadísticas generales
     */
    public function obtenerEstadisticas() {
        try {
            $sql = "SELECT 
                        COUNT(*) as total_usuarios,
                        SUM(CASE WHEN estado = 'activo' THEN 1 ELSE 0 END) as usuarios_activos,
                        SUM(CASE WHEN estado = 'inactivo' THEN 1 ELSE 0 END) as usuarios_inactivos,
                        SUM(CASE WHEN DATE(fecha_registro) = CURDATE() THEN 1 ELSE 0 END) as registros_hoy,
                        SUM(CASE WHEN DATE(fecha_registro) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) as registros_semana,
                        SUM(CASE WHEN DATE(fecha_registro) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as registros_mes
                    FROM usuarios";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Error en Usuario::obtenerEstadisticas - " . $e->getMessage());
            return null;
        }
    }
}
?>