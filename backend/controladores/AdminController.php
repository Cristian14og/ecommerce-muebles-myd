<?php
// Controlador de Administración
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';

class AdminController {
    private $db;
    
    public function __construct($pdo) {
        $this->db = $pdo;
    }
    
    /**
     * Obtener estadísticas del dashboard
     */
    public function obtenerDashboard() {
        try {
            $estadisticas = [];
            
            // Total de productos
            $sql = "SELECT COUNT(*) as total FROM productos WHERE estado = 'activo'";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            $estadisticas['total_productos'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
            
            // Total de usuarios
            $sql = "SELECT COUNT(*) as total FROM usuarios WHERE estado = 'activo'";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            $estadisticas['total_usuarios'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
            
            // Total de pedidos
            $sql = "SELECT COUNT(*) as total FROM pedidos";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            $estadisticas['total_pedidos'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
            
            // Pedidos pendientes
            $sql = "SELECT COUNT(*) as total FROM pedidos WHERE estado = 'pendiente'";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            $estadisticas['pedidos_pendientes'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
            
            // Ventas del mes
            $sql = "SELECT SUM(total) as total FROM pedidos 
                    WHERE MONTH(fecha_pedido) = MONTH(CURDATE()) 
                    AND YEAR(fecha_pedido) = YEAR(CURDATE())
                    AND estado != 'cancelado'";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            $estadisticas['ventas_mes'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
            
            // Productos con bajo stock
            $sql = "SELECT COUNT(*) as total FROM productos WHERE stock < 10 AND estado = 'activo'";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            $estadisticas['productos_bajo_stock'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
            
            // Últimos pedidos
            $sql = "SELECT p.id, p.numero_pedido, p.total, p.estado, p.fecha_pedido, u.nombre as cliente
                    FROM pedidos p
                    JOIN usuarios u ON p.usuario_id = u.id
                    ORDER BY p.fecha_pedido DESC
                    LIMIT 5";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            $estadisticas['ultimos_pedidos'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Productos más vendidos
            $sql = "SELECT p.nombre, SUM(dp.cantidad) as total_vendido
                    FROM productos p
                    JOIN detalle_pedido dp ON p.id = dp.producto_id
                    JOIN pedidos ped ON dp.pedido_id = ped.id
                    WHERE ped.estado != 'cancelado'
                    GROUP BY p.id, p.nombre
                    ORDER BY total_vendido DESC
                    LIMIT 5";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            $estadisticas['productos_mas_vendidos'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'success' => true,
                'message' => 'Dashboard obtenido correctamente',
                'data' => $estadisticas
            ];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error en la base de datos: ' . $e->getMessage()];
        }
    }
    
    /**
     * Gestionar usuarios
     */
    public function gestionarUsuarios($accion, $datos = null) {
        switch ($accion) {
            case 'listar':
                return $this->listarUsuarios();
            case 'actualizar_estado':
                return $this->actualizarEstadoUsuario($datos['id'], $datos['estado']);
            case 'eliminar':
                return $this->eliminarUsuario($datos['id']);
            default:
                return ['success' => false, 'message' => 'Acción no válida'];
        }
    }
    
    /**
     * Listar usuarios para administración
     */
    private function listarUsuarios() {
        try {
            $sql = "SELECT u.id, u.nombre, u.email, u.telefono, u.rol_id, u.estado, 
                           u.fecha_registro, u.ultimo_login, r.nombre as rol_nombre
                    FROM usuarios u 
                    JOIN roles r ON u.rol_id = r.id 
                    ORDER BY u.fecha_registro DESC";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'success' => true,
                'message' => 'Usuarios obtenidos correctamente',
                'data' => $usuarios
            ];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error en la base de datos: ' . $e->getMessage()];
        }
    }
    
    /**
     * Actualizar estado de usuario
     */
    private function actualizarEstadoUsuario($id_usuario, $estado) {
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
    
    /**
     * Eliminar usuario
     */
    private function eliminarUsuario($id_usuario) {
        try {
            // Verificar si el usuario tiene pedidos
            $sql = "SELECT COUNT(*) as total FROM pedidos WHERE usuario_id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $id_usuario]);
            $total_pedidos = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
            
            if ($total_pedidos > 0) {
                return ['success' => false, 'message' => 'No se puede eliminar el usuario porque tiene pedidos asociados'];
            }
            
            $sql = "DELETE FROM usuarios WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $resultado = $stmt->execute([':id' => $id_usuario]);
            
            if ($resultado) {
                return ['success' => true, 'message' => 'Usuario eliminado correctamente'];
            } else {
                return ['success' => false, 'message' => 'Error al eliminar usuario'];
            }
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error en la base de datos: ' . $e->getMessage()];
        }
    }
    
    /**
     * Gestionar pedidos
     */
    public function gestionarPedidos($accion, $datos = null) {
        switch ($accion) {
            case 'listar':
                return $this->listarPedidos();
            case 'actualizar_estado':
                return $this->actualizarEstadoPedido($datos['id'], $datos['estado']);
            case 'detalle':
                return $this->obtenerDetallePedido($datos['id']);
            default:
                return ['success' => false, 'message' => 'Acción no válida'];
        }
    }
    
    /**
     * Listar todos los pedidos
     */
    private function listarPedidos() {
        try {
            $sql = "SELECT p.id, p.numero_pedido, p.total, p.estado, p.fecha_pedido, 
                           p.fecha_entrega_estimada, u.nombre as cliente, u.email as cliente_email
                    FROM pedidos p
                    JOIN usuarios u ON p.usuario_id = u.id
                    ORDER BY p.fecha_pedido DESC";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'success' => true,
                'message' => 'Pedidos obtenidos correctamente',
                'data' => $pedidos
            ];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error en la base de datos: ' . $e->getMessage()];
        }
    }
    
    /**
     * Actualizar estado de pedido
     */
    private function actualizarEstadoPedido($id_pedido, $estado) {
        try {
            $sql = "UPDATE pedidos SET estado = :estado WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $resultado = $stmt->execute([
                ':estado' => $estado,
                ':id' => $id_pedido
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
    
    /**
     * Obtener detalle de pedido
     */
    private function obtenerDetallePedido($id_pedido) {
        try {
            // Obtener información del pedido
            $sql = "SELECT p.*, u.nombre as cliente, u.email as cliente_email
                    FROM pedidos p
                    JOIN usuarios u ON p.usuario_id = u.id
                    WHERE p.id = :id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $id_pedido]);
            $pedido = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$pedido) {
                return ['success' => false, 'message' => 'Pedido no encontrado'];
            }
            
            // Obtener detalles del pedido
            $sql = "SELECT dp.*, p.nombre as producto_nombre, p.imagen
                    FROM detalle_pedido dp
                    JOIN productos p ON dp.producto_id = p.id
                    WHERE dp.pedido_id = :id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $id_pedido]);
            $detalles = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $pedido['detalles'] = $detalles;
            
            return [
                'success' => true,
                'message' => 'Detalle obtenido correctamente',
                'data' => $pedido
            ];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error en la base de datos: ' . $e->getMessage()];
        }
    }
}
?>