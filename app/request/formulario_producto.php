<?php
include "../../config/bd_keys.php";

// Activar modo de excepciones en MySQLi
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $usuario = $_POST['usuario'];
    $password = password_hash($_POST['usuario'], PASSWORD_DEFAULT);
    $nombre = $_POST['nombre'];
    $primer_apellido = $_POST['primer_apellido'];
    $segundo_apellido = $_POST['segundo_apellido'];
    $turno = $_POST['turno'];
    $rol = $_POST['rol'];

    $sql = "INSERT INTO `products`(`id`, `category_id`, `name`, `description`, `image`, `price`, `active`, `created_at`, `updated_at`) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $enlace->prepare($sql);
    $stmt->bind_param("sssssss", $usuario, $password, $nombre, $primer_apellido, $segundo_apellido, $turno, $rol);

    try {
        if ($stmt->execute()) {
            echo "<script>
            alert('Médico registrado exitosamente.');
            window.location.href = '../pages/doctores.php';
            </script>";
        }
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1062) { // Código de error para entrada duplicada
            echo "<script>
            alert('El usuario ya existe. Intenta con otro.');
            window.location.href = '../pages/doctores.php';
            </script>";
        } else {
            echo "<script>
            alert('Error al registrar médico: " . addslashes($e->getMessage()) . "');
            window.location.href = '../pages/doctores.php';
            </script>";
        }
    }

    $stmt->close();
    $enlace->close();
}
?>

 ('[value-1]','[value-2]','[value-3]','[value-4]','[value-5]','[value-6]','[value-7]','[value-8]','[value-9]')
