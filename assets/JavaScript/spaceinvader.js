
const canvas = document.getElementById("gameCanvas");
const ctx = canvas.getContext("2d");

const scoreElement = document.getElementById("score");
const livesElement = document.getElementById("lives");

const startScreen = document.getElementById("startScreen");
const gameOverScreen = document.getElementById("gameOverScreen");

const finalScore = document.getElementById("finalScore");

const startButton = document.getElementById("startButton");
const restartButton = document.getElementById("restartButton");

// VARIABLES DEL JUEGO

let score = 0;
let lives = 3;

let gameRunning = false;

let keys = {};

let bullets = [];
let enemies = [];
let enemyBullets = [];

let enemyDirection = 1;
let enemySpeed = 1;

// JUGADOR

const player = {
    x: 280,
    y: 450,
    width: 40,
    height: 30,
    speed: 5
};

// CONTROLES

document.addEventListener("keydown", (e) => {
    keys[e.code] = true;

    if (e.code === "Space") {
        e.preventDefault();
    }
});

document.addEventListener("keyup", (e) => {
    keys[e.code] = false;
});

// CREAR ENEMIGOS

function createEnemies() {

    enemies = [];

    for (let row = 0; row < 4; row++) {

        for (let col = 0; col < 8; col++) {

            enemies.push({
                x: 45 + col * 65,
                y: 40 + row * 45,
                width: 30,
                height: 25,
                alive: true
            });

        }
    }
}

// DIBUJAR JUGADOR

function drawPlayer() {

    ctx.fillStyle = "rgb(92 67 30) ";

    ctx.beginPath();

    ctx.moveTo(player.x + player.width / 2, player.y);

    ctx.lineTo(player.x, player.y + player.height);

    ctx.lineTo(player.x + player.width, player.y + player.height);

    ctx.closePath();

    ctx.fill();
}

// DIBUJAR ENEMIGOS

function drawEnemies() {

    ctx.fillStyle = "rgb(145 119 94)";

    enemies.forEach(enemy => {

        if (enemy.alive) {

            ctx.fillRect(
                enemy.x,
                enemy.y,
                enemy.width,
                enemy.height
            );

        }

    });
}

// DIBUJAR DISPAROS

function drawBullets() {

    ctx.fillStyle = "#91ff00";

    bullets.forEach(bullet => {

        ctx.fillRect(
            bullet.x,
            bullet.y,
            bullet.width,
            bullet.height
        );

    });

    ctx.fillStyle = "rgb(145 119 94)";

    enemyBullets.forEach(bullet => {

        ctx.fillRect(
            bullet.x,
            bullet.y,
            bullet.width,
            bullet.height
        );

    });
}

// MOVER JUGADOR

function movePlayer() {

    if (keys["ArrowLeft"] || keys["KeyA"]) {
        player.x -= player.speed;
    }

    if (keys["ArrowRight"] || keys["KeyD"]) {
        player.x += player.speed;
    }

    player.x = Math.max(
        0,
        Math.min(canvas.width - player.width, player.x)
    );
}

// DISPARAR

let lastShot = 0;

function shoot() {

    if (keys["Space"] && Date.now() - lastShot > 300) {

        bullets.push({
            x: player.x + player.width / 2 - 2,
            y: player.y,
            width: 4,
            height: 12,
            speed: 7
        });

        lastShot = Date.now();

    }

}

// MOVER DISPAROS

function moveBullets() {

    bullets.forEach(bullet => {
        bullet.y -= bullet.speed;
    });

    enemyBullets.forEach(bullet => {
        bullet.y += bullet.speed;
    });

    bullets = bullets.filter(bullet => bullet.y > -20);

    enemyBullets = enemyBullets.filter(
        bullet => bullet.y < canvas.height
    );

}

// MOVER ENEMIGOS

function moveEnemies() {

    let changeDirection = false;

    enemies.forEach(enemy => {

        if (!enemy.alive) return;

        enemy.x += enemySpeed * enemyDirection;

        if (
            enemy.x <= 0 ||
            enemy.x + enemy.width >= canvas.width
        ) {
            changeDirection = true;
        }

    });

    if (changeDirection) {

        enemyDirection *= -1;

        enemies.forEach(enemy => {
            enemy.y += 15;
        });

    }

}

// DISPAROS ENEMIGOS

function enemyShoot() {

    if (Math.random() < 0.015) {

        const aliveEnemies = enemies.filter(enemy => enemy.alive);

        if (aliveEnemies.length === 0) return;

        const enemy = aliveEnemies[
            Math.floor(Math.random() * aliveEnemies.length)
        ];

        enemyBullets.push({
            x: enemy.x + enemy.width / 2,
            y: enemy.y + enemy.height,
            width: 5,
            height: 12,
            speed: 4
        });

    }

}

// DETECTAR COLISIONES

function collision(a, b) {

    return (
        a.x < b.x + b.width &&
        a.x + a.width > b.x &&
        a.y < b.y + b.height &&
        a.y + a.height > b.y
    );

}

function checkCollisions() {

    // DISPAROS CONTRA ENEMIGOS

    bullets.forEach(bullet => {

        enemies.forEach(enemy => {

            if (enemy.alive && collision(bullet, enemy)) {

                enemy.alive = false;
                bullet.y = -100;

                score += 10;

                scoreElement.textContent = score;

            }

        });

    });

    // DISPAROS CONTRA JUGADOR

    enemyBullets.forEach(bullet => {

        if (collision(bullet, player)) {

            bullet.y = canvas.height + 100;

            lives--;

            livesElement.textContent = lives;

            if (lives <= 0) {
                endGame();
            }

        }

    });

    // ENEMIGOS LLEGAN AL JUGADOR

    enemies.forEach(enemy => {

        if (
            enemy.alive &&
            enemy.y + enemy.height >= player.y
        ) {
            endGame();
        }

    });

    // GANAR Y CREAR NUEVA OLEADA

    if (enemies.every(enemy => !enemy.alive)) {

        enemySpeed += 0.3;

        createEnemies();

    }

}

// FINALIZAR JUEGO

function endGame() {

    gameRunning = false;

    finalScore.textContent = score;

    gameOverScreen.classList.remove("hidden");

}

// ACTUALIZAR JUEGO

function update() {

    if (!gameRunning) return;

    ctx.clearRect(0, 0, canvas.width, canvas.height);

    movePlayer();

    shoot();

    moveBullets();

    moveEnemies();

    enemyShoot();

    checkCollisions();

    drawPlayer();

    drawEnemies();

    drawBullets();

    if (gameRunning) {
        requestAnimationFrame(update);
    }

}
function startGame() {

    score = 0;
    lives = 3;

    player.x = 280;

    bullets = [];
    enemyBullets = [];

    enemySpeed = 1;
    enemyDirection = 1;

    scoreElement.textContent = score;
    livesElement.textContent = lives;

    createEnemies();

    startScreen.classList.add("hidden");
    gameOverScreen.classList.add("hidden");

    gameRunning = true;

    update();

}

// BOTONES

startButton.addEventListener("click", startGame);

restartButton.addEventListener("click", startGame);
