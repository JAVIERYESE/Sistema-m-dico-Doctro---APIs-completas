<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");

include("../../db/conexion.php");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["error" => "Método no permitido. Usa POST"]);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(["error" => "No se recibieron datos JSON"]);
    exit;
}

// Campos requeridos para crear paciente
$required_fields = ['numero_documento', 'fecha_nacimiento', 'id_usuario'];
foreach ($required_fields as $field) {
    if (!isset($input[$field]) || empty(trim($input[$field]))) {
        http_response_code(400);
        echo json_encode(["error" => "Falta el campo: $field"]);
        exit;
    }
}

$numero_documento = trim($input['numero_documento']);
$fecha_nacimiento = trim($input['fecha_nacimiento']);
$id_usuario = intval($input['id_usuario']);

try {
    // Verificar si el usuario existe
    $sql_verificar_usuario = "SELECT id_usuario FROM usuario WHERE id_usuario = ?";
    $stmt_usuario = $conexion->prepare($sql_verificar_usuario);
    $stmt_usuario->bind_param("i", $id_usuario);
    $stmt_usuario->execute();
    $resultado_usuario = $stmt_usuario->get_result();
    
    if ($resultado_usuario->num_rows === 0) {
        http_response_code(404);
        echo json_encode(["error" => "Usuario no encontrado"]);
        $stmt_usuario->close();
        exit;
    }
    $stmt_usuario->close();

    // Verificar si ya existe el número de documento
    $sql_verificar_documento = "SELECT id_paciente FROM paciente WHERE numero_documento = ?";
    $stmt_documento = $conexion->prepare($sql_verificar_documento);
    $stmt_documento->bind_param("s", $numero_documento);
    $stmt_documento->execute();
    $resultado_documento = $stmt_documento->get_result();
    
    if ($resultado_documento->num_rows > 0) {
        http_response_code(409);
        echo json_encode(["error" => "El número de documento ya existe"]);
        $stmt_documento->close();
        exit;
    }
    $stmt_documento->close();

    // Insertar nuevo paciente
    $sql_insertar = "INSERT INTO paciente (numero_documento, fecha_nacimiento, id_usuario) VALUES (?, ?, ?)";
    $stmt_insertar = $conexion->prepare($sql_insertar);
    $stmt_insertar->bind_param("ssi", $numero_documento, $fecha_nacimiento, $id_usuario);
    
    if ($stmt_insertar->execute()) {
        $id_paciente = $conexion->insert_id;
        $stmt_insertar->close();
        
        echo json_encode([
            "success" => true,
            "message" => "Paciente creado exitosamente",
            "data" => [
                "id_paciente" => $id_paciente,
                "numero_documento" => $numero_documento,
                "fecha_nacimiento" => $fecha_nacimiento,
                "id_usuario" => $id_usuario
            ]
        ]);
    } else {
        throw new Exception("Error al crear paciente: " . $stmt_insertar->error);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => "Error interno del servidor: " . $e->getMessage()]);
}

$conexion->close();
?>
