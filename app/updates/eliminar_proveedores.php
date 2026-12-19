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
    // 1. RECIBIR ID DEL PROVEEDOR
    // ==========================================

    $id = (int)($_GET['eliminar'] ?? $_POST['id'] ?? 0);

    if ($id <= 0) {
        exit("ID de proveedor no válido.");
    }

    // ==========================================
    // 2. CONSULTAR PROVEEDOR
    // ==========================================

    $consulta = "SELECT id, name, active
                FROM suppliers
                WHERE id = ?";

    $stmt = $enlace->prepare($consulta);
    $stmt->bind_param("i", $id);
    $stmt->execute();

    $resultado = $stmt->get_result();

    if ($resultado->num_rows === 0) {
        exit("El proveedor no existe.");
    }

    $proveedor = $resultado->fetch_assoc();

    $nombre = $proveedor['name'];
    $activo = (int)$proveedor['active'];

    $stmt->close();

    // ==========================================
    // 3. VERIFICAR SI YA ESTÁ INACTIVO
    // ==========================================

    if ($activo === 0) {
        echo "<script>
            alert('Este proveedor ya se encuentra eliminado.');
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
        // 5. DESACTIVAR PROVEEDOR
        // ======================================

        $consulta = "UPDATE suppliers
                    SET active = 0
                    WHERE id = ? AND active = 1";

        $stmt = $enlace->prepare($consulta);
        $stmt->bind_param("i", $id);

        if ($stmt->execute() && $stmt->affected_rows === 1) {

            echo "<script>
                alert('Proveedor eliminado correctamente.');
                window.location.href = '../pages/inventario.php';
            </script>";

        } else {

            echo "<script>
                alert('No se pudo eliminar el proveedor.');
                window.history.back();
            </script>";
        }

        $stmt->close();
        exit;
    }

    ?>

    <!-- ======================================
        6. MOSTRAR CONFIRMACIÓN
    ======================================= -->

    <form method="POST" id="formEliminar">

        <input type="hidden" name="id"
            value="<?= (int)$id ?>">

        <input type="hidden" name="confirmar"
            value="si">

    </form>

    <script>

    const nombre = <?= json_encode(
        $nombre,
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
    ) ?>;

    if (confirm("¿Confirma que desea eliminar al proveedor " + nombre + "?")) {

        document.getElementById("formEliminar").submit();

    } else {

        window.history.back();

    }

    </script>

</body>
</html>