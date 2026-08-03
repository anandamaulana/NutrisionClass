<?php

require_once __DIR__ . '/../src/includes/auth.php';
require_once __DIR__ . '/../src/includes/layout.php';
require_once __DIR__ . '/../src/config/database.php';
require_once __DIR__ . '/../src/services/Knn.php';
require_once __DIR__ . '/../src/includes/insight.php';

require_login();

$db = get_db_connection();
$id = (int) ($_GET['id'] ?? 0);

$stmt = $db->prepare('SELECT c.*, u.name AS user_name FROM classifications c LEFT JOIN users u ON u.id = c.created_by WHERE c.id = ?');
$stmt->execute([$id]);
$record = $stmt->fetch();

if (!$record) {
    set_flash('error', 'Classification record not found.');
    header('Location: history.php');
    exit;
}

$totals = [
    'calories' => (float) $record['calories'],
    'protein' => (float) $record['protein'],
    'fat' => (float) $record['fat'],
    'carbohydrate' => (float) $record['carbohydrate'],
];

$neighbors = [];
try {
    $result = Knn::classify($db, $totals, (int) $record['k_value']);
    $neighbors = $result['neighbors'];
} catch (RuntimeException $e) {
    // Food dataset may have changed since this classification was made; skip neighbor recomputation.
}

render_header('Classification Detail');
?>

<?php render_report_letterhead($record['food_name'], 'assets/images/logo.png'); ?>

<div class="card-row">
    <div class="card">
        <div class="label">Menu</div>
        <div class="value" style="font-size:1.1rem;"><?= htmlspecialchars($record['food_name']) ?></div>
    </div>
    <div class="card">
        <div class="label">Prediction</div>
        <div class="value"><?= category_badge($record['predicted_category']) ?></div>
    </div>
    <div class="card">
        <div class="label">K Value</div>
        <div class="value"><?= (int) $record['k_value'] ?></div>
    </div>
</div>

<table>
    <tbody>
        <tr><th>Date</th><td><?= htmlspecialchars($record['created_at']) ?></td></tr>
        <tr><th>Calories</th><td><?= htmlspecialchars($record['calories']) ?></td></tr>
        <tr><th>Protein</th><td><?= htmlspecialchars($record['protein']) ?></td></tr>
        <tr><th>Fat</th><td><?= htmlspecialchars($record['fat']) ?></td></tr>
        <tr><th>Carbohydrate</th><td><?= htmlspecialchars($record['carbohydrate']) ?></td></tr>
        <tr><th>Classified By</th><td><?= htmlspecialchars($record['user_name'] ?? 'Unknown') ?></td></tr>
    </tbody>
</table>

<?php if ($neighbors): ?>
    <h2 style="margin-top:1.5rem;">Nearest Neighbors</h2>
    <table>
        <thead><tr><th>Food</th><th>Distance</th><th>Category</th></tr></thead>
        <tbody>
            <?php foreach ($neighbors as $neighbor): ?>
                <tr>
                    <td><?= htmlspecialchars($neighbor['food_name']) ?></td>
                    <td><?= number_format($neighbor['distance'], 4) ?></td>
                    <td><?= category_badge($neighbor['category']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<h2 style="margin-top:1.5rem;">Kesimpulan</h2>
<?php render_classification_insight($totals, $record['predicted_category']); ?>

<?php render_k_comparison($db, $totals, (int) $record['k_value']); ?>

<h2 style="margin-top:1.5rem;">Report</h2>
<p>Export this classification as a formal report.</p>
<p class="toolbar no-print">
    <a class="btn" href="reports.php?id=<?= $record['id'] ?>">View in Reports</a>
    <a class="btn" href="reports.php?id=<?= $record['id'] ?>&format=csv">Export Excel (CSV)</a>
    <a class="btn" href="reports.php?id=<?= $record['id'] ?>&format=pdf">Export PDF</a>
</p>

<h2 style="margin-top:1.5rem;">Print</h2>
<p class="no-print">Print this classification detail directly from the browser.</p>
<p class="no-print"><button type="button" class="btn btn-secondary" onclick="window.print()">Cetak / Print</button></p>

<?php render_report_signature(current_user()); ?>

<p class="no-print" style="margin-top:1rem;"><a class="btn btn-secondary" href="history.php">Back to History</a></p>

<?php render_footer(); ?>
