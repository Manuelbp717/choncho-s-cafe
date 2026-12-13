<?php
            include "../../config/bd_keys.php";

            // Consulta excluyendo la columna contraseña
            $consulta = "SELECT id, category_id, name, description, price, active FROM products Order by id";
            $resultado = mysqli_query($enlace, $consulta);

            if (mysqli_num_rows($resultado) > 0) {
                echo '<table class="tabla">';
                echo "<thead>
                    <tr>
                        <th>Matricula</th>
                        <th>Nombre</th>
                        <th>Apellido</th>
                        <th>Turno</th>
                        <th>Rol</th>
                        <th>Opciones</th>
                    </tr>
                    </thead>";

                while ($fila = mysqli_fetch_assoc($resultado)) {
                    echo "<tbody><tr>";
                    echo "<td>" . $fila['name'] . "</td>";
                    echo "<td>" . $fila['description'] . "</td>";
                    echo "<td>" . $fila['price'] .' '. $fila['active'] . "</td>";
                    echo "<td>" . $fila['category_id'] . "</td>";
                    echo "<td>" . $fila['id'] . "</td>";
                    echo "<td>
                        <button class='tbutton' id='der_bt' onclick=\"location.href='modificar_medico.php?editar=" . $fila['name'] . "'\">
                            <img src='../../asset/IMG/edit_icon.png' alt='Editar'>
                        </button>
                        <button class='tbutton' id='der_bt' onclick=\"location.href='../request/reset_password.php?resetear=" . $fila['name'] . "'\">
                            <img src='../../asset/IMG/reset_icon.png' alt='Editar'>
                        </button>
                        <button class='tbutton' id='izq_bt' onclick=\"location.href='../request/eliminar_medico.php?eliminar=" . $fila['name'] . "'\">
                            <img src='../../asset/IMG/delete_icon.png' alt='Eliminar'>
                        </button>
                    </td>";
                    echo "</tr></tbody>";
                }

                echo "</table>";
            } else {
                echo "No se encontraron médicos en la base de datos.";
            }

            mysqli_close($enlace);
            ?>