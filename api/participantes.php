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
            getParticipante($_GET['id'], $pdo);
        } else {
            getParticipantes($pdo);
        }
        break;
    case 'POST':
        createParticipante($input, $pdo);
        break;
    case 'PUT':
        updateParticipante($input, $pdo);
        break;
    case 'DELETE':
        deleteParticipante($input, $pdo);
        break;
}

function getParticipantes($pdo) {
    $stmt = $pdo->query("SELECT * FROM participantes_cambio ORDER BY fecha_registro DESC");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
}

function getParticipante($id, $pdo) {
    $stmt = $pdo->prepare("SELECT * FROM participantes_cambio WHERE id = ?");
    $stmt->execute([$id]);
    echo json_encode($stmt->fetch(PDO::FETCH_ASSOC));
}

function createParticipante($data, $pdo) {
    try {
        $stmt = $pdo->prepare("INSERT INTO participantes_cambio (nombre_completo, correo, telefono, profesion_ocupacion, rol_cambio, motivacion, mensaje_politicos) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $data['nombre_completo'],
            $data['correo'],
            $data['telefono'] ?? null,
            $data['profesion_ocupacion'] ?? null,
            $data['rol_cambio'],
            $data['motivacion'],
            $data['mensaje_politicos'] ?? null
        ]);
        echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'error' => 'Error al crear participante']);
    }
}

function updateParticipante($data, $pdo) {
    try {
        $stmt = $pdo->prepare("UPDATE participantes_cambio SET nombre_completo=?, correo=?, telefono=?, profesion_ocupacion=?, rol_cambio=?, motivacion=?, mensaje_politicos=? WHERE id=?");
        $stmt->execute([
            $data['nombre_completo'],
            $data['correo'],
            $data['telefono'],
            $data['profesion_ocupacion'],
            $data['rol_cambio'],
            $data['motivacion'],
            $data['mensaje_politicos'],
            $data['id']
        ]);
        echo json_encode(['success' => true]);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'error' => 'Error al actualizar participante']);
    }
}

function deleteParticipante($data, $pdo) {
    $stmt = $pdo->prepare("DELETE FROM participantes_cambio WHERE id = ?");
    if($stmt->execute([$data['id']])) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Error al eliminar participante']);
    }
}
?>