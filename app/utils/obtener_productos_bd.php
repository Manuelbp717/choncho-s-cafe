
<?php
session_start();

require_once "../../config/bd_keys.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// ==========================================
// FUNCIONES AUXILIARES MYSQLI
// ==========================================

function ejecutarConsulta($stmt, $tipos = "", $parametros = [])
{
    if (!empty($parametros)) {
        $referencias = [];

        foreach ($parametros as $key => &$valor) {
            $referencias[$key] = &$valor;
        }

        array_unshift($referencias, $tipos);

        call_user_func_array(
            [$stmt, "bind_param"],
            $referencias
        );
    }

    $stmt->execute();

    return $stmt;
}

// Inicializar carrito
if (!isset($_SESSION["carrito"])) {
    $_SESSION["carrito"] = [];
}

$mensaje = "";

// ==========================================
// CONSULTAR PRODUCTOS ACTIVOS
// ==========================================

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

$productos = $resultado->fetch_all(MYSQLI_ASSOC);

// Convertir imágenes LONGBLOB a Base64
foreach ($productos as &$producto) {
    if (!empty($producto["image"])) {
        $producto["image"] =
            "data:image/jpeg;base64," .
            base64_encode($producto["image"]);
    } else {
        $producto["image"] = "";
    }
}

unset($producto);

// Agrupar productos por categoría
$productos_por_categoria = [];

foreach ($productos as $producto) {
    $categoria_id = $producto["category_id"];

    if (!isset($productos_por_categoria[$categoria_id])) {
        $productos_por_categoria[$categoria_id] = [
            "nombre" => $producto["category_name"],
            "productos" => []
        ];
    }

    $productos_por_categoria[$categoria_id]["productos"][] = $producto;
}

// ==========================================
// CONSULTAR SUCURSALES ACTIVAS
// ==========================================

$resultado = $enlace->query("
    SELECT id, name
    FROM locations
    WHERE active = 1
    ORDER BY name ASC
");

$sucursales = $resultado->fetch_all(MYSQLI_ASSOC);

// ==========================================
// PROCESAR FORMULARIOS
// ==========================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action = $_POST["action"] ?? "";

    // ======================================
    // AGREGAR PRODUCTO
    // ======================================

    if ($action === "agregar") {

        $id = filter_input(
            INPUT_POST,
            "product_id",
            FILTER_VALIDATE_INT
        );

        if (!$id || $id <= 0) {
            $mensaje = "ID de producto inválido.";
        } else {

            $stmt = $enlace->prepare("
                SELECT id
                FROM products
                WHERE id = ? AND active = 1
            ");

            ejecutarConsulta($stmt, "i", [$id]);

            $producto = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($producto) {

                if (isset($_SESSION["carrito"][$id])) {
                    $_SESSION["carrito"][$id]++;
                } else {
                    $_SESSION["carrito"][$id] = 1;
                }

                $mensaje = "Producto agregado al carrito.";

            } else {
                $mensaje = "El producto no existe o está inactivo.";
            }
        }
    }

    // ======================================
    // ACTUALIZAR CANTIDAD
    // ======================================

    elseif ($action === "actualizar") {

        $id = filter_input(
            INPUT_POST,
            "product_id",
            FILTER_VALIDATE_INT
        );

        $cantidad = filter_input(
            INPUT_POST,
            "cantidad",
            FILTER_VALIDATE_INT
        );

        if ($id && isset($_SESSION["carrito"][$id])) {

            if ($cantidad !== false && $cantidad !== null && $cantidad > 0) {
                $_SESSION["carrito"][$id] = $cantidad;
                $mensaje = "Cantidad actualizada.";
            } else {
                unset($_SESSION["carrito"][$id]);
                $mensaje = "Producto eliminado del carrito.";
            }
        }
    }

    // ======================================
    // ELIMINAR PRODUCTO
    // ======================================

    elseif ($action === "eliminar") {

        $id = filter_input(
            INPUT_POST,
            "product_id",
            FILTER_VALIDATE_INT
        );

        if ($id) {
            unset($_SESSION["carrito"][$id]);
            $mensaje = "Producto eliminado.";
        }
    }

    // ======================================
    // VACIAR CARRITO
    // ======================================

    elseif ($action === "vaciar") {

        $_SESSION["carrito"] = [];
        $mensaje = "Carrito vaciado.";
    }

    // ======================================
    // CONFIRMAR VENTA
    // ======================================

    elseif ($action === "vender") {

        $location_id = filter_input(
            INPUT_POST,
            "location_id",
            FILTER_VALIDATE_INT
        );

        $payment_method = $_POST["payment_method"] ?? "";

        $metodos_validos = [
            "CASH",
            "CARD",
            "TRANSFER",
            "OTHER"
        ];

        if (
            !$location_id ||
            !in_array($payment_method, $metodos_validos, true) ||
            empty($_SESSION["carrito"])
        ) {
            $mensaje = "Verifica los datos de la venta y el carrito.";

        } else {

            try {

                // ==================================
                // INICIAR TRANSACCIÓN
                // ==================================

                $enlace->begin_transaction();

                // ==================================
                // 1. VALIDAR SUCURSAL
                // ==================================

                $stmt = $enlace->prepare("
                    SELECT id
                    FROM locations
                    WHERE id = ? AND active = 1
                ");

                ejecutarConsulta($stmt, "i", [$location_id]);

                $sucursal = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$sucursal) {
                    throw new Exception("La sucursal no es válida.");
                }

                // ==================================
                // 2. OBTENER PRODUCTOS DEL CARRITO
                // ==================================

                $ids = [];

                foreach ($_SESSION["carrito"] as $id => $cantidad) {

                    $id = filter_var($id, FILTER_VALIDATE_INT);
                    $cantidad = filter_var($cantidad, FILTER_VALIDATE_INT);

                    if (!$id || !$cantidad || $cantidad <= 0) {
                        throw new Exception("El carrito contiene cantidades inválidas.");
                    }

                    $ids[] = $id;
                }

                $ids = array_values(array_unique($ids));

                if (empty($ids)) {
                    throw new Exception("El carrito está vacío.");
                }

                sort($ids);

                $placeholders = implode(
                    ",",
                    array_fill(0, count($ids), "?")
                );

                $stmt = $enlace->prepare("
                    SELECT id, name, price
                    FROM products
                    WHERE id IN ($placeholders)
                      AND active = 1
                    ORDER BY id
                    FOR UPDATE
                ");

                ejecutarConsulta(
                    $stmt,
                    str_repeat("i", count($ids)),
                    $ids
                );

                $productos_venta = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                $stmt->close();

                if (count($productos_venta) !== count($ids)) {
                    throw new Exception(
                        "Uno o más productos ya no están disponibles."
                    );
                }

                // ==================================
                // 3. CONSULTAR RECETAS ACTIVAS
                // ==================================

                $stmt = $enlace->prepare("
                    SELECT
                        r.id AS recipe_id,
                        r.product_id,
                        ri.inventory_item_id,
                        ri.quantity
                    FROM recipes r
                    INNER JOIN recipe_items ri
                        ON ri.recipe_id = r.id
                    WHERE r.active = 1
                      AND r.product_id IN ($placeholders)
                    ORDER BY r.product_id, ri.inventory_item_id
                ");

                ejecutarConsulta(
                    $stmt,
                    str_repeat("i", count($ids)),
                    $ids
                );

                $ingredientes_recetas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                $stmt->close();

                if (empty($ingredientes_recetas)) {
                    throw new Exception(
                        "Los productos no tienen recetas activas registradas."
                    );
                }

                // ==================================
                // 4. ORGANIZAR RECETAS
                // ==================================

                $recetas = [];
                $ingredientes_ids = [];

                foreach ($ingredientes_recetas as $ingrediente) {

                    $product_id = (int)$ingrediente["product_id"];
                    $inventory_id = (int)$ingrediente["inventory_item_id"];

                    if (!isset($recetas[$product_id])) {
                        $recetas[$product_id] = [
                            "recipe_id" => (int)$ingrediente["recipe_id"],
                            "unit_cost" => 0,
                            "ingredients" => []
                        ];
                    }

                    $recetas[$product_id]["ingredients"][] = [
                        "inventory_item_id" => $inventory_id,
                        "quantity" => (float)$ingrediente["quantity"]
                    ];

                    $ingredientes_ids[$inventory_id] = $inventory_id;
                }

                // Verificar que cada producto tenga receta
                foreach ($productos_venta as $producto) {

                    $product_id = (int)$producto["id"];

                    if (
                        !isset($recetas[$product_id]) ||
                        empty($recetas[$product_id]["ingredients"])
                    ) {
                        throw new Exception(
                            "El producto {$producto["name"]} no tiene una receta activa."
                        );
                    }
                }

                // ==================================
                // 5. BLOQUEAR INSUMOS
                // ==================================

                $ingredientes_ids = array_values($ingredientes_ids);
                sort($ingredientes_ids);

                $placeholders_inv = implode(
                    ",",
                    array_fill(0, count($ingredientes_ids), "?")
                );

                $stmt = $enlace->prepare("
                    SELECT
                        id,
                        name,
                        average_cost,
                        active
                    FROM inventory_items
                    WHERE id IN ($placeholders_inv)
                    ORDER BY id
                    FOR UPDATE
                ");

                ejecutarConsulta(
                    $stmt,
                    str_repeat("i", count($ingredientes_ids)),
                    $ingredientes_ids
                );

                $inventario = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                $stmt->close();

                if (count($inventario) !== count($ingredientes_ids)) {
                    throw new Exception(
                        "Uno o más ingredientes no existen en el inventario."
                    );
                }

                $inventario_map = [];

                foreach ($inventario as $item) {

                    if (!(bool)$item["active"]) {
                        throw new Exception(
                            "El ingrediente {$item["name"]} está inactivo."
                        );
                    }

                    $inventario_map[(int)$item["id"]] = $item;
                }

                // ==================================
                // 6. CONSULTAR EXISTENCIAS
                // ==================================

                $sql_stock = "
                    SELECT
                        inventory_item_id,
                        COALESCE(SUM(quantity), 0) AS current_stock
                    FROM inventory_movements
                    WHERE location_id = ?
                      AND inventory_item_id IN ($placeholders_inv)
                    GROUP BY inventory_item_id
                ";

                $stmt = $enlace->prepare($sql_stock);

                $parametros_stock = array_merge(
                    [$location_id],
                    $ingredientes_ids
                );

                ejecutarConsulta(
                    $stmt,
                    "i" . str_repeat("i", count($ingredientes_ids)),
                    $parametros_stock
                );

                $filas_stock = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                $stmt->close();

                $existencias = [];

                foreach ($filas_stock as $stock) {
                    $existencias[(int)$stock["inventory_item_id"]] =
                        (float)$stock["current_stock"];
                }

                // ==================================
                // 7. CALCULAR VENTA Y CONSUMO
                // ==================================

                $consumo_total = [];
                $subtotal = 0;

                foreach ($productos_venta as $producto) {

                    $product_id = (int)$producto["id"];
                    $cantidad_producto = (int)$_SESSION["carrito"][$product_id];

                    $precio = (float)$producto["price"];

                    if ($precio < 0) {
                        throw new Exception("El precio de un producto no es válido.");
                    }

                    $subtotal += $precio * $cantidad_producto;

                    $costo_unitario = 0;

                    foreach ($recetas[$product_id]["ingredients"] as $ingrediente) {

                        $inventory_id = $ingrediente["inventory_item_id"];
                        $cantidad_receta = $ingrediente["quantity"];

                        if (
                            !is_finite($cantidad_receta) ||
                            $cantidad_receta <= 0
                        ) {
                            throw new Exception(
                                "Una receta contiene una cantidad de ingrediente inválida."
                            );
                        }

                        $costo_ingrediente =
                            (float)$inventario_map[$inventory_id]["average_cost"];

                        $costo_unitario +=
                            $cantidad_receta * $costo_ingrediente;

                        $consumo = $cantidad_receta * $cantidad_producto;

                        if (!isset($consumo_total[$inventory_id])) {
                            $consumo_total[$inventory_id] = 0;
                        }

                        $consumo_total[$inventory_id] += $consumo;
                    }

                    $recetas[$product_id]["unit_cost"] =
                        round($costo_unitario, 4);
                }

                $subtotal = round($subtotal, 2);
                $descuento = 0;
                $total = round($subtotal - $descuento, 2);

                if ($total <= 0) {
                    throw new Exception("El total de la venta no es válido.");
                }

                // ==================================
                // 8. VALIDAR EXISTENCIAS
                // ==================================

                foreach ($consumo_total as $inventory_id => $cantidad_usada) {

                    $stock_actual = $existencias[$inventory_id] ?? 0;
                    $cantidad_usada = round($cantidad_usada, 4);

                    if ($stock_actual + 0.00005 < $cantidad_usada) {

                        $nombre = $inventario_map[$inventory_id]["name"];

                        throw new Exception(
                            "Inventario insuficiente de {$nombre}. " .
                            "Existencia: {$stock_actual}. " .
                            "Necesario: {$cantidad_usada}."
                        );
                    }
                }

                // ==================================
                // 9. REGISTRAR VENTA
                // ==================================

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
                    [$location_id, $subtotal, $descuento, $total]
                );

                $sale_id = $enlace->insert_id;
                $stmt->close();

                // ==================================
                // 10. REGISTRAR PRODUCTOS VENDIDOS
                // ==================================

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
                    VALUES (?, ?, ?, ?, ?, ?, 0, ?, ?, ?)
                ");

                foreach ($productos_venta as $producto) {

                    $product_id = (int)$producto["id"];
                    $cantidad = (int)$_SESSION["carrito"][$product_id];
                    $precio = (float)$producto["price"];

                    $subtotal_producto = round($precio * $cantidad, 2);

                    $recipe_id = $recetas[$product_id]["recipe_id"];
                    $costo_unitario = $recetas[$product_id]["unit_cost"];
                    $costo_total = round($costo_unitario * $cantidad, 2);

                    ejecutarConsulta(
                        $stmt,
                        "iiisidddd",
                        [
                            $sale_id,
                            $product_id,
                            $recipe_id,
                            $producto["name"],
                            $cantidad,
                            $precio,
                            $subtotal_producto,
                            $costo_unitario,
                            $costo_total
                        ]
                    );
                }

                $stmt->close();

                // ==================================
                // 11. DESCONTAR INGREDIENTES
                // ==================================

                $stmt = $enlace->prepare("
                    INSERT INTO inventory_movements (
                        inventory_item_id,
                        location_id,
                        movement_type,
                        quantity,
                        unit_cost,
                        reference_type,
                        reference_id,
                        notes
                    )
                    VALUES (?, ?, 'SALE', ?, ?, 'SALE', ?, ?)
                ");

                foreach ($consumo_total as $inventory_id => $cantidad_usada) {

                    $cantidad_salida = -round($cantidad_usada, 4);

                    $costo_unitario =
                        (float)$inventario_map[$inventory_id]["average_cost"];

                    $nombre = $inventario_map[$inventory_id]["name"];

                    $nota = "Consumo por venta #{$sale_id}: {$nombre}";

                    ejecutarConsulta(
                        $stmt,
                        "iiddis",
                        [
                            $inventory_id,
                            $location_id,
                            $cantidad_salida,
                            $costo_unitario,
                            $sale_id,
                            $nota
                        ]
                    );
                }

                $stmt->close();

                // ==================================
                // 12. REGISTRAR PAGO
                // ==================================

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
                    [$sale_id, $payment_method, $total]
                );

                $stmt->close();

                // ==================================
                // 13. FINALIZAR VENTA
                // ==================================

                $stmt = $enlace->prepare("
                    UPDATE sales
                    SET status = 'COMPLETED'
                    WHERE id = ?
                ");

                ejecutarConsulta($stmt, "i", [$sale_id]);
                $stmt->close();

                // ==================================
                // 14. CONFIRMAR TRANSACCIÓN
                // ==================================

                $enlace->commit();

                $_SESSION["carrito"] = [];

                header(
                    "Location: ventas.php?venta_exitosa=" . $sale_id
                );

                exit;

            } catch (Throwable $e) {

                $enlace->rollback();

                error_log(
                    "Error al registrar venta: " . $e->getMessage()
                );

                $mensaje = "Error al registrar la venta: " . $e->getMessage();
            }
        }
    }

    // ======================================
    // REDIRECCIÓN PARA EVITAR REENVÍOS
    // ======================================

    if ($action !== "vender" || $mensaje !== "") {

        header(
            "Location: ventas.php?mensaje=" . urlencode($mensaje)
        );

        exit;
    }
}

// ==========================================
// RECUPERAR MENSAJES
// ==========================================

if (isset($_GET["mensaje"])) {
    $mensaje = $_GET["mensaje"];
}

if (isset($_GET["venta_exitosa"])) {

    $sale_id = filter_input(
        INPUT_GET,
        "venta_exitosa",
        FILTER_VALIDATE_INT
    );

    if ($sale_id) {
        $mensaje = "Venta #" . $sale_id . " completada correctamente.";
    }
}

// ==========================================
// CONSULTAR PRODUCTOS DEL CARRITO
// ==========================================

$carrito = [];
$total_carrito = 0;

if (!empty($_SESSION["carrito"])) {

    $ids = array_map(
        "intval",
        array_keys($_SESSION["carrito"])
    );

    $placeholders = implode(
        ",",
        array_fill(0, count($ids), "?")
    );

    $stmt = $enlace->prepare("
        SELECT id, name, price, image
        FROM products
        WHERE id IN ($placeholders)
    ");

    ejecutarConsulta(
        $stmt,
        str_repeat("i", count($ids)),
        $ids
    );

    $productos_carrito = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    foreach ($productos_carrito as $producto) {

        $id = (int)$producto["id"];
        $cantidad = (int)$_SESSION["carrito"][$id];

        $subtotal_producto =
            (float)$producto["price"] * $cantidad;

        $producto["quantity"] = $cantidad;
        $producto["subtotal"] = $subtotal_producto;

        if (!empty($producto["image"])) {
            $producto["image"] =
                "data:image/jpeg;base64," .
                base64_encode($producto["image"]);
        } else {
            $producto["image"] = "";
        }

        $carrito[] = $producto;
        $total_carrito += $subtotal_producto;
    }
}

$total_carrito = round($total_carrito, 2);

?>
