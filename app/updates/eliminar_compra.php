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
    // 1. RECIBIR ID DE LA COMPRA
    // ==========================================

    $id = (int)($_GET['eliminar'] ?? $_POST['id'] ?? 0);

    if ($id <= 0) {
        exit("ID de compra no válido.");
    }

    // ==========================================
    // 2. CONSULTAR COMPRA
    // ==========================================

    $consulta = "SELECT id, supplier_id, purchase_date, total, status
                FROM purchases
                WHERE id = ?";

    $stmt = $enlace->prepare($consulta);
    $stmt->bind_param("i", $id);
    $stmt->execute();

    $resultado = $stmt->get_result();

    if ($resultado->num_rows === 0) {
        exit("La compra no existe.");
    }

    $compra = $resultado->fetch_assoc();

    $estado = $compra['status'];
    $fecha = $compra['purchase_date'];
    $total = $compra['total'];

    $stmt->close();

    // ==========================================
    // 3. VERIFICAR ESTADO DE LA COMPRA
    // ==========================================

    if ($estado === 'CANCELLED') {

        echo "<script>
            alert('Esta compra ya se encuentra cancelada.');
            window.history.back();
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
        // 5. CANCELAR COMPRA
        // ======================================

        $consulta = "UPDATE purchases
                    SET status = 'CANCELLED'
                    WHERE id = ?
                    AND status IN ('DRAFT', 'RECEIVED')";

        $stmt = $enlace->prepare($consulta);
        $stmt->bind_param("i", $id);

        if ($stmt->execute() && $stmt->affected_rows === 1) {

            echo "<script>
                alert('Compra cancelada correctamente.');
                window.location.href = '../pages/inventario.php';
            </script>";

        } else {

            echo "<script>
                alert('No se pudo cancelar la compra.');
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

    const fecha = <?= json_encode($fecha) ?>;
    const total = <?= json_encode($total) ?>;
    const estado = <?= json_encode($estado) ?>;

    if (confirm(
        "¿Confirma que desea cancelar esta compra?\n\n" +
        "Fecha: " + fecha + "\n" +
        "Total: $" + total + "\n" +
        "Estado: " + estado
    )) {

        document.getElementById("formEliminar").submit();

    } else {

        window.history.back();

    }

    </script>

</body>
</html>