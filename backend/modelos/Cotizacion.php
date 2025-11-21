<?php
// =====================================================
// ARCHIVO 3: Cotizacion.php - MODELO 
// =====================================================

class Cotizacion {
    private $db;
    
    public function __construct($pdo) {
        $this->db = $pdo;
    }
    
    public function crear($datos) {
        try {
            $sql = "INSERT INTO cotizaciones (
                nombre_cliente, email, telefono, tipo_mueble, descripcion, 
                material, dimensiones, presupuesto_aprox, archivo_adjunto, estado
            ) VALUES (
                :nombre_cliente, :email, :telefono, :tipo_mueble, :descripcion,
                :material, :dimensiones, :presupuesto_aprox, :archivo_adjunto, :estado
            )";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':nombre_cliente' => htmlspecialchars(strip_tags($datos['nombre_cliente'])),
                ':email' => htmlspecialchars(strip_tags($datos['email'])),
                ':telefono' => isset($datos['telefono']) ? htmlspecialchars(strip_tags($datos['telefono'])) : null,
                ':tipo_mueble' => htmlspecialchars(strip_tags($datos['tipo_mueble'])),
                ':descripcion' => htmlspecialchars(strip_tags($datos['descripcion'])),
                ':material' => isset($datos['material']) ? htmlspecialchars(strip_tags($datos['material'])) : null,
                ':dimensiones' => isset($datos['dimensiones']) ? htmlspecialchars(strip_tags($datos['dimensiones'])) : null,
                ':presupuesto_aprox' => isset($datos['presupuesto_aprox']) ? $datos['presupuesto_aprox'] : null,
                ':archivo_adjunto' => isset($datos['archivo_adjunto']) ? htmlspecialchars(strip_tags($datos['archivo_adjunto'])) : null,
                ':estado' => 'nueva'
            ]);
            
            return [
                'success' => 'Cotización solicitada correctamente',
                'id_cotizacion' => $this->db->lastInsertId()
            ];
        } catch (PDOException $e) {
            error_log("Error en Cotizacion::crear - " . $e->getMessage());
            return ['error' => 'Error al crear cotización: ' . $e->getMessage()];
        }
    }
    
    public function obtenerPorId($id_cotizacion) {
        try {
            $sql = "SELECT * FROM cotizaciones WHERE id_cotizacion = :id_cotizacion";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id_cotizacion' => $id_cotizacion]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en Cotizacion::obtenerPorId - " . $e->getMessage());
            return null;
        }
    }
    
    public function responder($id_cotizacion, $respuesta, $monto_cotizado = null) {
        try {
            $sql = "UPDATE cotizaciones SET 
                    respuesta = :respuesta,
                    monto_cotizado = :monto_cotizado,
                    estado = 'respondida',
                    fecha_respuesta = NOW()
                    WHERE id_cotizacion = :id_cotizacion";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':respuesta' => htmlspecialchars(strip_tags($respuesta)),
                ':monto_cotizado' => $monto_cotizado,
                ':id_cotizacion' => $id_cotizacion
            ]);
            
            return ['success' => 'Cotización respondida correctamente'];
        } catch (PDOException $e) {
            error_log("Error en Cotizacion::responder - " . $e->getMessage());
            return ['error' => 'Error al responder cotización: ' . $e->getMessage()];
        }
    }
}

?>