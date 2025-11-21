<?php
// =====================================================
// ARCHIVO 1: Categoria.php - MODELO CORREGIDO
// =====================================================
/**
 * Modelo Categoria - CORREGIDO
 * Constructor recibe $pdo como parámetro
 */
class Categoria {
    private $db;
    
    public function __construct($pdo) {
        $this->db = $pdo;
    }
    
    public function crear($datos) {
        try {
            $sql = "INSERT INTO categorias (nombre_categoria, slug, descripcion, imagen, categoria_padre, orden, estado) 
                    VALUES (:nombre_categoria, :slug, :descripcion, :imagen, :categoria_padre, :orden, :estado)";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':nombre_categoria' => htmlspecialchars(strip_tags($datos['nombre_categoria'])),
                ':slug' => isset($datos['slug']) ? htmlspecialchars(strip_tags($datos['slug'])) : $this->generarSlug($datos['nombre_categoria']),
                ':descripcion' => isset($datos['descripcion']) ? htmlspecialchars(strip_tags($datos['descripcion'])) : null,
                ':imagen' => isset($datos['imagen']) ? htmlspecialchars(strip_tags($datos['imagen'])) : null,
                ':categoria_padre' => isset($datos['categoria_padre']) ? $datos['categoria_padre'] : null,
                ':orden' => isset($datos['orden']) ? $datos['orden'] : 0,
                ':estado' => isset($datos['estado']) ? $datos['estado'] : 'activo'
            ]);
            
            return ['success' => 'Categoría creada correctamente', 'id_categoria' => $this->db->lastInsertId()];
        } catch (PDOException $e) {
            error_log("Error en Categoria::crear - " . $e->getMessage());
            return ['error' => 'Error al crear categoría: ' . $e->getMessage()];
        }
    }
    
    public function obtenerTodas($solo_activas = true) {
        try {
            $sql = "SELECT c.*, 
                           (SELECT COUNT(*) FROM productos WHERE id_categoria = c.id_categoria AND estado = 'activo') as total_productos,
                           cp.nombre_categoria as categoria_padre_nombre
                    FROM categorias c 
                    LEFT JOIN categorias cp ON c.categoria_padre = cp.id_categoria";
            
            if ($solo_activas) {
                $sql .= " WHERE c.estado = 'activo'";
            }
            
            $sql .= " ORDER BY c.orden ASC, c.nombre_categoria ASC";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en Categoria::obtenerTodas - " . $e->getMessage());
            return [];
        }
    }
    
    public function obtenerPorId($id_categoria) {
        try {
            $sql = "SELECT c.*, cp.nombre_categoria as categoria_padre_nombre
                    FROM categorias c 
                    LEFT JOIN categorias cp ON c.categoria_padre = cp.id_categoria 
                    WHERE c.id_categoria = :id_categoria";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id_categoria' => $id_categoria]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en Categoria::obtenerPorId - " . $e->getMessage());
            return null;
        }
    }
    
    public function actualizar($id_categoria, $datos) {
        try {
            $sql = "UPDATE categorias SET 
                    nombre_categoria = :nombre_categoria,
                    slug = :slug,
                    descripcion = :descripcion,
                    categoria_padre = :categoria_padre,
                    orden = :orden,
                    estado = :estado";
            
            $params = [
                ':nombre_categoria' => htmlspecialchars(strip_tags($datos['nombre_categoria'])),
                ':slug' => isset($datos['slug']) ? htmlspecialchars(strip_tags($datos['slug'])) : $this->generarSlug($datos['nombre_categoria']),
                ':descripcion' => isset($datos['descripcion']) ? htmlspecialchars(strip_tags($datos['descripcion'])) : null,
                ':categoria_padre' => isset($datos['categoria_padre']) ? $datos['categoria_padre'] : null,
                ':orden' => isset($datos['orden']) ? $datos['orden'] : 0,
                ':estado' => isset($datos['estado']) ? $datos['estado'] : 'activo'
            ];
            
            if (isset($datos['imagen'])) {
                $sql .= ", imagen = :imagen";
                $params[':imagen'] = htmlspecialchars(strip_tags($datos['imagen']));
            }
            
            $sql .= " WHERE id_categoria = :id_categoria";
            $params[':id_categoria'] = $id_categoria;
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            
            return ['success' => 'Categoría actualizada correctamente'];
        } catch (PDOException $e) {
            error_log("Error en Categoria::actualizar - " . $e->getMessage());
            return ['error' => 'Error al actualizar categoría: ' . $e->getMessage()];
        }
    }
    
    public function eliminar($id_categoria) {
        try {
            $sql = "UPDATE categorias SET estado = 'inactivo' WHERE id_categoria = :id_categoria";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id_categoria' => $id_categoria]);
            return ['success' => 'Categoría eliminada correctamente'];
        } catch (PDOException $e) {
            error_log("Error en Categoria::eliminar - " . $e->getMessage());
            return ['error' => 'Error al eliminar categoría: ' . $e->getMessage()];
        }
    }
    
    private function generarSlug($texto) {
        $texto = strtolower($texto);
        $texto = preg_replace('/[^a-z0-9\s-]/', '', $texto);
        $texto = preg_replace('/[\s-]+/', '-', $texto);
        return trim($texto, '-');
    }
}

?>