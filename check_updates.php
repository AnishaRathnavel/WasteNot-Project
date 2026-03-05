<?php
// api/check_updates.php
require_once '../config/db.php';
header('Content-Type: application/json');

session_start();
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Not authenticated']);
    exit();
}

$user_id = $_SESSION['user_id'];

// Check for new challenges
$new_challenges = mysqli_query($conn, 
    "SELECT COUNT(*) as count FROM challenge 
     WHERE status = 'active' 
     AND start_date >= DATE_SUB(CURDATE(), INTERVAL 3 DAY)
     AND challenge_id NOT IN (
         SELECT DISTINCT challenge_id FROM plastic_item WHERE user_id = $user_id
     )"
);
$challenge_count = mysqli_fetch_assoc($new_challenges)['count'];

// Check for new certificates
$new_certificates = mysqli_query($conn, 
    "SELECT COUNT(*) as count FROM certificate 
     WHERE user_id = $user_id 
     AND issued_date >= DATE_SUB(CURDATE(), INTERVAL 1 DAY)"
);
$certificate_count = mysqli_fetch_assoc($new_certificates)['count'];

// Check for unread notifications
$unread_notifications = mysqli_query($conn, 
    "SELECT COUNT(*) as count FROM notifications 
     WHERE user_id = $user_id AND is_read = 0"
);
$notification_count = mysqli_fetch_assoc($unread_notifications)['count'] ?? 0;

echo json_encode([
    'success' => true,
    'new_challenges' => (int)$challenge_count,
    'new_certificates' => (int)$certificate_count,
    'unread_notifications' => (int)$notification_count,
    'timestamp' => time()
]);
?>