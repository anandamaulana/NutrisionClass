<?php

require_once __DIR__ . '/../src/includes/auth.php';
require_once __DIR__ . '/../src/includes/layout.php';
require_once __DIR__ . '/../src/config/database.php';
require_once __DIR__ . '/../src/services/ReportRange.php';
require_once __DIR__ . '/../vendor/autoload.php';

require_login();

$db = get_db_connection();

function fetch_report_rows(PDO $db, ?int $id, string $from, string $to): array
{
    if ($id) {
        $stmt = $db->prepare('
            SELECT c.*, u.name AS user_name FROM classifications c
            LEFT JOIN users u ON u.id = c.created_by
            WHERE c.id = ?
        ');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? [$row] : [];
    }

    $stmt = $db->prepare('
        SELECT c.*, u.name AS user_name FROM classifications c
        LEFT JOIN users u ON u.id = c.created_by
        WHERE c.created_at BETWEEN ? AND ?
        ORDER BY c.created_at DESC
    ');
    $stmt->execute([$from, $to]);
    return $stmt->fetchAll();
}

function build_report_html(string $title, array $rows): string
{
    ob_start();
    ?>
    <style>
        body { font-family: sans-serif; font-size: 12px; }
        h1 { font-size: 16px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #999; padding: 4px 6px; text-align: left; }
        th { background: #eee; }
    </style>
    <h1>NutriClass Classification Report</h1>
    <p><?= htmlspecialchars($title) ?> &mdash; generated <?= date('Y-m-d H:i') ?></p>
    <table>
        <thead>
            <tr><th>Date</th><th>Food</th><th>Calories</th><th>Protein</th><th>Fat</th><th>Carbs</th><th>Result</th><th>K</th><th>User</th></tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?= htmlspecialchars($row['created_at']) ?></td>
                    <td><?= htmlspecialchars($row['food_name']) ?></td>
                    <td><?= htmlspecialchars($row['calories']) ?></td>
                    <td><?= htmlspecialchars($row['protein']) ?></td>
                    <td><?= htmlspecialchars($row['fat']) ?></td>
                    <td><?= htmlspecialchars($row['carbohydrate']) ?></td>
                    <td><?= htmlspecialchars($row['predicted_category']) ?></td>
                    <td><?= htmlspecialchars($row['k_value']) ?></td>
                    <td><?= htmlspecialchars($row['user_name'] ?? 'Unknown') ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
                <tr><td colspan="9">No records found for this period.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    <?php
    return ob_get_clean();
}

$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
$period = $_GET['period'] ?? 'custom';
$month = $_GET['month'] ?? '';
$year = $_GET['year'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$format = $_GET['format'] ?? '';

$range = ReportRange::resolve($period, $month, $year, $dateFrom, $dateTo);
$rows = fetch_report_rows($db, $id, $range['from'], $range['to']);
$title = $id ? "Single record #{$id}" : $range['label'];

if ($format === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="nutriclass-report.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Date', 'Food', 'Calories', 'Protein', 'Fat', 'Carbohydrate', 'Result', 'K', 'User']);
    foreach ($rows as $row) {
        fputcsv($out, [
            $row['created_at'], $row['food_name'], $row['calories'], $row['protein'],
            $row['fat'], $row['carbohydrate'], $row['predicted_category'], $row['k_value'],
            $row['user_name'] ?? 'Unknown',
        ]);
    }
    fclose($out);
    exit;
}

if ($format === 'pdf') {
    $html = build_report_html($title, $rows);
    $dompdf = new \Dompdf\Dompdf();
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();
    $dompdf->stream('nutriclass-report.pdf', ['Attachment' => true]);
    exit;
}

render_header('Reports');
?>

<form method="get" class="toolbar">
    <div class="field" style="margin-bottom:0;">
        <label for="period">Period</label>
        <select id="period" name="period" onchange="document.querySelectorAll('.period-field').forEach(el => el.style.display = el.dataset.period === this.value ? 'block' : 'none')">
            <option value="custom" <?= $period === 'custom' ? 'selected' : '' ?>>Custom</option>
            <option value="monthly" <?= $period === 'monthly' ? 'selected' : '' ?>>Monthly</option>
            <option value="yearly" <?= $period === 'yearly' ? 'selected' : '' ?>>Yearly</option>
        </select>
    </div>
    <div class="field period-field" data-period="monthly" style="margin-bottom:0; <?= $period === 'monthly' ? '' : 'display:none;' ?>">
        <label for="month">Month</label>
        <input type="month" id="month" name="month" value="<?= htmlspecialchars($month) ?>">
    </div>
    <div class="field period-field" data-period="yearly" style="margin-bottom:0; <?= $period === 'yearly' ? '' : 'display:none;' ?>">
        <label for="year">Year</label>
        <input type="number" id="year" name="year" value="<?= htmlspecialchars($year) ?>" placeholder="2026">
    </div>
    <div class="field period-field" data-period="custom" style="margin-bottom:0; <?= $period === 'custom' ? '' : 'display:none;' ?>">
        <label for="date_from">From</label>
        <input type="date" id="date_from" name="date_from" value="<?= htmlspecialchars($dateFrom) ?>">
    </div>
    <div class="field period-field" data-period="custom" style="margin-bottom:0; <?= $period === 'custom' ? '' : 'display:none;' ?>">
        <label for="date_to">To</label>
        <input type="date" id="date_to" name="date_to" value="<?= htmlspecialchars($dateTo) ?>">
    </div>
    <button type="submit" class="btn btn-secondary" style="align-self:flex-end;">Preview</button>
</form>

<p>
    Showing: <strong><?= htmlspecialchars($title) ?></strong> (<?= count($rows) ?> record<?= count($rows) === 1 ? '' : 's' ?>)
</p>

<p class="toolbar">
    <a class="btn" href="reports.php?<?= http_build_query(array_merge($_GET, ['format' => 'csv'])) ?>">Export Excel (CSV)</a>
    <a class="btn" href="reports.php?<?= http_build_query(array_merge($_GET, ['format' => 'pdf'])) ?>">Export PDF</a>
</p>

<table>
    <thead>
        <tr><th>Date</th><th>Food</th><th>Calories</th><th>Protein</th><th>Fat</th><th>Carbs</th><th>Result</th><th>K</th><th>User</th></tr>
    </thead>
    <tbody>
        <?php foreach ($rows as $row): ?>
            <tr>
                <td><?= htmlspecialchars($row['created_at']) ?></td>
                <td><?= htmlspecialchars($row['food_name']) ?></td>
                <td><?= htmlspecialchars($row['calories']) ?></td>
                <td><?= htmlspecialchars($row['protein']) ?></td>
                <td><?= htmlspecialchars($row['fat']) ?></td>
                <td><?= htmlspecialchars($row['carbohydrate']) ?></td>
                <td><?= category_badge($row['predicted_category']) ?></td>
                <td><?= htmlspecialchars($row['k_value']) ?></td>
                <td><?= htmlspecialchars($row['user_name'] ?? 'Unknown') ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?>
            <tr><td colspan="9">No records found for this period.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<?php render_footer(); ?>
