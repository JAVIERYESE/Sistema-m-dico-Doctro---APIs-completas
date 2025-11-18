<?php
// 📍 docpro/api/pacientes/listar_pacientes.php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");

include("../../db/conexion.php");

// Permitir métodos GET y POST
if ($_SERVER['REQUEST_METHOD'] !== 'GET' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["error" => "Método no permitido. Usa GET o POST"]);
    exit;
}

try {
    // Consulta para obtener todos los pacientes con sus datos completos
    $sql = "SELECT 
                p.id_paciente,
                p.numero_documento,
                p.fecha_nacimiento,
                u.id_usuario,
                u.nombre,
                u.correo,
                u.rol
            FROM paciente p
            INNER JOIN usuario u ON p.id_usuario = u.id_usuario
            ORDER BY u.nombre";

    $resultado = $conexion->query($sql);

    if (!$resultado) {
        throw new Exception("Error en la consulta: " . $conexion->error);
    }

    $pacientes = [];
    
    if ($resultado->num_rows > 0) {
        while($fila = $resultado->fetch_assoc()) {
            $pacientes[] = $fila;
        }
    }

    echo json_encode([
        "success" => true,
        "message" => "Pacientes obtenidos exitosamente",
        "total" => count($pacientes),
        "data" => $pacientes
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => "Error interno del servidor: " . $e->getMessage()]);
}

$conexion->close();
?>