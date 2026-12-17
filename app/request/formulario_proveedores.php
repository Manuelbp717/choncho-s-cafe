
<?php

require_once '../../config/bd_keys.php';

// Verificar método POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit("Método no permitido.");
}

// Obtener datos
$nombre = trim($_POST['nombre'] ?? '');
$telefono = trim($_POST['telefono_proveedor'] ?? '');
$correo = trim($_POST['correo'] ?? '');
$direccion = trim($_POST['direccion'] ?? '');


// Validaciones
if (
    $nombre === '' ||
    strlen($nombre) > 120 ||
    strlen($telefono) > 30 ||
    strlen($correo) > 120 ||
    strlen($direccion) > 255
) {
    exit("Verifica los datos del proveedor.");
}

if ($correo !== '' && !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    exit("El correo electrónico no es válido.");
}


// Convertir campos vacíos a NULL
$telefono = ($telefono !== '') ? $telefono : null;
$correo = ($correo !== '') ? $correo : null;
$direccion = ($direccion !== '') ? $direccion : null;


// Insertar proveedor
$sql = "
    INSERT INTO suppliers (
        name,
        phone,
        email,
        address
    )
    VALUES (?, ?, ?, ?)
";

$stmt = $enlace->prepare($sql);

if (!$stmt) {
    exit("Error al preparar la consulta: " . $enlace->error);
}

$stmt->bind_param(
    "ssss",
    $nombre,
    $telefono,
    $correo,
    $direccion
);


if ($stmt->execute()) {

    $stmt->close();

    echo "<script>
        alert('Proveedor registrado correctamente.');
        window.location.href = '../pages/inventario.php';
    </script>";

} else {

    echo "Error al registrar proveedor: "
       . htmlspecialchars($stmt->error);

    $stmt->close();

}

?>
