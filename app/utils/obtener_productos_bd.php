
<?php

session_start();

require_once "../../config/bd_keys.php";

/*
|--------------------------------------------------------------------------
| FUNCIONES AUXILIARES PARA MYSQLI
|--------------------------------------------------------------------------
*/

// Ejecutar consultas preparadas con parámetros dinámicos
function ejecutarConsulta($stmt, $tipos = "", $parametros = [])
{
    if (!empty($parametros)) {

        $referencias = [];

        foreach ($parametros as $key => &$valor) {
            $referencias[$key] = &$valor;
        }

        array_unshift($referencias, $tipos);

        call_user_func_array(
            [$stmt, 'bind_param'],
            $referencias
        );
    }

    if (!$stmt->execute()) {
        throw new Exception($stmt->error);
    }

    // Devolver el statement sin consumir el resultado
    return $stmt;
}



// Inicializar carrito
if (!isset($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

$mensaje = "";

// Obtener productos activos junto con su categoría
$sql = "
    SELECT
        p.id,
        p.name,
        p.description,
        p.image,
        p.price,
        p.category_id,
        c.name AS category_name
    FROM products p
    INNER JOIN categories c ON p.category_id = c.id
    WHERE p.active = 1
    AND c.active = 1
    ORDER BY c.name ASC, p.name ASC
";

$resultado = $enlace->query($sql);

if (!$resultado) {
    die("Error al consultar productos: " . $enlace->error);
}

$productos = $resultado->fetch_all(MYSQLI_ASSOC);


// Convertir imágenes LONGBLOB a Base64
foreach ($productos as &$producto) {

    if (!empty($producto['image'])) {
        $producto['image'] = 'data:image/jpeg;base64,' . base64_encode($producto['image']);
    } else {
        $producto['image'] = '';
    }
}

unset($producto);


// Agrupar productos por categoría
$productos_por_categoria = [];

foreach ($productos as $producto) {

    $categoria_id = $producto['category_id'];

    if (!isset($productos_por_categoria[$categoria_id])) {
        $productos_por_categoria[$categoria_id] = [
            'nombre' => $producto['category_name'],
            'productos' => []
        ];
    }

    $productos_por_categoria[$categoria_id]['productos'][] = $producto;
}

// Obtener sucursales activas
$sql = "
    SELECT id, name
    FROM locations
    WHERE active = 1
    ORDER BY name ASC
";

$resultado = $enlace->query($sql);

if (!$resultado) {
    die("Error al consultar sucursales: " . $enlace->error);
}

$sucursales = $resultado->fetch_all(MYSQLI_ASSOC);


// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';


    /*
    |--------------------------------------------------------------------------
    | AGREGAR PRODUCTO
    |--------------------------------------------------------------------------
    */

    if ($action === 'agregar') {

        $id = filter_input(
            INPUT_POST,
            'product_id',
            FILTER_VALIDATE_INT
        );

        if ($id) {           
                $stmt = $enlace->prepare("
                    SELECT id
                    FROM products
                    WHERE id = ? AND active = 1
                ");

                ejecutarConsulta($stmt, "i", [$id]);

                $producto = $stmt->get_result()->fetch_assoc();

                if ($producto) {

                    if (isset($_SESSION['carrito'][$id])) {
                        $_SESSION['carrito'][$id]++;
                    } else {
                        $_SESSION['carrito'][$id] = 1;
                    }

                    $mensaje = "Producto agregado al carrito.";

                } else {

                    $mensaje = "El producto no existe o está inactivo.";

                }


        } else {

            $mensaje = "ID de producto inválido.";

        }
    }


    /*
    |--------------------------------------------------------------------------
    | ACTUALIZAR CANTIDAD
    |--------------------------------------------------------------------------
    */

    elseif ($action === 'actualizar') {

        $id = filter_input(
            INPUT_POST,
            'product_id',
            FILTER_VALIDATE_INT
        );

        $cantidad = filter_input(
            INPUT_POST,
            'cantidad',
            FILTER_VALIDATE_INT
        );

        if ($id && isset($_SESSION['carrito'][$id])) {

            if ($cantidad && $cantidad > 0) {

                $_SESSION['carrito'][$id] = $cantidad;

                $mensaje = "Cantidad actualizada.";

            } else {

                unset($_SESSION['carrito'][$id]);

                $mensaje = "Producto eliminado del carrito.";

            }

        }
    }


    /*
    |--------------------------------------------------------------------------
    | ELIMINAR PRODUCTO
    |--------------------------------------------------------------------------
    */

    elseif ($action === 'eliminar') {

        $id = filter_input(
            INPUT_POST,
            'product_id',
            FILTER_VALIDATE_INT
        );

        if ($id) {

            unset($_SESSION['carrito'][$id]);

            $mensaje = "Producto eliminado.";

        }
    }


    /*
    |--------------------------------------------------------------------------
    | VACIAR CARRITO
    |--------------------------------------------------------------------------
    */

    elseif ($action === 'vaciar') {

        $_SESSION['carrito'] = [];

        $mensaje = "Carrito vaciado.";

    }


    /*
    |--------------------------------------------------------------------------
    | CONFIRMAR VENTA
    |--------------------------------------------------------------------------
    */

    elseif ($action === 'vender') {

        $location_id = filter_input(
            INPUT_POST,
            'location_id',
            FILTER_VALIDATE_INT
        );

        $payment_method = $_POST['payment_method'] ?? '';

        $metodos_validos = [
            'CASH',
            'CARD',
            'TRANSFER',
            'OTHER'
        ];


        if (
            !$location_id ||
            !in_array($payment_method, $metodos_validos, true) ||
            empty($_SESSION['carrito'])
        ) {

            $mensaje = "Verifica los datos de la venta.";

        } else {

            $transaccionIniciada = false;

            try {

                // Iniciar transacción
                $enlace->begin_transaction();

                $transaccionIniciada = true;


                // Verificar sucursal
                $stmt = $enlace->prepare("
                    SELECT id
                    FROM locations
                    WHERE id = ? AND active = 1
                ");

                ejecutarConsulta(
                    $stmt,
                    "i",
                    [$location_id]
                );

                if (!$stmt->get_result()->fetch_assoc()) {

                    throw new Exception(
                        "La sucursal no es válida."
                    );

                }


                // Obtener IDs del carrito
                $ids = array_map(
                    'intval',
                    array_keys($_SESSION['carrito'])
                );

                if (empty($ids)) {
                    throw new Exception("El carrito está vacío.");
                }


                // Crear placeholders dinámicos
                $placeholders = implode(
                    ',',
                    array_fill(0, count($ids), '?')
                );


                // Consultar productos actuales
                $sql = "
                    SELECT id, name, price
                    FROM products
                    WHERE id IN ($placeholders)
                    AND active = 1
                    FOR UPDATE
                ";

                $stmt = $enlace->prepare($sql);

                ejecutarConsulta(
                    $stmt,
                    str_repeat("i", count($ids)),
                    $ids
                );

                $productos_venta = $stmt
                    ->get_result()
                    ->fetch_all(MYSQLI_ASSOC);


                // Verificar que todos sigan activos
                if (count($productos_venta) !== count($ids)) {

                    throw new Exception(
                        "Uno o más productos ya no están disponibles."
                    );

                }


                // Calcular subtotal
                $subtotal = 0;

                foreach ($productos_venta as $producto) {

                    $id = (int) $producto['id'];

                    $cantidad = (int) $_SESSION['carrito'][$id];

                    if ($cantidad <= 0) {
                        throw new Exception("Cantidad de producto inválida.");
                    }

                    $subtotal +=
                        (float) $producto['price'] * $cantidad;

                }


                $descuento = 0;

                $total = $subtotal - $descuento;

                if ($total <= 0) {

                    throw new Exception(
                        "El total debe ser mayor que cero."
                    );

                }


                /*
                |--------------------------------------------------------------------------
                | INSERTAR VENTA GENERAL
                |--------------------------------------------------------------------------
                */

                $stmt = $enlace->prepare("
                    INSERT INTO sales (
                        location_id,
                        subtotal,
                        discount,
                        total,
                        status
                    )
                    VALUES (?, ?, ?, ?, 'DRAFT')
                ");

                ejecutarConsulta(
                    $stmt,
                    "iddd",
                    [
                        $location_id,
                        $subtotal,
                        $descuento,
                        $total
                    ]
                );

                // Obtener ID de la venta
                $sale_id = $enlace->insert_id;


                /*
                |--------------------------------------------------------------------------
                | INSERTAR PRODUCTOS DE LA VENTA
                |--------------------------------------------------------------------------
                */

                $stmt = $enlace->prepare("
                    INSERT INTO sale_items (
                        sale_id,
                        product_id,
                        recipe_id,
                        product_name,
                        quantity,
                        unit_price,
                        discount,
                        subtotal,
                        unit_cost_snapshot,
                        total_cost_snapshot
                    )
                    VALUES (?, ?, NULL, ?, ?, ?, 0, ?, 0, 0)
                ");

                foreach ($productos_venta as $producto) {

                    $id = (int) $producto['id'];

                    $cantidad = (int) $_SESSION['carrito'][$id];

                    $nombre = $producto['name'];

                    $precio = (float) $producto['price'];

                    $total_producto = $cantidad * $precio;


                    ejecutarConsulta(
                        $stmt,
                        "iisidd",
                        [
                            $sale_id,
                            $id,
                            $nombre,
                            $cantidad,
                            $precio,
                            $total_producto
                        ]
                    );

                }


                /*
                |--------------------------------------------------------------------------
                | REGISTRAR PAGO
                |--------------------------------------------------------------------------
                */

                $stmt = $enlace->prepare("
                    INSERT INTO sale_payments (
                        sale_id,
                        payment_method,
                        amount
                    )
                    VALUES (?, ?, ?)
                ");

                ejecutarConsulta(
                    $stmt,
                    "isd",
                    [
                        $sale_id,
                        $payment_method,
                        $total
                    ]
                );


                /*
                |--------------------------------------------------------------------------
                | FINALIZAR VENTA
                |--------------------------------------------------------------------------
                */

                $stmt = $enlace->prepare("
                    UPDATE sales
                    SET status = 'COMPLETED'
                    WHERE id = ?
                ");

                ejecutarConsulta(
                    $stmt,
                    "i",
                    [$sale_id]
                );


                // Confirmar transacción
                $enlace->commit();

                $transaccionIniciada = false;


                // Vaciar carrito
                $_SESSION['carrito'] = [];


                // Redireccionar
                header(
                    "Location: ventas.php?venta_exitosa=" . $sale_id
                );

                exit;


            } catch (Throwable $e) {

                if ($transaccionIniciada) {
                    $enlace->rollback();
                }

                $mensaje = "Error al registrar la venta: "
                         . $e->getMessage();

            }

        }

    }


    /*
    |--------------------------------------------------------------------------
    | REDIRECCIÓN PARA EVITAR REENVÍOS
    |--------------------------------------------------------------------------
    */

    header(
        "Location: ventas.php?mensaje=" . urlencode($mensaje)
    );

    exit;

}


/*
|--------------------------------------------------------------------------
| RECUPERAR MENSAJES
|--------------------------------------------------------------------------
*/

if (isset($_GET['mensaje'])) {
    $mensaje = $_GET['mensaje'];
}


/*
|--------------------------------------------------------------------------
| RECUPERAR MENSAJE DE VENTA EXITOSA
|--------------------------------------------------------------------------
*/

if (isset($_GET['venta_exitosa'])) {

    $sale_id = filter_input(
        INPUT_GET,
        'venta_exitosa',
        FILTER_VALIDATE_INT
    );

    if ($sale_id) {
        $mensaje = "Venta #" . $sale_id . " completada correctamente.";
    }

}


/*
|--------------------------------------------------------------------------
| CONSULTAR PRODUCTOS DEL CARRITO
|--------------------------------------------------------------------------
*/

$carrito = [];

$total_carrito = 0;

if (!empty($_SESSION['carrito'])) {

    $ids = array_map(
        'intval',
        array_keys($_SESSION['carrito'])
    );

    $placeholders = implode(
        ',',
        array_fill(0, count($ids), '?')
    );

    $sql = "
        SELECT id, name, price, image
        FROM products
        WHERE id IN ($placeholders)
    ";

    $stmt = $enlace->prepare($sql);

    ejecutarConsulta(
        $stmt,
        str_repeat("i", count($ids)),
        $ids
    );

    $productos_carrito = $stmt
        ->get_result()
        ->fetch_all(MYSQLI_ASSOC);


    foreach ($productos_carrito as $producto) {

        $id = (int) $producto['id'];

        $cantidad = (int) $_SESSION['carrito'][$id];

        $subtotal_producto =
            (float) $producto['price'] * $cantidad;

        $producto['quantity'] = $cantidad;

        $producto['subtotal'] = $subtotal_producto;

        $carrito[] = $producto;

        $total_carrito += $subtotal_producto;

    }

}

?>
