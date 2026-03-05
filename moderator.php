<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Credentials: true');

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Moderator') {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized', 'code' => 'UNAUTHORIZED']);
    exit();
}

require_once '../config/db.php';
require_once '../moderator/includes/moderator_functions.php';

$user_id = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);
$action = $_GET['action'] ?? '';
$id = $_GET['id'] ?? 0;

function response($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data);
    exit();
}

function validateRequired($data, $fields) {
    foreach ($fields as $field) {
        if (!isset($data[$field]) || empty(trim($data[$field]))) {
            response(['error' => "Missing required field: $field", 'code' => 'VALIDATION_ERROR'], 400);
        }
    }
}

if ($method === 'GET') {
    switch ($action) {
        case 'dashboard_stats':
            $stats = getModeratorStats($conn, $user_id);
            response(['success' => true, 'data' => $stats]);
            
        case 'flagged_posts':
            $limit = min(intval($_GET['limit'] ?? 20), 100);
            $page = intval($_GET['page'] ?? 1);
            $offset = ($page - 1) * $limit;
            
            $posts = getFlaggedPosts($conn, $limit);
            $total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM user_posts WHERE status='flagged'"))['count'];
            
            response([
                'success' => true,
                'data' => $posts,
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $total,
                    'pages' => ceil($total / $limit)
                ]
            ]);
            
        case 'pending_reports':
            $limit = min(intval($_GET['limit'] ?? 20), 100);
            $page = intval($_GET['page'] ?? 1);
            $offset = ($page - 1) * $limit;
            
            $query = mysqli_query($conn, 
                "SELECT r.*, u.name as reporter_name, u2.name as assigned_name
                 FROM user_reports r
                 LEFT JOIN users u ON r.reported_by = u.user_id
                 LEFT JOIN users u2 ON r.assigned_to = u2.user_id
                 WHERE r.status = 'pending'
                 ORDER BY r.created_at DESC 
                 LIMIT $limit OFFSET $offset"
            );
            $reports = [];
            while($row = mysqli_fetch_assoc($query)) $reports[] = $row;
            
            $total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM user_reports WHERE status='pending'"))['count'];
            
            response([
                'success' => true,
                'data' => $reports,
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $total,
                    'pages' => ceil($total / $limit)
                ]
            ]);
            
        case 'suspicious_activities':
            $limit = min(intval($_GET['limit'] ?? 20), 100);
            $activities = getRecentSuspiciousActivities($conn, $limit);
            response(['success' => true, 'data' => $activities]);
            
        case 'hot_zones':
            $limit = min(intval($_GET['limit'] ?? 10), 50);
            $zones = getHotZones($conn, $limit);
            response(['success' => true, 'data' => $zones]);
            
        case 'active_challenges':
            $limit = min(intval($_GET['limit'] ?? 10), 50);
            $challenges = getActiveChallenges($conn, $limit);
            response(['success' => true, 'data' => $challenges]);
            
        case 'moderator_actions':
            $limit = min(intval($_GET['limit'] ?? 20), 100);
            $actions = getModeratorActions($conn, $user_id, $limit);
            response(['success' => true, 'data' => $actions]);
            
        case 'post_details':
            $post_id = intval($id);
            if ($post_id <= 0) response(['error' => 'Invalid post ID', 'code' => 'INVALID_ID'], 400);
            
            $query = mysqli_query($conn, 
                "SELECT p.*, u.name as user_name, u2.name as flagged_by_name, cz.zone_name
                 FROM user_posts p
                 LEFT JOIN users u ON p.user_id = u.user_id
                 LEFT JOIN users u2 ON p.flagged_by = u2.user_id
                 LEFT JOIN community_zone cz ON p.zone_id = cz.zone_id
                 WHERE p.post_id = $post_id"
            );
            $post = mysqli_fetch_assoc($query);
            
            if (!$post) response(['error' => 'Post not found', 'code' => 'NOT_FOUND'], 404);
            response(['success' => true, 'data' => $post]);
            
        case 'report_details':
            $report_id = intval($id);
            if ($report_id <= 0) response(['error' => 'Invalid report ID', 'code' => 'INVALID_ID'], 400);
            
            $query = mysqli_query($conn, 
                "SELECT r.*, u.name as reporter_name, u2.name as assigned_name
                 FROM user_reports r
                 LEFT JOIN users u ON r.reported_by = u.user_id
                 LEFT JOIN users u2 ON r.assigned_to = u2.user_id
                 WHERE r.report_id = $report_id"
            );
            $report = mysqli_fetch_assoc($query);
            
            if (!$report) response(['error' => 'Report not found', 'code' => 'NOT_FOUND'], 404);
            response(['success' => true, 'data' => $report]);
            
        case 'user_details':
            $user_id_param = intval($id);
            if ($user_id_param <= 0) response(['error' => 'Invalid user ID', 'code' => 'INVALID_ID'], 400);
            
            $query = mysqli_query($conn, 
                "SELECT u.user_id, u.name, u.email, u.role, u.certification_level, u.total_credits, u.created_at,
                        COUNT(DISTINCT pi.item_id) as total_logs,
                        SUM(pi.item_count) as total_items,
                        COUNT(DISTINCT c.certificate_id) as certificates
                 FROM users u
                 LEFT JOIN plastic_item pi ON u.user_id = pi.user_id
                 LEFT JOIN certificate c ON u.user_id = c.user_id
                 WHERE u.user_id = $user_id_param
                 GROUP BY u.user_id"
            );
            $user = mysqli_fetch_assoc($query);
            
            if (!$user) response(['error' => 'User not found', 'code' => 'NOT_FOUND'], 404);
            
            $activity_query = mysqli_query($conn, 
                "SELECT activity_type, COUNT(*) as count 
                 FROM user_activity_log 
                 WHERE user_id = $user_id_param 
                 AND activity_time >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                 GROUP BY activity_type"
            );
            $activities = [];
            while($row = mysqli_fetch_assoc($activity_query)) $activities[] = $row;
            
            response(['success' => true, 'data' => ['user' => $user, 'activities' => $activities]]);
            
        case 'search':
            $query = mysqli_real_escape_string($conn, $_GET['q'] ?? '');
            $type = $_GET['type'] ?? 'users';
            $limit = min(intval($_GET['limit'] ?? 10), 50);
            
            if ($type === 'users') {
                $sql = "SELECT user_id, name, email, role, certification_level FROM users 
                        WHERE name LIKE '%$query%' OR email LIKE '%$query%' 
                        ORDER BY name LIMIT $limit";
            } elseif ($type === 'posts') {
                $sql = "SELECT p.post_id, p.content, u.name as user_name, p.status, p.created_at 
                        FROM user_posts p 
                        LEFT JOIN users u ON p.user_id = u.user_id 
                        WHERE p.content LIKE '%$query%' 
                        ORDER BY p.created_at DESC LIMIT $limit";
            } else {
                response(['error' => 'Invalid search type', 'code' => 'INVALID_TYPE'], 400);
            }
            
            $result = mysqli_query($conn, $sql);
            $results = [];
            while($row = mysqli_fetch_assoc($result)) $results[] = $row;
            
            response(['success' => true, 'data' => $results]);
            
        case 'analytics':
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
            
            response([
                'success' => true,
                'data' => [
                    'activity_trend' => $activities,
                    'post_stats' => $post_stats,
                    'report_stats' => $report_stats
                ]
            ]);
            
        case 'guidance_resources':
            $resources = getGuidanceResources();
            response(['success' => true, 'data' => $resources]);
            
        default:
            response(['error' => 'Invalid action', 'code' => 'INVALID_ACTION'], 400);
    }
} elseif ($method === 'POST') {
    validateRequired($input, ['action']);
    
    switch ($input['action']) {
        case 'approve_post':
            validateRequired($input, ['post_id']);
            $post_id = intval($input['post_id']);
            
            $query = "UPDATE user_posts SET status = 'active', flagged_by = NULL, flag_reason = NULL, updated_at = NOW() WHERE post_id = $post_id";
            mysqli_query($conn, $query);
            
            logModeratorAction($conn, $user_id, 'post_approved', 'post', $post_id, 'Post approved by moderator');
            response(['success' => true, 'message' => 'Post approved successfully']);
            
        case 'reject_post':
            validateRequired($input, ['post_id', 'reason']);
            $post_id = intval($input['post_id']);
            $reason = mysqli_real_escape_string($conn, $input['reason']);
            
            $query = "UPDATE user_posts SET status = 'removed', flag_reason = '$reason', updated_at = NOW() WHERE post_id = $post_id";
            mysqli_query($conn, $query);
            
            logModeratorAction($conn, $user_id, 'post_rejected', 'post', $post_id, "Post rejected: $reason");
            response(['success' => true, 'message' => 'Post rejected successfully']);
            
        case 'assign_report':
            validateRequired($input, ['report_id']);
            $report_id = intval($input['report_id']);
            
            $query = "UPDATE user_reports SET assigned_to = $user_id, status = 'reviewing' WHERE report_id = $report_id";
            mysqli_query($conn, $query);
            
            logModeratorAction($conn, $user_id, 'report_assigned', 'report', $report_id, 'Report assigned to moderator');
            response(['success' => true, 'message' => 'Report assigned successfully']);
            
        case 'resolve_report':
            validateRequired($input, ['report_id', 'resolution']);
            $report_id = intval($input['report_id']);
            $resolution = mysqli_real_escape_string($conn, $input['resolution']);
            $action_taken = mysqli_real_escape_string($conn, $input['action_taken'] ?? 'resolved');
            
            $query = "UPDATE user_reports SET status = 'resolved', assigned_to = $user_id, resolved_at = NOW(), resolution = '$resolution' WHERE report_id = $report_id";
            mysqli_query($conn, $query);
            
            logModeratorAction($conn, $user_id, 'report_resolved', 'report', $report_id, "Report resolved: $resolution ($action_taken)");
            response(['success' => true, 'message' => 'Report resolved successfully']);
            
        case 'resolve_activity':
            validateRequired($input, ['activity_id', 'resolution']);
            $activity_id = intval($input['activity_id']);
            $resolution = mysqli_real_escape_string($conn, $input['resolution']);
            
            $query = "UPDATE suspicious_activities SET status = 'resolved', reviewed_by = $user_id, reviewed_at = NOW(), notes = '$resolution' WHERE activity_id = $activity_id";
            mysqli_query($conn, $query);
            
            logModeratorAction($conn, $user_id, 'activity_resolved', 'activity', $activity_id, "Suspicious activity resolved: $resolution");
            response(['success' => true, 'message' => 'Activity resolved successfully']);
            
        case 'update_zone':
            validateRequired($input, ['zone_id', 'zone_name', 'location']);
            $zone_id = intval($input['zone_id']);
            $zone_name = mysqli_real_escape_string($conn, $input['zone_name']);
            $location = mysqli_real_escape_string($conn, $input['location']);
            $activity_score = intval($input['activity_score'] ?? 0);
            
            $query = "UPDATE community_zone SET zone_name = '$zone_name', location = '$location', activity_score = $activity_score WHERE zone_id = $zone_id";
            mysqli_query($conn, $query);
            
            logModeratorAction($conn, $user_id, 'zone_updated', 'zone', $zone_id, "Zone updated: $zone_name");
            response(['success' => true, 'message' => 'Zone updated successfully']);
            
        case 'add_zone':
            validateRequired($input, ['zone_name', 'location']);
            $zone_name = mysqli_real_escape_string($conn, $input['zone_name']);
            $location = mysqli_real_escape_string($conn, $input['location']);
            
            $query = "INSERT INTO community_zone (zone_name, location, activity_score) VALUES ('$zone_name', '$location', 0)";
            mysqli_query($conn, $query);
            $zone_id = mysqli_insert_id($conn);
            
            logModeratorAction($conn, $user_id, 'zone_added', 'zone', $zone_id, "New zone added: $zone_name");
            response(['success' => true, 'message' => 'Zone added successfully', 'zone_id' => $zone_id]);
            
        case 'update_challenge_status':
            validateRequired($input, ['challenge_id', 'new_status']);
            $challenge_id = intval($input['challenge_id']);
            $new_status = mysqli_real_escape_string($conn, $input['new_status']);
            
            $query = "UPDATE challenge SET status = '$new_status' WHERE challenge_id = $challenge_id";
            mysqli_query($conn, $query);
            
            logModeratorAction($conn, $user_id, 'challenge_status', 'challenge', $challenge_id, "Challenge status updated to $new_status");
            response(['success' => true, 'message' => 'Challenge status updated successfully']);
            
        case 'add_challenge_note':
            validateRequired($input, ['challenge_id', 'note']);
            $challenge_id = intval($input['challenge_id']);
            $note = mysqli_real_escape_string($conn, $input['note']);
            
            $query = "INSERT INTO challenge_notes (challenge_id, moderator_id, note, created_at) VALUES ($challenge_id, $user_id, '$note', NOW())";
            mysqli_query($conn, $query);
            
            logModeratorAction($conn, $user_id, 'challenge_note', 'challenge', $challenge_id, "Note added: $note");
            response(['success' => true, 'message' => 'Note added successfully']);
            
        case 'warn_user':
            validateRequired($input, ['user_id', 'warning_message']);
            $user_to_warn = intval($input['user_id']);
            $warning_message = mysqli_real_escape_string($conn, $input['warning_message']);
            
            $query = "INSERT INTO user_warnings (user_id, moderator_id, warning_message, created_at) VALUES ($user_to_warn, $user_id, '$warning_message', NOW())";
            mysqli_query($conn, $query);
            
            logModeratorAction($conn, $user_id, 'user_warned', 'user', $user_to_warn, "User warned: $warning_message");
            response(['success' => true, 'message' => 'User warned successfully']);
            
        case 'update_user_role':
            validateRequired($input, ['user_id', 'new_role']);
            $user_to_update = intval($input['user_id']);
            $new_role = mysqli_real_escape_string($conn, $input['new_role']);
            
            $allowed_roles = ['Student', 'Moderator', 'Challenge Manager', 'System Analyst', 'Administrator'];
            if (!in_array($new_role, $allowed_roles)) {
                response(['error' => 'Invalid role', 'code' => 'INVALID_ROLE'], 400);
            }
            
            $query = "UPDATE users SET role = '$new_role' WHERE user_id = $user_to_update";
            mysqli_query($conn, $query);
            
            logModeratorAction($conn, $user_id, 'role_updated', 'user', $user_to_update, "User role updated to $new_role");
            response(['success' => true, 'message' => 'User role updated successfully']);
            
        case 'send_notification':
            validateRequired($input, ['user_id', 'title', 'message']);
            $target_user = intval($input['user_id']);
            $title = mysqli_real_escape_string($conn, $input['title']);
            $message = mysqli_real_escape_string($conn, $input['message']);
            $type = mysqli_real_escape_string($conn, $input['type'] ?? 'info');
            
            $query = "INSERT INTO moderator_notifications (user_id, title, message, type, is_read, created_at) VALUES ($target_user, '$title', '$message', '$type', 0, NOW())";
            mysqli_query($conn, $query);
            
            logModeratorAction($conn, $user_id, 'notification_sent', 'user', $target_user, "Notification sent: $title");
            response(['success' => true, 'message' => 'Notification sent successfully']);
            
        default:
            response(['error' => 'Invalid action', 'code' => 'INVALID_ACTION'], 400);
    }
} elseif ($method === 'PUT') {
    validateRequired($input, ['action']);
    
    switch ($input['action']) {
        case 'update_profile':
            validateRequired($input, ['name', 'email']);
            $name = mysqli_real_escape_string($conn, $input['name']);
            $email = mysqli_real_escape_string($conn, $input['email']);
            
            $query = "UPDATE users SET name = '$name', email = '$email' WHERE user_id = $user_id";
            mysqli_query($conn, $query);
            
            $_SESSION['name'] = $name;
            $_SESSION['email'] = $email;
            
            response(['success' => true, 'message' => 'Profile updated successfully']);
            
        case 'change_password':
            validateRequired($input, ['current_password', 'new_password', 'confirm_password']);
            
            $current_password = $input['current_password'];
            $new_password = $input['new_password'];
            $confirm_password = $input['confirm_password'];
            
            $query = mysqli_query($conn, "SELECT Password_hash FROM users WHERE user_id = $user_id");
            $user = mysqli_fetch_assoc($query);
            
            if (!password_verify($current_password, $user['Password_hash'])) {
                response(['error' => 'Current password is incorrect', 'code' => 'INCORRECT_PASSWORD'], 400);
            }
            
            if ($new_password !== $confirm_password) {
                response(['error' => 'New passwords do not match', 'code' => 'PASSWORD_MISMATCH'], 400);
            }
            
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $query = "UPDATE users SET Password_hash = '$hashed_password' WHERE user_id = $user_id";
            mysqli_query($conn, $query);
            
            response(['success' => true, 'message' => 'Password changed successfully']);
            
        case 'update_notifications':
            $email_notifications = isset($input['email_notifications']) && $input['email_notifications'] ? 1 : 0;
            $push_notifications = isset($input['push_notifications']) && $input['push_notifications'] ? 1 : 0;
            $report_alerts = isset($input['report_alerts']) && $input['report_alerts'] ? 1 : 0;
            $post_alerts = isset($input['post_alerts']) && $input['post_alerts'] ? 1 : 0;
            
            $query = "UPDATE users SET 
                      email_notifications = $email_notifications, 
                      push_notifications = $push_notifications 
                      WHERE user_id = $user_id";
            mysqli_query($conn, $query);
            
            response(['success' => true, 'message' => 'Notification preferences updated successfully']);
            
        default:
            response(['error' => 'Invalid action', 'code' => 'INVALID_ACTION'], 400);
    }
} elseif ($method === 'DELETE') {
    switch ($action) {
        case 'delete_post':
            $post_id = intval($id);
            if ($post_id <= 0) response(['error' => 'Invalid post ID', 'code' => 'INVALID_ID'], 400);
            
            $query = "DELETE FROM user_posts WHERE post_id = $post_id";
            mysqli_query($conn, $query);
            
            logModeratorAction($conn, $user_id, 'post_deleted', 'post', $post_id, 'Post permanently deleted');
            response(['success' => true, 'message' => 'Post deleted successfully']);
            
        case 'delete_report':
            $report_id = intval($id);
            if ($report_id <= 0) response(['error' => 'Invalid report ID', 'code' => 'INVALID_ID'], 400);
            
            $query = "DELETE FROM user_reports WHERE report_id = $report_id";
            mysqli_query($conn, $query);
            
            logModeratorAction($conn, $user_id, 'report_deleted', 'report', $report_id, 'Report deleted');
            response(['success' => true, 'message' => 'Report deleted successfully']);
            
        case 'delete_zone':
            $zone_id = intval($id);
            if ($zone_id <= 0) response(['error' => 'Invalid zone ID', 'code' => 'INVALID_ID'], 400);
            
            $query = "DELETE FROM community_zone WHERE zone_id = $zone_id";
            mysqli_query($conn, $query);
            
            logModeratorAction($conn, $user_id, 'zone_deleted', 'zone', $zone_id, 'Zone deleted');
            response(['success' => true, 'message' => 'Zone deleted successfully']);
            
        case 'delete_user':
            $user_id_to_delete = intval($id);
            if ($user_id_to_delete <= 0) response(['error' => 'Invalid user ID', 'code' => 'INVALID_ID'], 400);
            
            $query = "DELETE FROM users WHERE user_id = $user_id_to_delete";
            mysqli_query($conn, $query);
            
            logModeratorAction($conn, $user_id, 'user_deleted', 'user', $user_id_to_delete, 'User account deleted');
            response(['success' => true, 'message' => 'User deleted successfully']);
            
        default:
            response(['error' => 'Invalid action', 'code' => 'INVALID_ACTION'], 400);
    }
} else {
    response(['error' => 'Method not allowed', 'code' => 'METHOD_NOT_ALLOWED'], 405);
}
?>