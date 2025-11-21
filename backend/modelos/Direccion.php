<?php

// =====================================================
// ARCHIVO 4: Direccion.php - MODELO 
// =====================================================

class Direccion {
    private $conn;
    
    public function __construct($pdo) {
        $this->conn = $pdo;
    }
    
    public function crear($datos) {
        try {
            if (isset($datos['tipo_envio']) && $datos['tipo_envio'] === 'principal') {
                $this->establecerComoPrincipal($datos['id_usuario'], null);
            }
            
            $sql = "INSERT INTO direcciones (
                id_usuario, nombre_destinatario, tipo_envio, calle, numero, colonia, 
                ciudad, estado, codigo_postal, pais, telefono, referencias
            ) VALUES (
                :id_usuario, :nombre_destinatario, :tipo_envio, :calle, :numero, :colonia,
                :ciudad, :estado, :codigo_postal, :pais, :telefono, :referencias
            )";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([
                ':id_usuario' => $datos['id_usuario'],
                ':nombre_destinatario' => htmlspecialchars(strip_tags($datos['nombre_destinatario'])),
                ':tipo_envio' => isset($datos['tipo_envio']) ? $datos['tipo_envio'] : 'secundario',
                ':calle' => htmlspecialchars(strip_tags($datos['calle'])),
                ':numero' => htmlspecialchars(strip_tags($datos['numero'])),
                ':colonia' => isset($datos['colonia']) ? htmlspecialchars(strip_tags($datos['colonia'])) : null,
                ':ciudad' => htmlspecialchars(strip_tags($datos['ciudad'])),
                ':estado' => htmlspecialchars(strip_tags($datos['estado'])),
                ':codigo_postal' => htmlspecialchars(strip_tags($datos['codigo_postal'])),
                ':pais' => isset($datos['pais']) ? htmlspecialchars(strip_tags($datos['pais'])) : 'Colombia',
                ':telefono' => isset($datos['telefono']) ? htmlspecialchars(strip_tags($datos['telefono'])) : null,
                ':referencias' => isset($datos['referencias']) ? htmlspecialchars(strip_tags($datos['referencias'])) : null
            ]);
            
            return ['success' => 'Dirección creada correctamente', 'id_direccion' => $this->conn->lastInsertId()];
        } catch (PDOException $e) {
            error_log("Error en Direccion::crear - " . $e->getMessage());
            return ['error' => 'Error al crear dirección: ' . $e->getMessage()];
        }
    }
    
    public function obtenerPorUsuario($id_usuario) {
        try {
            $sql = "SELECT * FROM direcciones WHERE id_usuario = :id_usuario ORDER BY tipo_envio DESC, fecha_creacion DESC";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':id_usuario' => $id_usuario]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en Direccion::obtenerPorUsuario - " . $e->getMessage());
            return [];
        }
    }
    
    public function obtenerPorId($id_direccion) {
        try {
            $sql = "SELECT * FROM direcciones WHERE id_direccion = :id_direccion";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':id_direccion' => $id_direccion]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en Direccion::obtenerPorId - " . $e->getMessage());
            return null;
        }
    }
    
    private function establecerComoPrincipal($id_usuario, $id_direccion_actual) {
        try {
            $sql = "UPDATE direcciones SET tipo_envio = 'secundario' WHERE id_usuario = :id_usuario";
            if ($id_direccion_actual) {
                $sql .= " AND id_direccion != :id_direccion";
            }
            $stmt = $this->conn->prepare($sql);
            $params = [':id_usuario' => $id_usuario];
            if ($id_direccion_actual) {
                $params[':id_direccion'] = $id_direccion_actual;
            }
            $stmt->execute($params);
            return true;
        } catch (PDOException $e) {
            error_log("Error en Direccion::establecerComoPrincipal - " . $e->getMessage());
            return false;
        }
    }
}
?>