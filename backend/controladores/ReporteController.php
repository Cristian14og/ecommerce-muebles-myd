<?php
/**
 * Controlador de Reportes
 * /backend/controladores/ReporteController.php
 */

class ReporteController {
    private $db;
    
    public function __construct($pdo) {
        $this->db = $pdo;
    }
    
    /**
     * Reporte de ventas
     */
    public function reporteVentas($fecha_inicio = null, $fecha_fin = null) {
        try {
            if (!$fecha_inicio) $fecha_inicio = date('Y-m-01');
            if (!$fecha_fin) $fecha_fin = date('Y-m-d');
            
            // Obtener ventas
            $sql = "SELECT p.*, u.nombre, u.email as cliente_email
                    FROM pedidos p
                    JOIN usuarios u ON p.id_usuario = u.id_usuario
                    WHERE DATE(p.fecha_pedido) BETWEEN :inicio AND :fin
                    AND p.estado_pedido != 'cancelado'
                    ORDER BY p.fecha_pedido DESC";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':inicio' => $fecha_inicio,
                ':fin' => $fecha_fin
            ]);
            $ventas = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Calcular resumen
            $total_ventas = array_sum(array_column($ventas, 'total'));
            $total_pedidos = count($ventas);
            $pedidos_completados = count(array_filter($ventas, fn($v) => $v['estado_pedido'] == 'entregado'));
            $ticket_promedio = $total_pedidos > 0 ? $total_ventas / $total_pedidos : 0;
            
            // Ventas por día
            $ventas_por_dia = [];
            foreach ($ventas as $venta) {
                $fecha = date('Y-m-d', strtotime($venta['fecha_pedido']));
                if (!isset($ventas_por_dia[$fecha])) {
                    $ventas_por_dia[$fecha] = ['total' => 0, 'pedidos' => 0];
                }
                $ventas_por_dia[$fecha]['total'] += $venta['total'];
                $ventas_por_dia[$fecha]['pedidos']++;
            }
            
            return [
                'estado' => 'success',
                'datos' => [
                    'ventas' => $ventas,
                    'resumen' => [
                        'total_ventas' => $total_ventas,
                        'total_pedidos' => $total_pedidos,
                        'pedidos_completados' => $pedidos_completados,
                        'ticket_promedio' => $ticket_promedio
                    ],
                    'ventas_por_dia' => $ventas_por_dia
                ]
            ];
            
        } catch (PDOException $e) {
            error_log("Error en ReporteController::reporteVentas - " . $e->getMessage());
            return ['estado' => 'error', 'mensaje' => 'Error al generar reporte de ventas'];
        }
    }
    
    /**
     * Productos más vendidos
     */
    public function reporteProductosMasVendidos($fecha_inicio = null, $fecha_fin = null, $limite = 10) {
        try {
            if (!$fecha_inicio) $fecha_inicio = date('Y-m-01');
            if (!$fecha_fin) $fecha_fin = date('Y-m-d');
            
            $sql = "SELECT p.id_producto, p.nombre_producto as nombre, p.sku,
                           SUM(dp.cantidad) as total_vendido,
                           SUM(dp.subtotal) as total_revenue
                    FROM detalle_pedido dp
                    JOIN productos p ON dp.id_producto = p.id_producto
                    JOIN pedidos ped ON dp.id_pedido = ped.id_pedido
                    WHERE DATE(ped.fecha_pedido) BETWEEN :inicio AND :fin
                    AND ped.estado_pedido != 'cancelado'
                    GROUP BY p.id_producto
                    ORDER BY total_vendido DESC
                    LIMIT :limite";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':inicio', $fecha_inicio);
            $stmt->bindValue(':fin', $fecha_fin);
            $stmt->bindValue(':limite', (int)$limite, PDO::PARAM_INT);
            $stmt->execute();
            $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'estado' => 'success',
                'datos' => ['productos' => $productos]
            ];
            
        } catch (PDOException $e) {
            error_log("Error en ReporteController::reporteProductosMasVendidos - " . $e->getMessage());
            return ['estado' => 'error', 'mensaje' => 'Error al generar reporte'];
        }
    }
    
    /**
     * Reporte de clientes
     */
    public function reporteClientes($limite = 10) {
        try {
            $sql = "SELECT u.id_usuario, u.nombre, u.apellido, u.email,
                           COUNT(p.id_pedido) as total_pedidos,
                           SUM(p.total) as total_comprado,
                           MAX(p.fecha_pedido) as ultima_compra
                    FROM usuarios u
                    LEFT JOIN pedidos p ON u.id_usuario = p.id_usuario
                    WHERE u.id_rol = 2
                    GROUP BY u.id_usuario
                    ORDER BY total_comprado DESC
                    LIMIT :limite";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':limite', (int)$limite, PDO::PARAM_INT);
            $stmt->execute();
            $clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'estado' => 'success',
                'datos' => $clientes
            ];
            
        } catch (PDOException $e) {
            error_log("Error en ReporteController::reporteClientes - " . $e->getMessage());
            return ['estado' => 'error', 'mensaje' => 'Error al generar reporte'];
        }
    }
    
    /**
     * Reporte de inventario
     */
    public function reporteInventario() {
        try {
            $sql = "SELECT p.id_producto, p.nombre_producto as nombre, p.sku, p.stock, p.precio,
                           c.nombre_categoria as categoria_nombre,
                           COALESCE(SUM(dp.cantidad), 0) as total_vendido
                    FROM productos p
                    LEFT JOIN categorias c ON p.id_categoria = c.id_categoria
                    LEFT JOIN detalle_pedido dp ON p.id_producto = dp.id_producto
                    WHERE p.estado = 'activo'
                    GROUP BY p.id_producto
                    ORDER BY p.stock ASC";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Agregar información adicional
            foreach ($productos as &$producto) {
                $producto['stock_disponible'] = $producto['stock'] - ($producto['total_vendido'] ?? 0);
            }
            
            // Calcular resumen
            $total_productos = count($productos);
            $bajo_stock = count(array_filter($productos, fn($p) => $p['stock'] < 5));
            $stock_medio = count(array_filter($productos, fn($p) => $p['stock'] >= 5 && $p['stock'] < 20));
            $valor_total_inventario = array_sum(array_map(fn($p) => $p['precio'] * $p['stock'], $productos));
            
            // Alertas (productos con bajo stock)
            $alertas = array_filter($productos, fn($p) => $p['stock'] < 5);
            
            return [
                'estado' => 'success',
                'datos' => [
                    'productos' => $productos,
                    'resumen' => [
                        'total_productos' => $total_productos,
                        'bajo_stock' => $bajo_stock,
                        'stock_medio' => $stock_medio,
                        'valor_total_inventario' => $valor_total_inventario
                    ],
                    'alertas' => array_values($alertas)
                ]
            ];
            
        } catch (PDOException $e) {
            error_log("Error en ReporteController::reporteInventario - " . $e->getMessage());
            return ['estado' => 'error', 'mensaje' => 'Error al generar reporte de inventario'];
        }
    }
    
    /**
     * Exportar reporte a CSV
     */
    public function exportarCSV($tipo, $datos) {
        try {
            $nombre_archivo = "reporte_{$tipo}_" . date('Y-m-d_H-i-s') . '.csv';
            $ruta_archivo = UPLOADS_PATH . '/reportes/' . $nombre_archivo;
            
            // Crear directorio si no existe
            if (!file_exists(UPLOADS_PATH . '/reportes')) {
                mkdir(UPLOADS_PATH . '/reportes', 0755, true);
            }
            
            $fp = fopen($ruta_archivo, 'w');
            
            switch ($tipo) {
                case 'ventas':
                    fputcsv($fp, ['Pedido', 'Cliente', 'Email', 'Total', 'Estado', 'Fecha']);
                    $resultado = $this->reporteVentas($datos['fecha_inicio'], $datos['fecha_fin']);
                    foreach ($resultado['datos']['ventas'] as $venta) {
                        fputcsv($fp, [
                            $venta['numero_pedido'],
                            $venta['nombre'],
                            $venta['cliente_email'],
                            $venta['total'],
                            $venta['estado_pedido'],
                            $venta['fecha_pedido']
                        ]);
                    }
                    break;
                    
                case 'productos_mas_vendidos':
                    fputcsv($fp, ['Producto', 'SKU', 'Cantidad Vendida', 'Ingresos Totales']);
                    $resultado = $this->reporteProductosMasVendidos($datos['fecha_inicio'], $datos['fecha_fin']);
                    foreach ($resultado['datos']['productos'] as $producto) {
                        fputcsv($fp, [
                            $producto['nombre'],
                            $producto['sku'],
                            $producto['total_vendido'],
                            $producto['total_revenue']
                        ]);
                    }
                    break;
                    
                case 'inventario':
                    fputcsv($fp, ['Producto', 'SKU', 'Stock', 'Precio', 'Categoría', 'Total Vendido']);
                    $resultado = $this->reporteInventario();
                    foreach ($resultado['datos']['productos'] as $producto) {
                        fputcsv($fp, [
                            $producto['nombre'],
                            $producto['sku'],
                            $producto['stock'],
                            $producto['precio'],
                            $producto['categoria_nombre'],
                            $producto['total_vendido']
                        ]);
                    }
                    break;
            }
            
            fclose($fp);
            
            return [
                'estado' => 'success',
                'datos' => [
                    'archivo' => $nombre_archivo,
                    'download_url' => BACKEND_URL . '/uploads/reportes/' . $nombre_archivo
                ]
            ];
            
        } catch (Exception $e) {
            error_log("Error en ReporteController::exportarCSV - " . $e->getMessage());
            return ['estado' => 'error', 'mensaje' => 'Error al exportar reporte'];
        }
    }
}
?>