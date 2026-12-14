<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../../assets/CSS/menubar.css">
    <link rel="stylesheet" href="../../assets/CSS/metricas.css">
    <title>Metricas</title>
</head>
<body>
    <?php
        include "../utils/menu.php";
        include "../../config/consulta_metricas.php";   
    ?>
    <br>
    <div class="container">
        <div class="fechas_metricas">
            <h2> Resumen del periodo: <strong><?= e($startDate) ?></strong> al <strong><?= e($endDate) ?></strong></h2>

            <!-- FILTROS -->
            <form method="GET" class="filters">

                    <div>
                        <label for="inicio">Fecha inicial</label>
                        <input
                            type="date"
                            id="inicio"
                            name="inicio"
                            value="<?= e($startDate) ?>"
                            required
                        >
                    </div>

                    <div>
                        <label for="fin">Fecha final</label>
                        <input
                            type="date"
                            id="fin"
                            name="fin"
                            value="<?= e($endDate) ?>"
                            required
                        >
                    </div>

                    <button type="submit">Consultar</button>

            </form>
        </div>
        <br>
        <div class="metricas_diarias">
            <h2>Métricas generales</h2>
            <div class="metrics">

                    <div class="card">
                        <p>Ventas totales</p>
                        <strong><?= money($metrics['revenue']) ?></strong>
                    </div>

                    <div class="card">
                        <p>Número de ventas</p>
                        <strong><?= number_format($metrics['transactions']) ?></strong>
                    </div>

                    <div class="card">
                        <p>Ticket promedio</p>
                        <strong><?= money($metrics['average_ticket']) ?></strong>
                    </div>

                    <div class="card">
                        <p>Descuentos</p>
                        <strong><?= money($metrics['discounts']) ?></strong>
                    </div>

                    <div class="card">
                        <p>Insumos con stock bajo</p>
                        <strong><?= number_format($lowStock) ?></strong>
                    </div>

                    <div class="card">
                        <p>Costo estimado de mermas</p>
                        <strong><?= money($wasteMetrics['waste_cost']) ?></strong>
                    </div>

                    <div class="card">
                        <p>Registros de mermas</p>
                        <strong><?= number_format($wasteMetrics['waste_records']) ?></strong>
                    </div>

            </div>
        </div>
        <!-- PRODUCTOS MÁS VENDIDOS -->
            <div class="section">

                    <h2>Productos más vendidos</h2>

                    <table>
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th>Unidades vendidas</th>
                                <th>Ingresos</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (empty($topProducts)): ?>

                            <tr>
                                <td colspan="3" class="empty">
                                    No hay ventas en este periodo.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($topProducts as $product): ?>

                                <tr>
                                    <td><?= e($product['product_name']) ?></td>
                                    <td><?= number_format($product['units_sold']) ?></td>
                                    <td><?= money($product['revenue']) ?></td>
                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                        </tbody>
                    </table>

            </div>

            <!-- VENTAS DIARIAS -->
            <div class="section">

                    <h2>Ventas por día</h2>

                    <table>
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Transacciones</th>
                                <th>Ingresos</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (empty($dailySales)): ?>

                            <tr>
                                <td colspan="3" class="empty">
                                    No hay ventas registradas.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($dailySales as $day): ?>

                                <tr>
                                    <td><?= e($day['sale_day']) ?></td>
                                    <td><?= number_format($day['transactions']) ?></td>
                                    <td><?= money($day['revenue']) ?></td>
                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                        </tbody>
                    </table>

            </div>

            <!-- HISTORIAL DE VENTAS -->
            <div class="section">

                    <h2>Ventas recientes</h2>

                    <table>
                        <thead>
                            <tr>
                                <th>Folio</th>
                                <th>Fecha</th>
                                <th>Productos</th>
                                <th>Subtotal</th>
                                <th>Descuento</th>
                                <th>Total</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (empty($sales)): ?>

                            <tr>
                                <td colspan="6" class="empty">
                                    No hay ventas registradas.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($sales as $sale): ?>

                                <tr>
                                    <td>#<?= e($sale['id']) ?></td>

                                    <td>
                                        <?= e($sale['sale_date']) ?>
                                    </td>

                                    <td>
                                        <?= e($sale['products']) ?>
                                    </td>

                                    <td><?= money($sale['subtotal']) ?></td>

                                    <td><?= money($sale['discount']) ?></td>

                                    <td><strong><?= money($sale['total']) ?></strong></td>
                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                        </tbody>
                    </table>

            </div>

            <!-- MERMAS -->
            <div class="section">

                    <h2>Registro de mermas</h2>

                    <p>
                        Cantidad total desperdiciada:
                        <strong><?= number_format((float)$wasteMetrics['wasted_quantity'], 3) ?></strong>
                    </p>

                    <table>
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Insumo</th>
                                <th>Cantidad</th>
                                <th>Motivo</th>
                                <th>Descripción</th>
                                <th>Costo estimado</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (empty($wastes)): ?>

                            <tr>
                                <td colspan="6" class="empty">
                                    No hay mermas registradas en este periodo.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($wastes as $waste): ?>

                                <tr>
                                    <td><?= e($waste['waste_date']) ?></td>

                                    <td><?= e($waste['item_name']) ?></td>

                                    <td>
                                        <?= number_format((float)$waste['quantity'], 3) ?>
                                        <?= e($waste['unit']) ?>
                                    </td>

                                    <td>
                                        <span class="badge">
                                            <?= e($waste['reason']) ?>
                                        </span>
                                    </td>

                                    <td><?= e($waste['description']) ?></td>

                                    <td><?= money($waste['estimated_cost']) ?></td>
                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                        </tbody>
                    </table>

            </div>
    </div>
                              
</body>
</html>