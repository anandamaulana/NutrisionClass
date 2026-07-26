<?php

require_once __DIR__ . '/../src/includes/auth.php';
require_once __DIR__ . '/../src/includes/layout.php';
require_once __DIR__ . '/../src/includes/constants.php';
require_once __DIR__ . '/../src/config/database.php';

require_login();

$db = get_db_connection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $db->prepare('DELETE FROM foods WHERE id = ?')->execute([$id]);
        set_flash('success', 'Food deleted.');
        header('Location: foods.php');
        exit;
    }

    if ($action === 'import') {
        $imported = 0;
        $skipped = 0;

        if (!empty($_FILES['csv_file']['tmp_name']) && is_uploaded_file($_FILES['csv_file']['tmp_name'])) {
            $handle = fopen($_FILES['csv_file']['tmp_name'], 'r');
            $header = fgetcsv($handle);

            $insert = $db->prepare('INSERT INTO foods (food_name, serving_grams, calories, protein, fat, carbohydrate, category) VALUES (?, ?, ?, ?, ?, ?, ?)');

            while (($row = fgetcsv($handle)) !== false) {
                if (count($row) < 7) {
                    $skipped++;
                    continue;
                }

                [$name, $servingGrams, $calories, $protein, $fat, $carbohydrate, $category] = $row;
                $category = trim($category);

                if ($name === '' || !is_numeric($servingGrams) || !is_numeric($calories) || !is_numeric($protein)
                    || !is_numeric($fat) || !is_numeric($carbohydrate) || !in_array($category, FOOD_CATEGORIES, true)) {
                    $skipped++;
                    continue;
                }

                $insert->execute([trim($name), $servingGrams, $calories, $protein, $fat, $carbohydrate, $category]);
                $imported++;
            }

            fclose($handle);
        }

        set_flash($imported > 0 ? 'success' : 'error', "Imported {$imported} row(s), skipped {$skipped}.");
        header('Location: foods.php');
        exit;
    }
}

if (($_GET['action'] ?? '') === 'template') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="food_dataset_template.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Food Name', 'Serving Grams', 'Calories', 'Protein', 'Fat', 'Carbohydrate', 'Category']);
    fputcsv($out, ['Dada Ayam Rebus', 100, 165, 31, 3.6, 0, 'Healthy']);
    fputcsv($out, ['Nasi Putih', 100, 130, 2.7, 0.3, 28, 'Fairly Healthy']);
    fputcsv($out, ['Bakwan Goreng', 50, 280, 4, 18, 25, 'Unhealthy']);
    fclose($out);
    exit;
}

$search = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? '');
if (!in_array($category, FOOD_CATEGORIES, true)) {
    $category = '';
}
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

$conditions = [];
$params = [];
if ($search !== '') {
    $conditions[] = 'food_name LIKE ?';
    $params[] = "%{$search}%";
}
if ($category !== '') {
    $conditions[] = 'category = ?';
    $params[] = $category;
}
$where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';

$countStmt = $db->prepare('SELECT COUNT(*) FROM foods' . $where);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

$stmt = $db->prepare('SELECT * FROM foods' . $where . ' ORDER BY id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset);
$stmt->execute($params);

$foods = $stmt->fetchAll();
$totalPages = max(1, (int) ceil($total / $perPage));

render_header('Food Dataset');
render_flash();
?>

<div class="toolbar">
    <form method="get" class="inline">
        <div class="field" style="position:relative; max-width:420px; margin-bottom:0;">
            <input type="text" id="food-search-input" name="q" autocomplete="off" placeholder="Search food name..." value="<?= htmlspecialchars($search) ?>">
            <div id="food-search-suggestions" class="suggestions"></div>
        </div>
        <div class="field" style="margin-bottom:0;">
            <select name="category">
                <option value="">All Categories</option>
                <?php foreach (FOOD_CATEGORIES as $cat): ?>
                    <option value="<?= htmlspecialchars($cat) ?>" <?= $cat === $category ? 'selected' : '' ?>><?= htmlspecialchars($cat) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-secondary">Search</button>
    </form>
    <a class="btn" href="food_form.php">+ Add Food</a>
</div>

<table>
    <thead>
        <tr>
            <th>Food Name</th>
            <th>Serving</th>
            <th>Calories</th>
            <th>Protein</th>
            <th>Fat</th>
            <th>Carbohydrate</th>
            <th>Category</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($foods as $food): ?>
            <tr>
                <td><?= htmlspecialchars($food['food_name']) ?></td>
                <td><?= htmlspecialchars($food['serving_grams']) ?> g</td>
                <td><?= htmlspecialchars($food['calories']) ?></td>
                <td><?= htmlspecialchars($food['protein']) ?></td>
                <td><?= htmlspecialchars($food['fat']) ?></td>
                <td><?= htmlspecialchars($food['carbohydrate']) ?></td>
                <td><?= category_badge($food['category']) ?></td>
                <td>
                    <a href="food_form.php?id=<?= $food['id'] ?>">Edit</a>
                    &middot;
                    <form class="inline" method="post" onsubmit="return confirm('Delete this food?');">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $food['id'] ?>">
                        <button type="submit" style="background:none;border:none;color:#b3261e;cursor:pointer;padding:0;">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$foods): ?>
            <tr><td colspan="8">No foods found.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<div class="pagination">
    <?php if ($page > 1): ?>
        <a href="foods.php?page=<?= $page - 1 ?>&q=<?= urlencode($search) ?>&category=<?= urlencode($category) ?>">&laquo; Prev</a>
    <?php else: ?>
        <span class="disabled">&laquo; Prev</span>
    <?php endif; ?>

    <?php
    $windowStart = max(1, $page - 2);
    $windowEnd = min($totalPages, $page + 2);
    ?>

    <?php if ($windowStart > 1): ?>
        <a href="foods.php?page=1&q=<?= urlencode($search) ?>&category=<?= urlencode($category) ?>">1</a>
        <?php if ($windowStart > 2): ?><span class="ellipsis">&hellip;</span><?php endif; ?>
    <?php endif; ?>

    <?php for ($p = $windowStart; $p <= $windowEnd; $p++): ?>
        <?php if ($p === $page): ?>
            <span class="current"><?= $p ?></span>
        <?php else: ?>
            <a href="foods.php?page=<?= $p ?>&q=<?= urlencode($search) ?>&category=<?= urlencode($category) ?>"><?= $p ?></a>
        <?php endif; ?>
    <?php endfor; ?>

    <?php if ($windowEnd < $totalPages): ?>
        <?php if ($windowEnd < $totalPages - 1): ?><span class="ellipsis">&hellip;</span><?php endif; ?>
        <a href="foods.php?page=<?= $totalPages ?>&q=<?= urlencode($search) ?>&category=<?= urlencode($category) ?>"><?= $totalPages ?></a>
    <?php endif; ?>

    <?php if ($page < $totalPages): ?>
        <a href="foods.php?page=<?= $page + 1 ?>&q=<?= urlencode($search) ?>&category=<?= urlencode($category) ?>">Next &raquo;</a>
    <?php else: ?>
        <span class="disabled">Next &raquo;</span>
    <?php endif; ?>
</div>

<h2 style="margin-top:2rem;">Import Ingredient Dataset (CSV)</h2>
<p>Columns: <code>Food Name, Serving Grams, Calories, Protein, Fat, Carbohydrate, Category</code>. Nutrition values are per the given serving size (typically 100g). Category must be one of: <?= htmlspecialchars(implode(', ', FOOD_CATEGORIES)) ?>.</p>
<p><a class="btn btn-secondary" href="foods.php?action=template">Download Template</a></p>
<form method="post" enctype="multipart/form-data">
    <input type="hidden" name="action" value="import">
    <input type="file" name="csv_file" accept=".csv" required>
    <button type="submit" class="btn">Upload</button>
</form>

<script src="assets/foods_search.js"></script>
<?php render_footer(); ?>
