<?php
require_once "../../config/bd_keys.php";

$consulta = "
    SELECT
        p.id,
        s.name AS supplier_name,
        l.name AS location_name,
        p.purchase_date,
        p.total,
        p.status,
        p.notes

    FROM purchases p

    INNER JOIN suppliers s
        ON p.supplier_id = s.id

    INNER JOIN locations l
        ON p.location_id = l.id

    ORDER BY p.purchase_date DESC
";

$resultado = mysqli_query($enlace, $consulta);

if (!$resultado) {
    die("Error al consultar compras: " . mysqli_error($enlace));
}

if (mysqli_num_rows($resultado) > 0) {

    echo '<table class="tabla">';

    echo "
        <thead>
            <tr>
                <th>Proveedor</th>
                <th>Sucursal</th>
                <th>Fecha</th>
                <th>Total</th>
                <th>Estado</th>
                <th>Opciones</th>
            </tr>
        </thead>
        <tbody>
    ";

    while ($fila = mysqli_fetch_assoc($resultado)) {

        $id = (int)$fila['id'];

        echo "<tr>";

        echo "<td>" . htmlspecialchars($fila['supplier_name']) . "</td>";

        echo "<td>" . htmlspecialchars($fila['location_name']) . "</td>";

        echo "<td>" . htmlspecialchars($fila['purchase_date']) . "</td>";

        echo "<td>$" . number_format((float)$fila['total'], 2) . "</td>";

        echo "<td>" . htmlspecialchars($fila['status']) . "</td>";

        echo "
            <td>
                <button class='tbutton' onclick=\"location.href='detalle_compra.php?id=$id'\">
                    <img src='../../assets/IMG/delete.png' alt='Ver compra'>
                </button>

                <button class='tbutton' onclick=\"location.href='modificar_compra.php?editar=$id'\">
                    <img src='../../assets/IMG/edit.png' alt='Editar'>
                </button>
            </td>
        ";

        echo "</tr>";
    }

    echo "</tbody></table>";

} else {
    echo "No se encontraron compras en la base de datos.";
}

mysqli_free_result($resultado);
?>