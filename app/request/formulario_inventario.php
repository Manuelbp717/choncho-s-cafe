
<?php

require_once '../../config/bd_keys.php';

// Verificar que la petición sea POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit("Método no permitido.");
}


// Obtener datos del formulario
$nombre = trim($_POST['nombre'] ?? '');
$unidad_id = filter_input(
    INPUT_POST,
    'unidad_id',
    FILTER_VALIDATE_INT
);

$stock_minimo = $_POST['stock_minimo'] ?? '';
$stock_maximo = $_POST['stock_maximo'] ?? '';


// Validar nombre
if ($nombre === '') {
    exit("El nombre del insumo es obligatorio.");
}

// Validar unidad
if ($unidad_id === false || $unidad_id === null || $unidad_id <= 0) {
    exit("Selecciona una unidad válida.");
}


// Validar stock mínimo
if (
    $stock_minimo === '' ||
    !is_numeric($stock_minimo) ||
    !is_finite((float)$stock_minimo) ||
    (float)$stock_minimo < 0
) {
    exit("El stock mínimo no es válido.");
}


// Validar stock máximo (opcional)
if ($stock_maximo !== '') {

    if (
        !is_numeric($stock_maximo) ||
        !is_finite((float)$stock_maximo) ||
        (float)$stock_maximo < 0
    ) {
        exit("El stock máximo no es válido.");
    }

    if ((float)$stock_maximo < (float)$stock_minimo) {
        exit("El stock máximo no puede ser menor que el mínimo.");
    }

} else {

    $stock_maximo = null;

}


// Validar límites DECIMAL(14,3)
$limite = 99999999999.999;

if (
    (float)$stock_minimo > $limite ||
    ($stock_maximo !== null && (float)$stock_maximo > $limite)
) {
    exit("Las cantidades superan el límite permitido.");
}


// Comprobar que la unidad exista
$stmtUnidad = $enlace->prepare("
    SELECT id
    FROM units
    WHERE id = ?
");

$stmtUnidad->bind_param("i", $unidad_id);
$stmtUnidad->execute();
$stmtUnidad->store_result();

if ($stmtUnidad->num_rows === 0) {
    $stmtUnidad->close();
    exit("La unidad seleccionada no existe.");
}

$stmtUnidad->close();


// Comprobar que no exista otro insumo con el mismo nombre
$stmtNombre = $enlace->prepare("
    SELECT id
    FROM inventory_items
    WHERE name = ?
    LIMIT 1
");

$stmtNombre->bind_param("s", $nombre);
$stmtNombre->execute();
$stmtNombre->store_result();

if ($stmtNombre->num_rows > 0) {
    $stmtNombre->close();
    exit("Ya existe un insumo con ese nombre.");
}

$stmtNombre->close();


// Registrar insumo
$sql = "
    INSERT INTO inventory_items (
        name,
        base_unit_id,
        minimum_stock,
        maximum_stock,
        average_cost,
        active
    )
    VALUES (?, ?, ?, ?, 0, 1)
";

$stmt = $enlace->prepare($sql);

$stmt->bind_param(
    "sidd",
    $nombre,
    $unidad_id,
    $stock_minimo,
    $stock_maximo
);


// Ejecutar inserción
if ($stmt->execute()) {

    echo "<script>
        alert('Insumo registrado correctamente.');
        window.location.href = '../pages/inventario.php';
    </script>";

} else {

    echo "Error al registrar el insumo: " . $stmt->error;

}

$stmt->close();

?>
