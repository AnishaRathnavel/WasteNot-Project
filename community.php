 <?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/db.php';
require_once '../auth/auth_check.php';

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Moderator') {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$user_id = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'GET') {
    switch ($action) {
        case 'get_stats':
            $reports = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM user_reports WHERE status='pending'"))['count'];
            $posts = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM user_posts WHERE status='flagged'"))['count'];
            $users = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(DISTINCT user_id) as count FROM user_activity_log WHERE activity_time >= DATE_SUB(NOW(), INTERVAL 7 DAY)"))['count'];
            $activities = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM suspicious_activities WHERE status='pending' AND severity='high'"))['count'];
            echo json_encode([
                'pending_reports' => $reports,
                'flagged_posts' => $posts,
                'active_users' => $users,
                'suspicious_activities' => $activities
            ]);
            break;

        case 'get_posts':
            $limit = intval($_GET['limit'] ?? 10);
            $offset = intval($_GET['offset'] ?? 0);
            $query = mysqli_query($conn, 
                "SELECT p.*, u.name as user_name, u2.name as flagged_by_name, cz.zone_name
                 FROM user_posts p
                 LEFT JOIN users u ON p.user_id = u.user_id
                 LEFT JOIN users u2 ON p.flagged_by = u2.user_id
                 LEFT JOIN community_zone cz ON p.zone_id = cz.zone_id
                 WHERE p.status = 'flagged'
                 ORDER BY p.created_at DESC 
                 LIMIT $limit OFFSET $offset"
            );
            $posts = [];
            while($row = mysqli_fetch_assoc($query)) $posts[] = $row;
            echo json_encode(['posts' => $posts, 'total' => count($posts)]);
            break;

        case 'get_reports':
            $limit = intval($_GET['limit'] ?? 10);
            $offset = intval($_GET['offset'] ?? 0);
            $query = mysqli_query($conn, 
                "SELECT r.*, u.name as reporter_name, u2.name as assigned_name
                 FROM user_reports r
                 LEFT JOIN users u ON r.reported_by = u.user_id
                 LEFT JOIN users u2 ON r.assigned_to = u2.user_id
                 ORDER BY r.created_at DESC 
                 LIMIT $limit OFFSET $offset"
            );
            $reports = [];
            while($row = mysqli_fetch_assoc($query)) $reports[] = $row;
            echo json_encode(['reports' => $reports, 'total' => count($reports)]);
            break;

        case 'get_zones':
            $limit = intval($_GET['limit'] ?? 10);
            $query = mysqli_query($conn, 
                "SELECT cz.*, COUNT(DISTINCT pi.user_id) as active_users, SUM(pi.item_count) as items_reduced
                 FROM community_zone cz
                 LEFT JOIN plastic_item pi ON cz.zone_id = pi.zone_id AND pi.logged_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                 GROUP BY cz.zone_id
                 ORDER BY cz.activity_score DESC 
                 LIMIT $limit"
            );
            $zones = [];
            while($row = mysqli_fetch_assoc($query)) $zones[] = $row;
            echo json_encode(['zones' => $zones]);
            break;

        case 'get_activities':
            $limit = intval($_GET['limit'] ?? 10);
            $query = mysqli_query($conn, 
                "SELECT sa.*, u.name as user_name 
                 FROM suspicious_activities sa
                 LEFT JOIN users u ON sa.user_id = u.user_id
                 ORDER BY sa.reported_at DESC 
                 LIMIT $limit"
            );
            $activities = [];
            while($row = mysqli_fetch_assoc($query)) $activities[] = $row;
            echo json_encode(['activities' => $activities]);
            break;

        case 'get_challenges':
            $status = $_GET['status'] ?? 'active';
            $query = mysqli_query($conn, 
                "SELECT c.*, u.name as creator_name, 
                        COUNT(DISTINCT pi.user_id) as participants,
                        SUM(pi.item_count) as items_reduced
                 FROM challenge c
                 LEFT JOIN users u ON c.created_by = u.user_id
                 LEFT JOIN plastic_item pi ON c.challenge_id = pi.challenge_id
                 WHERE c.status = '$status'
                 GROUP BY c.challenge_id
                 ORDER BY c.start_date DESC"
            );
            $challenges = [];
            while($row = mysqli_fetch_assoc($query)) $challenges[] = $row;
            echo json_encode(['challenges' => $challenges]);
            break;

        case 'get_post_details':
            $post_id = intval($_GET['id']);
            $query = mysqli_query($conn, 
                "SELECT p.*, u.name as user_name, cz.zone_name
                 FROM user_posts p
                 LEFT JOIN users u ON p.user_id = u.user_id
                 LEFT JOIN community_zone cz ON p.zone_id = cz.zone_id
                 WHERE p.post_id = $post_id"
            );
            $post = mysqli_fetch_assoc($query);
            echo json_encode($post);
            break;

        case 'get_report_details':
            $report_id = intval($_GET['id']);
            $query = mysqli_query($conn, 
                "SELECT r.*, u.name as reporter_name, u2.name as assigned_name
                 FROM user_reports r
                 LEFT JOIN users u ON r.reported_by = u.user_id
                 LEFT JOIN users u2 ON r.assigned_to = u2.user_id
                 WHERE r.report_id = $report_id"
            );
            $report = mysqli_fetch_assoc($query);
            echo json_encode($report);
            break;

        case 'get_analytics':
            $period = $_GET['period'] ?? 'week';
            $days = $period === 'week' ? 7 : ($period === 'month' ? 30 : 90);
            
            $activity_query = mysqli_query($conn, 
                "SELECT DATE(created_at) as date, COUNT(*) as count 
                 FROM user_activity_log 
                 WHERE created_at >= DATE_SUB(NOW(), INTERVAL $days DAY)
                 GROUP BY DATE(created_at)
                 ORDER BY date"
            );
            $activities = [];
            while($row = mysqli_fetch_assoc($activity_query)) $activities[] = $row;
            
            $post_stats_query = mysqli_query($conn, "SELECT status, COUNT(*) as count FROM user_posts GROUP BY status");
            $post_stats = [];
            while($row = mysqli_fetch_assoc($post_stats_query)) $post_stats[$row['status']] = $row['count'];
            
            $report_stats_query = mysqli_query($conn, "SELECT status, COUNT(*) as count FROM user_reports GROUP BY status");
            $report_stats = [];
            while($row = mysqli_fetch_assoc($report_stats_query)) $report_stats[$row['status']] = $row['count'];
            
            echo json_encode([
                'activities' => $activities,
                'post_stats' => $post_stats,
                'report_stats' => $report_stats
            ]);
            break;

        default:
            http_response_code(400);
            echo json_encode(['error' => 'Invalid action']);
    }
} elseif ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    switch ($action) {
        case 'approve_post':
            $post_id = intval($data['post_id']);
            $query = "UPDATE user_posts SET status = 'active', flagged_by = NULL, flag_reason = NULL, updated_at = NOW() WHERE post_id = $post_id";
            mysqli_query($conn, $query);
            
            $log_query = "INSERT INTO moderator_actions (moderator_id, action_type, target_type, target_id, description, ip_address) VALUES ($user_id, 'post_approved', 'post', $post_id, 'Post approved by moderator', '{$_SERVER['REMOTE_ADDR']}')";
            mysqli_query($conn, $log_query);
            
            echo json_encode(['success' => true, 'message' => 'Post approved']);
            break;

        case 'reject_post':
            $post_id = intval($data['post_id']);
            $reason = mysqli_real_escape_string($conn, $data['reason']);
            $query = "UPDATE user_posts SET status = 'removed', flag_reason = '$reason', updated_at = NOW() WHERE post_id = $post_id";
            mysqli_query($conn, $query);
            
            $log_query = "INSERT INTO moderator_actions (moderator_id, action_type, target_type, target_id, description, ip_address) VALUES ($user_id, 'post_rejected', 'post', $post_id, 'Post rejected: $reason', '{$_SERVER['REMOTE_ADDR']}')";
            mysqli_query($conn, $log_query);
            
            echo json_encode(['success' => true, 'message' => 'Post rejected']);
            break;

        case 'resolve_report':
            $report_id = intval($data['report_id']);
            $resolution = mysqli_real_escape_string($conn, $data['resolution']);
            $action_taken = mysqli_real_escape_string($conn, $data['action_taken']);
            
            $query = "UPDATE user_reports SET status = 'resolved', assigned_to = $user_id, resolved_at = NOW(), resolution = '$resolution' WHERE report_id = $report_id";
            mysqli_query($conn, $query);
            
            $log_query = "INSERT INTO moderator_actions (moderator_id, action_type, target_type, target_id, description, ip_address) VALUES ($user_id, 'report_resolved', 'report', $report_id, 'Report resolved: $resolution ($action_taken)', '{$_SERVER['REMOTE_ADDR']}')";
            mysqli_query($conn, $log_query);
            
            echo json_encode(['success' => true, 'message' => 'Report resolved']);
            break;

        case 'assign_report':
            $report_id = intval($data['report_id']);
            $query = "UPDATE user_reports SET assigned_to = $user_id, status = 'reviewing' WHERE report_id = $report_id";
            mysqli_query($conn, $query);
            
            $log_query = "INSERT INTO moderator_actions (moderator_id, action_type, target_type, target_id, description, ip_address) VALUES ($user_id, 'report_assigned', 'report', $report_id, 'Report assigned to moderator', '{$_SERVER['REMOTE_ADDR']}')";
            mysqli_query($conn, $log_query);
            
            echo json_encode(['success' => true, 'message' => 'Report assigned']);
            break;

        case 'resolve_activity':
            $activity_id = intval($data['activity_id']);
            $resolution = mysqli_real_escape_string($conn, $data['resolution']);
            
            $query = "UPDATE suspicious_activities SET status = 'resolved', reviewed_by = $user_id, reviewed_at = NOW(), notes = '$resolution' WHERE activity_id = $activity_id";
            mysqli_query($conn, $query);
            
            $log_query = "INSERT INTO moderator_actions (moderator_id, action_type, target_type, target_id, description, ip_address) VALUES ($user_id, 'activity_resolved', 'activity', $activity_id, 'Suspicious activity resolved: $resolution', '{$_SERVER['REMOTE_ADDR']}')";
            mysqli_query($conn, $log_query);
            
            echo json_encode(['success' => true, 'message' => 'Activity resolved']);
            break;

        case 'update_zone':
            $zone_id = intval($data['zone_id']);
            $zone_name = mysqli_real_escape_string($conn, $data['zone_name']);
            $location = mysqli_real_escape_string($conn, $data['location']);
            $activity_score = intval($data['activity_score']);
            
            $query = "UPDATE community_zone SET zone_name = '$zone_name', location = '$location', activity_score = $activity_score WHERE zone_id = $zone_id";
            mysqli_query($conn, $query);
            
            $log_query = "INSERT INTO moderator_actions (moderator_id, action_type, target_type, target_id, description, ip_address) VALUES ($user_id, 'zone_updated', 'zone', $zone_id, 'Zone updated: $zone_name', '{$_SERVER['REMOTE_ADDR']}')";
            mysqli_query($conn, $log_query);
            
            echo json_encode(['success' => true, 'message' => 'Zone updated']);
            break;

        case 'add_zone':
            $zone_name = mysqli_real_escape_string($conn, $data['zone_name']);
            $location = mysqli_real_escape_string($conn, $data['location']);
            
            $query = "INSERT INTO community_zone (zone_name, location, activity_score) VALUES ('$zone_name', '$location', 0)";
            mysqli_query($conn, $query);
            $zone_id = mysqli_insert_id($conn);
            
            $log_query = "INSERT INTO moderator_actions (moderator_id, action_type, target_type, target_id, description, ip_address) VALUES ($user_id, 'zone_added', 'zone', $zone_id, 'New zone added: $zone_name', '{$_SERVER['REMOTE_ADDR']}')";
            mysqli_query($conn, $log_query);
            
            echo json_encode(['success' => true, 'message' => 'Zone added', 'zone_id' => $zone_id]);
            break;

        case 'delete_zone':
            $zone_id = intval($data['zone_id']);
            $query = "DELETE FROM community_zone WHERE zone_id = $zone_id";
            mysqli_query($conn, $query);
            
            $log_query = "INSERT INTO moderator_actions (moderator_id, action_type, target_type, target_id, description, ip_address) VALUES ($user_id, 'zone_deleted', 'zone', $zone_id, 'Zone deleted', '{$_SERVER['REMOTE_ADDR']}')";
            mysqli_query($conn, $log_query);
            
            echo json_encode(['success' => true, 'message' => 'Zone deleted']);
            break;

        case 'update_challenge_status':
            $challenge_id = intval($data['challenge_id']);
            $new_status = mysqli_real_escape_string($conn, $data['new_status']);
            
            $query = "UPDATE challenge SET status = '$new_status' WHERE challenge_id = $challenge_id";
            mysqli_query($conn, $query);
            
            $log_query = "INSERT INTO moderator_actions (moderator_id, action_type, target_type, target_id, description, ip_address) VALUES ($user_id, 'challenge_status', 'challenge', $challenge_id, 'Challenge status updated to $new_status', '{$_SERVER['REMOTE_ADDR']}')";
            mysqli_query($conn, $log_query);
            
            echo json_encode(['success' => true, 'message' => 'Challenge status updated']);
            break;

        case 'add_challenge_note':
            $challenge_id = intval($data['challenge_id']);
            $note = mysqli_real_escape_string($conn, $data['note']);
            
            $query = "INSERT INTO challenge_notes (challenge_id, moderator_id, note, created_at) VALUES ($challenge_id, $user_id, '$note', NOW())";
            mysqli_query($conn, $query);
            
            $log_query = "INSERT INTO moderator_actions (moderator_id, action_type, target_type, target_id, description, ip_address) VALUES ($user_id, 'challenge_note', 'challenge', $challenge_id, 'Note added: $note', '{$_SERVER['REMOTE_ADDR']}')";
            mysqli_query($conn, $log_query);
            
            echo json_encode(['success' => true, 'message' => 'Note added']);
            break;

        case 'warn_user':
            $user_to_warn = intval($data['user_id']);
            $warning_message = mysqli_real_escape_string($conn, $data['warning_message']);
            
            $query = "INSERT INTO user_warnings (user_id, moderator_id, warning_message, created_at) VALUES ($user_to_warn, $user_id, '$warning_message', NOW())";
            mysqli_query($conn, $query);
            
            $log_query = "INSERT INTO moderator_actions (moderator_id, action_type, target_type, target_id, description, ip_address) VALUES ($user_id, 'user_warned', 'user', $user_to_warn, 'User warned: $warning_message', '{$_SERVER['REMOTE_ADDR']}')";
            mysqli_query($conn, $log_query);
            
            echo json_encode(['success' => true, 'message' => 'User warned']);
            break;

        default:
            http_response_code(400);
            echo json_encode(['error' => 'Invalid action']);
    }
} elseif ($method === 'PUT') {
    parse_str(file_get_contents("php://input"), $data);
    
    switch ($action) {
        case 'update_profile':
            $name = mysqli_real_escape_string($conn, $data['name']);
            $email = mysqli_real_escape_string($conn, $data['email']);
            
            $query = "UPDATE users SET name = '$name', email = '$email' WHERE user_id = $user_id";
            mysqli_query($conn, $query);
            
            $_SESSION['name'] = $name;
            $_SESSION['email'] = $email;
            
            echo json_encode(['success' => true, 'message' => 'Profile updated']);
            break;

        case 'update_notifications':
            $email_notifications = isset($data['email_notifications']) ? 1 : 0;
            $push_notifications = isset($data['push_notifications']) ? 1 : 0;
            $report_alerts = isset($data['report_alerts']) ? 1 : 0;
            $post_alerts = isset($data['post_alerts']) ? 1 : 0;
            
            $query = "UPDATE users SET email_notifications = $email_notifications, push_notifications = $push_notifications WHERE user_id = $user_id";
            mysqli_query($conn, $query);
            
            echo json_encode(['success' => true, 'message' => 'Notifications updated']);
            break;

        default:
            http_response_code(400);
            echo json_encode(['error' => 'Invalid action']);
    }
} elseif ($method === 'DELETE') {
    switch ($action) {
        case 'delete_post':
            $post_id = intval($_GET['id']);
            $query = "DELETE FROM user_posts WHERE post_id = $post_id";
            mysqli_query($conn, $query);
            
            $log_query = "INSERT INTO moderator_actions (moderator_id, action_type, target_type, target_id, description, ip_address) VALUES ($user_id, 'post_deleted', 'post', $post_id, 'Post permanently deleted', '{$_SERVER['REMOTE_ADDR']}')";
            mysqli_query($conn, $log_query);
            
            echo json_encode(['success' => true, 'message' => 'Post deleted']);
            break;

        case 'delete_report':
            $report_id = intval($_GET['id']);
            $query = "DELETE FROM user_reports WHERE report_id = $report_id";
            mysqli_query($conn, $query);
            
            $log_query = "INSERT INTO moderator_actions (moderator_id, action_type, target_type, target_id, description, ip_address) VALUES ($user_id, 'report_deleted', 'report', $report_id, 'Report deleted', '{$_SERVER['REMOTE_ADDR']}')";
            mysqli_query($conn, $log_query);
            
            echo json_encode(['success' => true, 'message' => 'Report deleted']);
            break;

        default:
            http_response_code(400);
            echo json_encode(['error' => 'Invalid action']);
    }
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
}
?>