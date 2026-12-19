<?php
            include "../../config/bd_keys.php";

            // Consulta excluyendo la columna contraseña
            $consulta = "SELECT id, category_id, name, description, price, active FROM products WHERE active = 1 Order by id";
            $resultado = mysqli_query($enlace, $consulta);

            if (mysqli_num_rows($resultado) > 0) {
                echo '<table class="tabla">';
                echo "<thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Descripcion</th>
                        <th>Precio</th>
                        <th>Categoria</th>
                        <th>Opciones</th>
                    </tr>
                    </thead>";

                while ($fila = mysqli_fetch_assoc($resultado)) {
                    echo "<tbody><tr>";
                    echo "<td>" . $fila['name'] . "</td>";
                    echo "<td>" . $fila['description'] . "</td>";
                    echo "<td>" . $fila['price'] .' '. $fila['active'] . "</td>";
                    echo "<td>" . $fila['category_id'] . "</td>";
                    echo "<td>
                        <a class='tbutton' id='der_bt' href='../updates/modificar_producto.php?editar=" . (int)$fila['id'] . "'>
                            <img src='../../assets/IMG/edit.png' alt='Editar'>
                        </a>

                        <a class='tbutton' id='izq_bt' href='../updates/eliminar_producto.php?eliminar=" . (int)$fila['id'] . "'>
                            <img src='../../assets/IMG/delete.png' alt='Eliminar'>
                        </a>
                    </td>";
                    echo "</tr></tbody>";
                }

                echo "</table>";
            } else {
                echo "No se encontraron productos en la base de datos.";
            }

            ?>