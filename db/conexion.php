<?php
$conexion = new mysqli("localhost", "root", "", "citas_medicas");
if ($conexion->connect_error) {
    http_response_code(500);
    die(json_encode(["error" => "Conexión fallida"]));
}
$conexion->set_charset("utf8");
?>