
<?php
require_once "../../config/bd_keys.php";

$sql = "
    SELECT
        ii.id,
        ii.name,
        u.abbreviation
    FROM inventory_items ii
    INNER JOIN units u ON ii.base_unit_id = u.id
    WHERE ii.active = 1
    ORDER BY ii.name ASC
";

$result = $enlace->query($sql);
?>

<select class="input" name="inventario_id[]" required>
    <option value="">Seleccionar insumo</option>

    <?php if ($result): ?>
        <?php while ($row = $result->fetch_assoc()): ?>
            <option value="<?= (int)$row['id'] ?>">
                <?= htmlspecialchars($row['name']) ?>
                (<?= htmlspecialchars($row['abbreviation']) ?>)
            </option>
        <?php endwhile; ?>
    <?php endif; ?>
</select>
