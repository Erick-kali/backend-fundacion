<?php
$host = 'localhost';
$dbname = 'u581362925_fundacion';
$username = 'u581362925_loymadf';
$password = 'Stan-0943248963';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}
?>