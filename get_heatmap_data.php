<?php
// api/get_heatmap_data.php - COMPLETE VERSION
require_once '../config/db.php';
header('Content-Type: application/json');

// Allow CORS
header('Access-Control-Allow-Origin: *');

// Get time filter
$period = $_GET['period'] ?? 'today';

// Calculate date range based on period
$today = date('Y-m-d');
switch ($period) {
    case 'today':
        $date_condition = "DATE(logged_at) = '$today'";
        break;
    case 'week':
        $week_start = date('Y-m-d', strtotime('monday this week'));
        $date_condition = "logged_at >= '$week_start'";
        break;
    case 'month':
        $month_start = date('Y-m-d', strtotime('first day of this month'));
        $date_condition = "logged_at >= '$month_start'";
        break;
    case 'all':
        $date_condition = "1=1"; // All records
        break;
    default:
        $date_condition = "DATE(logged_at) = '$today'";
}

// Get all campus zones
$zones_query = "SELECT * FROM community_zone ORDER BY zone_name";
$zones_result = mysqli_query($conn, $zones_query);

$zones_data = [];
$total_score = 0;
$zone_count = 0;

while ($zone = mysqli_fetch_assoc($zones_result)) {
    $zone_id = $zone['zone_id'];
    
    // Get activity data for this zone in the selected period
    $activity_query = "
        SELECT 
            COUNT(DISTINCT pi.user_id) as active_users,
            COALESCE(SUM(pi.item_count), 0) as items_reduced,
            COUNT(pi.item_id) as total_logs,
            COALESCE(AVG(pi.item_count), 0) as avg_items
        FROM plastic_item pi
        WHERE $date_condition
        AND EXISTS (
            SELECT 1 FROM users u 
            WHERE u.user_id = pi.user_id 
            AND u.email LIKE '%@wastenot.edu'
        )
    ";
    
    $activity_result = mysqli_query($conn, $activity_query);
    $activity = mysqli_fetch_assoc($activity_result);
    
    // Calculate dynamic score based on activity
    $base_score = $zone['activity_score'];
    $activity_multiplier = 1 + (($activity['items_reduced'] * 0.1) + ($activity['active_users'] * 5)) / 100;
    $dynamic_score = min(1000, floor($base_score * $activity_multiplier));
    
    // Get coordinates for APU campus
    $coordinates = getAPUCoordinates($zone['zone_name']);
    
    // Determine heat level
    $heat_level = 'low';
    $color = '#4CAF50';
    
    if ($dynamic_score > 600) {
        $heat_level = 'high';
        $color = '#F44336';
    } elseif ($dynamic_score > 300) {
        $heat_level = 'medium';
        $color = '#FFC107';
    }
    
    $zones_data[] = [
        'id' => $zone_id,
        'name' => $zone['zone_name'],
        'location' => $zone['location'],
        'score' => $dynamic_score,
        'active_users' => (int)$activity['active_users'],
        'items_reduced' => (int)$activity['items_reduced'],
        'total_logs' => (int)$activity['total_logs'],
        'avg_items' => round($activity['avg_items'], 1),
        'heat_level' => $heat_level,
        'color' => $color,
        'coordinates' => $coordinates
    ];
    
    $total_score += $dynamic_score;
    $zone_count++;
}

// Get recent activities for all zones
$activities_query = "
    SELECT 
        ual.activity_type,
        ual.details,
        u.name as user_name,
        DATE_FORMAT(ual.activity_time, '%H:%i') as time,
        DATE_FORMAT(ual.activity_time, '%b %d') as date
    FROM user_activity_log ual
    JOIN users u ON ual.user_id = u.user_id
    WHERE ual.activity_time >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    ORDER BY ual.activity_time DESC
    LIMIT 15
";
$activities_result = mysqli_query($conn, $activities_query);

$recent_activities = [];
while ($activity = mysqli_fetch_assoc($activities_result)) {
    $recent_activities[] = [
        'type' => $activity['activity_type'],
        'details' => $activity['details'],
        'user' => $activity['user_name'],
        'time' => $activity['time'],
        'date' => $activity['date']
    ];
}

// Calculate summary statistics
$summary = [
    'total_zones' => $zone_count,
    'total_score' => $total_score,
    'avg_score' => $zone_count > 0 ? round($total_score / $zone_count) : 0,
    'total_items_reduced' => array_sum(array_column($zones_data, 'items_reduced')),
    'total_active_users' => array_sum(array_column($zones_data, 'active_users')),
    'period' => $period,
    'last_updated' => date('Y-m-d H:i:s')
];

echo json_encode([
    'success' => true,
    'summary' => $summary,
    'zones' => $zones_data,
    'recent_activities' => $recent_activities,
    'timestamp' => date('Y-m-d H:i:s')
]);

// Helper function to get APU campus coordinates
function getAPUCoordinates($zone_name) {
    $coordinates_map = [
        'Main Cafeteria' => ['x' => 25, 'y' => 60],
        'Library' => ['x' => 45, 'y' => 30],
        'Sports Complex' => ['x' => 70, 'y' => 70],
        'Student Lounge' => ['x' => 60, 'y' => 45],
        'Lecture Halls' => ['x' => 35, 'y' => 40],
        'Computer Lab' => ['x' => 50, 'y' => 25],
        'Food Court' => ['x' => 30, 'y' => 75],
        'Study Area' => ['x' => 55, 'y' => 35],
        'Administration Block' => ['x' => 15, 'y' => 35],
        'Green Space' => ['x' => 40, 'y' => 55],
        'Parking Area' => ['x' => 20, 'y' => 80],
        'Auditorium' => ['x' => 75, 'y' => 25]
    ];
    
    return $coordinates_map[$zone_name] ?? ['x' => 50, 'y' => 50];
}
?>