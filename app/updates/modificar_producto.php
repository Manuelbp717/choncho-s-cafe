<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../../assets/CSS/menubar.css">
    <link rel="stylesheet" href="../../assets/CSS/dashboard.css">
    <title>Modificar producto</title>
</head>
<body>
    
<?php
include "../utils/menu.php";
echo "<br>";

require_once "../../config/bd_keys.php";

// ==========================================
// 1. RECIBIR ID
// ==========================================

$id = (int)($_GET['editar'] ?? $_POST['id'] ?? 0);

if ($id <= 0) {
    exit("ID de producto no válido.");
}

$mensaje = "";

// ==========================================
// 2. PROCESAR ACTUALIZACIÓN
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $category_id = (int)($_POST['category_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = $_POST['price'] ?? '';
    $active = (int)($_POST['active'] ?? 0);

    if (
        $category_id <= 0 ||
        $name === '' ||
        !is_numeric($price) ||
        (float)$price < 0 ||
        !in_array($active, [0, 1], true)
    ) {
        $mensaje = "Verifica los datos del formulario.";
    } else {

        // Verificar categoría
        $stmt = $enlace->prepare(
            "SELECT id FROM categories WHERE id = ?"
        );

        $stmt->bind_param("i", $category_id);
        $stmt->execute();

        if ($stmt->get_result()->num_rows === 0) {
            $mensaje = "La categoría seleccionada no existe.";
        } else {

            // ======================================
            // 3. PROCESAR IMAGEN
            // ======================================

            $nuevaImagen = false;
            $imagen = null;

            if (
                isset($_FILES['image']) &&
                $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
            ) {

                if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
                    exit("Error al subir la imagen.");
                }

                // Validar tamaño: máximo 5 MB
                if ($_FILES['image']['size'] > 5 * 1024 * 1024) {
                    exit("La imagen supera el límite de 5 MB.");
                }

                // Validar tipo real del archivo
                $finfo = new finfo(FILEINFO_MIME_TYPE);

                $tipo = $finfo->file($_FILES['image']['tmp_name']);

                $tiposPermitidos = [
                    'image/jpeg',
                    'image/png',
                    'image/webp',
                    'image/gif'
                ];

                if (!in_array($tipo, $tiposPermitidos, true)) {
                    exit("Formato de imagen no permitido.");
                }

                // Leer imagen como datos binarios
                $imagen = file_get_contents(
                    $_FILES['image']['tmp_name']
                );

                if ($imagen === false) {
                    exit("No se pudo leer la imagen.");
                }

                $nuevaImagen = true;
            }

            // ======================================
            // 4. ACTUALIZAR PRODUCTO
            // ======================================

            if ($nuevaImagen) {

                $consulta = "UPDATE products SET
                    category_id = ?,
                    name = ?,
                    description = ?,
                    image = ?,
                    price = ?,
                    active = ?
                    WHERE id = ?";

                $stmt = $enlace->prepare($consulta);

                $precio = (float)$price;

                $stmt->bind_param(
                    "isssdii",
                    $category_id,
                    $name,
                    $description,
                    $imagen,
                    $precio,
                    $active,
                    $id
                );

                // Enviar LONGBLOB
                $stmt->send_long_data(3, $imagen);

            } else {

                // Mantener imagen anterior
                $consulta = "UPDATE products SET
                    category_id = ?,
                    name = ?,
                    description = ?,
                    price = ?,
                    active = ?
                    WHERE id = ?";

                $stmt = $enlace->prepare($consulta);

                $precio = (float)$price;

                $stmt->bind_param(
                    "issdii",
                    $category_id,
                    $name,
                    $description,
                    $precio,
                    $active,
                    $id
                );
            }

            if ($stmt->execute()) {
                header(
                    "Location: modificar_producto.php?editar=$id&actualizado=1"
                );
                exit;
            } else {
                $mensaje = "Error al actualizar: " . $stmt->error;
            }
        }
    }
}

// ==========================================
// 5. CONSULTAR PRODUCTO
// ==========================================

$consulta = "SELECT * FROM products WHERE id = ?";

$stmt = $enlace->prepare($consulta);
$stmt->bind_param("i", $id);
$stmt->execute();

$resultado = $stmt->get_result();

if ($resultado->num_rows === 0) {
    exit("Producto no encontrado.");
}

$producto = $resultado->fetch_assoc();

// ==========================================
// 6. CONSULTAR CATEGORÍAS
// ==========================================

$categorias = mysqli_query(
    $enlace,
    "SELECT id, name FROM categories ORDER BY name ASC"
);

if (!$categorias) {
    exit("Error al consultar categorías.");
}

if (isset($_GET['actualizado'])) {
   echo "<script>
            alert('Producto actualizado correctamente');
            window.location.href = '../pages/inventario.php';
            </script>";
}

function limpiar($valor) {
    return htmlspecialchars(
        (string)$valor,
        ENT_QUOTES,
        'UTF-8'
    );
}

?>

<!-- ==========================================
     7. FORMULARIO
=========================================== -->

<div class="formulario">
    <h2>
        Modificacion del producto
    </h2>
    <br>
    <form action="" method="POST" enctype="multipart/form-data">

        <input
            type="hidden"
            name="id"
            value="<?= (int)$producto['id'] ?>"
        >

        <?php if ($mensaje !== ''): ?>
            <p><?= limpiar($mensaje) ?></p>
        <?php endif; ?>

        <!-- Nombre -->
        <input class="input" type="text" name="name" placeholder="Nombre del producto" value="<?= limpiar($producto['name']) ?>" required>

        <!-- Descripción -->
        <textarea class="input" name="description" placeholder="Descripción del producto" rows="3"><?= limpiar($producto['description']) ?></textarea>

        <!-- Categoría -->
        <select class="input" name="category_id" required>

            <option value="" disabled>
                Seleccionar categoría
            </option>

            <?php while ($categoria = $categorias->fetch_assoc()): ?>

                <option
                    value="<?= (int)$categoria['id'] ?>"
                    <?= $producto['category_id'] == $categoria['id']
                        ? 'selected'
                        : '' ?>
                >
                    <?= limpiar($categoria['name']) ?>
                </option>

            <?php endwhile; ?>

        </select>

        <!-- Precio -->
        <input class="input" type="number" name="price" placeholder="Precio del producto" min="0" step="0.01" value="<?= limpiar($producto['price']) ?>" required>
        <br><br><br>
        <!-- Imagen -->
        <label class="input label" for="image">

            <span class="label" id="texto_imagen">
                Seleccionar imagen nueva
            </span>

            <input
                type="file"
                accept="image/jpeg,image/png,image/webp,image/gif"
                name="image"
                id="image"
                style="display:none;"
            >

        </label>
        <br><br>
        <!-- Estado -->
        <select class="input" name="active" required>

            <option value="1"
                <?= $producto['active'] == 1 ? 'selected' : '' ?>>
                Activo
            </option>

            <option value="0"
                <?= $producto['active'] == 0 ? 'selected' : '' ?>>
                Inactivo
            </option>

        </select>

        <br><br>

        <button
            type="submit"
            class="login-button"
            id="envio_datos"
        >
            Guardar cambios
        </button>

    </form>

</div>

<script>
document.getElementById('image').addEventListener('change', function() {

    const texto = document.getElementById('texto_imagen');

    if (this.files.length > 0) {
        texto.textContent = "Archivo cargado: " + this.files[0].name;
    } else {
        texto.textContent = "Seleccionar imagen nueva";
    }

});
</script>

</body>
</html>