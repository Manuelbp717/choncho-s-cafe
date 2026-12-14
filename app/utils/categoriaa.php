<?php
require_once '../../config/bd_keys.php'; // Tu conexión a la BD

$sql = "SELECT id, name FROM categories WHERE active = 1 ORDER BY name ASC";
$result = $enlace->query($sql);

$categories = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $categories[] = $row;
    }
}
?>

<select name="category_id" id="category" required class="input">
    <option value="" clase="color">Selecciona una categoría</option>

    <?php foreach ($categories as $category): ?>
        <option value="<?= htmlspecialchars($category['id']) ?>">
            <?= htmlspecialchars($category['name']) ?>
        </option>
    <?php endforeach; ?>

</select>