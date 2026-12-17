<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../../assets/CSS/menubar.css">
    <link rel="stylesheet" href="../../assets/CSS/index.css">
    <title>Main Page</title>
</head>
<body>
    <?php
        include "../utils/menu.php"    
    ?>
    <br>
    <div class="pantallainicio">
        <?php
        include "../utils/visualizar_cafe.php";
        ?>

        <div class="recordatorio">

            <div class="recordatorio-contenido">

                <h2>Choncho's coffee bar</h2>

                <div class="loader">
                    <div class="container">
                        <div class="coffee-header">
                            <div class="coffee-header__buttons coffee-header__button-one"></div>
                            <div class="coffee-header__buttons coffee-header__button-two"></div>
                            <div class="coffee-header__display"></div>
                            <div class="coffee-header__details"></div>
                        </div>

                        <div class="coffee-medium">
                            <div class="coffe-medium__exit"></div>
                            <div class="coffee-medium__arm"></div>
                            <div class="coffee-medium__liquid"></div>
                            <div class="coffee-medium__smoke coffee-medium__smoke-one"></div>
                            <div class="coffee-medium__smoke coffee-medium__smoke-two"></div>
                            <div class="coffee-medium__smoke coffee-medium__smoke-three"></div>
                            <div class="coffee-medium__smoke coffee-medium__smoke-for"></div>
                            <div class="coffee-medium__cup"></div>
                        </div>

                        <div class="coffee-footer"></div>
                    </div>
                </div>

                <div class="indicador-cafe">

                    <?php if ($cafe): ?>

                        <div class="indicador-cabecera">
                            <span>Café disponible</span>

                            <span class="cantidad-cafe">
                                <?= number_format($stock, 2) ?> g
                            </span>
                        </div>

                        <div class="barra-fondo">
                            <div
                                class="barra-progreso <?= $color ?>"
                                style="width: <?= $porcentaje ?>%;"
                            ></div>
                        </div>

                        <div class="indicador-pie">
                            <span><?= htmlspecialchars($cafe['item_name']) ?></span>

                            <span>
                                <?= $stock <= 25 ? 'Stock bajo' : 'Stock normal' ?>
                            </span>
                        </div>

                    <?php else: ?>

                        <p>No se encontró el insumo de café en gramos.</p>

                    <?php endif; ?>

                </div>

            </div>

        </div>
        <div class="juego">
            <div class="game-container">
                <h2>SPACE INVADERS</h2>

                <div class="game-info">
                    <p>PUNTOS: <span id="score">0</span></p>
                    <p>VIDAS: <span id="lives">3</span></p>
                </div>

                <div class="game-screen">

                    <canvas id="gameCanvas" width="600" height="500"></canvas>

                    <div id="startScreen" class="overlay">
                        <h2>SPACE INVADERS</h2>
                        <p>¡Defiende la galaxia!</p>
                        <button id="startButton">JUGAR</button>
                    </div>

                    <div id="gameOverScreen" class="overlay hidden">
                        <h2>GAME OVER</h2>
                        <p>Puntuación: <span id="finalScore">0</span></p>
                        <button id="restartButton">VOLVER A JUGAR</button>
                    </div>

                </div>

                <div class="controls">
                    <p>← → Mover nave</p>
                    <p>ESPACIO Disparar</p>
                </div>


            <script src="../../assets/JavaScript/spaceinvader.js"></script>
            </div>
        </div>
        
    </div>
    
</body>
</html>