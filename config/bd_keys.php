<?php
$host = "localhost";
$usuario = "root";
$contrasena = "";
$base_datos = "chonchos_coffee_bar";

// Crear conexión
$enlace = new mysqli($host, $usuario, $contrasena, $base_datos);

// Verificar conexión
if ($enlace->connect_error) {
    die("Error de conexión: " . $enlace->connect_error);
}

$enlace->set_charset("utf8mb4");

if (!$enlace->query(
    "SET collation_connection = 'utf8mb4_unicode_ci'"
)) {
    die("Error al configurar la conexión: " . $enlace->error);
}