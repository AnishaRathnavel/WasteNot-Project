<?php
// api/log_plastic.php
require_once '../config/db.php';
header('Content-Type: application/json');

session_start();
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Not authenticated']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Invalid request method']);
    exit();
}

$user_id = $_SESSION['user_id'];
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['item_type']) || !isset($data['item_count'])) {
    echo json_encode(['error' => 'Missing required fields']);
    exit();
}

$item_type = mysqli_real_escape_string($conn, $data['item_type']);
$item_count = (int)$data['item_count'];
$challenge_id = isset($data['challenge_id']) ? (int)$data['challenge_id'] : null;

// Calculate CO2 saved (approx 0.2kg per item)
$co2_saved = $item_count * 0.2;
$credits_earned = $item_count * 10;

$sql = "INSERT INTO plastic_item 
        (item_type, item_count, user_id, challenge_id, logged_at, co2_saved, credits_earned) 
        VALUES ('$item_type', $item_count, $user_id, " . 
        ($challenge_id ? "$challenge_id" : "NULL") . ", 
        CURDATE(), $co2_saved, $credits_earned)";

if (mysqli_query($conn, $sql)) {
    // Get updated stats
    $stats = mysqli_query($conn, 
        "SELECT SUM(item_count) as total_items, SUM(co2_saved) as total_co2 
         FROM plastic_item WHERE user_id = $user_id"
    );
    $stat = mysqli_fetch_assoc($stats);
    
    echo json_encode([
        'success' => true,
        'message' => 'Plastic item logged successfully',
        'credits_earned' => $credits_earned,
        'total_items' => $stat['total_items'] ?? 0,
        'total_co2' => round($stat['total_co2'] ?? 0, 2),
        'item_id' => mysqli_insert_id($conn)
    ]);
} else {
    echo json_encode(['error' => 'Database error: ' . mysqli_error($conn)]);
}
?>