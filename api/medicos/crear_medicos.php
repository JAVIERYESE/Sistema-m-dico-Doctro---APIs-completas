<?php
// 📍 docpro/api/medicos/crear_medico.php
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

// ✅ SOLO estos 5 campos son requeridos (según tu base de datos):
$required_fields = ['nombre', 'correo', 'contrasena', 'registro_profesional', 'id_especialidad'];
foreach ($required_fields as $field) {
    if (!isset($input[$field]) || empty(trim($input[$field]))) {
        http_response_code(400);
        echo json_encode(["error" => "Falta el campo: $field"]);
        exit;
    }
}

$nombre = trim($input['nombre']);
$correo = trim($input['correo']);
$contrasena = trim($input['contrasena']);
$registro_profesional = trim($input['registro_profesional']);
$id_especialidad = intval($input['id_especialidad']);
$rol = 'medico';

if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(["error" => "Formato de correo electrónico inválido"]);
    exit;
}

try {
    // 1. Crear usuario
    $sql_usuario = "INSERT INTO usuario (nombre, correo, contrasena, rol) VALUES (?, ?, ?, ?)";
    $stmt_usuario = $conexion->prepare($sql_usuario);
    $stmt_usuario->bind_param("ssss", $nombre, $correo, $contrasena, $rol);
    
    if ($stmt_usuario->execute()) {
        $id_usuario = $conexion->insert_id;
        $stmt_usuario->close();
        
        // 2. Crear médico
        $sql_medico = "INSERT INTO medico (registro_profesional, id_especialidad, id_usuario) VALUES (?, ?, ?)";
        $stmt_medico = $conexion->prepare($sql_medico);
        $stmt_medico->bind_param("sii", $registro_profesional, $id_especialidad, $id_usuario);
        
        if ($stmt_medico->execute()) {
            $id_medico = $conexion->insert_id;
            $stmt_medico->close();
            
            echo json_encode([
                "success" => true,
                "message" => "Médico creado exitosamente",
                "data" => [
                    "id_medico" => $id_medico,
                    "id_usuario" => $id_usuario,
                    "nombre" => $nombre,
                    "correo" => $correo,
                    "registro_profesional" => $registro_profesional,
                    "id_especialidad" => $id_especialidad,
                    "rol" => $rol
                ]
            ]);
        } else {
            throw new Exception("Error al crear médico: " . $stmt_medico->error);
        }
    } else {
        throw new Exception("Error al crear usuario: " . $stmt_usuario->error);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => "Error interno del servidor: " . $e->getMessage()]);
}

$conexion->close();
?>