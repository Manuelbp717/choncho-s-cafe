<?php
require_once __DIR__ . '.../bd_keys.php';

// Se asume que $enlace es una conexión mysqli.
//mysqli_set_charset($enlace, "utf8mb4");

// ---------------------------------------------------------
// FUNCIONES AUXILIARES
// ---------------------------------------------------------

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function money($value) {
    return '$' . number_format((float)$value, 2);
}

function fetchOne($enlace, $sql, $start, $end) {
    $stmt = $enlace->prepare($sql);

    if (!$stmt) {
        throw new Exception($enlace->error);
    }

    $stmt->bind_param("ss", $start, $end);
    $stmt->execute();

    $result = $stmt->get_result();
    $data = $result->fetch_assoc();

    $stmt->close();

    return $data ?: [];
}

function fetchAll($enlace, $sql, $start, $end) {
    $stmt = $enlace->prepare($sql);

    if (!$stmt) {
        throw new Exception($enlace->error);
    }

    $stmt->bind_param("ss", $start, $end);
    $stmt->execute();

    $result = $stmt->get_result();
    $data = $result->fetch_all(MYSQLI_ASSOC);

    $stmt->close();

    return $data;
}

// ---------------------------------------------------------
// FILTRO DE FECHAS
// ---------------------------------------------------------

$today = date('Y-m-d');

$startDate = $_GET['inicio'] ?? date('Y-m-01');
$endDate = $_GET['fin'] ?? $today;

function validDate($date) {
    $d = DateTime::createFromFormat('!Y-m-d', $date);

    return $d && $d->format('Y-m-d') === $date;
}

if (
    !validDate($startDate) ||
    !validDate($endDate) ||
    $startDate > $endDate
) {
    $startDate = date('Y-m-01');
    $endDate = $today;
}

// ---------------------------------------------------------
// CONSULTAS
// ---------------------------------------------------------

try {

    // 1. MÉTRICAS GENERALES DE VENTAS

    $metrics = fetchOne(
        $enlace,
        "SELECT
            COUNT(*) AS transactions,
            COALESCE(SUM(total), 0) AS revenue,
            COALESCE(SUM(subtotal), 0) AS subtotal,
            COALESCE(SUM(discount), 0) AS discounts,
            COALESCE(AVG(total), 0) AS average_ticket
        FROM sales
        WHERE status = 'COMPLETED'
          AND sale_date >= ?
          AND sale_date < DATE_ADD(?, INTERVAL 1 DAY)",
        $startDate,
        $endDate
    );

    // 2. INSUMOS CON EXISTENCIAS BAJAS

    $stmt = $enlace->prepare(
        "SELECT COUNT(*) AS low_stock
         FROM v_inventory_status
         WHERE stock_status = 'LOW_STOCK'"
    );

    $stmt->execute();
    $lowStock = $stmt->get_result()->fetch_assoc()['low_stock'] ?? 0;
    $stmt->close();

    // 3. MÉTRICAS DE MERMAS

    $wasteMetrics = fetchOne(
        $enlace,
        "SELECT
            COUNT(*) AS waste_records,
            COALESCE(SUM(ABS(im.quantity)), 0) AS wasted_quantity,
            COALESCE(
                SUM(ABS(im.quantity) * im.unit_cost),
                0
            ) AS waste_cost
        FROM waste_records wr
        INNER JOIN inventory_movements im
            ON im.id = wr.movement_id
        WHERE im.created_at >= ?
          AND im.created_at < DATE_ADD(?, INTERVAL 1 DAY)",
        $startDate,
        $endDate
    );

    // 4. VENTAS RECIENTES

    $sales = fetchAll(
        $enlace,
        "SELECT
            s.id,
            s.sale_date,
            s.subtotal,
            s.discount,
            s.total,
            COUNT(si.id) AS product_lines,
            COALESCE(
                GROUP_CONCAT(
                    CONCAT(si.product_name, ' x', si.quantity)
                    ORDER BY si.id
                    SEPARATOR ', '
                ),
                ''
            ) AS products
        FROM sales s
        LEFT JOIN sale_items si
            ON si.sale_id = s.id
        WHERE s.status = 'COMPLETED'
          AND s.sale_date >= ?
          AND s.sale_date < DATE_ADD(?, INTERVAL 1 DAY)
        GROUP BY
            s.id,
            s.sale_date,
            s.subtotal,
            s.discount,
            s.total
        ORDER BY s.sale_date DESC
        LIMIT 20",
        $startDate,
        $endDate
    );

    // 5. PRODUCTOS MÁS VENDIDOS EN EL PERIODO

    $topProducts = fetchAll(
        $enlace,
        "SELECT
            si.product_id,
            si.product_name,
            SUM(si.quantity) AS units_sold,
            SUM(si.subtotal) AS revenue
        FROM sale_items si
        INNER JOIN sales s
            ON s.id = si.sale_id
        WHERE s.status = 'COMPLETED'
          AND s.sale_date >= ?
          AND s.sale_date < DATE_ADD(?, INTERVAL 1 DAY)
        GROUP BY
            si.product_id,
            si.product_name
        ORDER BY units_sold DESC
        LIMIT 10",
        $startDate,
        $endDate
    );

    // 6. REGISTROS DE MERMAS

    $wastes = fetchAll(
        $enlace,
        "SELECT
            wr.id,
            wr.reason,
            wr.description,
            wr.created_at AS waste_date,
            ii.name AS item_name,
            u.abbreviation AS unit,
            ABS(im.quantity) AS quantity,
            im.unit_cost,
            ABS(im.quantity) * im.unit_cost AS estimated_cost
        FROM waste_records wr
        INNER JOIN inventory_movements im
            ON im.id = wr.movement_id
        INNER JOIN inventory_items ii
            ON ii.id = im.inventory_item_id
        INNER JOIN units u
            ON u.id = ii.base_unit_id
        WHERE im.created_at >= ?
          AND im.created_at < DATE_ADD(?, INTERVAL 1 DAY)
        ORDER BY im.created_at DESC
        LIMIT 30",
        $startDate,
        $endDate
    );

    // 7. VENTAS DIARIAS

    $dailySales = fetchAll(
        $enlace,
        "SELECT
            DATE(sale_date) AS sale_day,
            COUNT(*) AS transactions,
            SUM(total) AS revenue
        FROM sales
        WHERE status = 'COMPLETED'
          AND sale_date >= ?
          AND sale_date < DATE_ADD(?, INTERVAL 1 DAY)
        GROUP BY DATE(sale_date)
        ORDER BY sale_day DESC",
        $startDate,
        $endDate
    );

} catch (Exception $ex) {
    die("Error al consultar el dashboard: " . e($ex->getMessage()));
}

?>
