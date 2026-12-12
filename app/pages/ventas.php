<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../../assets/CSS/menubar.css">
    <link rel="stylesheet" href="../../assets/CSS/tarjetas.css">
    <title>Document</title>
</head>
<body>
    <header>
        <?php
        include "../utils/menu.php"    
        ?>
    </header>
    <main>
        <br>
        <?php
            include "../utils/clasicos.php"    
        ?>
        <br><br>
        <?php
            include "../utils/cold-brew.php"    
        ?>
        <br><br><?php
            include "../utils/frios.php"    
        ?>
        <br><br><?php
            include "../utils/chocolate.php"    
        ?>
        <br><br><?php
            include "../utils/cafe-largo.php"    
        ?>
        <br>
    </main>
    <footer>
        <button onclick="agregarAlCarrito('Cappuccino', 55)">
            Agregar al carrito
        </button>

        <script>
            let carrito = [];

            function agregarAlCarrito(nombre, precio) {

                carrito.push({
                    nombre: nombre,
                    precio: precio
                });

                console.log(carrito);
            }
        </script>
    </footer>
</body>
</html>