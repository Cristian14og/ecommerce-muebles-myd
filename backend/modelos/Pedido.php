<?php
// =====================================================
// ARCHIVO 2: Pedido.php - MODELO 
// =====================================================

class Pedido {
    private $db;
    
    public function __construct($pdo) {
        $this->db = $pdo;
    }
    
    public function crear($datos) {
        try {
            $this->db->beginTransaction();
            
            $numero_pedido = $this->generarNumeroPedido();
            
            $sql = "INSERT INTO pedidos (
                id_usuario, numero_pedido, subtotal, costo_envio, total, 
                metodo_pago, estado_pedido, id_direccion_envio, id_direccion_facturacion, 
                fecha_entrega_estimada, notas_pedido
            ) VALUES (
                :id_usuario, :numero_pedido, :subtotal, :costo_envio, :total,
                :metodo_pago, :estado_pedido, :id_direccion_envio, :id_direccion_facturacion,
                :fecha_entrega_estimada, :notas_pedido
            )";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':id_usuario' => $datos['id_usuario'],
                ':numero_pedido' => $numero_pedido,
                ':subtotal' => $datos['subtotal'],
                ':costo_envio' => isset($datos['costo_envio']) ? $datos['costo_envio'] : 0,
                ':total' => $datos['total'],
                ':metodo_pago' => $datos['metodo_pago'],
                ':estado_pedido' => 'pendiente',
                ':id_direccion_envio' => $datos['id_direccion_envio'],
                ':id_direccion_facturacion' => isset($datos['id_direccion_facturacion']) ? $datos['id_direccion_facturacion'] : null,
                ':fecha_entrega_estimada' => isset($datos['fecha_entrega_estimada']) ? $datos['fecha_entrega_estimada'] : null,
                ':notas_pedido' => isset($datos['notas_pedido']) ? $datos['notas_pedido'] : null
            ]);
            
            $id_pedido = $this->db->lastInsertId();
            
            foreach ($datos['items'] as $item) {
                $sql_detalle = "INSERT INTO detalle_pedido (
                    id_pedido, id_producto, nombre_producto, cantidad, precio_unitario, subtotal
                ) VALUES (
                    :id_pedido, :id_producto, :nombre_producto, :cantidad, :precio_unitario, :subtotal
                )";
                
                $stmt_detalle = $this->db->prepare($sql_detalle);
                $stmt_detalle->execute([
                    ':id_pedido' => $id_pedido,
                    ':id_producto' => $item['id_producto'],
                    ':nombre_producto' => $item['nombre_producto'],
                    ':cantidad' => $item['cantidad'],
                    ':precio_unitario' => $item['precio_final'],
                    ':subtotal' => $item['subtotal']
                ]);
                
                $sql_stock = "UPDATE productos SET stock = stock - :cantidad WHERE id_producto = :id_producto";
                $stmt_stock = $this->db->prepare($sql_stock);
                $stmt_stock->execute([
                    ':cantidad' => $item['cantidad'],
                    ':id_producto' => $item['id_producto']
                ]);
            }
            
            $sql_vaciar = "DELETE FROM carrito WHERE id_usuario = :id_usuario";
            $stmt_vaciar = $this->db->prepare($sql_vaciar);
            $stmt_vaciar->execute([':id_usuario' => $datos['id_usuario']]);
            
            $this->db->commit();
            
            return [
                'success' => 'Pedido creado correctamente',
                'id_pedido' => $id_pedido,
                'numero_pedido' => $numero_pedido
            ];
        } catch (PDOException $e) {
            $this->db->rollback();
            error_log("Error en Pedido::crear - " . $e->getMessage());
            return ['error' => 'Error al crear pedido: ' . $e->getMessage()];
        }
    }
    
    private function generarNumeroPedido() {
        do {
            $numero = 'MD-' . date('Y') . '-' . str_pad(mt_rand(1, 99999), 5, '0', STR_PAD_LEFT);
            
            $sql = "SELECT COUNT(*) as count FROM pedidos WHERE numero_pedido = :numero_pedido";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':numero_pedido' => $numero]);
            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
        } while ($resultado['count'] > 0);
        
        return $numero;
    }
    
    public function obtenerPorId($id_pedido, $id_usuario = null) {
        try {
            $sql = "SELECT p.*, u.nombre, u.apellido, u.email,
                           d.nombre_destinatario, d.calle, d.numero, d.colonia, d.ciudad, 
                           d.estado, d.codigo_postal, d.pais, d.telefono
                    FROM pedidos p
                    JOIN usuarios u ON p.id_usuario = u.id_usuario
                    LEFT JOIN direcciones d ON p.id_direccion_envio = d.id_direccion";
            
            if ($id_usuario) {
                $sql .= " WHERE p.id_pedido = :id_pedido AND p.id_usuario = :id_usuario";
                $params = [':id_pedido' => $id_pedido, ':id_usuario' => $id_usuario];
            } else {
                $sql .= " WHERE p.id_pedido = :id_pedido";
                $params = [':id_pedido' => $id_pedido];
            }
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $pedido = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($pedido) {
                $sql_detalles = "SELECT dp.*, p.imagen_principal, p.sku
                                  FROM detalle_pedido dp
                                  LEFT JOIN productos p ON dp.id_producto = p.id_producto
                                  WHERE dp.id_pedido = :id_pedido";
                
                $stmt_detalles = $this->db->prepare($sql_detalles);
                $stmt_detalles->execute([':id_pedido' => $id_pedido]);
                $pedido['detalles'] = $stmt_detalles->fetchAll(PDO::FETCH_ASSOC);
            }
            
            return $pedido;
        } catch (PDOException $e) {
            error_log("Error en Pedido::obtenerPorId - " . $e->getMessage());
            return null;
        }
    }
    
    public function obtenerPorUsuario($id_usuario, $pagina = 1, $por_pagina = 10) {
        try {
            $offset = ($pagina - 1) * $por_pagina;
            
            $sql = "SELECT p.*, 
                           (SELECT COUNT(*) FROM detalle_pedido WHERE id_pedido = p.id_pedido) as total_items
                    FROM pedidos p
                    WHERE p.id_usuario = :id_usuario
                    ORDER BY p.fecha_pedido DESC
                    LIMIT :limit OFFSET :offset";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':id_usuario', (int)$id_usuario, PDO::PARAM_INT);
            $stmt->bindValue(':limit', (int)$por_pagina, PDO::PARAM_INT);
            $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
            $stmt->execute();
            
            $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $sql_total = "SELECT COUNT(*) as total FROM pedidos WHERE id_usuario = :id_usuario";
            $stmt_total = $this->db->prepare($sql_total);
            $stmt_total->execute([':id_usuario' => $id_usuario]);
            $total = $stmt_total->fetch(PDO::FETCH_ASSOC)['total'];
            
            return [
                'pedidos' => $pedidos,
                'total' => $total,
                'pagina' => $pagina,
                'por_pagina' => $por_pagina,
                'total_paginas' => ceil($total / $por_pagina)
            ];
        } catch (PDOException $e) {
            error_log("Error en Pedido::obtenerPorUsuario - " . $e->getMessage());
            return ['error' => 'Error al obtener pedidos: ' . $e->getMessage()];
        }
    }
    
    public function actualizarEstado($id_pedido, $estado, $notas = null) {
        try {
            $sql = "UPDATE pedidos SET estado_pedido = :estado";
            $params = [':estado' => $estado, ':id_pedido' => $id_pedido];
            
            if ($notas) {
                $sql .= ", notas_pedido = :notas";
                $params[':notas'] = $notas;
            }
            
            $sql .= " WHERE id_pedido = :id_pedido";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            
            return ['success' => 'Estado actualizado correctamente'];
        } catch (PDOException $e) {
            error_log("Error en Pedido::actualizarEstado - " . $e->getMessage());
            return ['error' => 'Error al actualizar estado: ' . $e->getMessage()];
        }
    }
}

?>