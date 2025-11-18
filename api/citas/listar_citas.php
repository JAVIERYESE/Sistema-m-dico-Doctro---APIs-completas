<?php
// 📍 docpro/api/citas/listar_citas.php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");

include("../../db/conexion.php");

// Permitir métodos GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(["error" => "Método no permitido. Usa GET"]);
    exit;
}

try {
    // Consulta para obtener todas las citas con información completa
    $sql = "SELECT 
                c.id_cita,
                c.fecha,
                c.hora,
                c.estado,
                p.id_paciente,
                u_paciente.nombre as nombre_paciente,
                m.id_medico, 
                u_medico.nombre as nombre_medico
            FROM cita c
            INNER JOIN paciente p ON c.id_paciente = p.id_paciente
            INNER JOIN usuario u_paciente ON p.id_usuario = u_paciente.id_usuario
            INNER JOIN medico m ON c.id_medico = m.id_medico
            INNER JOIN usuario u_medico ON m.id_usuario = u_medico.id_usuario
            ORDER BY c.fecha DESC, c.hora DESC";

    $resultado = $conexion->query($sql);

    if (!$resultado) {
        throw new Exception("Error en la consulta: " . $conexion->error);
    }

    $citas = [];
    
    if ($resultado->num_rows > 0) {
        while($fila = $resultado->fetch_assoc()) {
            $citas[] = $fila;
        }
    }

    echo json_encode([
        "success" => true,
        "message" => "Citas obtenidas exitosamente",
        "total" => count($citas),
        "data" => $citas
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => "Error interno del servidor: " . $e->getMessage()]);
}

$conexion->close();
?>