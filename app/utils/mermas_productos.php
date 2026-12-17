<?php
require_once "../../config/bd_keys.php";

// Obtener la sucursal activa.
$ubicacion = $enlace->query("
    SELECT id
    FROM locations
    WHERE active = 1
    ORDER BY id ASC
    LIMIT 1
");

$location = $ubicacion->fetch_assoc();

if (!$location) {
    die("No hay una sucursal activa registrada.");
}

$location_id = (int)$location['id'];

// Consultar insumos activos y sus existencias.
$sql = "
    SELECT
        ii.id,
        ii.name,
        u.abbreviation AS unidad,
        COALESCE(v.current_stock, 0) AS stock
    FROM inventory_items ii

    INNER JOIN units u
        ON u.id = ii.base_unit_id

    LEFT JOIN v_inventory_stock v
        ON v.inventory_item_id = ii.id
        AND v.location_id = ?

    WHERE ii.active = 1
    ORDER BY ii.name ASC
";

$stmt = $enlace->prepare($sql);
$stmt->bind_param("i", $location_id);
$stmt->execute();

$insumos = $stmt->get_result();
?>