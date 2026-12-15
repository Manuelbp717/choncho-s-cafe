
<?php

require_once '../../config/bd_keys.php';

// Verificar que la petición sea POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit("Método no permitido.");
}

// Obtener datos del formulario
$nombre = trim($_POST['nombre'] ?? '');
$descripcion = trim($_POST['descripcion'] ?? '');
$precio = $_POST['precio'] ?? '';
$categoria = $_POST['category_id'] ?? '';

// Validaciones básicas
if (
    $nombre === '' ||
    $descripcion === '' ||
    $categoria === false ||
    $categoria === null ||
    !is_numeric($precio) ||
    !is_finite((float)$precio) ||
    (float)$precio < 0 ||
    !isset($_FILES['imagen']) ||
    $_FILES['imagen']['error'] !== UPLOAD_ERR_OK
) {
    exit("Verifica los datos del formulario.");
}

// Validar precio máximo DECIMAL(12,2)
if ((float)$precio > 9999999999.99) {
    exit("El precio supera el límite permitido.");
}

// Validar tamaño máximo: 5 MB
$maxSize = 5 * 1024 * 1024;

if ($_FILES['imagen']['size'] > $maxSize) {
    exit("La imagen no debe superar los 5 MB.");
}

// Obtener contenido binario de la imagen
$imagenTmp = $_FILES['imagen']['tmp_name'];

$finfo = new finfo(FILEINFO_MIME_TYPE);
$tipoImagen = $finfo->file($imagenTmp);

// Tipos permitidos
$tiposPermitidos = [
    'image/jpeg',
    'image/png',
    'image/webp',
    'image/gif'
];

if (!in_array($tipoImagen, $tiposPermitidos, true)) {
    exit("Formato de imagen no permitido.");
}

// Verificar que sea una imagen válida
if (getimagesize($imagenTmp) === false) {
    exit("El archivo no es una imagen válida.");
}

$imagen = file_get_contents($imagenTmp);

if ($imagen === false) {
    exit("No se pudo leer la imagen.");
}

// Comprobar que la categoría exista y esté activa
$stmtCategoria = $enlace->prepare(
    "SELECT id FROM categories
     WHERE id = ? AND active = 1"
);

$stmtCategoria->bind_param("i", $categoria);
$stmtCategoria->execute();
$stmtCategoria->store_result();

if ($stmtCategoria->num_rows === 0) {
    exit("La categoría seleccionada no existe o está inactiva.");
}

$stmtCategoria->close();

// Insertar producto
$sql = "INSERT INTO products
        (category_id, name, description, image, price)
        VALUES (?, ?, ?, ?, ?)";

$stmt = $enlace->prepare($sql);

$stmt->bind_param(
    "issbd",
    $categoria,
    $nombre,
    $descripcion,
    $imagenVacia,
    $precio
);

// Enviar imagen binaria al parámetro 4
$imagenVacia = null;

$stmt->send_long_data(3, $imagen);

// Ejecutar inserción
if ($stmt->execute()) {
    echo "<script>
            alert('Venta realizada correctamente');
            window.location.href = '../pages/inventario.php';
            </script>";

} else {

    echo "Error al registrar producto: " . $stmt->error;

}

$stmt->close();
$enlace->close();

?>

