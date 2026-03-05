<?php
require_once '../auth/auth_check.php';
require_once '../config/db.php';

if ($_SESSION['role'] !== 'Student') {
    header('Location: ../index.php');
    exit();
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $item_type = mysqli_real_escape_string($conn, $_POST['item_type']);
    $item_count = (int)$_POST['item_count'];
    $challenge_id = isset($_POST['challenge_id']) ? (int)$_POST['challenge_id'] : NULL;
    
    $sql = "INSERT INTO plastic_item (item_type, item_count, user_id, challenge_id, logged_at) 
            VALUES ('$item_type', $item_count, $user_id, " . ($challenge_id ?: 'NULL') . ", NOW())";
    
    if (mysqli_query($conn, $sql)) {
        $success = "Plastic item logged successfully! +" . ($item_count * 10) . " credits earned!";
        
        mysqli_query($conn, "UPDATE users SET total_credits = total_credits + ($item_count * 10) WHERE user_id = $user_id");
        
        mysqli_query($conn, 
            "INSERT INTO user_activity_log (user_id, activity_type, details, activity_time) 
             VALUES ($user_id, 'Plastic Logged', 
                    'Logged $item_count $item_type(s) for plastic tracking', NOW())"
        );
    } else {
        $error = "Error: " . mysqli_error($conn);
    }
}

$log_query = mysqli_query($conn, "SELECT * FROM plastic_item WHERE user_id = $user_id ORDER BY logged_at DESC LIMIT 10");
$challenges = mysqli_query($conn, "SELECT * FROM challenge WHERE end_date >= CURDATE()");

$stats = mysqli_query($conn, 
    "SELECT SUM(item_count) as total_items, COUNT(*) as total_logs 
     FROM plastic_item WHERE user_id = $user_id"
);
$stat = mysqli_fetch_assoc($stats);

$weekly_footprint = mysqli_query($conn, 
    "SELECT 
        SUM(item_count) as weekly_items,
        COUNT(DISTINCT DATE(logged_at)) as active_days,
        DATE(logged_at) as log_date,
        item_type,
        SUM(item_count) as type_total
     FROM plastic_item 
     WHERE user_id = $user_id 
     AND logged_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
     GROUP BY DATE(logged_at), item_type"
);

$weekly_data = [];
$weekly_by_day = [];
$weekly_by_type = [];
$total_weekly_items = 0;

while ($row = mysqli_fetch_assoc($weekly_footprint)) {
    $weekly_data[] = $row;
    $total_weekly_items += $row['weekly_items'];
    
    if (!isset($weekly_by_day[$row['log_date']])) {
        $weekly_by_day[$row['log_date']] = 0;
    }
    $weekly_by_day[$row['log_date']] += $row['type_total'];
    
    if (!isset($weekly_by_type[$row['item_type']])) {
        $weekly_by_type[$row['item_type']] = 0;
    }
    $weekly_by_type[$row['item_type']] += $row['type_total'];
}

$weekly_avg = count($weekly_by_day) > 0 ? round($total_weekly_items / count($weekly_by_day), 1) : 0;
$estimated_weekly_footprint = $weekly_avg * 7;

$monthly_data = mysqli_query($conn, 
    "SELECT MONTH(logged_at) as month, SUM(item_count) as monthly_total 
     FROM plastic_item 
     WHERE user_id = $user_id AND YEAR(logged_at) = YEAR(CURDATE())
     GROUP BY MONTH(logged_at) 
     ORDER BY month"
);

$monthly_totals = [];
while ($row = mysqli_fetch_assoc($monthly_data)) {
    $monthly_totals[$row['month']] = $row['monthly_total'];
}

$target_reduction = 0;
if (count($monthly_totals) > 0) {
    $last_month_avg = end($monthly_totals);
    $target_reduction = max(1, floor($last_month_avg * 0.1));
}

$plastic_to_co2 = 0.2;
$plastic_to_ocean = 0.05;
$plastic_to_landfill = 0.8;

$co2_saved = ($stat['total_items'] ?: 0) * $plastic_to_co2;
$ocean_risk = ($estimated_weekly_footprint ?: 0) * $plastic_to_ocean;
$landfill_waste = ($stat['total_items'] ?: 0) * $plastic_to_landfill;

$common_item_query = mysqli_query($conn, 
    "SELECT item_type, SUM(item_count) as total 
     FROM plastic_item 
     WHERE user_id = $user_id 
     GROUP BY item_type 
     ORDER BY total DESC LIMIT 1"
);
$common_item = mysqli_fetch_assoc($common_item_query);
$suggested_alternatives = [];

if ($common_item) {
    $alternatives_map = [
        'Plastic Bottle' => ['Reusable Stainless Steel Bottle', 'Glass Water Bottle', 'Collapsible Silicone Bottle'],
        'Plastic Bag' => ['Canvas Tote Bag', 'Reusable Mesh Produce Bags', 'Foldable Nylon Bag'],
        'Straw' => ['Stainless Steel Straw', 'Bamboo Straw', 'Silicone Straw'],
        'Food Container' => ['Glass Container with Lid', 'Stainless Steel Tiffin', 'Bento Box'],
        'Plastic Cutlery' => ['Bamboo Cutlery Set', 'Stainless Steel Travel Utensils', 'Wheat Straw Cutlery'],
        'Coffee Cup Lid' => ['Reusable Coffee Cup with Lid', 'Collapsible Coffee Cup', 'Insulated Travel Mug']
    ];
    $suggested_alternatives = $alternatives_map[$common_item['item_type']] ?? ['Reusable alternatives available in campus store'];
}

$previous_week_query = mysqli_query($conn,
    "SELECT SUM(item_count) as prev_week_items
     FROM plastic_item 
     WHERE user_id = $user_id 
     AND logged_at >= DATE_SUB(CURDATE(), INTERVAL 14 DAY)
     AND logged_at < DATE_SUB(CURDATE(), INTERVAL 7 DAY)"
);
$prev_week = mysqli_fetch_assoc($previous_week_query);
$previous_week_items = $prev_week['prev_week_items'] ?? 0;

$week_change = 0;
$change_percentage = 0;
if ($previous_week_items > 0 && $total_weekly_items > 0) {
    $week_change = $total_weekly_items - $previous_week_items;
    $change_percentage = round(($week_change / $previous_week_items) * 100, 1);
}

$credit_query = mysqli_query($conn, "SELECT total_credits FROM users WHERE user_id = $user_id");
$credit_data = mysqli_fetch_assoc($credit_query);
$user_credits = $credit_data['total_credits'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Plastic Footprint Tracker - WasteNot</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --sidebar-bg: #288541;
            --sidebar-hover: #1f6b35;
            --body-bg: #09090b;
            --card-bg: #2d2d2d;
            --card-border: #444444;
            --text-primary: #FFFFFF;
            --text-secondary: #EEEEEE;
            --text-muted: #AAAAAA;
            --primary-green: #288541;
            --dark-green: #1f6b35;
            --accent-blue: #2196F3;
            --accent-orange: #FF9800;
            --success-bg: rgba(40, 133, 65, 0.1);
            --success-border: rgba(40, 133, 65, 0.3);
            --error-bg: rgba(244, 67, 54, 0.1);
            --error-border: rgba(244, 67, 54, 0.3);
            --shadow: 0 4px 12px rgba(0, 0, 0, 0.4);
            --radius: 10px;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }
        
        body {
            background: var(--body-bg);
            color: var(--text-primary);
            min-height: 100vh;
            font-size: 16px;
            line-height: 1.6;
        }
        
        .sidebar-toggle {
            display: none;
            position: fixed;
            top: 15px;
            left: 15px;
            z-index: 1001;
            background: var(--primary-green);
            color: white;
            border: none;
            border-radius: 8px;
            width: 44px;
            height: 44px;
            font-size: 20px;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(0,0,0,0.2);
        }
        
        .overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 999;
        }
        
        .overlay.active {
            display: block;
        }
        
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }
        
        .dashboard-sidebar {
            width: 280px;
            background: var(--sidebar-bg);
            color: white;
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            z-index: 1000;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
        }
        
        .dashboard-main {
            flex: 1;
            padding: 30px;
            background: var(--body-bg);
            margin-left: 280px;
            min-height: 100vh;
            width: calc(100% - 280px);
        }
        
        .sidebar-header {
            padding: 25px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
        }
        
        .sidebar-header h3 {
            margin: 0 0 8px 0;
            color: white;
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .sidebar-header p {
            margin: 0;
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.9rem;
        }
        
        .user-profile {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .user-avatar-sm {
            width: 44px;
            height: 44px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1.2rem;
        }
        
        .user-info h4 {
            margin: 0;
            color: white;
            font-size: 1rem;
            font-weight: 600;
            line-height: 1.2;
        }
        
        .user-info p {
            margin: 3px 0 0 0;
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.85rem;
            line-height: 1.2;
        }
        
        .sidebar-nav {
            flex: 1;
            padding: 15px 0;
        }
        
        .nav-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 20px;
            color: rgba(255, 255, 255, 0.9);
            text-decoration: none;
            font-size: 0.95rem;
            transition: all 0.2s ease;
            border-left: 3px solid transparent;
            line-height: 1.2;
        }
        
        .nav-item:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border-left-color: white;
        }
        
        .nav-item.active {
            background: rgba(255, 255, 255, 0.15);
            color: white;
            border-left-color: white;
            font-weight: 600;
        }
        
        .nav-item i {
            width: 20px;
            text-align: center;
            font-size: 1rem;
            flex-shrink: 0;
        }
        
        .nav-item span {
            flex: 1;
            word-break: break-word;
        }
        
        .sidebar-footer {
            padding: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(0, 0, 0, 0.2);
        }
        
        .credit-display {
            text-align: center;
        }
        
        .credit-display p:first-child {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.85rem;
            margin: 0 0 6px 0;
        }
        
        .credit-display .credit-amount {
            color: white;
            font-size: 1.8rem;
            font-weight: bold;
            margin: 0 0 6px 0;
            line-height: 1;
        }
        
        .content-header {
            margin-bottom: 35px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--card-border);
        }
        
        .content-header h1 {
            font-size: 32px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 12px;
            display: flex;
            align-items: center;
        }
        
        .content-header h1 i {
            color: var(--primary-green);
            margin-right: 15px;
            font-size: 30px;
        }
        
        .content-header p {
    color: #000000;
    font-size: 18px;
    font-weight: 500;
}
        
        .alert {
            padding: 18px 22px;
            border-radius: var(--radius);
            margin-bottom: 25px;
            border: 1px solid;
            display: flex;
            align-items: center;
            font-size: 16px;
        }
        
        .alert-success {
            background: var(--success-bg);
            border-color: var(--success-border);
            color: var(--primary-green);
        }
        
        .alert-error {
            background: var(--error-bg);
            border-color: var(--error-border);
            color: #F44336;
        }
        
        .footprint-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .footprint-card {
            background: var(--card-bg);
            border-radius: var(--radius);
            border: 1px solid var(--card-border);
            padding: 25px;
            transition: all 0.3s ease;
        }
        
        .footprint-card:hover {
            border-color: var(--primary-green);
            transform: translateY(-5px);
            box-shadow: var(--shadow);
        }
        
        .footprint-card h3 {
            font-size: 18px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
        }
        
        .footprint-card h3 i {
            color: var(--primary-green);
            margin-right: 12px;
            font-size: 18px;
        }
        
        .footprint-value {
            font-size: 42px;
            font-weight: 700;
            color: var(--text-primary);
            margin: 15px 0;
            line-height: 1;
        }
        
        .footprint-label {
            color: var(--text-muted);
            font-size: 14px;
            margin-top: 5px;
        }
        
        .footprint-change {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            margin-top: 10px;
        }
        
        .change-positive {
            background: rgba(40, 133, 65, 0.15);
            color: var(--primary-green);
            border: 1px solid rgba(40, 133, 65, 0.3);
        }
        
        .change-negative {
            background: rgba(244, 67, 54, 0.15);
            color: #F44336;
            border: 1px solid rgba(244, 67, 54, 0.3);
        }
        
        .change-neutral {
            background: rgba(255, 193, 7, 0.15);
            color: #FFC107;
            border: 1px solid rgba(255, 193, 7, 0.3);
        }
        
        .impact-metrics {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .impact-item {
            text-align: center;
            flex: 1;
            min-width: 120px;
        }
        
        .impact-icon {
            width: 50px;
            height: 50px;
            background: rgba(40, 133, 65, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            font-size: 20px;
            color: var(--primary-green);
        }
        
        .impact-value {
            font-size: 18px;
            font-weight: 600;
            color: var(--text-primary);
        }
        
        .impact-label {
            color: var(--text-muted);
            font-size: 13px;
            margin-top: 5px;
        }
        
        .tracker-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            margin-bottom: 40px;
        }
        
        .tracker-form, .alternatives-box, .chart-box {
            background: var(--card-bg);
            border-radius: var(--radius);
            border: 1px solid var(--card-border);
            padding: 25px;
            transition: all 0.3s ease;
        }
        
        .tracker-form:hover, .alternatives-box:hover, .chart-box:hover {
            border-color: var(--primary-green);
            box-shadow: var(--shadow);
        }
        
        .tracker-form h2, .alternatives-box h2, .chart-box h2, .recent-logs h2 {
            font-size: 20px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
        }
        
        .tracker-form h2 i, .alternatives-box h2 i, .chart-box h2 i, .recent-logs h2 i {
            color: var(--primary-green);
            margin-right: 12px;
            font-size: 19px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--text-secondary);
            font-weight: 500;
        }
        
        .form-group select, .form-group input {
            width: 100%;
            padding: 12px 16px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--card-border);
            border-radius: 6px;
            color: var(--text-primary);
            font-size: 15px;
            transition: all 0.3s ease;
        }
        
        .form-group select:focus, .form-group input:focus {
            outline: none;
            border-color: var(--primary-green);
            box-shadow: 0 0 0 2px rgba(40, 133, 65, 0.2);
        }
        
        .chart-container {
            height: 250px;
            margin-top: 15px;
            position: relative;
        }
        
        .alternatives-list {
            list-style: none;
        }
        
        .alternatives-list li {
            padding: 12px 15px;
            background: rgba(255, 255, 255, 0.03);
            border-radius: 6px;
            margin-bottom: 10px;
            border-left: 3px solid var(--primary-green);
            transition: all 0.3s ease;
        }
        
        .alternatives-list li:hover {
            background: rgba(40, 133, 65, 0.1);
            transform: translateX(5px);
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 12px 24px;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 500;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: all 0.4s ease;
            color: white;
        }
        
        .btn-primary {
            background: var(--primary-green);
        }
        
        .btn-primary:hover {
            background: var(--dark-green);
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(40, 133, 65, 0.3);
        }
        
        .data-table {
            width: 100%;
            background: var(--card-bg);
            border-radius: var(--radius);
            overflow: hidden;
            border: 1px solid var(--card-border);
            font-size: 15px;
        }
        
        .data-table thead {
            background: rgba(37, 37, 37, 0.8);
        }
        
        .data-table th {
            padding: 18px 20px;
            text-align: left;
            font-weight: 600;
            color: var(--text-primary);
            font-size: 14px;
            border-bottom: 1px solid var(--card-border);
        }
        
        .data-table td {
            padding: 18px 20px;
            color: var(--text-secondary);
            font-size: 15px;
            border-bottom: 1px solid var(--card-border);
        }
        
        .data-table tbody tr:hover {
            background: rgba(40, 133, 65, 0.1);
        }
        
        .empty-state {
            text-align: center;
            padding: 50px 30px;
            color: var(--text-muted);
        }
        
        .progress-container {
            margin-top: 15px;
        }
        
        .progress-label {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            color: var(--text-secondary);
            font-size: 14px;
        }
        
        .progress-bar {
            height: 10px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 5px;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--primary-green), var(--dark-green));
            border-radius: 5px;
            transition: width 1s ease;
        }
        
        @media (min-width: 769px) {
            .dashboard-container {
                margin-left: 280px;
            }
            
            .dashboard-sidebar {
                position: fixed;
                left: 0;
            }
            
            .dashboard-main {
                margin-left: 280px;
                width: calc(100% - 280px);
            }
            
            .sidebar-toggle,
            .overlay {
                display: none;
            }
        }
        
        @media (max-width: 1200px) {
            .footprint-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 1024px) {
            .tracker-grid {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 768px) {
            .sidebar-toggle {
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .dashboard-sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }
            
            .dashboard-sidebar.active {
                transform: translateX(0);
            }
            
            .dashboard-main {
                padding: 80px 15px 15px;
                width: 100%;
                margin-left: 0;
            }
            
            .content-header h1 {
                font-size: 1.5rem;
            }
            
            .content-header p {
                font-size: 1rem;
            }
            
            .footprint-grid {
                grid-template-columns: 1fr;
            }
            
            .footprint-value {
                font-size: 36px;
            }
            
            .dashboard-sidebar {
                width: 280px;
            }
            
            .nav-item {
                padding: 14px 20px;
                gap: 15px;
            }
            
            .nav-item span {
                display: block;
                opacity: 1;
                visibility: visible;
                white-space: normal;
                overflow: visible;
            }
            
            .nav-item i {
                width: 24px;
                font-size: 1.1rem;
            }
            
            .sidebar-header h3 {
                font-size: 1.3rem;
            }
        }
        
        @media (max-width: 428px) {
            .dashboard-main {
                padding: 70px 12px 12px;
            }
            
            .content-header {
                padding: 14px 0;
            }
            
            .content-header h1 {
                font-size: 1.4rem;
            }
            
            .content-header p {
                font-size: 0.95rem;
            }
            
            .dashboard-sidebar {
                width: 280px;
            }
            
            .footprint-value {
                font-size: 32px;
            }
            
            .impact-metrics {
                flex-direction: column;
            }
        }
        
        @media (max-width: 375px) {
            .dashboard-sidebar {
                width: 260px;
            }
            
            .sidebar-toggle {
                width: 40px;
                height: 40px;
                font-size: 18px;
            }
            
            .nav-item {
                padding: 12px 18px;
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>
    <button class="sidebar-toggle" id="sidebarToggle">
        <i class="fas fa-bars"></i>
    </button>
    
    <div class="overlay" id="overlay"></div>
    
    <div class="dashboard-container">
        <aside class="dashboard-sidebar" id="sidebar">
            <div class="sidebar-header">
                <h3><i class="fas fa-leaf"></i> WasteNot</h3>
                <p>Student Dashboard</p>
            </div>
            
            <div class="user-profile">
                <div class="user-avatar-sm">
                    <?= substr($_SESSION['name'], 0, 1) ?>
                </div>
                <div class="user-info">
                    <h4><?= htmlspecialchars($_SESSION['name']) ?></h4>
                    <p><?= htmlspecialchars($_SESSION['email']) ?></p>
                </div>
            </div>
            
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="nav-item">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
                <a href="footprint.php" class="nav-item active">
                    <i class="fas fa-recycle"></i>
                    <span>Plastic Tracker</span>
                </a>
                <a href="heatmap.php" class="nav-item">
                    <i class="fas fa-map-marked-alt"></i>
                    <span>Campus Heatmap</span>
                </a>
                <a href="catalogue.php" class="nav-item">
                    <i class="fas fa-leaf"></i>
                    <span>Plastic Alternative Catalogue</span>
                </a>
                <a href="certificate.php" class="nav-item">
                    <i class="fas fa-certificate"></i>
                    <span>Certificates</span>
                </a>
                <a href="credits.php" class="nav-item">
                    <i class="fas fa-coins"></i>
                    <span>Credit System</span>
                </a>
                <a href="profile.php" class="nav-item">
                    <i class="fas fa-user-cog"></i>
                    <span>Profile Settings</span>
                </a>
                <a href="../auth/logout.php" class="nav-item">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </nav>
            
            <div class="sidebar-footer">
                <div class="credit-display">
                    <p>Your Credits Balance</p>
                    <div class="credit-amount"><?= $user_credits ?></div>
                    <p><i class="fas fa-coins"></i> Available to redeem</p>
                </div>
            </div>
        </aside>

        <main class="dashboard-main">
            <header class="content-header">
                <h1><i class="fas fa-footprint"></i> Smart Plastic Footprint Tracker</h1>
                <p>Log your plastic usage, track your environmental impact, and get personalized reduction targets</p>
            </header>

            <?php if (isset($success)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?= $success ?>
                </div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?= $error ?>
                </div>
            <?php endif; ?>

            <div class="footprint-grid">
                <div class="footprint-card">
                    <h3><i class="fas fa-calendar-week"></i> Weekly Plastic Footprint</h3>
                    <div class="footprint-value"><?= $estimated_weekly_footprint ?></div>
                    <div class="footprint-label">Estimated plastic items per week</div>
                    
                    <?php if ($previous_week_items > 0): ?>
                    <div class="footprint-change <?= 
                        $week_change < 0 ? 'change-positive' : 
                        ($week_change > 0 ? 'change-negative' : 'change-neutral') 
                    ?>">
                        <i class="fas fa-arrow-<?= 
                            $week_change < 0 ? 'down' : 
                            ($week_change > 0 ? 'up' : 'right') 
                        ?>"></i>
                        <?= abs($change_percentage) ?>% 
                        <?= $week_change < 0 ? 'decrease' : 
                            ($week_change > 0 ? 'increase' : 'no change') ?> 
                        from last week
                    </div>
                    <?php else: ?>
                    <div class="footprint-change change-neutral">
                        <i class="fas fa-info-circle"></i> First week tracking
                    </div>
                    <?php endif; ?>
                    
                    <div class="progress-container">
                        <div class="progress-label">
                            <span>Weekly Progress</span>
                            <span><?= $total_weekly_items ?> items (<?= count($weekly_by_day) ?> days active)</span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: 
                            <?= min(100, ($total_weekly_items / max(1, $estimated_weekly_footprint)) * 100) ?>%"></div>
                        </div>
                    </div>
                </div>

                <div class="footprint-card">
                    <h3><i class="fas fa-chart-bar"></i> Daily Average</h3>
                    <div class="footprint-value"><?= $weekly_avg ?></div>
                    <div class="footprint-label">Plastic items per day</div>
                    
                    <div style="margin-top: 20px;">
                        <div class="footprint-label">Active days this week:</div>
                        <div style="display: flex; gap: 5px; margin-top: 10px;">
                            <?php
                            $days_of_week = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
                            for ($i = 6; $i >= 0; $i--):
                                $date = date('Y-m-d', strtotime("-$i days"));
                                $has_data = isset($weekly_by_day[$date]);
                            ?>
                            <div style="text-align: center; flex: 1;">
                                <div style="
                                    width: 30px;
                                    height: 30px;
                                    background: <?= $has_data ? 'var(--primary-green)' : 'rgba(255,255,255,0.1)' ?>;
                                    border-radius: 50%;
                                    margin: 0 auto 5px;
                                    display: flex;
                                    align-items: center;
                                    justify-content: center;
                                    font-size: 12px;
                                    color: <?= $has_data ? 'white' : 'var(--text-muted)' ?>;
                                ">
                                    <?= $days_of_week[date('N', strtotime($date)) - 1] ?>
                                </div>
                            </div>
                            <?php endfor; ?>
                        </div>
                    </div>
                </div>

                <div class="footprint-card">
                    <h3><i class="fas fa-globe-asia"></i> Environmental Impact</h3>
                    <div class="impact-metrics">
                        <div class="impact-item">
                            <div class="impact-icon">
                                <i class="fas fa-smog"></i>
                            </div>
                            <div class="impact-value"><?= number_format($co2_saved, 1) ?> kg</div>
                            <div class="impact-label">CO₂ Saved</div>
                        </div>
                        <div class="impact-item">
                            <div class="impact-icon">
                                <i class="fas fa-water"></i>
                            </div>
                            <div class="impact-value"><?= number_format($ocean_risk, 1) ?></div>
                            <div class="impact-label">Ocean Risk</div>
                        </div>
                        <div class="impact-item">
                            <div class="impact-icon">
                                <i class="fas fa-trash"></i>
                            </div>
                            <div class="impact-value"><?= number_format($landfill_waste, 1) ?> kg</div>
                            <div class="impact-label">Landfill Waste</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tracker-grid">
                <div class="tracker-form">
                    <h2><i class="fas fa-plus-circle"></i> Log Plastic Usage</h2>
                    <form method="POST">
                        <div class="form-group">
                            <label>Plastic Item Type</label>
                            <select name="item_type" required>
                                <option value="">Select item...</option>
                                <option value="Plastic Bottle">Plastic Bottle</option>
                                <option value="Plastic Bag">Plastic Bag</option>
                                <option value="Straw">Straw</option>
                                <option value="Food Container">Food Container</option>
                                <option value="Plastic Cutlery">Plastic Cutlery</option>
                                <option value="Coffee Cup Lid">Coffee Cup Lid</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Quantity</label>
                            <input type="number" name="item_count" min="1" max="100" required>
                        </div>
                        <div class="form-group">
                            <label>Associate with Challenge (Optional)</label>
                            <select name="challenge_id">
                                <option value="">No challenge</option>
                                <?php 
                                mysqli_data_seek($challenges, 0);
                                while ($challenge = mysqli_fetch_assoc($challenges)): ?>
                                    <option value="<?= $challenge['challenge_id'] ?>">
                                        <?= $challenge['title'] ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary" style="width:100%; padding:14px; font-size:16px;">
                            <i class="fas fa-plus-circle"></i> Log Plastic Item
                        </button>
                        <p style="margin-top:12px; color:var(--text-muted); font-size:14px; text-align:center;">
                            <i class="fas fa-info-circle"></i> Earn 10 credits per plastic item logged
                        </p>
                    </form>
                </div>

                <div class="chart-box">
                    <h2><i class="fas fa-chart-bar"></i> Monthly Plastic Usage Trend</h2>
                    <div class="chart-container">
                        <canvas id="monthlyChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="tracker-grid">
                <div class="alternatives-box">
                    <h2><i class="fas fa-lightbulb"></i> Eco-Friendly Alternatives</h2>
                    <p style="color:var(--text-secondary); margin-bottom:15px; font-size:15px;">
                        <?php if ($common_item): ?>
                            Based on your most logged item: <strong><?= $common_item['item_type'] ?></strong>
                        <?php else: ?>
                            Start logging plastic items to get personalized alternatives!
                        <?php endif; ?>
                    </p>
                    <ul class="alternatives-list">
                        <?php foreach ($suggested_alternatives as $alt): ?>
                            <li><i class="fas fa-leaf" style="color:var(--primary-green); margin-right:10px;"></i> <?= $alt ?></li>
                        <?php endforeach; ?>
                        <?php if (empty($suggested_alternatives)): ?>
                            <li><i class="fas fa-info-circle"></i> Log plastic items to see recommended alternatives</li>
                        <?php endif; ?>
                    </ul>
                    <p style="margin-top:15px; color:var(--text-muted); font-size:14px;">
                        <i class="fas fa-shopping-cart"></i> Find these in the <a href="catalogue.php" style="color:var(--primary-green);">Plastic Alternative Catalogue</a>
                    </p>
                </div>

                <div class="chart-box">
                    <h2><i class="fas fa-chart-pie"></i> Weekly Breakdown by Type</h2>
                    <div class="chart-container">
                        <canvas id="weeklyChart"></canvas>
                    </div>
                </div>
            </div>

            <section class="recent-logs">
                <h2><i class="fas fa-history"></i> Recent Plastic Logs</h2>
                <?php if (mysqli_num_rows($log_query) > 0): ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Date & Time</th>
                                <th>Item Type</th>
                                <th>Quantity</th>
                                <th>Credits Earned</th>
                                <th>Weekly Footprint</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            mysqli_data_seek($log_query, 0);
                            while ($log = mysqli_fetch_assoc($log_query)): 
                                $is_this_week = (strtotime($log['logged_at']) >= strtotime('-7 days'));
                                $footprint_impact = $is_this_week ? 'This Week' : 'Previous';
                            ?>
                            <tr>
                                <td><?= date('M d, H:i', strtotime($log['logged_at'])) ?></td>
                                <td><?= $log['item_type'] ?></td>
                                <td><?= $log['item_count'] ?></td>
                                <td style="color:var(--primary-green); font-weight:600;">+<?= $log['item_count'] * 10 ?> credits</td>
                                <td>
                                    <span style="
                                        background:<?= $is_this_week ? 'rgba(40,133,65,0.1)' : 'rgba(255,193,7,0.1)' ?>; 
                                        color:<?= $is_this_week ? 'var(--primary-green)' : '#FFC107' ?>; 
                                        padding:4px 10px; 
                                        border-radius:12px; 
                                        font-size:13px;
                                    ">
                                        <?= $footprint_impact ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-clipboard-list" style="font-size:48px;"></i>
                    <h3>No Plastic Logs Yet</h3>
                    <p>Start logging your plastic usage to track your environmental impact!</p>
                </div>
                <?php endif; ?>
            </section>
        </main>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
            const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            
            let monthlyData = [];
            for (let i = 1; i <= 12; i++) {
                monthlyData.push(<?= $monthly_totals[$i] ?? 0 ?>);
            }
            
            const monthlyChart = new Chart(monthlyCtx, {
                type: 'line',
                data: {
                    labels: monthNames,
                    datasets: [{
                        label: 'Plastic Items',
                        data: monthlyData,
                        borderColor: '#288541',
                        backgroundColor: 'rgba(40, 133, 65, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4,
                        pointBackgroundColor: '#288541',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 2,
                        pointRadius: 5
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            labels: { color: '#EEEEEE', font: { size: 13 } }
                        }
                    },
                    scales: {
                        x: {
                            grid: { color: 'rgba(255,255,255,0.05)' },
                            ticks: { color: '#AAAAAA' }
                        },
                        y: {
                            beginAtZero: true,
                            grid: { color: 'rgba(255,255,255,0.05)' },
                            ticks: {
                                color: '#AAAAAA',
                                callback: function(value) { return value + ' items'; }
                            }
                        }
                    }
                }
            });
            
            const weeklyCtx = document.getElementById('weeklyChart').getContext('2d');
            const weeklyLabels = <?= json_encode(array_keys($weekly_by_type)) ?>;
            const weeklyData = <?= json_encode(array_values($weekly_by_type)) ?>;
            
            const generateColors = (count) => {
                const colors = [];
                for (let i = 0; i < count; i++) {
                    const hue = 120 + (i * 20);
                    colors.push(`hsla(${hue}, 70%, 45%, 0.8)`);
                }
                return colors;
            };
            
            const weeklyChart = new Chart(weeklyCtx, {
                type: 'doughnut',
                data: {
                    labels: weeklyLabels.length > 0 ? weeklyLabels : ['No data'],
                    datasets: [{
                        data: weeklyData.length > 0 ? weeklyData : [1],
                        backgroundColor: generateColors(weeklyData.length || 1),
                        borderColor: 'var(--card-bg)',
                        borderWidth: 2,
                        hoverOffset: 15
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: { 
                                color: '#EEEEEE',
                                font: { size: 12 },
                                padding: 15
                            }
                        }
                    },
                    cutout: '60%'
                }
            });
            
            const cards = document.querySelectorAll('.footprint-card, .tracker-form, .chart-box, .alternatives-box');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                
                setTimeout(() => {
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100 + 300);
            });
            
            const progressFill = document.querySelector('.progress-fill');
            if (progressFill) {
                setTimeout(() => {
                    progressFill.style.width = progressFill.style.width;
                }, 500);
            }
            
            const sidebarToggle = document.getElementById('sidebarToggle');
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('overlay');
            
            function toggleSidebar() {
                sidebar.classList.toggle('active');
                overlay.classList.toggle('active');
                document.body.style.overflow = sidebar.classList.contains('active') ? 'hidden' : '';
            }
            
            sidebarToggle.addEventListener('click', toggleSidebar);
            overlay.addEventListener('click', toggleSidebar);
            
            document.querySelectorAll('.nav-item').forEach(item => {
                item.addEventListener('click', () => {
                    if (window.innerWidth <= 768) {
                        toggleSidebar();
                    }
                });
            });
            
            window.addEventListener('resize', () => {
                if (window.innerWidth > 768) {
                    sidebar.classList.remove('active');
                    overlay.classList.remove('active');
                    document.body.style.overflow = '';
                }
            });
        });
    </script>
</body>
</html>