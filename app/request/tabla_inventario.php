<?php
require_once "../../config/bd_keys.php";

$consulta = "
    SELECT
        inventory_item_id,
        item_name,
        unit,
        location_name,
        current_stock,
        minimum_stock,
        maximum_stock,
        average_cost,
        estimated_stock_value,
        remaining_percentage,
        stock_status
    FROM v_inventory_status
    ORDER BY item_name ASC
";

$resultado = mysqli_query($enlace, $consulta);

if (!$resultado) {
    die("Error al consultar inventario: " . mysqli_error($enlace));
}

if (mysqli_num_rows($resultado) > 0) {

    echo '<table class="tabla">';

    echo "
        <thead>
            <tr>
                <th>Insumo</th>
                <th>Sucursal</th>
                <th>Existencia</th>
                <th>Stock mínimo</th>
                <th>Stock máximo</th>
                <th>Unidad</th>
                <th>Costo promedio</th>
                <th>Valor inventario</th>
                <th>Restante</th>
                <th>Estado</th>
                <th>Opciones</th>
            </tr>
        </thead>
        <tbody>
    ";

    while ($fila = mysqli_fetch_assoc($resultado)) {

        $id = (int)$fila['inventory_item_id'];

        echo "<tr>";

        echo "<td>" . htmlspecialchars($fila['item_name']) . "</td>";

        echo "<td>" . htmlspecialchars($fila['location_name']) . "</td>";

        echo "<td>" . number_format((float)$fila['current_stock'], 3) . "</td>";

        echo "<td>" . number_format((float)$fila['minimum_stock'], 3) . "</td>";

        echo "<td>" .
            ($fila['maximum_stock'] !== null
                ? number_format((float)$fila['maximum_stock'], 3)
                : 'Sin límite')
            . "</td>";

        echo "<td>" . htmlspecialchars($fila['unit']) . "</td>";

        echo "<td>$" . number_format((float)$fila['average_cost'], 4) . "</td>";

        echo "<td>$" . number_format((float)$fila['estimated_stock_value'], 2) . "</td>";

        echo "<td>" .
            ($fila['remaining_percentage'] !== null
                ? number_format((float)$fila['remaining_percentage'], 2) . '%'
                : 'N/A')
            . "</td>";

        echo "<td>" . htmlspecialchars($fila['stock_status']) . "</td>";

        echo "
            <td>
                <button class='tbutton'
                    onclick=\"location.href='modificar_insumo.php?editar=$id'\">
                    <img src='../../assets/IMG/edit.png' alt='Editar'>
                </button>

                <button class='tbutton'
                    onclick=\"location.href='detalle_inventario.php?id=$id'\">
                    <img src='../../assets/IMG/delete.png' alt='Ver'>
                </button>
            </td>
        ";

        echo "</tr>";
    }

    echo "</tbody></table>";

} else {
    echo "No hay insumos registrados en el inventario.";
}

mysqli_free_result($resultado);
?>