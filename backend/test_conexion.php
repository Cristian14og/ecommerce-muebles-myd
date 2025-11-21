<?php
require_once 'config/config.php';
require_once 'config/database.php';

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    echo "✅ Conexión exitosa a la base de datos!<br><br>";

    $stmt = $pdo->query("SHOW TABLES");
    echo "📋 Tablas encontradas:<br>";
    while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
        echo "- " . $row[0] . "<br>";
    }
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
