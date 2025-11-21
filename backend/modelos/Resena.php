<?php
/**
 * Modelo Resena
 * Gestiona las reseñas y calificaciones de productos
 */

require_once __DIR__ . '/../config/database.php';

class Resena {
    private $conn;
    private $tabla = 'resenas';
    
    // Propiedades
    public $id;
    public $id_usuario;
    public $id_producto;
    public $comentario;
    public $calificacion;
    public $fecha;
    
    /**
     * Constructor - Inicializa la conexión a la base de datos
     */
    public function __construct() {
        global $conn;
        $this->conn = $conn;
    }
    
    /**
     * Crea una nueva reseña para un producto
     * @param int $idUsuario ID del usuario que hace la reseña
     * @param int $idProducto ID del producto reseñado
     * @param string $comentario Comentario de la reseña
     * @param int $calificacion Calificación (1-5 estrellas)
     * @return int|false ID de la reseña creada o false en caso de error
     */
    public function crear($idUsuario, $idProducto, $comentario, $calificacion) {
        // Validar calificación
        if ($calificacion < 1 || $calificacion > 5) {
            error_log("Calificación inválida: debe estar entre 1 y 5");
            return false;
        }
        
        $query = "INSERT INTO " . $this->tabla . " 
                  (id_usuario, id_producto, comentario, calificacion, fecha) 
                  VALUES (:id_usuario, :id_producto, :comentario, :calificacion, NOW())";
        
        try {
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id_usuario', $idUsuario, PDO::PARAM_INT);
            $stmt->bindParam(':id_producto', $idProducto, PDO::PARAM_INT);
            $stmt->bindParam(':comentario', $comentario, PDO::PARAM_STR);
            $stmt->bindParam(':calificacion', $calificacion, PDO::PARAM_INT);
            
            if ($stmt->execute()) {
                return $this->conn->lastInsertId();
            }
            return false;
        } catch (PDOException $e) {
            error_log("Error al crear reseña: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtiene todas las reseñas de un producto específico
     * @param int $idProducto ID del producto
     * @return array Lista de reseñas del producto
     */
    public function obtenerPorProducto($idProducto) {
        $query = "SELECT r.id, r.id_usuario, r.id_producto, r.comentario, 
                         r.calificacion, r.fecha, u.nombre as nombre_usuario
                  FROM " . $this->tabla . " r
                  LEFT JOIN usuarios u ON r.id_usuario = u.id
                  WHERE r.id_producto = :id_producto
                  ORDER BY r.fecha DESC";
        
        try {
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id_producto', $idProducto, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error al obtener reseñas del producto: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obtiene todas las reseñas hechas por un usuario
     * @param int $idUsuario ID del usuario
     * @return array Lista de reseñas del usuario
     */
    public function obtenerPorUsuario($idUsuario) {
        $query = "SELECT r.id, r.id_usuario, r.id_producto, r.comentario, 
                         r.calificacion, r.fecha, p.nombre as producto_nombre
                  FROM " . $this->tabla . " r
                  LEFT JOIN productos p ON r.id_producto = p.id
                  WHERE r.id_usuario = :id_usuario
                  ORDER BY r.fecha DESC";
        
        try {
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id_usuario', $idUsuario, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error al obtener reseñas del usuario: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obtiene una reseña específica por su ID
     * @param int $id ID de la reseña
     * @return array|null Datos de la reseña o null si no existe
     */
    public function obtenerPorId($id) {
        $query = "SELECT r.id, r.id_usuario, r.id_producto, r.comentario, 
                         r.calificacion, r.fecha, u.nombre as nombre_usuario,
                         p.nombre as producto_nombre
                  FROM " . $this->tabla . " r
                  LEFT JOIN usuarios u ON r.id_usuario = u.id
                  LEFT JOIN productos p ON r.id_producto = p.id
                  WHERE r.id = :id";
        
        try {
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error al obtener reseña: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Elimina una reseña
     * @param int $id ID de la reseña
     * @return bool true si se eliminó correctamente, false en caso contrario
     */
    public function eliminar($id) {
        $query = "DELETE FROM " . $this->tabla . " 
                  WHERE id = :id";
        
        try {
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Error al eliminar reseña: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtiene el promedio de calificación de un producto
     * @param int $idProducto ID del producto
     * @return array Promedio y total de reseñas
     */
    public function obtenerPromedioCalificacion($idProducto) {
        $query = "SELECT AVG(calificacion) as promedio, COUNT(*) as total
                  FROM " . $this->tabla . "
                  WHERE id_producto = :id_producto";
        
        try {
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id_producto', $idProducto, PDO::PARAM_INT);
            $stmt->execute();
            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return [
                'promedio' => $resultado['promedio'] ? round($resultado['promedio'], 1) : 0,
                'total_resenas' => $resultado['total']
            ];
        } catch (PDOException $e) {
            error_log("Error al obtener promedio de calificación: " . $e->getMessage());
            return ['promedio' => 0, 'total_resenas' => 0];
        }
    }
    
    /**
     * Verifica si un usuario ya reseñó un producto
     * @param int $idUsuario ID del usuario
     * @param int $idProducto ID del producto
     * @return bool true si ya existe una reseña, false en caso contrario
     */
    public function usuarioYaReseno($idUsuario, $idProducto) {
        $query = "SELECT COUNT(*) as total 
                  FROM " . $this->tabla . " 
                  WHERE id_usuario = :id_usuario AND id_producto = :id_producto";
        
        try {
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id_usuario', $idUsuario, PDO::PARAM_INT);
            $stmt->bindParam(':id_producto', $idProducto, PDO::PARAM_INT);
            $stmt->execute();
            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
            return $resultado['total'] > 0;
        } catch (PDOException $e) {
            error_log("Error al verificar reseña existente: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Actualiza una reseña existente
     * @param int $id ID de la reseña
     * @param string $comentario Nuevo comentario
     * @param int $calificacion Nueva calificación
     * @return bool true si se actualizó correctamente, false en caso contrario
     */
    public function actualizar($id, $comentario, $calificacion) {
        // Validar calificación
        if ($calificacion < 1 || $calificacion > 5) {
            error_log("Calificación inválida: debe estar entre 1 y 5");
            return false;
        }
        
        $query = "UPDATE " . $this->tabla . " 
                  SET comentario = :comentario, calificacion = :calificacion 
                  WHERE id = :id";
        
        try {
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->bindParam(':comentario', $comentario, PDO::PARAM_STR);
            $stmt->bindParam(':calificacion', $calificacion, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Error al actualizar reseña: " . $e->getMessage());
            return false;
        }
    }
}
?>