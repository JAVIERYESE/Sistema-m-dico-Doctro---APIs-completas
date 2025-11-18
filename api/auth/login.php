<?php
// 📍 login.php VERSIÓN INTELIGENTE
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
include("../../db/conexion.php");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["error" => "Método no permitido. Usa POST"]);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['correo']) || !isset($input['contrasena'])) {
    http_response_code(400);
    echo json_encode(["error" => "Faltan campos: correo y contrasena"]);
    exit;
}

$correo = trim($input['correo']);
$contrasena = $input['contrasena'];

try {
    $sql = "SELECT id_usuario, nombre, correo, contrasena, rol FROM usuario WHERE correo = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("s", $correo);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado->num_rows === 0) {
        http_response_code(401);
        echo json_encode(["error" => "Usuario no encontrado"]);
        exit;
    }

    $usuario = $resultado->fetch_assoc();
    $stmt->close();

    // ✅ VERIFICACIÓN INTELIGENTE
    $login_exitoso = false;
    
    if (strpos($usuario['contrasena'], '$2y$') === 0) {
        // Contraseña ENCRIPTADA
        $login_exitoso = password_verify($contrasena, $usuario['contrasena']);
    } else {
        // Contraseña SIN encriptar
        $login_exitoso = ($contrasena === $usuario['contrasena']);
    }

    if ($login_exitoso) {
        echo json_encode([
            "success" => true,
            "message" => "Login exitoso",
            "data" => [
                "id_usuario" => $usuario['id_usuario'],
                "nombre" => $usuario['nombre'],
                "correo" => $usuario['correo'],
                "rol" => $usuario['rol']
            ]
        ]);
    } else {
        http_response_code(401);
        echo json_encode(["error" => "Contraseña incorrecta"]);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => "Error interno del servidor: " . $e->getMessage()]);
}

$conexion->close();
?>