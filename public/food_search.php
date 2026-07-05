<?php

require_once __DIR__ . '/../src/includes/auth.php';
require_once __DIR__ . '/../src/config/database.php';

require_login();

header('Content-Type: application/json');

$query = trim($_GET['q'] ?? '');

if ($query === '') {
    echo json_encode([]);
    exit;
}

$db = get_db_connection();
$stmt = $db->prepare('
    SELECT id, food_name, serving_grams, calories, protein, fat, carbohydrate, category
    FROM foods
    WHERE food_name LIKE ?
    ORDER BY food_name
    LIMIT 12
');
$stmt->execute(["%{$query}%"]);

echo json_encode($stmt->fetchAll());
