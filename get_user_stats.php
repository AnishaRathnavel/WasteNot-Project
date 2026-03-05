<?php
// api/get_user_stats.php
require_once '../config/db.php';
header('Content-Type: application/json');

session_start();
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Not authenticated']);
    exit();
}

$user_id = $_SESSION['user_id'];

// Weekly stats
$weekly_stats = mysqli_query($conn, 
    "SELECT 
        DATE(logged_at) as date,
        SUM(item_count) as daily_items,
        SUM(credits_earned) as daily_credits
     FROM plastic_item 
     WHERE user_id = $user_id 
     AND logged_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
     GROUP BY DATE(logged_at)
     ORDER BY date"
);

$weekly_data = [];
while ($row = mysqli_fetch_assoc($weekly_stats)) {
    $weekly_data[] = $row;
}

// Overall stats
$overall = mysqli_query($conn, 
    "SELECT 
        COUNT(*) as total_logs,
        SUM(item_count) as total_items,
        SUM(credits_earned) as total_credits_earned,
        AVG(item_count) as avg_daily_items
     FROM plastic_item 
     WHERE user_id = $user_id"
);
$overall_data = mysqli_fetch_assoc($overall);

// Recent activity
$recent = mysqli_query($conn, 
    "SELECT activity_type, details, activity_time 
     FROM user_activity_log 
     WHERE user_id = $user_id 
     ORDER BY activity_time DESC 
     LIMIT 5"
);

$recent_activity = [];
while ($row = mysqli_fetch_assoc($recent)) {
    $recent_activity[] = $row;
}

echo json_encode([
    'success' => true,
    'weekly_data' => $weekly_data,
    'overall_stats' => $overall_data,
    'recent_activity' => $recent_activity,
    'current_level' => 'Silver', // This would come from certificate table
    'next_level_progress' => 65 // Percentage to next level
]);
?>