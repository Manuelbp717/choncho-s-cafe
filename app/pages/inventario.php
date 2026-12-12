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
                <p>primero</p>
            </div>
            <div id="Inventario" class="contenido">
                <p>pene</p>
            </div>
            <div id="Proveedores" class="contenido">
                <p>pucha</p>
            </div>
            <div id="Materiales" class="contenido">
                <p>torta</p>
            </div>
            <div id="Eliminados" class="contenido">
                <p>comida</p>
            </div>
        </div>
    </div>
    <script src="../../assets/JavaScript/seleccion_dashboard.js"></script>
</body>
</html>