<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

switch($method) {
    case 'GET':
        if(isset($_GET['id'])) {
            getComentario($_GET['id'], $pdo);
        } elseif(isset($_GET['usuario_id'])) {
            getComentariosByUsuario($_GET['usuario_id'], $pdo);
        } else {
            getComentarios($pdo);
        }
        break;
    case 'POST':
        createComentario($input, $pdo);
        break;
    case 'PUT':
        if(isset($input['id']) && isset($input['usuario_id']) && !isset($input['comentario'])) {
            toggleLike($input, $pdo);
        } elseif(isset($input['id']) && !isset($input['comentario'])) {
            incrementLikes($input, $pdo);
        } else {
            updateComentario($input, $pdo);
        }
        break;
    case 'DELETE':
        deleteComentario($input, $pdo);
        break;
}

function getComentarios($pdo) {
    $stmt = $pdo->prepare("SELECT c.*, u.nombres_completos FROM comentarios c 
                           LEFT JOIN usuarios u ON c.usuario_id = u.cedula 
                           WHERE c.parent_id IS NULL
                           ORDER BY c.created_at DESC");
    $stmt->execute();
    $comentarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($comentarios as &$comentario) {
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM comentario_likes WHERE comentario_id = ?");
        $stmt->execute([$comentario['id']]);
        $comentario['likes'] = (int)$stmt->fetch()['total'];
        
        $stmt = $pdo->prepare("SELECT c.*, u.nombres_completos FROM comentarios c 
                               LEFT JOIN usuarios u ON c.usuario_id = u.cedula 
                               WHERE c.parent_id = ?
                               ORDER BY c.created_at ASC");
        $stmt->execute([$comentario['id']]);
        $replies = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($replies as &$reply) {
            $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM comentario_likes WHERE comentario_id = ?");
            $stmt->execute([$reply['id']]);
            $reply['likes'] = (int)$stmt->fetch()['total'];
        }
        
        $comentario['replies'] = $replies;
    }
    
    echo json_encode($comentarios);
}

function getComentario($id, $pdo) {
    $stmt = $pdo->prepare("SELECT c.*, u.nombres_completos FROM comentarios c 
                           LEFT JOIN usuarios u ON c.usuario_id = u.cedula 
                           WHERE c.id = ?");
    $stmt->execute([$id]);
    echo json_encode($stmt->fetch(PDO::FETCH_ASSOC));
}

function getComentariosByUsuario($usuario_id, $pdo) {
    $stmt = $pdo->prepare("SELECT c.*, u.nombres_completos FROM comentarios c 
                           LEFT JOIN usuarios u ON c.usuario_id = u.cedula 
                           WHERE c.usuario_id = ? ORDER BY c.created_at DESC");
    $stmt->execute([$usuario_id]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
}

function createComentario($data, $pdo) {
    $usuario_id = $data['usuario_id'];
    $comentario = $data['comentario'];
    $parent_id = $data['parent_id'] ?? null;
    
    $stmt = $pdo->prepare("INSERT INTO comentarios (usuario_id, comentario, parent_id, likes, created_at) VALUES (?, ?, ?, 0, NOW())");
    if($stmt->execute([$usuario_id, $comentario, $parent_id])) {
        echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Error al crear comentario']);
    }
}

function updateComentario($data, $pdo) {
    $stmt = $pdo->prepare("UPDATE comentarios SET comentario=?, likes=? WHERE id=?");
    if($stmt->execute([$data['comentario'], $data['likes'], $data['id']])) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Error al actualizar comentario']);
    }
}

function deleteComentario($data, $pdo) {
    $stmt = $pdo->prepare("DELETE FROM comentarios WHERE id = ?");
    if($stmt->execute([$data['id']])) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Error al eliminar comentario']);
    }
}

function incrementLikes($data, $pdo) {
    $stmt = $pdo->prepare("UPDATE comentarios SET likes = COALESCE(likes, 0) + 1 WHERE id = ?");
    if($stmt->execute([$data['id']])) {
        $stmt = $pdo->prepare("SELECT likes FROM comentarios WHERE id = ?");
        $stmt->execute([$data['id']]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'likes' => $result['likes']]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Error al incrementar likes']);
    }
}

function toggleLike($data, $pdo) {
    $comentario_id = $data['id'];
    $usuario_id = $data['usuario_id'];
    
    $stmt = $pdo->prepare("SELECT * FROM comentario_likes WHERE comentario_id = ? AND usuario_id = ?");
    $stmt->execute([$comentario_id, $usuario_id]);
    
    if ($stmt->rowCount() > 0) {
        $stmt = $pdo->prepare("DELETE FROM comentario_likes WHERE comentario_id = ? AND usuario_id = ?");
        $stmt->execute([$comentario_id, $usuario_id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO comentario_likes (comentario_id, usuario_id) VALUES (?, ?)");
        $stmt->execute([$comentario_id, $usuario_id]);
    }
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM comentario_likes WHERE comentario_id = ?");
    $stmt->execute([$comentario_id]);
    $likes = $stmt->fetch()['total'];
    
    echo json_encode(['success' => true, 'likes' => $likes]);
}
?>