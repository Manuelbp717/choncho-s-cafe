<?php

require_once "../../config/bd_keys.php";

$sql = "
    SELECT
        inventory_item_id,
        item_name,
        current_stock,
        maximum_stock,
        unit
    FROM v_inventory_status
    WHERE item_name LIKE '%cafe%'
      AND unit = 'g'
    ORDER BY item_name ASC
    LIMIT 1
";

$resultado = $enlace->query($sql);

$cafe = $resultado ? $resultado->fetch_assoc() : null;

if ($cafe) {
    $stock = (float)$cafe['current_stock'];
    $maximo = (float)$cafe['maximum_stock'];

    // Determinar el color según las existencias.
    $color = ($stock <= 25) ? 'stock-bajo' : 'stock-normal';

    // Calcular el porcentaje de la barra.
    $porcentaje = $maximo > 0
        ? min(100, max(0, ($stock / $maximo) * 100))
        : 0;
}
?>