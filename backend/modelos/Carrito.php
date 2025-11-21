<?php
/**
 * Modelo Carrito - CORREGIDO
 * Gestiona el carrito de compras de los usuarios
 * 
 * Cambios aplicados:
 * - Constructor recibe $pdo como parámetro
 * - Nombres de columnas correctos (id_carrito, id_usuario, id_producto)
 * - Tabla 'carrito' ahora existe en la BD
 */

class Carrito {
    private $db;
    
    /**
     * Constructor
     * @param PDO $pdo Conexión a la base de datos
     */
    public function __construct($pdo) {
        $this->db = $pdo;
    }
    
    /**
     * Agregar producto al carrito
     * @param int $id_usuario ID del usuario
     * @param int $id_producto ID del producto
     * @param int $cantidad Cantidad a agregar
     * @return array ['success' => mensaje] o ['error' => mensaje]
     */
    public function agregar($id_usuario, $id_producto, $cantidad = 1) {
        try {
            // Verificar si el producto existe y tiene stock
            $sql = "SELECT * FROM productos WHERE id_producto = :id_producto AND estado = 'activo'";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id_producto' => $id_producto]);
            $producto = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$producto) {
                return ['error' => 'Producto no encontrado o no disponible'];
            }
            
            if ($producto['stock'] < $cantidad) {
                return ['error' => 'Stock insuficiente. Disponible: ' . $producto['stock']];
            }
            
            // Verificar si el producto ya está en el carrito
            $sql = "SELECT * FROM carrito WHERE id_usuario = :id_usuario AND id_producto = :id_producto";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':id_usuario' => $id_usuario,
                ':id_producto' => $id_producto
            ]);
            $item_carrito = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($item_carrito) {
                // Actualizar cantidad
                $nueva_cantidad = $item_carrito['cantidad'] + $cantidad;
                
                if ($producto['stock'] < $nueva_cantidad) {
                    return [
                        'error' => 'Stock insuficiente para la cantidad solicitada. Disponible: ' . $producto['stock']
                    ];
                }
                
                $sql = "UPDATE carrito SET cantidad = :cantidad WHERE id_carrito = :id_carrito";
                $stmt = $this->db->prepare($sql);
                $stmt->execute([
                    ':cantidad' => $nueva_cantidad,
                    ':id_carrito' => $item_carrito['id_carrito']
                ]);
                
                return ['success' => 'Cantidad actualizada en el carrito'];
            } else {
                // Agregar nuevo item
                $sql = "INSERT INTO carrito (id_usuario, id_producto, cantidad) 
                        VALUES (:id_usuario, :id_producto, :cantidad)";
                $stmt = $this->db->prepare($sql);
                $stmt->execute([
                    ':id_usuario' => $id_usuario,
                    ':id_producto' => $id_producto,
                    ':cantidad' => $cantidad
                ]);
                
                return ['success' => 'Producto agregado al carrito'];
            }
            
        } catch (PDOException $e) {
            error_log("Error en Carrito::agregar - " . $e->getMessage());
            return ['error' => 'Error al agregar al carrito: ' . $e->getMessage()];
        }
    }
    
    /**
     * Obtener carrito del usuario
     * @param int $id_usuario ID del usuario
     * @return array Carrito con items, totales y metadata
     */
    public function obtener($id_usuario) {
        try {
            $sql = "SELECT c.*, p.nombre_producto, p.descripcion, p.precio, p.precio_rebajado, 
                           p.imagen_principal, p.stock, p.sku,
                           (CASE WHEN p.precio_rebajado IS NOT NULL AND p.precio_rebajado > 0 
                                 THEN p.precio_rebajado ELSE p.precio END) as precio_final,
                           (CASE WHEN p.precio_rebajado IS NOT NULL AND p.precio_rebajado > 0 
                                 THEN p.precio_rebajado ELSE p.precio END) * c.cantidad as subtotal
                    FROM carrito c
                    JOIN productos p ON c.id_producto = p.id_producto
                    WHERE c.id_usuario = :id_usuario AND p.estado = 'activo'
                    ORDER BY c.fecha_agregado DESC";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id_usuario' => $id_usuario]);
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Calcular totales
            $total_items = 0;
            $total_precio = 0;
            
            foreach ($items as $item) {
                $total_items += $item['cantidad'];
                $total_precio += $item['subtotal'];
            }
            
            return [
                'items' => $items,
                'total_items' => $total_items,
                'total_precio' => $total_precio,
                'formatted_total' => '$' . number_format($total_precio, 0, ',', '.')
            ];
            
        } catch (PDOException $e) {
            error_log("Error en Carrito::obtener - " . $e->getMessage());
            return ['error' => 'Error al obtener carrito: ' . $e->getMessage()];
        }
    }
    
    /**
     * Actualizar cantidad de un item
     * @param int $id_usuario ID del usuario
     * @param int $id_producto ID del producto
     * @param int $cantidad Nueva cantidad
     * @return array ['success' => mensaje] o ['error' => mensaje]
     */
    public function actualizarCantidad($id_usuario, $id_producto, $cantidad) {
        try {
            if ($cantidad <= 0) {
                return $this->eliminar($id_usuario, $id_producto);
            }
            
            // Verificar stock
            $sql = "SELECT stock FROM productos WHERE id_producto = :id_producto AND estado = 'activo'";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id_producto' => $id_producto]);
            $producto = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$producto) {
                return ['error' => 'Producto no encontrado'];
            }
            
            if ($producto['stock'] < $cantidad) {
                return ['error' => 'Stock insuficiente. Disponible: ' . $producto['stock']];
            }
            
            // Actualizar cantidad
            $sql = "UPDATE carrito SET cantidad = :cantidad 
                    WHERE id_usuario = :id_usuario AND id_producto = :id_producto";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':cantidad' => $cantidad,
                ':id_usuario' => $id_usuario,
                ':id_producto' => $id_producto
            ]);
            
            if ($stmt->rowCount() > 0) {
                return ['success' => 'Cantidad actualizada correctamente'];
            } else {
                return ['error' => 'Item no encontrado en el carrito'];
            }
            
        } catch (PDOException $e) {
            error_log("Error en Carrito::actualizarCantidad - " . $e->getMessage());
            return ['error' => 'Error al actualizar cantidad: ' . $e->getMessage()];
        }
    }
    
    /**
     * Eliminar item del carrito
     * @param int $id_usuario ID del usuario
     * @param int $id_producto ID del producto
     * @return array ['success' => mensaje] o ['error' => mensaje]
     */
    public function eliminar($id_usuario, $id_producto) {
        try {
            $sql = "DELETE FROM carrito 
                    WHERE id_usuario = :id_usuario AND id_producto = :id_producto";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':id_usuario' => $id_usuario,
                ':id_producto' => $id_producto
            ]);
            
            if ($stmt->rowCount() > 0) {
                return ['success' => 'Producto eliminado del carrito'];
            } else {
                return ['error' => 'Item no encontrado en el carrito'];
            }
            
        } catch (PDOException $e) {
            error_log("Error en Carrito::eliminar - " . $e->getMessage());
            return ['error' => 'Error al eliminar del carrito: ' . $e->getMessage()];
        }
    }
    
    /**
     * Vaciar carrito completo
     * @param int $id_usuario ID del usuario
     * @return array ['success' => mensaje] o ['error' => mensaje]
     */
    public function vaciar($id_usuario) {
        try {
            $sql = "DELETE FROM carrito WHERE id_usuario = :id_usuario";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id_usuario' => $id_usuario]);
            
            return ['success' => 'Carrito vaciado correctamente'];
            
        } catch (PDOException $e) {
            error_log("Error en Carrito::vaciar - " . $e->getMessage());
            return ['error' => 'Error al vaciar carrito: ' . $e->getMessage()];
        }
    }
    
    /**
     * Obtener conteo de items en el carrito
     * @param int $id_usuario ID del usuario
     * @return int Cantidad total de items
     */
    public function obtenerConteo($id_usuario) {
        try {
            $sql = "SELECT SUM(cantidad) as total_items 
                    FROM carrito c
                    JOIN productos p ON c.id_producto = p.id_producto
                    WHERE c.id_usuario = :id_usuario AND p.estado = 'activo'";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id_usuario' => $id_usuario]);
            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return $resultado['total_items'] ? (int)$resultado['total_items'] : 0;
            
        } catch (PDOException $e) {
            error_log("Error en Carrito::obtenerConteo - " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Verificar disponibilidad de items en el carrito
     * @param int $id_usuario ID del usuario
     * @return array ['success' => mensaje] o ['error' => mensaje, 'problemas' => array]
     */
    public function verificarDisponibilidad($id_usuario) {
        try {
            $sql = "SELECT c.id_producto, c.cantidad, p.stock, p.nombre_producto
                    FROM carrito c
                    JOIN productos p ON c.id_producto = p.id_producto
                    WHERE c.id_usuario = :id_usuario AND p.estado = 'activo'";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id_usuario' => $id_usuario]);
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $problemas = [];
            foreach ($items as $item) {
                if ($item['stock'] < $item['cantidad']) {
                    $problemas[] = [
                        'id_producto' => $item['id_producto'],
                        'nombre_producto' => $item['nombre_producto'],
                        'cantidad_solicitada' => $item['cantidad'],
                        'stock_disponible' => $item['stock']
                    ];
                }
            }
            
            if (empty($problemas)) {
                return ['success' => 'Todos los productos tienen stock disponible'];
            } else {
                return [
                    'error' => 'Hay problemas de stock en algunos productos', 
                    'problemas' => $problemas
                ];
            }
            
        } catch (PDOException $e) {
            error_log("Error en Carrito::verificarDisponibilidad - " . $e->getMessage());
            return ['error' => 'Error al verificar disponibilidad: ' . $e->getMessage()];
        }
    }
    
    /**
     * Transferir carrito de sesión anónima a usuario autenticado
     * @param string $session_id ID de sesión temporal
     * @param int $id_usuario ID del usuario autenticado
     * @return array ['success' => mensaje] o ['error' => mensaje]
     */
    public function transferirCarrito($session_id, $id_usuario) {
        try {
            // Obtener items del carrito temporal
            $sql = "SELECT id_producto, cantidad FROM carrito 
                    WHERE id_usuario = :session_id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':session_id' => $session_id]);
            $items_temp = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (empty($items_temp)) {
                return ['success' => 'No hay items para transferir'];
            }
            
            // Transferir cada item
            foreach ($items_temp as $item) {
                $this->agregar($id_usuario, $item['id_producto'], $item['cantidad']);
            }
            
            // Eliminar carrito temporal
            $sql = "DELETE FROM carrito WHERE id_usuario = :session_id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':session_id' => $session_id]);
            
            return ['success' => 'Carrito transferido correctamente'];
            
        } catch (PDOException $e) {
            error_log("Error en Carrito::transferirCarrito - " . $e->getMessage());
            return ['error' => 'Error al transferir carrito: ' . $e->getMessage()];
        }
    }
}
?>