
<?php

require_once "../../config/bd_keys.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit("Método no permitido.");
}

// Obtener datos del formulario.
$inventory_item_id = (int)($_POST['inventory_item_id'] ?? 0);
$location_id = (int)($_POST['location_id'] ?? 0);
$cantidad = (float)($_POST['cantidad'] ?? 0);
$motivo = $_POST['motivo'] ?? '';
$descripcion = trim($_POST['descripcion'] ?? '');

$motivos_validos = [
    'EXPIRED',
    'DAMAGED',
    'PREPARATION_ERROR',
    'SPILL',
    'OTHER'
];

if (
    $inventory_item_id <= 0 ||
    $location_id <= 0 ||
    $cantidad <= 0 ||
    !in_array($motivo, $motivos_validos, true)
) {
    exit("Datos de la merma no válidos.");
}

try {

    $enlace->begin_transaction();

    // Verificar y bloquear el insumo.
    $sql = "
        SELECT average_cost
        FROM inventory_items
        WHERE id = ?
        AND active = 1
        FOR UPDATE
    ";

    $stmt = $enlace->prepare($sql);
    $stmt->bind_param("i", $inventory_item_id);
    $stmt->execute();

    $insumo = $stmt->get_result()->fetch_assoc();

    if (!$insumo) {
        throw new Exception("El insumo no existe o está inactivo.");
    }

    // Verificar que la sucursal esté activa.
    $sql = "
        SELECT id
        FROM locations
        WHERE id = ?
        AND active = 1
    ";

    $stmt = $enlace->prepare($sql);
    $stmt->bind_param("i", $location_id);
    $stmt->execute();

    if (!$stmt->get_result()->fetch_assoc()) {
        throw new Exception("La sucursal no es válida.");
    }

    // Consultar existencias reales.
    $sql = "
        SELECT COALESCE(SUM(quantity), 0) AS stock
        FROM inventory_movements
        WHERE inventory_item_id = ?
        AND location_id = ?
    ";

    $stmt = $enlace->prepare($sql);
    $stmt->bind_param("ii", $inventory_item_id, $location_id);
    $stmt->execute();

    $stock = (float)$stmt->get_result()->fetch_assoc()['stock'];

    if ($cantidad > $stock) {
        throw new Exception(
            "Existencias insuficientes. Disponible: " . $stock
        );
    }

    $costo = (float)$insumo['average_cost'];

    // Registrar salida de inventario.
    $sql = "
        INSERT INTO inventory_movements (
            inventory_item_id,
            location_id,
            movement_type,
            quantity,
            unit_cost,
            reference_type,
            notes
        )
        VALUES (?, ?, 'WASTE', ?, ?, 'WASTE', ?)
    ";

    $cantidad_negativa = -$cantidad;

    $stmt = $enlace->prepare($sql);

    $stmt->bind_param(
        "iidds",
        $inventory_item_id,
        $location_id,
        $cantidad_negativa,
        $costo,
        $descripcion
    );

    $stmt->execute();

    $movement_id = $enlace->insert_id;

    // Registrar los detalles de la merma.
    $sql = "
        INSERT INTO waste_records (
            movement_id,
            reason,
            description
        )
        VALUES (?, ?, ?)
    ";

    $stmt = $enlace->prepare($sql);

    $stmt->bind_param(
        "iss",
        $movement_id,
        $motivo,
        $descripcion
    );

    $stmt->execute();

    // Confirmar ambas operaciones.
    $enlace->commit();

    echo "<script>
        alert('Merma registrada correctamente.');
        window.location.href = '../pages/inventario.php';
    </script>";

} catch (Throwable $e) {

    $enlace->rollback();

    echo "Error al registrar la merma: "
        . htmlspecialchars($e->getMessage());

}
