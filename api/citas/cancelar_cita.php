<?php
// 📍 docpro/api/citas/cancelar_cita.php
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

// Campo requerido: id_cita
if (!isset($input['id_cita']) || empty(trim($input['id_cita']))) {
    http_response_code(400);
    echo json_encode(["error" => "Falta el campo: id_cita"]);
    exit;
}

$id_cita = intval($input['id_cita']);

try {
    // Verificar si la cita existe
    $sql_verificar = "SELECT id_cita, estado FROM cita WHERE id_cita = ?";
    $stmt_verificar = $conexion->prepare($sql_verificar);
    $stmt_verificar->bind_param("i", $id_cita);
    $stmt_verificar->execute();
    $resultado_verificar = $stmt_verificar->get_result();
    
    if ($resultado_verificar->num_rows === 0) {
        http_response_code(404);
        echo json_encode(["error" => "Cita no encontrada"]);
        $stmt_verificar->close();
        exit;
    }
    
    $cita = $resultado_verificar->fetch_assoc();
    $stmt_verificar->close();
    
    // Verificar si la cita ya está cancelada
    if ($cita['estado'] === 'cancelada') {
        http_response_code(400);
        echo json_encode(["error" => "La cita ya está cancelada"]);
        exit;
    }

    // Actualizar estado a cancelada
    $sql_actualizar = "UPDATE cita SET estado = 'cancelada' WHERE id_cita = ?";
    $stmt_actualizar = $conexion->prepare($sql_actualizar);
    $stmt_actualizar->bind_param("i", $id_cita);
    
    if ($stmt_actualizar->execute()) {
        $stmt_actualizar->close();
        
        echo json_encode([
            "success" => true,
            "message" => "Cita cancelada exitosamente",
            "data" => [
                "id_cita" => $id_cita,
                "estado" => "cancelada"
            ]
        ]);
    } else {
        throw new Exception("Error al cancelar cita");
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => "Error interno del servidor"]);
}

$conexion->close();
?>