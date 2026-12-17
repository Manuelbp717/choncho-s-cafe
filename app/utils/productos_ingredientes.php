<?php
                require_once "../../config/bd_keys.php";

                // Obtener productos activos
                $sql_productos = "
                    SELECT id, name
                    FROM products
                    WHERE active = 1
                    ORDER BY name ASC
                ";

                $resultado_productos = $enlace->query($sql_productos);

                if (!$resultado_productos) {
                    die("Error al consultar productos: " . $enlace->error);
                }

                $productos = $resultado_productos->fetch_all(MYSQLI_ASSOC);


                // Obtener ingredientes activos y sus unidades
                $sql_ingredientes = "
                    SELECT
                        i.id,
                        i.name,
                        u.abbreviation AS unidad
                    FROM inventory_items i
                    INNER JOIN units u ON i.base_unit_id = u.id
                    WHERE i.active = 1
                    ORDER BY i.name ASC
                ";

                $resultado_ingredientes = $enlace->query($sql_ingredientes);

                if (!$resultado_ingredientes) {
                    die("Error al consultar ingredientes: " . $enlace->error);
                }

                $ingredientes = $resultado_ingredientes->fetch_all(MYSQLI_ASSOC);
                ?>