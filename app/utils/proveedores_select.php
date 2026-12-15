
<?php
require_once "../../config/bd_keys.php";

$sql = "SELECT id, name FROM suppliers
        WHERE active = 1
        ORDER BY name ASC";

$result = $enlace->query($sql);
?>

<select class="input" name="proveedor_id" required>
    <option value="">Seleccionar proveedor</option>

    <?php if ($result): ?>
        <?php while ($row = $result->fetch_assoc()): ?>
            <option value="<?= (int)$row['id'] ?>">
                <?= htmlspecialchars($row['name']) ?>
            </option>
        <?php endwhile; ?>
    <?php endif; ?>
</select>
