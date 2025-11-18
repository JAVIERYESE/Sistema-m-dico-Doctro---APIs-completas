<?php
// crearUsuario.php
header("Content-Type: application/json; charset=UTF-8");

// Ruta absoluta segura (usa tu ruta si es distinta)
include(__DIR__ . "/../../db/conexion.php");

// Leer body JSON
$input = json_decode(file_get_contents('php://input'), true);

// Validaciones básicas
if (!isset($input['nombre']) || !isset($input['correo']) || !isset($input['contrasena']) || !isset($input['rol'])) {
    http_response_code(400);
    echo json_encode(["error" => "Faltan campos requeridos: nombre, correo, contrasena, rol."]);
    exit;
}

$nombre = trim($input['nombre']);
$correo = trim($input['correo']);
$contrasena = $input['contrasena'];
$rol = $input['rol'];

// Validar formato simple de correo
if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(["error" => "Correo inválido."]);
    exit;
}

// Validar rol permitido
$roles_permitidos = ['paciente','medico','administrador'];
if (!in_array($rol, $roles_permitidos)) {
    http_response_code(400);
    echo json_encode(["error" => "Rol inválido. Debe ser 'paciente','medico' o 'administrador'."]);
    exit;
}

// Verificar si correo ya existe
$stmt = $conexion->prepare("SELECT id_usuario FROM usuario WHERE correo = ?");
$stmt->bind_param("s", $correo);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    http_response_code(409); // Conflict
    echo json_encode(["error" => "El correo ya está registrado."]);
    $stmt->close();
    exit;
}
$stmt->close();

// Hashear la contraseña(incriptada)
$hash = password_hash($contrasena, PASSWORD_DEFAULT);

// Insertar nuevo usuario
$stmt = $conexion->prepare("INSERT INTO usuario (nombre, correo, contrasena, rol) VALUES (?, ?, ?, ?)");
$stmt->bind_param("ssss", $nombre, $correo, $hash, $rol);
if ($stmt->execute()) {
    $id = $stmt->insert_id;
    http_response_code(201); // Created
    echo json_encode(["message" => "Usuario creado correctamente.", "id_usuario" => $id]);
} else {
    http_response_code(500);
    echo json_encode(["error" => "Error al crear usuario."]);
}
$stmt->close();
$conexion->close();
?>
