<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../../assets/CSS/menubar.css">
    <title>Document</title>
</head>
<body>
    <?php
    include "../utils/menu.php";
    echo "<br>";

    require_once "../../config/bd_keys.php";

    // ==========================================
    // 1. RECIBIR ID DEL PRODUCTO
    // ==========================================

    // GET recibe el parámetro eliminar del botón.
    // POST recibe el ID al confirmar la eliminación.

    $id = (int)($_GET['eliminar'] ?? $_POST['id'] ?? 0);

    if ($id <= 0) {
        exit("ID de producto no válido.");
    }

    // ==========================================
    // 2. CONSULTAR PRODUCTO
    // ==========================================

    $consulta = "SELECT id, name, active
                FROM products
                WHERE id = ?";

    $stmt = $enlace->prepare($consulta);
    $stmt->bind_param("i", $id);
    $stmt->execute();

    $resultado = $stmt->get_result();

    if ($resultado->num_rows === 0) {
        exit("El producto no existe.");
    }

    $producto = $resultado->fetch_assoc();

    $nombre = $producto['name'];
    $activo = (int)$producto['active'];

    $stmt->close();

    // ==========================================
    // 3. VERIFICAR SI YA ESTÁ INACTIVO
    // ==========================================

    if ($activo === 0) {
        echo "<script>
            alert('Este producto ya se encuentra eliminado.');
            window.location.href = '../pages/inventario.php';
        </script>";
        exit;
    }

    // ==========================================
    // 4. PROCESAR CONFIRMACIÓN
    // ==========================================

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        if (($_POST['confirmar'] ?? '') !== 'si') {
            header("Location: ../../index.php");
            exit;
        }

        // ======================================
        // 5. DESACTIVAR PRODUCTO
        // ======================================

        $consulta = "UPDATE products
                    SET active = 0
                    WHERE id = ? AND active = 1";

        $stmt = $enlace->prepare($consulta);
        $stmt->bind_param("i", $id);

        if ($stmt->execute() && $stmt->affected_rows === 1) {

            echo "<script>
                alert('Producto eliminado correctamente.');
                window.history.back();
            </script>";

        } else {

            echo "<script>
                alert('No se pudo eliminar el producto.');
                window.history.back();
            </script>";
        }

        $stmt->close();
        exit;
    }

    // ==========================================
    // 6. MOSTRAR CONFIRMACIÓN
    // ==========================================

    ?>

    <form method="POST" id="formEliminar">

        <input type="hidden" name="id" value="<?= (int)$id ?>">

        <input type="hidden" name="confirmar" value="si">

    </form>

    <script>

    const nombre = <?= json_encode(
        $nombre,
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
    ) ?>;

    if (confirm("¿Confirma que desea eliminar " + nombre + "?")) {

        document.getElementById("formEliminar").submit();

    } else {

        window.history.back();

    }

    </script>


</body>
</html>
