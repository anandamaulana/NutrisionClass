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

$search = trim($_GET['q'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

if ($search !== '') {
    $countStmt = $db->prepare('SELECT COUNT(*) FROM foods WHERE food_name LIKE ?');
    $countStmt->execute(["%{$search}%"]);
    $total = (int) $countStmt->fetchColumn();

    $stmt = $db->prepare('SELECT * FROM foods WHERE food_name LIKE ? ORDER BY id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset);
    $stmt->execute(["%{$search}%"]);
} else {
    $total = (int) $db->query('SELECT COUNT(*) FROM foods')->fetchColumn();
    $stmt = $db->query('SELECT * FROM foods ORDER BY id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset);
}

$foods = $stmt->fetchAll();
$totalPages = max(1, (int) ceil($total / $perPage));

render_header('Food Dataset');
render_flash();
?>

<div class="toolbar">
    <form method="get" class="inline">
        <input type="text" name="q" placeholder="Search food name..." value="<?= htmlspecialchars($search) ?>">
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
        <a href="foods.php?page=<?= $page - 1 ?>&q=<?= urlencode($search) ?>">&laquo; Prev</a>
    <?php else: ?>
        <span class="disabled">&laquo; Prev</span>
    <?php endif; ?>

    <?php
    $windowStart = max(1, $page - 2);
    $windowEnd = min($totalPages, $page + 2);
    ?>

    <?php if ($windowStart > 1): ?>
        <a href="foods.php?page=1&q=<?= urlencode($search) ?>">1</a>
        <?php if ($windowStart > 2): ?><span class="ellipsis">&hellip;</span><?php endif; ?>
    <?php endif; ?>

    <?php for ($p = $windowStart; $p <= $windowEnd; $p++): ?>
        <?php if ($p === $page): ?>
            <span class="current"><?= $p ?></span>
        <?php else: ?>
            <a href="foods.php?page=<?= $p ?>&q=<?= urlencode($search) ?>"><?= $p ?></a>
        <?php endif; ?>
    <?php endfor; ?>

    <?php if ($windowEnd < $totalPages): ?>
        <?php if ($windowEnd < $totalPages - 1): ?><span class="ellipsis">&hellip;</span><?php endif; ?>
        <a href="foods.php?page=<?= $totalPages ?>&q=<?= urlencode($search) ?>"><?= $totalPages ?></a>
    <?php endif; ?>

    <?php if ($page < $totalPages): ?>
        <a href="foods.php?page=<?= $page + 1 ?>&q=<?= urlencode($search) ?>">Next &raquo;</a>
    <?php else: ?>
        <span class="disabled">Next &raquo;</span>
    <?php endif; ?>
</div>

<h2 style="margin-top:2rem;">Import Ingredient Dataset (CSV)</h2>
<p>Columns: <code>Food Name, Serving Grams, Calories, Protein, Fat, Carbohydrate, Category</code>. Nutrition values are per the given serving size (typically 100g). Category must be one of: <?= htmlspecialchars(implode(', ', FOOD_CATEGORIES)) ?>.</p>
<form method="post" enctype="multipart/form-data">
    <input type="hidden" name="action" value="import">
    <input type="file" name="csv_file" accept=".csv" required>
    <button type="submit" class="btn">Upload</button>
</form>

<?php render_footer(); ?>
