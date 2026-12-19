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
                    <li><a class="element" href="#Productos">Productos</a></li>
                    <li><a class="element" href="#Proveedores">Proveedores</a></li>
                    <li><a class="element" href="#Materiales">Materiales</a></li>
                    <li><a class="element" href="#Inventario">Compras</a></li>
                    <li><a class="element" href="#Recetas">Recetas</a></li>
                    <li><a class="element" href="#Mermas">Mermas</a></li>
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
                            <span id="texto_imagen" class="label">
                                Seleccionar imagen
                            </span>
                            <input  require type="file" 
                            accept="image/jpeg,image/png,image/webp,image/gif" 
                            name="imagen" id="imagen" style="display: none;">
                        </label>
                        <script>
                            document.getElementById('imagen').addEventListener('change', function() {

                            const texto = document.getElementById('texto_imagen');

                            if (this.files.length > 0) {
                                texto.textContent = "Archivo cargado: " + this.files[0].name;
                            } else {
                                texto.textContent = "Seleccionar imagen nueva";
                            }

                        });
                        </script>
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
            <div id="Proveedores" class="contenido">
                <div class="formulario">
                    <form action="../request/formulario_proveedores.php" method="post">

                        <input placeholder="Nombre del proveedor" class="input" required type="text" name="nombre" id="nombre_proveedor">

                        <input placeholder="Teléfono" class="input" type="tel" name="telefono" id="telefono_proveedor">

                        <input placeholder="Correo electrónico" class="input" type="email" name="correo" id="correo_proveedor">

                        <input placeholder="Dirección" class="input" type="text" name="direccion" id="direccion_proveedor">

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
                <br>
            </div>
            <div id="Materiales" class="contenido">
                <div class="formulario">
                    <form action="../request/formulario_inventario.php" method="post">

                        <input placeholder="Nombre del insumo" class="input" required type="text" name="nombre" id="nombre_insumo">

                        <?php
                            include "../utils/unidades.php";
                        ?>

                        <input placeholder="Stock mínimo" class="input" required type="number" name="stock_minimo" id="stock_minimo" min="0" step="0.001" value="0">

                        <input placeholder="Stock máximo (opcional)" class="input" type="number" name="stock_maximo" id="stock_maximo" min="0" step="0.001">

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
                <br>
            </div>
            <div id="Inventario" class="contenido">
                <div class="formulario">
                    <form action="../request/formulario_compra.php" method="post" id="form_compra">

                        <!-- PROVEEDOR -->
                        <?php
                            include "../utils/proveedores_select.php";
                            include "../utils/sucursales_select.php";
                        ?>
                        <br>
                        <label for="fecha_compra">
                            <input type="datetime-local" name="fecha_compra" id="fecha_compra" class="input">
                        </label>

                        <br><br>

                        <!-- ESTADO DE LA COMPRA -->
                        <select name="estado" id="estado_compra" class="input" required>
                            <option value="DRAFT">Compra pendiente de recibir</option>
                            <option value="RECEIVED">Compra recibida</option>
                        </select>

                        <br><br>

                        
                        <div id="lista_insumos">

                            <div class="item_compra">
                                <!-- PRODUCTOS DEL INVENTARIO -->
                                <?php
                                    include "../utils/inventario_select.php";
                                ?>

                                <input placeholder="Cantidad" class="input cantidad_compra" required type="number" name="cantidad[]" min="0.001" step="0.001">

                                <input placeholder="Costo por unidad" class="input costo_compra" required type="number" name="costo[]" min="0" step="0.0001">

                                <input placeholder="Subtotal" class="input subtotal_compra" type="number" readonly>

                                <button type="button" class="login-button eliminar_insumo">
                                    Eliminar
                                </button>

                            </div>

                        </div>

                        <br>

                        <button type="button" class="login-button" id="agregar_insumo">
                            Agregar otro insumo
                        </button>

                        <br><br>

                        <!-- TOTAL -->
                        <input type="number" placeholder="Total de la compra" class="input" id="total_compra" readonly>

                        <!-- OBSERVACIONES -->
                        <textarea placeholder="Observaciones de la compra" class="input" name="notas" id="notas_compra" rows="3">
                            
                        </textarea>

                        <br><br><br>

                        <button id="envio_datos" type="submit" class="login-button">  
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
            <div id="Recetas" class="contenido">
                <?php
                    include "../utils/productos_ingredientes.php"
                ?> 
                <div class="formulario">

                    <form action="../request/formulario_recetas.php" method="POST">

                        <!-- Seleccionar producto -->
                        <select class="input" name="product_id" id="producto_receta" required>

                            <option value="" disabled selected>
                                Seleccionar producto
                            </option>

                            <?php foreach ($productos as $producto): ?>

                                <option value="<?= (int)$producto['id'] ?>">
                                    <?= htmlspecialchars($producto['name']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>


                        <br><br>

                        <h3>Ingredientes de la receta</h3>

                        <div id="contenedor_ingredientes">

                            <div class="ingrediente">

                                <select class="input" name="inventory_item_id[]" required>

                                    <option value="" disabled selected>
                                        Seleccionar ingrediente
                                    </option>

                                    <?php foreach ($ingredientes as $ingrediente): ?>

                                        <option value="<?= (int)$ingrediente['id'] ?>">
                                            <?= htmlspecialchars($ingrediente['name']) ?>
                                            (<?= htmlspecialchars($ingrediente['unidad']) ?>)
                                        </option>

                                    <?php endforeach; ?>

                                </select>


                                <input class="input" type="number" name="quantity[]" placeholder="Cantidad utilizada" min="0.0001" step="0.0001" required>

                                <button type="button" class="login-button eliminar_ingrediente">
                                    Eliminar
                                </button>

                            </div>

                        </div>


                        <br>

                        <button type="button" class="login-button" id="agregar_ingrediente">
                            Agregar ingrediente
                        </button>

                        <br><br><br>

                        <button id="envio_datos" type="submit" class="login-button">
                            Registrar receta
                        </button>

                    </form>

                </div>


                <script>
                document.addEventListener("DOMContentLoaded", function () {

                    const contenedor = document.getElementById("contenedor_ingredientes");

                    const botonAgregar = document.getElementById("agregar_ingrediente");

                    // Agregar ingrediente
                    botonAgregar.addEventListener("click", function () {

                        const original = contenedor.querySelector(".ingrediente");

                        const nuevo = original.cloneNode(true);

                        // Limpiar los valores del nuevo bloque
                        nuevo.querySelectorAll("select, input").forEach(elemento => {
                            elemento.value = "";
                        });

                        contenedor.appendChild(nuevo);

                    });


                    // Eliminar ingrediente mediante delegación de eventos
                    contenedor.addEventListener("click", function (evento) {

                        if (evento.target.classList.contains("eliminar_ingrediente")) {

                            const ingredientes = contenedor.querySelectorAll(".ingrediente");

                            // Mantener siempre al menos un ingrediente
                            if (ingredientes.length > 1) {

                                evento.target.closest(".ingrediente").remove();

                            } else {

                                alert("La receta debe tener al menos un ingrediente.");

                            }

                        }

                    });

                });
                </script>

            </div>
            <div id="Mermas" class="contenido">
                <div class="formulario">
                    <form action="../request/formulario_mermas.php" method="post">
                        <script scr="../../assets/JavaScript/mermas_cantidad.js"></script>                    
                        <?php
                            include "../utils/mermas_productos.php";
                        ?>
                        
                        <input type="hidden" name="location_id" value="<?= $location_id ?>">

                        <select class="input" name="inventory_item_id" id="insumo_merma" required>
                            <option value="" disabled selected>
                                Seleccionar insumo
                            </option>

                            <?php while ($insumo = $insumos->fetch_assoc()): ?>

                                <option
                                    value="<?= (int)$insumo['id'] ?>"
                                    data-stock="<?= (float)$insumo['stock'] ?>"
                                    data-unit="<?= htmlspecialchars($insumo['unidad']) ?>"
                                    <?= $insumo['stock'] <= 0 ? 'disabled' : '' ?>
                                >
                                    <?= htmlspecialchars($insumo['name']) ?>
                                    (<?= number_format((float)$insumo['stock'], 3) ?>
                                    <?= htmlspecialchars($insumo['unidad']) ?> disponibles)
                                </option>

                            <?php endwhile; ?>

                        </select>

                        <input placeholder="Cantidad desperdiciada" class="input" required type="number" name="cantidad" id="cantidad_merma" min="0.001" step="0.001">

                        <select class="input" name="motivo" required>
                            <option value="" disabled selected>
                                Motivo de la merma
                            </ 
                            <option value="EXPIRED">Producto caducado</option>
                            <option value="DAMAGED">Producto dañado</option>
                            <option value="PREPARATION_ERROR">Error de preparación</option>
                            <option value="SPILL">Derrame</option>
                            <option value="OTHER">Otro motivo</option>
                        </select>

                        <textarea class="input" name="descripcion" placeholder="Descripción de la merma (opcional)" rows="3"></textarea>

                        <br><br>

                        <button type="submit" class="login-button" id="envio_datos">
                            Registrar merma
                        </button>

                    </form>
                </div>

            </div>
        </div>
        <br>
    </div>
    <script src="../../assets/JavaScript/calculo_insumos.js"></script>
</body>
</html>