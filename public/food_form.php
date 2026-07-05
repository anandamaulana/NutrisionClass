<?php

require_once __DIR__ . '/../src/includes/auth.php';
require_once __DIR__ . '/../src/includes/layout.php';
require_once __DIR__ . '/../src/includes/constants.php';
require_once __DIR__ . '/../src/config/database.php';

require_login();

$db = get_db_connection();
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
$food = ['food_name' => '', 'serving_grams' => '100', 'calories' => '', 'protein' => '', 'fat' => '', 'carbohydrate' => '', 'category' => 'Healthy'];
$errors = [];

if ($id) {
    $stmt = $db->prepare('SELECT * FROM foods WHERE id = ?');
    $stmt->execute([$id]);
    $existing = $stmt->fetch();
    if (!$existing) {
        set_flash('error', 'Food not found.');
        header('Location: foods.php');
        exit;
    }
    $food = $existing;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $food['food_name'] = trim($_POST['food_name'] ?? '');
    $food['serving_grams'] = $_POST['serving_grams'] ?? '';
    $food['calories'] = $_POST['calories'] ?? '';
    $food['protein'] = $_POST['protein'] ?? '';
    $food['fat'] = $_POST['fat'] ?? '';
    $food['carbohydrate'] = $_POST['carbohydrate'] ?? '';
    $food['category'] = $_POST['category'] ?? '';

    if ($food['food_name'] === '') {
        $errors[] = 'Food name is required.';
    }
    foreach (['serving_grams', 'calories', 'protein', 'fat', 'carbohydrate'] as $field) {
        if (!is_numeric($food[$field])) {
            $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' must be a number.';
        }
    }
    if (!in_array($food['category'], FOOD_CATEGORIES, true)) {
        $errors[] = 'Invalid category.';
    }

    if (!$errors) {
        if ($id) {
            $stmt = $db->prepare('UPDATE foods SET food_name = ?, serving_grams = ?, calories = ?, protein = ?, fat = ?, carbohydrate = ?, category = ? WHERE id = ?');
            $stmt->execute([$food['food_name'], $food['serving_grams'], $food['calories'], $food['protein'], $food['fat'], $food['carbohydrate'], $food['category'], $id]);
            set_flash('success', 'Food updated.');
        } else {
            $stmt = $db->prepare('INSERT INTO foods (food_name, serving_grams, calories, protein, fat, carbohydrate, category) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$food['food_name'], $food['serving_grams'], $food['calories'], $food['protein'], $food['fat'], $food['carbohydrate'], $food['category']]);
            set_flash('success', 'Food added.');
        }
        header('Location: foods.php');
        exit;
    }
}

render_header($id ? 'Edit Food' : 'Add Food');

foreach ($errors as $error) {
    flash_message('error', $error);
}
?>

<form method="post">
    <div class="field">
        <label for="food_name">Food Name</label>
        <input type="text" id="food_name" name="food_name" value="<?= htmlspecialchars($food['food_name']) ?>" required>
    </div>
    <div class="field">
        <label for="serving_grams">Serving Size (grams)</label>
        <input type="number" step="0.01" id="serving_grams" name="serving_grams" value="<?= htmlspecialchars((string) $food['serving_grams']) ?>" required>
    </div>
    <div class="field">
        <label for="calories">Calories (kkal) — per serving above</label>
        <input type="number" step="0.01" id="calories" name="calories" value="<?= htmlspecialchars((string) $food['calories']) ?>" required>
    </div>
    <div class="field">
        <label for="protein">Protein (g)</label>
        <input type="number" step="0.01" id="protein" name="protein" value="<?= htmlspecialchars((string) $food['protein']) ?>" required>
    </div>
    <div class="field">
        <label for="fat">Fat (g)</label>
        <input type="number" step="0.01" id="fat" name="fat" value="<?= htmlspecialchars((string) $food['fat']) ?>" required>
    </div>
    <div class="field">
        <label for="carbohydrate">Carbohydrate (g)</label>
        <input type="number" step="0.01" id="carbohydrate" name="carbohydrate" value="<?= htmlspecialchars((string) $food['carbohydrate']) ?>" required>
    </div>
    <div class="field">
        <label for="category">Category</label>
        <select id="category" name="category">
            <?php foreach (FOOD_CATEGORIES as $category): ?>
                <option value="<?= htmlspecialchars($category) ?>" <?= $food['category'] === $category ? 'selected' : '' ?>>
                    <?= htmlspecialchars($category) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn">Save</button>
    <a class="btn btn-secondary" href="foods.php">Cancel</a>
</form>

<?php render_footer(); ?>
