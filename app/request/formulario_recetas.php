
<?php

require_once '../../config/bd_keys.php';

// Verificar método POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit("Método no permitido.");
}

// Obtener datos
$producto = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);

$ingredientes = $_POST['inventory_item_id'] ?? [];
$cantidades = $_POST['quantity'] ?? [];

// Validaciones iniciales
if (
    !$producto ||
    !is_array($ingredientes) ||
    !is_array($cantidades) ||
    empty($ingredientes) ||
    count($ingredientes) !== count($cantidades)
) {
    exit("Verifica los datos de la receta.");
}

// Validar ingredientes y cantidades
$detalles = [];
$ingredientes_usados = [];

foreach ($ingredientes as $indice => $ingrediente) {

    $id = filter_var($ingrediente, FILTER_VALIDATE_INT);
    $cantidad = $cantidades[$indice] ?? '';

    if (
        !$id ||
        !is_numeric($cantidad) ||
        !is_finite((float)$cantidad) ||
        (float)$cantidad <= 0 ||
        (float)$cantidad > 9999999999.9999
    ) {
        exit("Uno o más ingredientes o cantidades son inválidos.");
    }

    // No permitir ingredientes repetidos
    if (isset($ingredientes_usados[$id])) {
        exit("No puedes agregar dos veces el mismo ingrediente.");
    }

    $ingredientes_usados[$id] = true;

    $detalles[] = [
        'id' => $id,
        'cantidad' => (float)$cantidad
    ];
}


// Iniciar transacción
try {

    $enlace->begin_transaction();

    // Bloquear producto y comprobar que esté activo
    $stmt = $enlace->prepare("
        SELECT id
        FROM products
        WHERE id = ? AND active = 1
        FOR UPDATE
    ");

    $stmt->bind_param("i", $producto);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows === 0) {
        throw new Exception("El producto no existe o está inactivo.");
    }

    $stmt->close();


    // Verificar que todos los ingredientes existan y estén activos
    $stmt = $enlace->prepare("
        SELECT id
        FROM inventory_items
        WHERE id = ? AND active = 1
    ");

    foreach ($detalles as $detalle) {

        $id = $detalle['id'];

        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows === 0) {
            throw new Exception(
                "Uno de los ingredientes no existe o está inactivo."
            );
        }

    }

    $stmt->close();


    // Obtener la última versión de la receta
    $stmt = $enlace->prepare("
        SELECT COALESCE(MAX(version), 0)
        FROM recipes
        WHERE product_id = ?
    ");

    $stmt->bind_param("i", $producto);
    $stmt->execute();
    $stmt->bind_result($ultima_version);
    $stmt->fetch();
    $stmt->close();

    $nueva_version = (int)$ultima_version + 1;


    // Desactivar recetas anteriores
    $stmt = $enlace->prepare("
        UPDATE recipes
        SET active = 0
        WHERE product_id = ?
    ");

    $stmt->bind_param("i", $producto);
    $stmt->execute();
    $stmt->close();


    // Crear nueva receta
    $stmt = $enlace->prepare("
        INSERT INTO recipes (product_id, version, active)
        VALUES (?, ?, 1)
    ");

    $stmt->bind_param(
        "ii",
        $producto,
        $nueva_version
    );

    if (!$stmt->execute()) {
        throw new Exception($stmt->error);
    }

    $recipe_id = $enlace->insert_id;
    $stmt->close();


    // Registrar ingredientes de la receta
    $stmt = $enlace->prepare("
        INSERT INTO recipe_items (
            recipe_id,
            inventory_item_id,
            quantity
        )
        VALUES (?, ?, ?)
    ");

    foreach ($detalles as $detalle) {

        $ingrediente_id = $detalle['id'];
        $cantidad = $detalle['cantidad'];

        $stmt->bind_param(
            "iid",
            $recipe_id,
            $ingrediente_id,
            $cantidad
        );

        if (!$stmt->execute()) {
            throw new Exception($stmt->error);
        }

    }

    $stmt->close();


    // Confirmar transacción
    $enlace->commit();

    echo "<script>
        alert('Receta registrada correctamente. Versión: {$nueva_version}');
        window.location.href = '../pages/inventario.php';
    </script>";

} catch (Throwable $e) {

    $enlace->rollback();

    echo "Error al registrar receta: "
       . htmlspecialchars($e->getMessage());

}

?>
