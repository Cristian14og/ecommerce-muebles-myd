<?php
// Descripción: Modelo para gestionar productos

require_once __DIR__ . '/../conexion/db_conexion.php';
require_once __DIR__ . '/../config/constants.php';


class Producto {
    private $db;
    
    public function __construct($pdo = null) {
        // Si se pasa PDO, usarlo; si no, usar Database::getInstance()
        if ($pdo !== null) {
            $this->db = $pdo;
        } else {
            $this->db = Database::getInstance()->getConnection();
        }
    }
    
    // Crear nuevo producto
    public function crear($datos) {
        try {
            // Verificar si el SKU ya existe
            if ($this->existeSKU($datos['sku'])) {
                return ['error' => 'El SKU ya está registrado'];
            }
            
            $sql = "INSERT INTO productos (
                nombre_producto, descripcion, precio, precio_rebajado, sku, 
                stock, id_categoria, imagen_principal, materiales, dimensiones, 
                peso, tiempo_entrega, destacado, estado
            ) VALUES (
                :nombre_producto, :descripcion, :precio, :precio_rebajado, :sku,
                :stock, :id_categoria, :imagen_principal, :materiales, :dimensiones,
                :peso, :tiempo_entrega, :destacado, :estado
            )";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':nombre_producto' => escapar($datos['nombre_producto']),
                ':descripcion' => isset($datos['descripcion']) ? escapar($datos['descripcion']) : null,
                ':precio' => $datos['precio'],
                ':precio_rebajado' => isset($datos['precio_rebajado']) ? $datos['precio_rebajado'] : null,
                ':sku' => escapar($datos['sku']),
                ':stock' => isset($datos['stock']) ? $datos['stock'] : 0,
                ':id_categoria' => $datos['id_categoria'],
                ':imagen_principal' => isset($datos['imagen_principal']) ? escapar($datos['imagen_principal']) : null,
                ':materiales' => isset($datos['materiales']) ? escapar($datos['materiales']) : null,
                ':dimensiones' => isset($datos['dimensiones']) ? escapar($datos['dimensiones']) : null,
                ':peso' => isset($datos['peso']) ? $datos['peso'] : null,
                ':tiempo_entrega' => isset($datos['tiempo_entrega']) ? $datos['tiempo_entrega'] : 7,
                ':destacado' => isset($datos['destacado']) ? $datos['destacado'] : DESTACADO_NO,
                ':estado' => isset($datos['estado']) ? $datos['estado'] : PRODUCTO_ACTIVO
            ]);
            
            return ['success' => 'Producto creado correctamente', 'id_producto' => $this->db->lastInsertId()];
            
        } catch (PDOException $e) {
            return ['error' => 'Error al crear producto: ' . $e->getMessage()];
        }
    }
    
    // Verificar si existe SKU
    public function existeSKU($sku) {
        try {
            $sql = "SELECT COUNT(*) as count FROM productos WHERE sku = :sku";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':sku' => $sku]);
            $resultado = $stmt->fetch();
            return $resultado['count'] > 0;
        } catch (PDOException $e) {
            return false;
        }
    }
    
    // Obtener producto por ID
    public function obtenerPorId($id_producto) {
        try {
            $sql = "SELECT p.*, c.nombre_categoria 
                    FROM productos p 
                    JOIN categorias c ON p.id_categoria = c.id_categoria 
                    WHERE p.id_producto = :id_producto";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id_producto' => $id_producto]);
            $producto = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($producto) {
                // Agregar URL completa de imagen
                require_once __DIR__ . '/../config/config.php';
                if (!empty($producto['imagen_principal'])) {
                    $producto['imagen_url'] = PRODUCTOS_UPLOAD_URL . '/' . $producto['imagen_principal'];
                } else {
                    $producto['imagen_url'] = null;
                }
            }
            
            return $producto;
        } catch (PDOException $e) {
            error_log("Error en obtenerPorId: " . $e->getMessage());
            return null;
        }
    }
    
    // Obtener todos los productos con paginación
    public function obtenerTodos($pagina = 1, $por_pagina = PRODUCTOS_POR_PAGINA, $filtros = []) {
        try {
            $offset = ($pagina - 1) * $por_pagina;
            $where = "WHERE p.estado = :estado";
            $params = [':estado' => PRODUCTO_ACTIVO];
            
            // Aplicar filtros
            if (isset($filtros['categoria']) && $filtros['categoria'] != '') {
                $where .= " AND p.id_categoria = :categoria";
                $params[':categoria'] = $filtros['categoria'];
            }
            
            if (isset($filtros['destacado']) && $filtros['destacado'] != '') {
                $where .= " AND p.destacado = :destacado";
                $params[':destacado'] = $filtros['destacado'];
            }
            
            if (isset($filtros['precio_min']) && $filtros['precio_min'] != '') {
                $where .= " AND p.precio >= :precio_min";
                $params[':precio_min'] = $filtros['precio_min'];
            }
            
            if (isset($filtros['precio_max']) && $filtros['precio_max'] != '') {
                $where .= " AND p.precio <= :precio_max";
                $params[':precio_max'] = $filtros['precio_max'];
            }
            
            if (isset($filtros['buscar']) && $filtros['buscar'] != '') {
                $where .= " AND (p.nombre_producto LIKE :buscar OR p.descripcion LIKE :buscar)";
                $params[':buscar'] = '%' . $filtros['buscar'] . '%';
            }
            
            $sql = "SELECT p.*, c.nombre_categoria 
                    FROM productos p 
                    JOIN categorias c ON p.id_categoria = c.id_categoria 
                    $where 
                    ORDER BY p.fecha_creacion DESC 
                    LIMIT :limit OFFSET :offset";
            
            $stmt = $this->db->prepare($sql);
            
            // Bind parameters
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->bindValue(':limit', $por_pagina, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            
            $stmt->execute();
            $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Agregar URL completa de imagen a cada producto
            require_once __DIR__ . '/../config/config.php';
            foreach ($productos as &$producto) {
                if (!empty($producto['imagen_principal'])) {
                    $producto['imagen_url'] = PRODUCTOS_UPLOAD_URL . '/' . $producto['imagen_principal'];
                } else {
                    $producto['imagen_url'] = null;
                }
            }
            unset($producto); // Limpiar referencia
            
            // Obtener total
            $sql_total = "SELECT COUNT(*) as total 
                          FROM productos p 
                          JOIN categorias c ON p.id_categoria = c.id_categoria 
                          $where";
            $stmt_total = $this->db->prepare($sql_total);
            
            foreach ($params as $key => $value) {
                if ($key != ':limit' && $key != ':offset') {
                    $stmt_total->bindValue($key, $value);
                }
            }
            $stmt_total->execute();
            $total = $stmt_total->fetch(PDO::FETCH_ASSOC)['total'];
            
            return [
                'productos' => $productos,
                'total' => (int)$total,
                'pagina' => $pagina,
                'por_pagina' => $por_pagina,
                'total_paginas' => ceil($total / $por_pagina)
            ];
            
        } catch (PDOException $e) {
            return ['error' => 'Error al obtener productos: ' . $e->getMessage()];
        }
    }
    
    // Obtener productos destacados
    public function obtenerDestacados($limite = 8) {
        try {
            $sql = "SELECT p.*, c.nombre_categoria 
                    FROM productos p 
                    JOIN categorias c ON p.id_categoria = c.id_categoria 
                    WHERE p.estado = :estado AND p.destacado = :destacado 
                    ORDER BY p.fecha_creacion DESC 
                    LIMIT :limit";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':estado' => PRODUCTO_ACTIVO,
                ':destacado' => DESTACADO_SI,
                ':limit' => $limite
            ]);
            
            return $stmt->fetchAll();
            
        } catch (PDOException $e) {
            return [];
        }
    }
    
    // Obtener productos por categoría
    public function obtenerPorCategoria($id_categoria, $pagina = 1, $por_pagina = PRODUCTOS_POR_PAGINA) {
        try {
            $offset = ($pagina - 1) * $por_pagina;
            
            $sql = "SELECT p.*, c.nombre_categoria 
                    FROM productos p 
                    JOIN categorias c ON p.id_categoria = c.id_categoria 
                    WHERE p.id_categoria = :categoria AND p.estado = :estado 
                    ORDER BY p.fecha_creacion DESC 
                    LIMIT :limit OFFSET :offset";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':categoria' => $id_categoria,
                ':estado' => PRODUCTO_ACTIVO,
                ':limit' => $por_pagina,
                ':offset' => $offset
            ]);
            
            $productos = $stmt->fetchAll();
            
            // Obtener total
            $sql_total = "SELECT COUNT(*) as total 
                          FROM productos 
                          WHERE id_categoria = :categoria AND estado = :estado";
            $stmt_total = $this->db->prepare($sql_total);
            $stmt_total->execute([
                ':categoria' => $id_categoria,
                ':estado' => PRODUCTO_ACTIVO
            ]);
            $total = $stmt_total->fetch()['total'];
            
            return [
                'productos' => $productos,
                'total' => $total,
                'pagina' => $pagina,
                'por_pagina' => $por_pagina,
                'total_paginas' => ceil($total / $por_pagina)
            ];
            
        } catch (PDOException $e) {
            return ['error' => 'Error al obtener productos por categoría: ' . $e->getMessage()];
        }
    }
    
    // Buscar productos
    public function buscar($termino, $pagina = 1, $por_pagina = PRODUCTOS_POR_PAGINA) {
        try {
            $offset = ($pagina - 1) * $por_pagina;
            
            $sql = "SELECT p.*, c.nombre_categoria 
                    FROM productos p 
                    JOIN categorias c ON p.id_categoria = c.id_categoria 
                    WHERE p.estado = :estado 
                    AND (p.nombre_producto LIKE :termino OR p.descripcion LIKE :termino) 
                    ORDER BY p.fecha_creacion DESC 
                    LIMIT :limit OFFSET :offset";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':estado', PRODUCTO_ACTIVO);
            $stmt->bindValue(':termino', '%' . $termino . '%');
            $stmt->bindValue(':limit', (int)$por_pagina, PDO::PARAM_INT);
            $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
            $stmt->execute();
            
            $productos = $stmt->fetchAll();
            
            // Obtener total
            $sql_total = "SELECT COUNT(*) as total 
                          FROM productos 
                          WHERE estado = :estado 
                          AND (nombre_producto LIKE :termino OR descripcion LIKE :termino)";
            $stmt_total = $this->db->prepare($sql_total);
            $stmt_total->execute([
                ':estado' => PRODUCTO_ACTIVO,
                ':termino' => '%' . $termino . '%'
            ]);
            $total = $stmt_total->fetch()['total'];
            
            return [
                'productos' => $productos,
                'total' => $total,
                'pagina' => $pagina,
                'por_pagina' => $por_pagina,
                'total_paginas' => ceil($total / $por_pagina)
            ];
            
        } catch (PDOException $e) {
            return ['error' => 'Error al buscar productos: ' . $e->getMessage()];
        }
    }
    
    // Actualizar producto
    public function actualizar($id_producto, $datos) {
        try {
            $sql = "UPDATE productos SET 
                    nombre_producto = :nombre_producto,
                    descripcion = :descripcion,
                    precio = :precio,
                    precio_rebajado = :precio_rebajado,
                    stock = :stock,
                    id_categoria = :id_categoria,
                    materiales = :materiales,
                    dimensiones = :dimensiones,
                    peso = :peso,
                    tiempo_entrega = :tiempo_entrega,
                    destacado = :destacado,
                    estado = :estado";
            
            $params = [
                ':nombre_producto' => escapar($datos['nombre_producto']),
                ':descripcion' => isset($datos['descripcion']) ? escapar($datos['descripcion']) : null,
                ':precio' => $datos['precio'],
                ':precio_rebajado' => isset($datos['precio_rebajado']) ? $datos['precio_rebajado'] : null,
                ':stock' => isset($datos['stock']) ? $datos['stock'] : 0,
                ':id_categoria' => $datos['id_categoria'],
                ':materiales' => isset($datos['materiales']) ? escapar($datos['materiales']) : null,
                ':dimensiones' => isset($datos['dimensiones']) ? escapar($datos['dimensiones']) : null,
                ':peso' => isset($datos['peso']) ? $datos['peso'] : null,
                ':tiempo_entrega' => isset($datos['tiempo_entrega']) ? $datos['tiempo_entrega'] : 7,
                ':destacado' => isset($datos['destacado']) ? $datos['destacado'] : DESTACADO_NO,
                ':estado' => isset($datos['estado']) ? $datos['estado'] : PRODUCTO_ACTIVO
            ];
            
            // Agregar imagen principal si se proporciona
            if (isset($datos['imagen_principal'])) {
                $sql .= ", imagen_principal = :imagen_principal";
                $params[':imagen_principal'] = escapar($datos['imagen_principal']);
            }
            
            $sql .= " WHERE id_producto = :id_producto";
            $params[':id_producto'] = $id_producto;
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            
            return ['success' => 'Producto actualizado correctamente'];
            
        } catch (PDOException $e) {
            return ['error' => 'Error al actualizar producto: ' . $e->getMessage()];
        }
    }
    
    // Eliminar producto (cambiar estado a inactivo)
    public function eliminar($id_producto) {
        try {
            $sql = "UPDATE productos SET estado = :estado WHERE id_producto = :id_producto";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':estado' => PRODUCTO_INACTIVO,
                ':id_producto' => $id_producto
            ]);
            
            return ['success' => 'Producto eliminado correctamente'];
            
        } catch (PDOException $e) {
            return ['error' => 'Error al eliminar producto: ' . $e->getMessage()];
        }
    }
    
    // Actualizar stock
    public function actualizarStock($id_producto, $cantidad) {
        try {
            $sql = "UPDATE productos SET stock = stock - :cantidad WHERE id_producto = :id_producto AND stock >= :cantidad";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':cantidad' => $cantidad,
                ':id_producto' => $id_producto
            ]);
            
            if ($stmt->rowCount() > 0) {
                return ['success' => 'Stock actualizado correctamente'];
            } else {
                return ['error' => 'Stock insuficiente'];
            }
            
        } catch (PDOException $e) {
            return ['error' => 'Error al actualizar stock: ' . $e->getMessage()];
        }
    }
    
}
?>