<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../../assets/CSS/menubar.css">
    <link rel="stylesheet" href="../../assets/CSS/dashboard.css">
    <title>Document</title>
</head>
<body>
    <?php
        include "../utils/menu.php"    
    ?>
    <br>
    <div class="dashboard">
        <div class="menu">
            <div class="card">
            <ul class="list">
                <li>
                    <button type="button" class="element" data-target="Productos">Productos</button>
                </li>
                <li>
                    <button type="button" class="element" data-target="Inventario">Inventario</button>
                </li>
                <li>
                    <button type="button" class="element" data-target="Proveedores">Proveedores</button>
                </li>         
                <li>
                    <button type="button" class="element" data-target="Materiales">Materiales</button>
                </li>
                <li>
                    <button type="button" class="element" data-target="Eliminados">Eliminados</button>
                </li> 
            </ul>
            </div>
        </div>
        <div class="seleccion">
            <div id="Productos" class="contenido">
                <div class="formulario">
                     <form action="../request/formulario_producto.php" method="post" enctype="multipart/form-data">
                        <input placeholder="Nombre del producto" class="input" require type="text" name="nombre" id="nombre">
                        
                        <input placeholder="Descripción" class="input" require type="text" name="descripcion" id="descripcion">
                        
                        <input placeholder="Precio" class="input" require type="text" name="precio" id="precio">

                        <?php
                        include "../utils/categoriaa.php";
                        ?>
                        <br><br><br>
                        <label for="imagen" class="input label">
                            <span class="label">Seleccionar imagen</span>
                            <input  require type="file" accept="image/jpeg,image/png,image/webp,image/gif" name="imagen" id="imagen" style="display: none;">
                        </label>
                        <br><br>
                        <button id="envio_datos" type="submit" class="login-button"> Registra Producto</button>
                    </form>
                </div>
                <br><br>
                <div class="tabla">
                    <?php
                        include "../request/tabla_productos.php"
                    ?>
                </div>
            </div>
            <div id="Inventario" class="contenido">
                <p>pene</p>
            </div>
            <div id="Proveedores" class="contenido">
                <div class="formulario">
                    <form action="../request/formulario_proveedor.php" method="post">

                        <input
                            placeholder="Nombre del proveedor"
                            class="input"
                            required
                            type="text"
                            name="nombre"
                            id="nombre_proveedor"
                        >

                        <input
                            placeholder="Teléfono"
                            class="input"
                            type="tel"
                            name="telefono"
                            id="telefono_proveedor"
                        >

                        <input
                            placeholder="Correo electrónico"
                            class="input"
                            type="email"
                            name="correo"
                            id="correo_proveedor"
                        >

                        <input
                            placeholder="Dirección"
                            class="input"
                            type="text"
                            name="direccion"
                            id="direccion_proveedor"
                        >

                        <br><br><br>

                        <button id="envio_datos" type="submit" class="login-button">
                            Registrar proveedor
                        </button>

                    </form>
                </div>

                <br><br>

                <div class="tabla">
                    <?php
                        include "../request/tabla_proveedores.php";
                    ?>
                </div>
            </div>
            <div id="Materiales" class="contenido">
                <div class="formulario">
                    <form action="../request/formulario_inventario.php" method="post">

                        <input
                            placeholder="Nombre del insumo"
                            class="input"
                            required
                            type="text"
                            name="nombre"
                            id="nombre_insumo"
                        >

                        <?php
                            include "../utils/unidades.php";
                        ?>

                        <input
                            placeholder="Stock mínimo"
                            class="input"
                            required
                            type="number"
                            name="stock_minimo"
                            id="stock_minimo"
                            min="0"
                            step="0.001"
                            value="0"
                        >

                        <input
                            placeholder="Stock máximo (opcional)"
                            class="input"
                            type="number"
                            name="stock_maximo"
                            id="stock_maximo"
                            min="0"
                            step="0.001"
                        >

                        <br><br><br>

                        <button id="envio_datos" type="submit" class="login-button">
                            Registrar insumo
                        </button>

                    </form>
                </div>

                <br><br>

                <div class="tabla">
                    <?php
                        include "../request/tabla_inventario.php";
                    ?>
                </div>
            </div>
            <div id="Eliminados" class="contenido">
                <div class="formulario">
                    <form action="../request/formulario_compra.php" method="post" id="form_compra">

                        <!-- PROVEEDOR -->
                        <?php
                            include "../utils/proveedores_select.php";
                        ?>

                        <!-- SUCURSAL -->
                        <?php
                            include "../utils/sucursales_select.php";
                        ?>

                        <!-- FECHA DE COMPRA -->
                        <label for="fecha_compra" class="input label">
                            <span class="label">Fecha de compra</span>
                            <input
                                type="datetime-local"
                                name="fecha_compra"
                                id="fecha_compra"
                                class="input"
                            >
                        </label>

                        <br><br>

                        <!-- ESTADO DE LA COMPRA -->
                        <select name="estado" id="estado_compra" class="input" required>
                            <option value="DRAFT">Compra pendiente de recibir</option>
                            <option value="RECEIVED">Compra recibida</option>
                        </select>

                        <br><br>

                        <!-- PRODUCTOS DEL INVENTARIO -->
                        <div id="lista_insumos">

                            <div class="item_compra">

                                <?php
                                    include "../utils/inventario_select.php";
                                ?>

                                <input
                                    placeholder="Cantidad"
                                    class="input cantidad_compra"
                                    required
                                    type="number"
                                    name="cantidad[]"
                                    min="0.001"
                                    step="0.001"
                                >

                                <input
                                    placeholder="Costo por unidad"
                                    class="input costo_compra"
                                    required
                                    type="number"
                                    name="costo[]"
                                    min="0"
                                    step="0.0001"
                                >

                                <input
                                    placeholder="Subtotal"
                                    class="input subtotal_compra"
                                    type="number"
                                    readonly
                                >

                                <button
                                    type="button"
                                    class="login-button eliminar_insumo"
                                >
                                    Eliminar
                                </button>

                            </div>

                        </div>

                        <br>

                        <button
                            type="button"
                            class="login-button"
                            id="agregar_insumo"
                        >
                            Agregar otro insumo
                        </button>

                        <br><br>

                        <!-- TOTAL -->
                        <input
                            type="number"
                            placeholder="Total de la compra"
                            class="input"
                            id="total_compra"
                            readonly
                        >

                        <!-- OBSERVACIONES -->
                        <textarea
                            placeholder="Observaciones de la compra"
                            class="input"
                            name="notas"
                            id="notas_compra"
                            rows="3"
                        ></textarea>

                        <br><br><br>

                        <button
                            id="envio_datos"
                            type="submit"
                            class="login-button"
                        >
                            Registrar compra
                        </button>

                    </form>

                </div>
                
                <br><br>

                <div class="tabla">
                    <?php
                        include "../request/tabla_compras.php";
                    ?>
                </div>
            </div>
        </div>
    </div>
    <script src="../../assets/JavaScript/seleccion_dashboard.js"></script>
    <script src="../../assets/JavaScript/calculo_insumos.js"></script>
</body>
</html>