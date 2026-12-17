<?php
require_once "../../config/bd_keys.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    // ==========================================
    // 1. VALIDAR MÉTODO
    // ==========================================

    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        throw new Exception("Método de solicitud no permitido.");
    }

    // ==========================================
    // 2. RECIBIR DATOS DEL FORMULARIO
    // ==========================================

    $proveedor_id = filter_input(INPUT_POST, "proveedor_id", FILTER_VALIDATE_INT);
    $sucursal_id  = filter_input(INPUT_POST, "sucursal_id", FILTER_VALIDATE_INT);

    $fecha_compra = trim($_POST["fecha_compra"] ?? "");
    $estado        = trim($_POST["estado"] ?? "");
    $notas         = trim($_POST["notas"] ?? "");

    $inventarios = $_POST["inventario_id"] ?? [];
    $cantidades  = $_POST["cantidad"] ?? [];
    $costos      = $_POST["costo"] ?? [];

    // ==========================================
    // 3. VALIDACIONES GENERALES
    // ==========================================

    if (!$proveedor_id || !$sucursal_id) {
        throw new Exception("Selecciona un proveedor y una sucursal.");
    }

    if (!in_array($estado, ["DRAFT", "RECEIVED"], true)) {
        throw new Exception("El estado de la compra no es válido.");
    }

    if (
        !is_array($inventarios) ||
        !is_array($cantidades) ||
        !is_array($costos) ||
        count($inventarios) === 0 ||
        count($inventarios) !== count($cantidades) ||
        count($inventarios) !== count($costos)
    ) {
        throw new Exception("Los datos de los insumos están incompletos.");
    }

    // Fecha de compra
    if ($fecha_compra !== "") {

        $fecha = DateTime::createFromFormat(
            "Y-m-d\TH:i",
            $fecha_compra
        );

        if (!$fecha || $fecha->format("Y-m-d\TH:i") !== $fecha_compra) {
            throw new Exception("La fecha de compra no es válida.");
        }

        $fecha_compra = $fecha->format("Y-m-d H:i:s");

    } else {
        $fecha_compra = date("Y-m-d H:i:s");
    }

    // ==========================================
    // 4. VALIDAR PROVEEDOR Y SUCURSAL
    // ==========================================

    $stmt = $enlace->prepare("
        SELECT id
        FROM suppliers
        WHERE id = ? AND active = 1
    ");

    $stmt->bind_param("i", $proveedor_id);
    $stmt->execute();

    if ($stmt->get_result()->num_rows === 0) {
        throw new Exception("El proveedor seleccionado no existe o está inactivo.");
    }

    $stmt->close();

    $stmt = $enlace->prepare("
        SELECT id
        FROM locations
        WHERE id = ? AND active = 1
    ");

    $stmt->bind_param("i", $sucursal_id);
    $stmt->execute();

    if ($stmt->get_result()->num_rows === 0) {
        throw new Exception("La sucursal seleccionada no existe o está inactiva.");
    }

    $stmt->close();

    // ==========================================
    // 5. VALIDAR Y PREPARAR LOS INSUMOS
    // ==========================================

    $detalles = [];
    $total_compra = 0;

    foreach ($inventarios as $i => $inventario_id) {

        $inventario_id = filter_var(
            $inventario_id,
            FILTER_VALIDATE_INT
        );

        $cantidad = filter_var(
            $cantidades[$i] ?? null,
            FILTER_VALIDATE_FLOAT
        );

        $costo = filter_var(
            $costos[$i] ?? null,
            FILTER_VALIDATE_FLOAT
        );

        if (!$inventario_id || $cantidad === false || $costo === false) {
            throw new Exception("Hay datos inválidos en uno de los insumos.");
        }

        if (
            !is_finite((float)$cantidad) ||
            !is_finite((float)$costo) ||
            $cantidad <= 0 ||
            $costo < 0
        ) {
            throw new Exception("Las cantidades y los costos deben ser válidos.");
        }

        if ($cantidad > 99999999999.999 || $costo > 99999999999.9999) {
            throw new Exception("La cantidad o el costo exceden el límite permitido.");
        }

        // Verificar que el insumo exista y esté activo
        $stmt = $enlace->prepare("
            SELECT id
            FROM inventory_items
            WHERE id = ? AND active = 1
        ");

        $stmt->bind_param("i", $inventario_id);
        $stmt->execute();

        if ($stmt->get_result()->num_rows === 0) {
            throw new Exception("Uno de los insumos seleccionados no existe o está inactivo.");
        }

        $stmt->close();

        $subtotal = round($cantidad * $costo, 2);

        $total_compra += $subtotal;

        $detalles[] = [
            "inventario_id" => $inventario_id,
            "cantidad" => $cantidad,
            "costo" => $costo,
            "subtotal" => $subtotal
        ];
    }

    $total_compra = round($total_compra, 2);

    // ==========================================
    // 6. INICIAR TRANSACCIÓN
    // ==========================================

    $enlace->begin_transaction();

    // ==========================================
    // 7. REGISTRAR LA COMPRA
    // ==========================================

    $stmt_compra = $enlace->prepare("
        INSERT INTO purchases (
            supplier_id,
            location_id,
            purchase_date,
            total,
            status,
            notes
        )
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    $stmt_compra->bind_param(
        "iisdss",
        $proveedor_id,
        $sucursal_id,
        $fecha_compra,
        $total_compra,
        $estado,
        $notas
    );

    $stmt_compra->execute();

    $purchase_id = $enlace->insert_id;

    $stmt_compra->close();

    // ==========================================
    // 8. PREPARAR CONSULTAS DE DETALLES
    // ==========================================

    $stmt_detalle = $enlace->prepare("
        INSERT INTO purchase_items (
            purchase_id,
            inventory_item_id,
            quantity_base,
            unit_cost_base,
            subtotal
        )
        VALUES (?, ?, ?, ?, ?)
    ");

    $stmt_movimiento = $enlace->prepare("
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
        VALUES (?, ?, 'PURCHASE', ?, ?, 'PURCHASE', ?, ?)
    ");

    $stmt_inventario = $enlace->prepare("
        SELECT average_cost
        FROM inventory_items
        WHERE id = ?
        FOR UPDATE
    ");

    $stmt_stock = $enlace->prepare("
        SELECT COALESCE(SUM(quantity), 0) AS stock_actual
        FROM inventory_movements
        WHERE inventory_item_id = ?
    ");

    $stmt_actualizar_costo = $enlace->prepare("
        UPDATE inventory_items
        SET average_cost = ?
        WHERE id = ?
    ");

    // ==========================================
    // 9. REGISTRAR DETALLES Y MOVIMIENTOS
    // ==========================================

    foreach ($detalles as $detalle) {

        $inventario_id = $detalle["inventario_id"];
        $cantidad      = $detalle["cantidad"];
        $costo         = $detalle["costo"];
        $subtotal      = $detalle["subtotal"];

        // Guardar detalle de compra
        $stmt_detalle->bind_param(
            "iiddd",
            $purchase_id,
            $inventario_id,
            $cantidad,
            $costo,
            $subtotal
        );

        $stmt_detalle->execute();

        // Solo modificar inventario si la compra fue recibida
        if ($estado === "RECEIVED") {

            // Obtener costo promedio anterior y bloquear el insumo
            $stmt_inventario->bind_param("i", $inventario_id);
            $stmt_inventario->execute();

            $resultado = $stmt_inventario->get_result();
            $insumo = $resultado->fetch_assoc();

            if (!$insumo) {
                throw new Exception("No se pudo consultar el costo del insumo.");
            }

            $costo_anterior = (float)$insumo["average_cost"];

            // Obtener stock actual considerando todas las sucursales
            $stmt_stock->bind_param("i", $inventario_id);
            $stmt_stock->execute();

            $resultado_stock = $stmt_stock->get_result();
            $fila_stock = $resultado_stock->fetch_assoc();

            $stock_anterior = (float)$fila_stock["stock_actual"];

            // Calcular nuevo costo promedio ponderado
            if ($stock_anterior <= 0) {

                $nuevo_costo = $costo;

            } else {

                $stock_nuevo = $stock_anterior + $cantidad;

                $nuevo_costo = (
                    ($stock_anterior * $costo_anterior) +
                    ($cantidad * $costo)
                ) / $stock_nuevo;
            }

            $nuevo_costo = round($nuevo_costo, 4);

            // Actualizar costo promedio del insumo
            $stmt_actualizar_costo->bind_param(
                "di",
                $nuevo_costo,
                $inventario_id
            );

            $stmt_actualizar_costo->execute();

            // Registrar entrada al inventario
            $referencia = "Compra #" . $purchase_id;

            $stmt_movimiento->bind_param(
                "iiddis",
                $inventario_id,
                $sucursal_id,
                $cantidad,
                $costo,
                $purchase_id,
                $referencia
            );

            $stmt_movimiento->execute();
        }
    }

    // ==========================================
    // 10. CERRAR CONSULTAS
    // ==========================================

    $stmt_detalle->close();
    $stmt_movimiento->close();
    $stmt_inventario->close();
    $stmt_stock->close();
    $stmt_actualizar_costo->close();

    // ==========================================
    // 11. CONFIRMAR TRANSACCIÓN
    // ==========================================

    $enlace->commit();

    echo "
        <script>
            alert('Compra registrada correctamente.');
            window.location.href = '../pages/inventario.php';
        </script>
    ";

} catch (Throwable $e) {

    if (isset($enlace) && $enlace->connect_errno === 0) {
        try {
            $enlace->rollback();
        } catch (Throwable $rollbackError) {
            // No hacer nada si no existe una transacción activa.
        }
    }

    error_log("Error al registrar compra: " . $e->getMessage());

    echo "
        <script>
            alert(" . json_encode(
                "Error al registrar la compra: " . $e->getMessage(),
                JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
            ) . ");
            history.back();
        </script>
    ";
}
?>
