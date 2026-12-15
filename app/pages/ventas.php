<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../../assets/CSS/menubar.css">
    <link rel="stylesheet" href="../../assets/CSS/tarjetas.css">
    <link rel="stylesheet" href="../../assets/CSS/carrito.css">
    <title>Document</title>
</head>
<body>
    <header>
        <?php
        include "../utils/menu.php"    
        ?>
    </header>
    <main>
        <?php
        include "../utils/obtener_productos_bd.php"
    ?>

    <?php if ($mensaje): ?>

        <p>
            <?= htmlspecialchars($mensaje) ?>
        </p>

    <?php endif; ?>


    <?php if (isset($_GET['venta_exitosa'])): ?>

        <h3>
            Venta registrada correctamente.
            Folio: <?= (int) $_GET['venta_exitosa'] ?>
        </h3>

    <?php endif; ?>


    <div class="contenedor">

        <!-- PRODUCTOS -->

        <div class="productos">

            <h2>Productos disponibles</h2>
            
            <?php foreach ($productos_por_categoria as $categoria): ?>

                <div class="seleccion">

                    <div class="titulo">
                        <h2>
                            <?= htmlspecialchars($categoria['nombre']) ?>
                        </h2>
                    </div>


                    <ul>

                        <?php foreach ($categoria['productos'] as $producto): ?>

                            <li>

                                <div class="card">

                                    <div class="card2">

                                        <form method="POST">

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="agregar"
                                            >

                                            <input
                                                type="hidden"
                                                name="product_id"
                                                value="<?= (int)$producto['id'] ?>"
                                            >

                                            <button type="submit" class="img">
                                                <img src="<?= htmlspecialchars($producto['image']) ?>" alt="<?= htmlspecialchars($producto['name']) ?>">
                                            </button>

                                        </form>
                       <!--                 <br>
                                        <p>
                                            $<?= number_format((float)$producto['price'], 2) ?>
                                        </p>
                        -->
                                    </div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <br>
                </div>
            <?php endforeach; ?>
            
        </div>


        <!-- CARRITO -->

        <div class="carrito">

            <h2>Carrito de compras</h2>

            <?php if (empty($carrito)): ?>

                <p>El carrito está vacío.</p>

            <?php else: ?>

                <ul>

                    <?php foreach ($carrito as $item): ?>

                        <li class="producto">

                            <h3>
                                <?= htmlspecialchars($item['name']) ?>
                            </h3>

                            <p>
                                Precio:
                                $<?= number_format($item['price'], 2) ?>
                            </p>

                            <p>
                                Subtotal:
                                $<?= number_format($item['subtotal'], 2) ?>
                            </p>


                            <!-- ACTUALIZAR CANTIDAD -->

                            <form method="POST">

                                <input
                                    type="hidden"
                                    name="action"
                                    value="actualizar"
                                >

                                <input
                                    type="hidden"
                                    name="product_id"
                                    value="<?= $item['id'] ?>"
                                >

                                <input
                                    type="number"
                                    name="cantidad"
                                    min="0"
                                    value="<?= $item['quantity'] ?>"
                                    class="element"
                                    >

                                <button type="submit" class="element">
                                    Actualizar
                                </button>

                            </form>


                            <!-- ELIMINAR PRODUCTO -->

                            <form method="POST">

                                <input
                                    type="hidden"
                                    name="action"
                                    value="eliminar"
                                >

                                <input
                                    type="hidden"
                                    name="product_id"
                                    value="<?= $item['id'] ?>"
                                >

                                <button type="submit" class="element">
                                    Eliminar
                                </button>

                            </form>

                        </li>

                    <?php endforeach; ?>

                </ul>


                <h3>
                    Total:
                    $<?= number_format($total_carrito, 2) ?>
                </h3>


                <!-- VACIAR CARRITO -->

                <form method="POST">

                    <input
                        type="hidden"
                        name="action"
                        value="vaciar"
                    >

                    <button type="submit" class="element"> 
                        Vaciar carrito
                    </button>

                </form>


                <!-- CONFIRMAR VENTA -->

                <h2>Finalizar venta</h2>

                <form method="POST">

                    <input
                        type="hidden"
                        name="action"
                        value="vender"
                    >


                    <label>Sucursal:</label>

                    <select name="location_id" required class="element">

                        <option value="">
                            Selecciona una sucursal
                        </option>

                        <?php foreach ($sucursales as $sucursal): ?>

                            <option value="<?= $sucursal['id'] ?>">

                                <?= htmlspecialchars($sucursal['name']) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>


                    <br><br>

                    <label>Método de pago:</label>

                    <select name="payment_method" required class="element">

                        <option value="CASH">Efectivo</option>

                        <option value="CARD">Tarjeta</option>

                        <option value="TRANSFER">Transferencia</option>

                        <option value="OTHER">Otro</option>

                    </select>


                    <br><br>

                    <button type="submit" class="element">
                        Confirmar venta
                    </button>

                </form>

            <?php endif; ?>

        </div>

    </div>

    </main>

</body>
</html>