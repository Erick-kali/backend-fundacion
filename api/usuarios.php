<?php
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once '../config/database.php';

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

switch($method) {
    case 'GET':
        if(isset($_GET['id'])) {
            getUsuario($_GET['id'], $pdo);
        } else {
            getUsuarios($pdo);
        }
        break;
    case 'POST':
        createUsuario($input, $pdo);
        break;
    case 'PUT':
        updateUsuario($input, $pdo);
        break;
    case 'DELETE':
        deleteUsuario($input, $pdo);
        break;
}

function getUsuarios($pdo) {
    $stmt = $pdo->query("SELECT * FROM usuarios ORDER BY fecha_registro DESC");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
}

function getUsuario($id, $pdo) {
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
    $stmt->execute([$id]);
    echo json_encode($stmt->fetch(PDO::FETCH_ASSOC));
}

function createUsuario($data, $pdo) {
    try {
        $stmt = $pdo->prepare("INSERT INTO usuarios (cedula, nombres_completos, correo, codigo_dactilar, comentario) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([
            $data['cedula'], 
            $data['nombres_completos'], 
            $data['correo'], 
            $data['codigo_dactilar'] ?? null, 
            $data['comentario'] ?? null
        ]);
        echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
    } catch(PDOException $e) {
        if($e->getCode() == 23000) {
            echo json_encode(['success' => false, 'error' => 'La cédula o correo ya existe']);
        } else {
            echo json_encode(['success' => false, 'error' => 'Error al crear usuario']);
        }
    }
}

function updateUsuario($data, $pdo) {
    $stmt = $pdo->prepare("UPDATE usuarios SET cedula=?, nombres_completos=?, correo=?, codigo_dactilar=?, comentario=? WHERE id=?");
    if($stmt->execute([$data['cedula'], $data['nombres_completos'], $data['correo'], $data['codigo_dactilar'], $data['comentario'], $data['id']])) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Error al actualizar usuario']);
    }
}

function deleteUsuario($data, $pdo) {
    $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = ?");
    if($stmt->execute([$data['id']])) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Error al eliminar usuario']);
    }
}
?>