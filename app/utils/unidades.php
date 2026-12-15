
<?php
require_once "../../config/bd_keys.php";

$sql = "SELECT id, name, abbreviation FROM units ORDER BY name ASC";
$result = $enlace->query($sql);
?>

<select class="input" name="unidad_id" id="unidad_id" required>
    <option value="">Seleccionar unidad</option>

    <?php if ($result): ?>
        <?php while ($row = $result->fetch_assoc()): ?>
            <option value="<?= (int)$row['id'] ?>">
                <?= htmlspecialchars($row['name']) ?>
                (<?= htmlspecialchars($row['abbreviation']) ?>)
            </option>
        <?php endwhile; ?>
    <?php endif; ?>
</select>
