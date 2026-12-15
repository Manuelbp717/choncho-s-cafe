
<?php
require_once "../../config/bd_keys.php";

$sql = "SELECT id, name FROM locations
        WHERE active = 1
        ORDER BY name ASC";

$result = $enlace->query($sql);
?>

<select class="input" name="sucursal_id" required>
    <option value="">Seleccionar sucursal</option>

    <?php if ($result): ?>
        <?php while ($row = $result->fetch_assoc()): ?>
            <option value="<?= (int)$row['id'] ?>">
                <?= htmlspecialchars($row['name']) ?>
            </option>
        <?php endwhile; ?>
    <?php endif; ?>
</select>
