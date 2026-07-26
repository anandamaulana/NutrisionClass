<?php

require_once __DIR__ . '/../src/includes/auth.php';
require_once __DIR__ . '/../src/includes/layout.php';
require_once __DIR__ . '/../src/config/database.php';
require_once __DIR__ . '/../src/services/Knn.php';
require_once __DIR__ . '/../src/includes/insight.php';

require_login();

$db = get_db_connection();
$settings = $db->query('SELECT * FROM settings ORDER BY id DESC LIMIT 1')->fetch();
$kValue = (int) ($settings['k_value'] ?? 3);

$result = null;
$errors = [];
$items = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedItems = $_POST['items'] ?? [];

    if (!is_array($postedItems) || count($postedItems) === 0) {
        $errors[] = 'Add at least one ingredient before classifying.';
    } else {
        $totals = ['calories' => 0.0, 'protein' => 0.0, 'fat' => 0.0, 'carbohydrate' => 0.0];
        $nameParts = [];

        foreach ($postedItems as $posted) {
            $foodId = (int) ($posted['food_id'] ?? 0);
            $grams = $posted['grams'] ?? '';

            if ($foodId <= 0 || !is_numeric($grams) || (float) $grams <= 0) {
                $errors[] = 'Each ingredient needs a valid selection and a positive gram amount.';
                continue;
            }

            $stmt = $db->prepare('SELECT * FROM foods WHERE id = ?');
            $stmt->execute([$foodId]);
            $food = $stmt->fetch();

            if (!$food) {
                $errors[] = 'One of the selected ingredients no longer exists in the dataset.';
                continue;
            }

            $grams = (float) $grams;
            $scale = $grams / (float) $food['serving_grams'];

            $scaled = [
                'calories' => (float) $food['calories'] * $scale,
                'protein' => (float) $food['protein'] * $scale,
                'fat' => (float) $food['fat'] * $scale,
                'carbohydrate' => (float) $food['carbohydrate'] * $scale,
            ];

            foreach ($scaled as $key => $value) {
                $totals[$key] += $value;
            }

            $items[] = ['food_name' => $food['food_name'], 'grams' => $grams] + $scaled;
            $nameParts[] = "{$food['food_name']} ({$grams}g)";
        }

        if (!$errors) {
            $menuName = implode(' + ', $nameParts);
            $result = Knn::classify($db, $totals, $kValue);

            $stmt = $db->prepare('INSERT INTO classifications (food_name, calories, protein, fat, carbohydrate, predicted_category, k_value, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                $menuName,
                $totals['calories'],
                $totals['protein'],
                $totals['fat'],
                $totals['carbohydrate'],
                $result['prediction'],
                $kValue,
                current_user()['id'],
            ]);

            $result['menu_name'] = $menuName;
            $result['totals'] = $totals;
        }
    }
}

render_header('Classify Menu');
foreach ($errors as $error) {
    flash_message('error', $error);
}
?>

<p style="color:#7c6b83; font-size:0.9rem;">
    Cari dan tambahkan bahan satu per satu (mis. "ikan lele", "nasi", "jeruk", "tempe") — nilai gizinya
    diambil dari dataset dan dijumlah otomatis sesuai berat (gram) yang Anda tentukan.
</p>

<div class="field" style="position:relative; max-width:420px;">
    <label for="ingredient-search">Cari Bahan</label>
    <input type="text" id="ingredient-search" autocomplete="off" placeholder="mis. ikan lele, nasi, jeruk, tempe...">
    <div id="ingredient-suggestions" class="suggestions"></div>
</div>

<table style="margin-top:1rem;">
    <thead>
        <tr>
            <th>Bahan</th>
            <th style="width:110px;">Gram</th>
            <th>Kalori</th>
            <th>Protein</th>
            <th>Lemak</th>
            <th>Karbohidrat</th>
            <th></th>
        </tr>
    </thead>
    <tbody id="ingredient-rows">
        <tr id="empty-row"><td colspan="7" style="color:#a596ac;">Belum ada bahan ditambahkan.</td></tr>
    </tbody>
    <tfoot>
        <tr style="font-weight:700;">
            <td>Total</td>
            <td></td>
            <td id="total-calories">0</td>
            <td id="total-protein">0</td>
            <td id="total-fat">0</td>
            <td id="total-carbohydrate">0</td>
            <td></td>
        </tr>
    </tfoot>
</table>

<form method="post" id="classify-form">
    <div id="hidden-inputs"></div>
    <p style="color:#7c6b83; font-size:0.85rem;">Menggunakan K = <?= $kValue ?> (diatur di Settings).</p>
    <button type="submit" class="btn" id="classify-btn" disabled>Classify</button>
</form>

<?php if ($result): ?>
    <h2 style="margin-top:2rem;">Result</h2>
    <p style="color:#7c6b83;"><?= htmlspecialchars($result['menu_name']) ?></p>
    <div class="card-row">
        <div class="card">
            <div class="label">Prediction</div>
            <div class="value"><?= category_badge($result['prediction']) ?></div>
        </div>
        <div class="card">
            <div class="label">Confidence</div>
            <div class="value"><?= $result['confidence'] ?>%</div>
        </div>
        <div class="card">
            <div class="label">Total Calories</div>
            <div class="value"><?= number_format($result['totals']['calories'], 0) ?></div>
        </div>
    </div>

    <h2>Nearest Neighbors (K=<?= $kValue ?>)</h2>
    <table>
        <thead>
            <tr><th>Food</th><th>Distance</th><th>Category</th></tr>
        </thead>
        <tbody>
            <?php foreach ($result['neighbors'] as $neighbor): ?>
                <tr>
                    <td><?= htmlspecialchars($neighbor['food_name']) ?></td>
                    <td><?= number_format($neighbor['distance'], 4) ?></td>
                    <td><?= category_badge($neighbor['category']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h2 style="margin-top:2rem;">Kesimpulan</h2>
    <?php render_classification_insight($result['totals'], $result['prediction']); ?>

    <?php render_k_comparison($db, $result['totals'], $kValue); ?>
<?php endif; ?>

<script src="assets/classify.js"></script>

<?php render_footer(); ?>
