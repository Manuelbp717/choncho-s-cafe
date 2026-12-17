<?php
require_once "../../config/bd_keys.php";

$consulta = "
    SELECT
        id,
        name,
        phone,
        email,
        address,
        active
    FROM suppliers
    ORDER BY id DESC
";

$resultado = mysqli_query($enlace, $consulta);

if (!$resultado) {
    die("Error al consultar proveedores: " . mysqli_error($enlace));
}

if (mysqli_num_rows($resultado) > 0) {

    echo '<table class="tabla">';

    echo "
        <thead>
            <tr>
                <th>Nombre</th>
                <th>Teléfono</th>
                <th>Correo</th>
                <th>Dirección</th>
                <th>Estado</th>
                <th>Opciones</th>
            </tr>
        </thead>
        <tbody>
    ";

    while ($fila = mysqli_fetch_assoc($resultado)) {

        $id = (int)$fila['id'];

        echo "<tr>";

        echo "<td>" . htmlspecialchars($fila['name']) . "</td>";
        echo "<td>" . htmlspecialchars($fila['phone'] ?? '') . "</td>";
        echo "<td>" . htmlspecialchars($fila['email'] ?? '') . "</td>";
        echo "<td>" . htmlspecialchars($fila['address'] ?? '') . "</td>";

        echo "<td>" . ($fila['active'] ? 'Activo' : 'Inactivo') . "</td>";

        echo "
            <td>
                <button class='tbutton' onclick=\"location.href='modificar_proveedor.php?editar=$id'\">
                    <img src='../../assets/IMG/edit.png' alt='Editar'>
                </button>

                <button class='tbutton' onclick=\"location.href='../request/eliminar_proveedor.php?eliminar=$id'\">
                    <img src='../../assets/IMG/delete.png' alt='Eliminar'>
                </button>
            </td>
        ";

        echo "</tr>";
    }

    echo "</tbody></table>";

} else {
    echo "No se encontraron proveedores en la base de datos.";
}

mysqli_free_result($resultado);
?>