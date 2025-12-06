<?php
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Methods: POST, GET, PUT, DELETE, OPTIONS");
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
            getMensaje($_GET['id'], $pdo);
        } else {
            getMensajes($pdo);
        }
        break;
    case 'POST':
        createMensaje($input, $pdo);
        break;
    case 'PUT':
        updateMensaje($input, $pdo);
        break;
    case 'DELETE':
        deleteMensaje($input, $pdo);
        break;
}

function getMensajes($pdo) {
    $stmt = $pdo->query("SELECT * FROM mensajes_contacto ORDER BY fecha_envio DESC");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
}

function getMensaje($id, $pdo) {
    $stmt = $pdo->prepare("SELECT * FROM mensajes_contacto WHERE id = ?");
    $stmt->execute([$id]);
    echo json_encode($stmt->fetch(PDO::FETCH_ASSOC));
}

function createMensaje($data, $pdo) {
    try {
        $stmt = $pdo->prepare("INSERT INTO mensajes_contacto (nombre_completo, telefono, correo, tipo_consulta, descripcion, mensaje_para_politicos) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $data['nombre_completo'],
            $data['telefono'] ?? null,
            $data['correo'],
            $data['tipo_consulta'],
            $data['descripcion'],
            $data['mensaje_para_politicos'] ?? null
        ]);
        echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'error' => 'Error al crear mensaje']);
    }
}

function updateMensaje($data, $pdo) {
    try {
        $stmt = $pdo->prepare("UPDATE mensajes_contacto SET nombre_completo=?, telefono=?, correo=?, tipo_consulta=?, descripcion=?, mensaje_para_politicos=? WHERE id=?");
        $stmt->execute([
            $data['nombre_completo'],
            $data['telefono'],
            $data['correo'],
            $data['tipo_consulta'],
            $data['descripcion'],
            $data['mensaje_para_politicos'],
            $data['id']
        ]);
        echo json_encode(['success' => true]);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'error' => 'Error al actualizar mensaje']);
    }
}

function deleteMensaje($data, $pdo) {
    $stmt = $pdo->prepare("DELETE FROM mensajes_contacto WHERE id = ?");
    if($stmt->execute([$data['id']])) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Error al eliminar mensaje']);
    }
}
?>