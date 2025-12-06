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
            getEvidencia($_GET['id'], $pdo);
        } else {
            getEvidencias($pdo);
        }
        break;
    case 'POST':
        createEvidencia($input, $pdo);
        break;
    case 'PUT':
        updateEvidencia($input, $pdo);
        break;
    case 'DELETE':
        deleteEvidencia($input, $pdo);
        break;
}

function getEvidencias($pdo) {
    $stmt = $pdo->query("SELECT * FROM evidencias ORDER BY created_at DESC");
    $evidencias = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($evidencias as &$evidencia) {
        $evidencia['fotos'] = json_decode($evidencia['fotos']);
        $evidencia['videos'] = json_decode($evidencia['videos']);
        $evidencia['documentos'] = json_decode($evidencia['documentos']);
    }
    
    echo json_encode($evidencias);
}

function getEvidencia($id, $pdo) {
    $stmt = $pdo->prepare("SELECT * FROM evidencias WHERE id = ?");
    $stmt->execute([$id]);
    $evidencia = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($evidencia) {
        $evidencia['fotos'] = json_decode($evidencia['fotos']);
        $evidencia['videos'] = json_decode($evidencia['videos']);
        $evidencia['documentos'] = json_decode($evidencia['documentos']);
    }
    
    echo json_encode($evidencia);
}

function createEvidencia($data, $pdo) {
    try {
        $stmt = $pdo->prepare("INSERT INTO evidencias (donante_nombre, beneficiario_nombre, beneficiario_telefono, beneficiario_correo, monto, fecha, descripcion, categoria, impacto, ubicacion, fotos, videos, documentos) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $data['donante_nombre'],
            $data['beneficiario_nombre'],
            $data['beneficiario_telefono'] ?? null,
            $data['beneficiario_correo'] ?? null,
            $data['monto'],
            $data['fecha'],
            $data['descripcion'],
            $data['categoria'],
            $data['impacto'],
            $data['ubicacion'],
            json_encode($data['fotos'] ?? []),
            json_encode($data['videos'] ?? []),
            json_encode($data['documentos'] ?? [])
        ]);
        echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'error' => 'Error al crear evidencia']);
    }
}

function updateEvidencia($data, $pdo) {
    try {
        $stmt = $pdo->prepare("UPDATE evidencias SET donante_nombre=?, beneficiario_nombre=?, beneficiario_telefono=?, beneficiario_correo=?, monto=?, fecha=?, descripcion=?, categoria=?, impacto=?, ubicacion=?, fotos=?, videos=?, documentos=? WHERE id=?");
        $stmt->execute([
            $data['donante_nombre'],
            $data['beneficiario_nombre'],
            $data['beneficiario_telefono'] ?? null,
            $data['beneficiario_correo'] ?? null,
            $data['monto'],
            $data['fecha'],
            $data['descripcion'],
            $data['categoria'],
            $data['impacto'],
            $data['ubicacion'],
            json_encode($data['fotos'] ?? []),
            json_encode($data['videos'] ?? []),
            json_encode($data['documentos'] ?? []),
            $data['id']
        ]);
        echo json_encode(['success' => true]);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'error' => 'Error al actualizar evidencia']);
    }
}

function deleteEvidencia($data, $pdo) {
    $stmt = $pdo->prepare("DELETE FROM evidencias WHERE id = ?");
    if($stmt->execute([$data['id']])) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Error al eliminar evidencia']);
    }
}
?>