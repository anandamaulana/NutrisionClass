<?php

require_once __DIR__ . '/../src/includes/auth.php';
require_once __DIR__ . '/../src/includes/layout.php';
require_once __DIR__ . '/../src/config/database.php';

require_login();

$db = get_db_connection();
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $id = (int) ($_POST['id'] ?? 0);
    $stmt = $db->prepare('SELECT created_by FROM classifications WHERE id = ?');
    $stmt->execute([$id]);
    $owner = $stmt->fetchColumn();

    if ($owner !== false && ($user['role'] === 'administrator' || (int) $owner === (int) $user['id'])) {
        $db->prepare('DELETE FROM classifications WHERE id = ?')->execute([$id]);
        set_flash('success', 'Classification deleted.');
    } else {
        set_flash('error', 'You are not allowed to delete this record.');
    }
    header('Location: history.php');
    exit;
}

$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

$where = [];
$params = [];
if ($dateFrom !== '') {
    $where[] = 'c.created_at >= ?';
    $params[] = $dateFrom . ' 00:00:00';
}
if ($dateTo !== '') {
    $where[] = 'c.created_at <= ?';
    $params[] = $dateTo . ' 23:59:59';
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$countStmt = $db->prepare("SELECT COUNT(*) FROM classifications c {$whereSql}");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

$stmt = $db->prepare("
    SELECT c.*, u.name AS user_name
    FROM classifications c
    LEFT JOIN users u ON u.id = c.created_by
    {$whereSql}
    ORDER BY c.created_at DESC
    LIMIT {$perPage} OFFSET {$offset}
");
$stmt->execute($params);
$records = $stmt->fetchAll();
$totalPages = max(1, (int) ceil($total / $perPage));

render_header('Classification History');
render_flash();
?>

<form method="get" class="toolbar">
    <div class="field" style="margin-bottom:0;">
        <label for="date_from">From</label>
        <input type="date" id="date_from" name="date_from" value="<?= htmlspecialchars($dateFrom) ?>">
    </div>
    <div class="field" style="margin-bottom:0;">
        <label for="date_to">To</label>
        <input type="date" id="date_to" name="date_to" value="<?= htmlspecialchars($dateTo) ?>">
    </div>
    <button type="submit" class="btn btn-secondary" style="align-self:flex-end;">Filter</button>
    <a class="btn" style="align-self:flex-end;" href="reports.php?date_from=<?= urlencode($dateFrom) ?>&date_to=<?= urlencode($dateTo) ?>">Go to Reports</a>
</form>

<table>
    <thead>
        <tr>
            <th>Date</th><th>Food</th><th>Calories</th><th>Protein</th><th>Fat</th><th>Carbs</th>
            <th>Result</th><th>User</th><th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($records as $record): ?>
            <tr>
                <td><?= htmlspecialchars($record['created_at']) ?></td>
                <td><?= htmlspecialchars($record['food_name']) ?></td>
                <td><?= htmlspecialchars($record['calories']) ?></td>
                <td><?= htmlspecialchars($record['protein']) ?></td>
                <td><?= htmlspecialchars($record['fat']) ?></td>
                <td><?= htmlspecialchars($record['carbohydrate']) ?></td>
                <td><?= category_badge($record['predicted_category']) ?></td>
                <td><?= htmlspecialchars($record['user_name'] ?? 'Unknown') ?></td>
                <td>
                    <a href="classification_view.php?id=<?= $record['id'] ?>">View</a>
                    &middot;
                    <a href="reports.php?id=<?= $record['id'] ?>&format=pdf">PDF</a>
                    <?php if ($user['role'] === 'administrator' || (int) $record['created_by'] === (int) $user['id']): ?>
                        &middot;
                        <form class="inline" method="post" onsubmit="return confirm('Delete this record?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $record['id'] ?>">
                            <button type="submit" style="background:none;border:none;color:#b3261e;cursor:pointer;padding:0;">Delete</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$records): ?>
            <tr><td colspan="9">No classification history found.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<div class="pagination">
    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
        <?php if ($p === $page): ?>
            <span class="current"><?= $p ?></span>
        <?php else: ?>
            <a href="history.php?page=<?= $p ?>&date_from=<?= urlencode($dateFrom) ?>&date_to=<?= urlencode($dateTo) ?>"><?= $p ?></a>
        <?php endif; ?>
    <?php endfor; ?>
</div>

<?php render_footer(); ?>
