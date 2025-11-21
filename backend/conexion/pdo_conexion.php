<?php
//Descripción: Conexión PDO específica para consultas complejas
require_once __DIR__ . '/../config/config.php';

class PDOConexion {
    private $pdo;
    
    public function __construct() {
        try {
            $this->pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET,
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch (PDOException $e) {
            throw new Exception("Error de conexión: " . $e->getMessage());
        }
    }
    
    // Método para obtener la conexión PDO
    public function getPDO() {
        return $this->pdo;
    }
    
    // Método para ejecutar consultas SELECT
    public function select($sql, $params = []) {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new Exception("Error en consulta SELECT: " . $e->getMessage());
        }
    }
    
    // Método para ejecutar consultas INSERT
    public function insert($sql, $params = []) {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $this->pdo->lastInsertId();
        } catch (PDOException $e) {
            throw new Exception("Error en consulta INSERT: " . $e->getMessage());
        }
    }
    
    // Método para ejecutar consultas UPDATE
    public function update($sql, $params = []) {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->rowCount();
        } catch (PDOException $e) {
            throw new Exception("Error en consulta UPDATE: " . $e->getMessage());
        }
    }
    
    // Método para ejecutar consultas DELETE
    public function delete($sql, $params = []) {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->rowCount();
        } catch (PDOException $e) {
            throw new Exception("Error en consulta DELETE: " . $e->getMessage());
        }
    }
    
    // Método para ejecutar consultas con transacciones
    public function transaction($callback) {
        try {
            $this->pdo->beginTransaction();
            $resultado = $callback($this->pdo);
            $this->pdo->commit();
            return $resultado;
        } catch (Exception $e) {
            $this->pdo->rollback();
            throw new Exception("Error en transacción: " . $e->getMessage());
        }
    }
    
    // Método para verificar si existe un registro
    public function exists($tabla, $campo, $valor) {
        $sql = "SELECT COUNT(*) as count FROM $tabla WHERE $campo = :valor";
        $resultado = $this->select($sql, ['valor' => $valor]);
        return $resultado[0]['count'] > 0;
    }
    
    // Método para obtener un solo registro
    public function find($tabla, $campo, $valor) {
        $sql = "SELECT * FROM $tabla WHERE $campo = :valor LIMIT 1";
        $resultado = $this->select($sql, ['valor' => $valor]);
        return $resultado ? $resultado[0] : null;
    }
    
    // Método para obtener registros con paginación
    public function paginate($sql, $params = [], $pagina = 1, $por_pagina = 10) {
        $offset = ($pagina - 1) * $por_pagina;
        
        // Obtener total de registros
        $sql_count = "SELECT COUNT(*) as total FROM ($sql) as consulta";
        $total = $this->select($sql_count, $params)[0]['total'];
        
        // Obtener registros paginados
        $sql_paginated = $sql . " LIMIT $por_pagina OFFSET $offset";
        $registros = $this->select($sql_paginated, $params);
        
        return [
            'datos' => $registros,
            'total' => $total,
            'pagina' => $pagina,
            'por_pagina' => $por_pagina,
            'total_paginas' => ceil($total / $por_pagina)
        ];
    }
}

// Función global para obtener instancia de PDOConexion
function getPDOConexion() {
    return new PDOConexion();
}
?>