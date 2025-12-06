<?php
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once '../../config/database.php';

$data = json_decode(file_get_contents("php://input"), true);

$cedula = $data['cedula'];
$nombres_completos = $data['nombres_completos'];
$correo = $data['correo'];
$clave = password_hash($data['clave'], PASSWORD_DEFAULT);
$codigo_dactilar = $data['codigo_dactilar'] ?? null;
$rol = $data['rol'] ?? 'usuario';

if (!validarCedulaEcuatoriana($cedula)) {
    echo json_encode(['success' => false, 'error' => 'Cédula ecuatoriana inválida']);
    exit;
}

if ($codigo_dactilar && !validarCodigoDactilar($cedula, $codigo_dactilar)) {
    echo json_encode(['success' => false, 'error' => 'Código dactilar no corresponde a la cédula']);
    exit;
}

try {
    $stmt = $pdo->prepare("INSERT INTO usuarios (cedula, nombres_completos, correo, clave, codigo_dactilar, rol) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$cedula, $nombres_completos, $correo, $clave, $codigo_dactilar, $rol]);
    
    $usuario_id = $pdo->lastInsertId();
    $stmt = $pdo->prepare("SELECT id, cedula, nombres_completos, correo, codigo_dactilar, rol FROM usuarios WHERE id = ?");
    $stmt->execute([$usuario_id]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'usuario' => $usuario]);
} catch(PDOException $e) {
    if($e->getCode() == 23000) {
        echo json_encode(['success' => false, 'error' => 'La cédula o correo ya existe']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Error al registrar usuario']);
    }
}

function validarCedulaEcuatoriana($cedula) {
    if (strlen($cedula) != 10 || !ctype_digit($cedula)) return false;
    
    $provincia = substr($cedula, 0, 2);
    if ($provincia < 1 || $provincia > 24) return false;
    
    $coeficientes = [2, 1, 2, 1, 2, 1, 2, 1, 2];
    $suma = 0;
    
    for ($i = 0; $i < 9; $i++) {
        $valor = $cedula[$i] * $coeficientes[$i];
        $suma += ($valor > 9) ? $valor - 9 : $valor;
    }
    
    $digitoVerificador = ($suma % 10 == 0) ? 0 : 10 - ($suma % 10);
    return $digitoVerificador == $cedula[9];
}

function validarCodigoDactilar($cedula, $codigo) {
    return preg_match('/^V\d{4}V\d{4}$/', $codigo);
}
?>