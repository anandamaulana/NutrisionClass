<?php

require_once __DIR__ . '/../src/includes/auth.php';
require_once __DIR__ . '/../src/includes/layout.php';
require_once __DIR__ . '/../src/includes/constants.php';
require_once __DIR__ . '/../src/config/database.php';

require_login();

$db = get_db_connection();

$totalFoods = (int) $db->query('SELECT COUNT(*) FROM foods')->fetchColumn();
$totalClassifications = (int) $db->query('SELECT COUNT(*) FROM classifications')->fetchColumn();
$healthyCount = (int) $db->query("SELECT COUNT(*) FROM classifications WHERE predicted_category = 'Healthy'")->fetchColumn();
$unhealthyCount = (int) $db->query("SELECT COUNT(*) FROM classifications WHERE predicted_category = 'Unhealthy'")->fetchColumn();

function category_counts(PDO $db, string $table, string $column): array
{
    $stmt = $db->query("SELECT {$column} AS category, COUNT(*) AS total FROM {$table} GROUP BY {$column}");
    $counts = array_fill_keys(FOOD_CATEGORIES, 0);
    foreach ($stmt->fetchAll() as $row) {
        $counts[$row['category']] = (int) $row['total'];
    }

    return $counts;
}

function render_bar_chart(array $counts): void
{
    $max = max(1, max($counts));
    foreach ($counts as $label => $count) {
        $width = round(($count / $max) * 100);
        echo '<div class="bar-row">';
        echo '<span>' . htmlspecialchars($label) . '</span>';
        echo '<span class="bar-track"><span class="bar-fill" style="width:' . $width . '%"></span></span>';
        echo '<span>' . $count . '</span>';
        echo '</div>';
    }
}

$classificationStats = category_counts($db, 'classifications', 'predicted_category');
$nutritionDistribution = category_counts($db, 'foods', 'category');

render_header('Dashboard');
?>

<div class="card-row">
    <div class="card">
        <div class="label">Total Foods</div>
        <div class="value"><?= $totalFoods ?></div>
    </div>
    <div class="card">
        <div class="label">Total Classification</div>
        <div class="value"><?= $totalClassifications ?></div>
    </div>
    <div class="card">
        <div class="label">Healthy Menus</div>
        <div class="value"><?= $healthyCount ?></div>
    </div>
    <div class="card">
        <div class="label">Unhealthy Menus</div>
        <div class="value"><?= $unhealthyCount ?></div>
    </div>
</div>

<p><a class="btn" href="classify.php">Run a classification</a></p>

<h2>Classification Statistics</h2>
<div class="bar-chart">
    <?php render_bar_chart($classificationStats); ?>
</div>

<h2>Nutrition Distribution (Food Dataset)</h2>
<div class="bar-chart">
    <?php render_bar_chart($nutritionDistribution); ?>
</div>

<?php render_footer(); ?>
