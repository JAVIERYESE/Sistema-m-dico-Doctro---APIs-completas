<?php
// 📍 docpro/api/citas/agendar_cita.php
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

// Campos requeridos para agendar cita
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

// Validar formato de fecha (YYYY-MM-DD)
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
    http_response_code(400);
    echo json_encode(["error" => "Formato de fecha inválido. Use YYYY-MM-DD"]);
    exit;
}

// Validar formato de hora (HH:MM)
if (!preg_match('/^\d{2}:\d{2}$/', $hora)) {
    http_response_code(400);
    echo json_encode(["error" => "Formato de hora inválido. Use HH:MM"]);
    exit;
}

try {
    // Verificar si el paciente existe
    $sql_verificar_paciente = "SELECT id_paciente FROM paciente WHERE id_paciente = ?";
    $stmt_paciente = $conexion->prepare($sql_verificar_paciente);
    $stmt_paciente->bind_param("i", $id_paciente);
    $stmt_paciente->execute();
    $resultado_paciente = $stmt_paciente->get_result();
    
    if ($resultado_paciente->num_rows === 0) {
        http_response_code(404);
        echo json_encode(["error" => "Paciente no encontrado"]);
        $stmt_paciente->close();
        exit;
    }
    $stmt_paciente->close();

    // Verificar si el médico existe
    $sql_verificar_medico = "SELECT id_medico FROM medico WHERE id_medico = ?";
    $stmt_medico = $conexion->prepare($sql_verificar_medico);
    $stmt_medico->bind_param("i", $id_medico);
    $stmt_medico->execute();
    $resultado_medico = $stmt_medico->get_result();
    
    if ($resultado_medico->num_rows === 0) {
        http_response_code(404);
        echo json_encode(["error" => "Médico no encontrado"]);
        $stmt_medico->close();
        exit;
    }
    $stmt_medico->close();

    // Verificar si ya existe una cita a la misma hora con el mismo médico
    $sql_verificar_cita = "SELECT id_cita FROM cita WHERE fecha = ? AND hora = ? AND id_medico = ? AND estado != 'cancelada'";
    $stmt_cita = $conexion->prepare($sql_verificar_cita);
    $stmt_cita->bind_param("ssi", $fecha, $hora, $id_medico);
    $stmt_cita->execute();
    $resultado_cita = $stmt_cita->get_result();
    
    if ($resultado_cita->num_rows > 0) {
        http_response_code(409);
        echo json_encode(["error" => "El médico ya tiene una cita programada para esa fecha y hora"]);
        $stmt_cita->close();
        exit;
    }
    $stmt_cita->close();

    // Insertar nueva cita
    $sql_insertar = "INSERT INTO cita (fecha, hora, id_paciente, id_medico, estado) VALUES (?, ?, ?, ?, ?)";
    $stmt_insertar = $conexion->prepare($sql_insertar);
    $stmt_insertar->bind_param("ssiis", $fecha, $hora, $id_paciente, $id_medico, $estado);
    
    if ($stmt_insertar->execute()) {
        $id_cita = $conexion->insert_id;
        $stmt_insertar->close();
        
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
        throw new Exception("Error al agendar cita: " . $stmt_insertar->error);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => "Error interno del servidor: " . $e->getMessage()]);
}

$conexion->close();
?>