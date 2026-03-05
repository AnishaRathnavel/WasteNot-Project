<?php
// api/search_alternatives.php
require_once '../config/db.php';
header('Content-Type: application/json');

$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$category = isset($_GET['category']) ? mysqli_real_escape_string($conn, $_GET['category']) : '';

$query = "SELECT * FROM plastic_alternative WHERE 1=1";

if (!empty($search)) {
    $query .= " AND (name LIKE '%$search%' OR description LIKE '%$search%')";
}

if (!empty($category) && $category !== 'all') {
    $query .= " AND category = '$category'";
}

$query .= " ORDER BY name LIMIT 20";

$result = mysqli_query($conn, $query);

$alternatives = [];
while ($row = mysqli_fetch_assoc($result)) {
    $alternatives[] = [
        'id' => $row['alt_id'],
        'name' => $row['name'],
        'category' => $row['category'],
        'description' => $row['description'],
        'link' => $row['link_url'],
        'image' => getAlternativeImage($row['category'])
    ];
}

echo json_encode([
    'success' => true,
    'count' => count($alternatives),
    'alternatives' => $alternatives
]);

function getAlternativeImage($category) {
    $images = [
        'Bottles' => '💧',
        'Bags' => '👜',
        'Food Storage' => '🍱',
        'Drinkware' => '🥤',
        'Personal Care' => '🪥',
        'Electronics' => '📱'
    ];
    return $images[$category] ?? '🌱';
}
?>