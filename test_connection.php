<?php
require_once 'config/database.php';

echo "Probando conexión a la base de datos...\n";

try {
    $stmt = $pdo->query("SELECT 1");
    echo "✓ Conexión exitosa a la base de datos 'fundacion'\n";
    echo "✓ Base de datos funcionando correctamente\n";
} catch(PDOException $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
}
?>