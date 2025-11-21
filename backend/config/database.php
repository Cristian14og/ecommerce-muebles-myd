<?php
// Descripción: Conexión a la base de datos usando PDO
require_once __DIR__ . '/config.php';

class Database {
    private static $instance = null;
    private $connection;
    
    private function __construct() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_PERSISTENT => true
            ];
            
            $this->connection = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            if (DEBUG_MODE) {
                die("Error de conexión: " . $e->getMessage());
            } else {
                die("Error al conectar con la base de datos. Por favor, inténtelo más tarde.");
            }
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->connection;
    }
    
    // Método para ejecutar consultas
    public function query($sql, $params = []) {
        try {
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            if (DEBUG_MODE) {
                die("Error en la consulta: " . $e->getMessage());
            } else {
                return false;
            }
        }
    }
    
    // Método para obtener el último ID insertado
    public function lastInsertId() {
        return $this->connection->lastInsertId();
    }
    
    // Método para iniciar transacción
    public function beginTransaction() {
        return $this->connection->beginTransaction();
    }
    
    // Método para confirmar transacción
    public function commit() {
        return $this->connection->commit();
    }
    
    // Método para revertir transacción
    public function rollback() {
        return $this->connection->rollback();
    }
}

// Función global para obtener la conexión
function getDB() {
    return Database::getInstance()->getConnection();
}
?>