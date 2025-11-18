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

$required_fields = ['fecha', 'hora', 'id_paciente', 'id_medico'];
foreach ($required_fields as $field) {
    if (!isset($input[$field]) || empty(trim($input[$field]))) {
        http_response_code(400);
        echo json_encode(["error" => "Falta el campo: $field"]);
        exit;
    }
}

$fecha = trim($input['fecha']);
$hora = trim($input['hora']);
$id_paciente = intval($input['id_paciente']);
$id_medico = intval($input['id_medico']);
$estado = 'pendiente';

try {
    // Insertar nueva cita
    $sql = "INSERT INTO cita (fecha, hora, id_paciente, id_medico, estado) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("ssiis", $fecha, $hora, $id_paciente, $id_medico, $estado);
    
    if ($stmt->execute()) {
        $id_cita = $conexion->insert_id;
        $stmt->close();
        
        echo json_encode([
            "success" => true,
            "message" => "Cita agendada exitosamente",
            "data" => [
                "id_cita" => $id_cita,
                "fecha" => $fecha,
                "hora" => $hora,
                "id_paciente" => $id_paciente,
                "id_medico" => $id_medico,
                "estado" => $estado
            ]
        ]);
    } else {
        throw new Exception("Error al agendar cita");
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => "Error interno del servidor"]);
}

$conexion->close();
?>