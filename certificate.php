<?php
require_once '../auth/auth_check.php';
require_once '../config/db.php';

if ($_SESSION['role'] !== 'Student') {
    header('Location: ../index.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['name'];

$total_items_query = mysqli_query($conn, 
    "SELECT SUM(item_count) as total FROM plastic_item WHERE user_id = $user_id"
);
$total_items_data = mysqli_fetch_assoc($total_items_query);
$total_items = $total_items_data['total'] ?: 0;

$breakdown_query = mysqli_query($conn,
    "SELECT item_type, SUM(item_count) as count 
     FROM plastic_item 
     WHERE user_id = $user_id 
     GROUP BY item_type 
     ORDER BY count DESC"
);

$item_breakdown = [];
while ($row = mysqli_fetch_assoc($breakdown_query)) {
    $item_breakdown[$row['item_type']] = $row['count'];
}

$current_level = 'None';
$next_level = 'Bronze';
$next_threshold = 10;
$progress = 0;
$level_colors = [
    'None' => '#AAAAAA',
    'Bronze' => '#CD7F32',
    'Silver' => '#C0C0C0', 
    'Gold' => '#FFD700',
    'Platinum' => '#E5E4E2'
];

$level_thresholds = [
    'Bronze' => 10,
    'Silver' => 50,
    'Gold' => 100,
    'Platinum' => 200
];

if ($total_items >= 200) {
    $current_level = 'Platinum';
    $next_level = 'Max';
    $next_threshold = 200;
    $progress = 100;
} elseif ($total_items >= 100) {
    $current_level = 'Gold';
    $next_level = 'Platinum';
    $next_threshold = 200;
    $progress = (($total_items - 100) / 100) * 100;
} elseif ($total_items >= 50) {
    $current_level = 'Silver';
    $next_level = 'Gold';
    $next_threshold = 100;
    $progress = (($total_items - 50) / 50) * 100;
} elseif ($total_items >= 10) {
    $current_level = 'Bronze';
    $next_level = 'Silver';
    $next_threshold = 50;
    $progress = (($total_items - 10) / 40) * 100;
} else {
    $next_threshold = 10;
    $progress = ($total_items / 10) * 100;
}

if (isset($_GET['generate']) && $current_level != 'None') {
    $cert_id = 'WN-' . $user_id . '-' . date('Ymd') . '-' . rand(1000, 9999);
    
    $sql = "INSERT INTO certificate (user_id, certificate_id, level, issued_date, total_items_saved, item_breakdown) 
            VALUES ($user_id, '$cert_id', '$current_level', NOW(), $total_items, '" . json_encode($item_breakdown) . "')";
    
    if (mysqli_query($conn, $sql)) {
        $success = "Certificate generated successfully! Your certificate ID: <strong>$cert_id</strong>";
        $generated_cert_id = $cert_id;
        
        mysqli_query($conn, 
            "INSERT INTO user_activity_log (user_id, activity_type, details, activity_time) 
             VALUES ($user_id, 'Certificate Generated', 
                    'Generated $current_level certificate for $total_items items saved', NOW())"
        );
    } else {
        $error = "Error generating certificate: " . mysqli_error($conn);
    }
}

if (isset($_POST['verify_certificate'])) {
    $verify_id = mysqli_real_escape_string($conn, $_POST['certificate_id']);
    $verify_query = mysqli_query($conn,
        "SELECT c.*, u.name, u.email 
         FROM certificate c 
         JOIN users u ON c.user_id = u.user_id 
         WHERE c.certificate_id = '$verify_id'"
    );
    
    if (mysqli_num_rows($verify_query) > 0) {
        $verified_cert = mysqli_fetch_assoc($verify_query);
        $verification_result = [
            'valid' => true,
            'certificate' => $verified_cert
        ];
    } else {
        $verification_result = [
            'valid' => false,
            'message' => 'Certificate not found. Please check the ID and try again.'
        ];
    }
}

$certificates = mysqli_query($conn, 
    "SELECT * FROM certificate WHERE user_id = $user_id ORDER BY issued_date DESC"
);

$has_certificates = mysqli_num_rows($certificates) > 0;

$credit_query = mysqli_query($conn, "SELECT total_credits FROM users WHERE user_id = $user_id");
$credit_data = mysqli_fetch_assoc($credit_query);
$user_credits = $credit_data['total_credits'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Sustainability Certificates - WasteNot</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            background: #000;
            color: #fff;
        }
        
        .mobile-header {
            background: linear-gradient(135deg, #2e7d32, #4caf50);
            padding: 0 15px;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }
        
        .hamburger-btn {
            background: none;
            border: none;
            color: white;
            font-size: 1.4rem;
            cursor: pointer;
            padding: 10px;
            width: 44px;
            height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .mobile-title {
            font-size: 1rem;
            font-weight: 600;
            color: white;
            text-align: center;
            flex: 1;
        }
        
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.7);
            z-index: 1001;
        }
        
        .sidebar-overlay.active {
            display: block;
        }
        
        .dashboard-sidebar {
            width: 280px;
            background: linear-gradient(135deg, #2e7d32, #4caf50);
            position: fixed;
            top: 0;
            left: -280px;
            height: 100vh;
            z-index: 1002;
            transition: left 0.3s ease;
            display: flex;
            flex-direction: column;
            overflow-y: auto;
        }
        
        .dashboard-sidebar.active {
            left: 0;
        }
        
        .sidebar-header {
            padding: 30px 20px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }
        
        .sidebar-header h3 {
            font-size: 1.6rem;
            color: white;
            margin-bottom: 5px;
        }
        
        .sidebar-header p {
            font-size: 0.9rem;
            color: rgb(255, 255, 255);
        }
        
        .user-profile {
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.2);
            text-align: center;
        }
        
        .user-avatar-sm {
            width: 60px;
            height: 60px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.5rem;
            color: white;
            margin: 0 auto 15px;
        }
        
        .user-info h4 {
            font-size: 1.1rem;
            color: white;
            margin-bottom: 5px;
        }
        
        .sidebar-nav {
            padding: 20px 0;
            flex: 1;
        }
        
        .nav-item {
            display: block;
            padding: 15px 25px;
            color: rgba(255,255,255,0.9);
            text-decoration: none;
            font-size: 1rem;
            transition: all 0.2s ease;
            border-left: 4px solid transparent;
            text-align: left;
        }
        
        .nav-item:hover,
        .nav-item.active {
            background: rgba(255,255,255,0.15);
            color: white;
            border-left-color: white;
        }
        
        .nav-item.active {
            font-weight: 600;
        }
        
        .sidebar-footer {
            padding: 20px;
            border-top: 1px solid rgba(255,255,255,0.2);
            text-align: center;
            background: rgba(0,0,0,0.2);
        }
        
        .credit-display p {
            font-size: 0.9rem;
            color: rgba(255,255,255,0.9);
            margin-bottom: 5px;
        }
        
        .credit-amount {
            font-size: 2rem;
            font-weight: bold;
            color: white;
            margin-bottom: 10px;
        }
        
        .dashboard-main {
            margin-top: 60px;
            padding: 15px;
            min-height: calc(100vh - 60px);
        }
        
        .content-header {
            background: #1a1a1a;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .content-header h1 {
            color: white;
            font-size: 1.4rem;
            margin-bottom: 10px;
        }
        
        .content-header p {
            color: #FFFFFF;
            font-size: 0.9rem;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .stat-card {
            background: #1a1a1a;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            border: 1px solid #333;
        }
        
        .stat-icon {
            width: 40px;
            height: 40px;
            background: rgba(40, 133, 65, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            color: #4CAF50;
        }
        
        .stat-value {
            font-size: 1.8rem;
            font-weight: bold;
            color: white;
            margin: 5px 0;
        }
        
        .level-value {
            color: <?= 
                $current_level == 'Bronze' ? '#CD7F32' : 
                ($current_level == 'Silver' ? '#C0C0C0' : 
                ($current_level == 'Gold' ? '#FFD700' : 
                ($current_level == 'Platinum' ? '#E5E4E2' : '#4CAF50')))
            ?>;
        }
        
        .stat-label {
            color: #aaa;
            font-size: 0.8rem;
        }
        
        .progress-container {
            background: #1a1a1a;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            border: 1px solid #333;
        }
        
        .progress-label {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            color: #fff;
            font-size: 0.9rem;
        }
        
        .progress-bar {
            height: 10px;
            background: #333;
            border-radius: 5px;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #4CAF50, #2E7D32);
            border-radius: 5px;
            width: <?= $progress ?>%;
        }
        
        .level-indicators {
            display: flex;
            justify-content: space-between;
            margin-top: 15px;
        }
        
        .level-indicator {
            text-align: center;
            flex: 1;
        }
        
        .level-dot {
            width: 20px;
            height: 20px;
            background: #333;
            border: 2px solid #444;
            border-radius: 50%;
            margin: 0 auto 5px;
        }
        
        .level-dot.active {
            background: #4CAF50;
            border-color: #4CAF50;
        }
        
        .level-dot.achieved.bronze { background: #CD7F32; border-color: #CD7F32; }
        .level-dot.achieved.silver { background: #C0C0C0; border-color: #C0C0C0; }
        .level-dot.achieved.gold { background: #FFD700; border-color: #FFD700; }
        .level-dot.achieved.platinum { background: #E5E4E2; border-color: #E5E4E2; }
        
        .level-label {
            font-size: 0.7rem;
            color: #aaa;
        }
        
        .certificate-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .certificate-preview, .verification-box {
            background: #1a1a1a;
            border-radius: 10px;
            padding: 20px;
            border: 1px solid #333;
        }
        
        .certificate-preview h2, .verification-box h2 {
            color: white;
            font-size: 1.1rem;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .certificate-design {
            background: white;
            border: 6px solid <?= 
                $current_level == 'Bronze' ? '#CD7F32' : 
                ($current_level == 'Silver' ? '#C0C0C0' : 
                ($current_level == 'Gold' ? '#FFD700' : 
                ($current_level == 'Platinum' ? '#E5E4E2' : '#4CAF50')))
            ?>;
            border-radius: 10px;
            padding: 25px;
            text-align: center;
            margin: 15px 0;
            color: #333;
        }
        
        .certificate-title {
            font-size: 1.3rem;
            font-weight: bold;
            color: #1a5e1a;
            margin-bottom: 5px;
        }
        
        .certificate-subtitle {
            font-size: 0.85rem;
            color: #666;
            margin-bottom: 20px;
        }
        
        .certificate-level {
            font-size: 1.4rem;
            font-weight: bold;
            color: <?= 
                $current_level == 'Bronze' ? '#CD7F32' : 
                ($current_level == 'Silver' ? '#C0C0C0' : 
                ($current_level == 'Gold' ? '#FFD700' : 
                ($current_level == 'Platinum' ? '#E5E4E2' : '#4CAF50')))
            ?>;
            margin: 15px 0;
            padding: 8px 20px;
            display: inline-block;
            border: 2px solid <?= 
                $current_level == 'Bronze' ? '#CD7F32' : 
                ($current_level == 'Silver' ? '#C0C0C0' : 
                ($current_level == 'Gold' ? '#FFD700' : 
                ($current_level == 'Platinum' ? '#E5E4E2' : '#4CAF50')))
            ?>;
            border-radius: 30px;
        }
        
        .certificate-name {
            font-size: 1.2rem;
            font-weight: bold;
            color: #222;
            margin: 15px 0;
        }
        
        .certificate-details {
            background: #f9f9f9;
            border-radius: 8px;
            padding: 15px;
            margin: 15px 0;
        }
        
        .certificate-detail {
            margin: 8px 0;
            font-size: 0.9rem;
            color: #444;
        }
        
        .certificate-id {
            font-family: monospace;
            font-size: 0.85rem;
            color: #666;
            margin-top: 15px;
            padding: 8px;
            background: #f5f5f5;
            border-radius: 5px;
            display: inline-block;
        }
        
        .action-buttons {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-top: 15px;
        }
        
        .btn {
            padding: 12px;
            border-radius: 8px;
            font-size: 0.95rem;
            font-weight: 600;
            text-decoration: none;
            text-align: center;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #4CAF50, #2E7D32);
            color: white;
        }
        
        .btn-secondary {
            background: #444;
            color: white;
        }
        
        .verification-form {
            margin-top: 15px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group input {
            width: 100%;
            padding: 12px;
            background: #222;
            border: 1px solid #444;
            border-radius: 8px;
            color: white;
            font-size: 0.95rem;
        }
        
        .breakdown-list {
            list-style: none;
            margin-top: 15px;
        }
        
        .breakdown-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px;
            background: #222;
            border-radius: 6px;
            margin-bottom: 8px;
            border-left: 3px solid #4CAF50;
        }
        
        .item-count {
            background: rgba(40, 133, 65, 0.2);
            color: #4CAF50;
            padding: 4px 10px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.85rem;
        }
        
        .data-table {
            width: 100%;
            background: #1a1a1a;
            border-radius: 10px;
            overflow: hidden;
            border: 1px solid #333;
            margin-top: 20px;
        }
        
        .data-table th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: white;
            font-size: 0.85rem;
            border-bottom: 1px solid #333;
        }
        
        .data-table td {
            padding: 15px;
            color: #ccc;
            font-size: 0.9rem;
            border-bottom: 1px solid #333;
        }
        
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .badge-bronze { background: rgba(205, 127, 50, 0.2); color: #CD7F32; }
        .badge-silver { background: rgba(192, 192, 192, 0.2); color: #C0C0C0; }
        .badge-gold { background: rgba(255, 215, 0, 0.2); color: #FFD700; }
        .badge-platinum { background: rgba(229, 228, 226, 0.2); color: #E5E4E2; }
        
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert-success {
            background: rgba(40, 133, 65, 0.1);
            color: #4CAF50;
            border: 1px solid rgba(40, 133, 65, 0.3);
        }
        
        .alert-error {
            background: rgba(244, 67, 54, 0.1);
            color: #F44336;
            border: 1px solid rgba(244, 67, 54, 0.3);
        }
        
        @media (min-width: 768px) {
            .mobile-header {
                display: none;
            }
            
            .sidebar-overlay {
                display: none !important;
            }
            
            .dashboard-container {
                display: flex;
                min-height: 100vh;
            }
            
            .dashboard-sidebar {
                position: relative;
                left: 0;
                width: 250px;
                flex-shrink: 0;
            }
            
            .dashboard-main {
                margin-top: 0;
                flex: 1;
                padding: 25px;
            }
            
            .stats-grid {
                grid-template-columns: repeat(4, 1fr);
                gap: 20px;
            }
            
            .certificate-grid {
                grid-template-columns: 1fr 1fr;
                gap: 20px;
            }
            
            .action-buttons {
                flex-direction: row;
                flex-wrap: wrap;
            }
            
            .btn {
                flex: 1;
            }
        }
        
        @media (min-width: 1024px) {
            .dashboard-main {
                padding: 30px;
            }
            
            .certificate-grid {
                gap: 25px;
            }
            
            .certificate-design {
                padding: 30px;
            }
            
            .certificate-title {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="mobile-header">
        <button class="hamburger-btn" onclick="toggleSidebar()">
            <i class="fas fa-bars"></i>
        </button>
        <div class="mobile-title">Sustainability Certificates</div>
        <div style="width: 44px;"></div>
    </div>
    
    <div class="sidebar-overlay" onclick="toggleSidebar()"></div>
    
    <div class="dashboard-container">
        <aside class="dashboard-sidebar">
            <div class="sidebar-header">
                <h3>WasteNot</h3>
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
                <a href="dashboard.php" class="nav-item">Dashboard</a>
                <a href="footprint.php" class="nav-item">Plastic Tracker</a>
                <a href="heatmap.php" class="nav-item">Campus Heatmap</a>
                <a href="catalogue.php" class="nav-item">Plastic Alternative Catalogue</a>
                <a href="certificate.php" class="nav-item active">Certificates</a>
                <a href="credits.php" class="nav-item">Credit System</a>
                <a href="profile.php" class="nav-item">Profile Settings</a>
                <a href="../auth/logout.php" class="nav-item">Logout</a>
            </nav>
            
            <div class="sidebar-footer">
                <div class="credit-display">
                    <p>Your Credits Balance</p>
                    <div class="credit-amount"><?= $user_credits ?></div>
                    <p>Available to redeem</p>
                </div>
            </div>
        </aside>

        <main class="dashboard-main">
            <header class="content-header">
                <h1>Sustainability Impact Certificate Generator</h1>
                <p style="color: #FFFFFF;">Earn verifiable digital certificates for your plastic reduction achievements</p>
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
            
            <?php if (isset($verification_result)): ?>
                <div class="alert <?= $verification_result['valid'] ? 'alert-success' : 'alert-error' ?>">
                    <i class="fas fa-<?= $verification_result['valid'] ? 'check-circle' : 'times-circle' ?>"></i> 
                    <?= $verification_result['valid'] ? 
                        'Certificate verified! Issued to: ' . htmlspecialchars($verification_result['certificate']['name']) : 
                        $verification_result['message'] ?>
                </div>
            <?php endif; ?>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-award"></i>
                    </div>
                    <div class="stat-value level-value"><?= $current_level ?></div>
                    <div class="stat-label">Current Level</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-trash-alt"></i>
                    </div>
                    <div class="stat-value"><?= $total_items ?></div>
                    <div class="stat-label">Total Items Saved</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-leaf"></i>
                    </div>
                    <div class="stat-value"><?= round($progress, 1) ?>%</div>
                    <div class="stat-label">Progress to <?= $next_level ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-certificate"></i>
                    </div>
                    <div class="stat-value"><?= mysqli_num_rows($certificates) ?></div>
                    <div class="stat-label">Certificates Earned</div>
                </div>
            </div>

            <div class="progress-container">
                <div class="progress-label">
                    <span>Progress to <?= $next_level ?> Level</span>
                    <span><?= $total_items ?> / <?= $next_threshold ?> items</span>
                </div>
                <div class="progress-bar">
                    <div class="progress-fill"></div>
                </div>
                
                <div class="level-indicators">
                    <div class="level-indicator">
                        <div class="level-dot <?= $total_items >= 10 ? 'achieved bronze' : '' ?> <?= $current_level == 'Bronze' ? 'active' : '' ?>"></div>
                        <div class="level-label <?= $current_level == 'Bronze' ? 'active' : '' ?>">Bronze</div>
                    </div>
                    <div class="level-indicator">
                        <div class="level-dot <?= $total_items >= 50 ? 'achieved silver' : '' ?> <?= $current_level == 'Silver' ? 'active' : '' ?>"></div>
                        <div class="level-label <?= $current_level == 'Silver' ? 'active' : '' ?>">Silver</div>
                    </div>
                    <div class="level-indicator">
                        <div class="level-dot <?= $total_items >= 100 ? 'achieved gold' : '' ?> <?= $current_level == 'Gold' ? 'active' : '' ?>"></div>
                        <div class="level-label <?= $current_level == 'Gold' ? 'active' : '' ?>">Gold</div>
                    </div>
                    <div class="level-indicator">
                        <div class="level-dot <?= $total_items >= 200 ? 'achieved platinum' : '' ?> <?= $current_level == 'Platinum' ? 'active' : '' ?>"></div>
                        <div class="level-label <?= $current_level == 'Platinum' ? 'active' : '' ?>">Platinum</div>
                    </div>
                </div>
            </div>

            <div class="certificate-grid">
                <div class="certificate-preview">
                    <h2><i class="fas fa-certificate"></i> Your Certificate Preview</h2>
                    
                    <?php if ($current_level != 'None'): ?>
                        <div class="certificate-design" id="certificateCanvas">
                            <div class="certificate-title">Sustainability Impact Award</div>
                            <div class="certificate-subtitle">Presented for Plastic Waste Reduction</div>
                            
                            <div class="certificate-level"><?= $current_level ?> Level</div>
                            
                            <div class="certificate-name"><?= htmlspecialchars($user_name) ?></div>
                            
                            <div class="certificate-details">
                                <div class="certificate-detail">
                                    <strong><?= $total_items ?></strong> Plastic Items Saved
                                </div>
                                <div class="certificate-detail">
                                    Awarded on <?= date('F d, Y') ?>
                                </div>
                                <div class="certificate-detail">
                                    Asia Pacific University
                                </div>
                            </div>
                            
                            <div class="certificate-id" id="certificateIdDisplay">
                                <?= isset($generated_cert_id) ? $generated_cert_id : 'WN-' . $user_id . '-' . date('Ymd') . '-XXXX' ?>
                            </div>
                        </div>
                        
                        <div class="action-buttons">
                            <button onclick="downloadPDF()" class="btn btn-primary">
                                <i class="fas fa-file-pdf"></i> PDF
                            </button>
                            <button onclick="downloadPNG()" class="btn btn-secondary">
                                <i class="fas fa-image"></i> PNG
                            </button>
                            <?php if (!isset($generated_cert_id)): ?>
                                <a href="?generate=1" class="btn btn-primary">
                                    <i class="fas fa-certificate"></i> Generate
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div style="text-align: center; padding: 30px;">
                            <i class="fas fa-certificate" style="font-size: 3rem; color: #666; margin-bottom: 15px;"></i>
                            <p>Save at least 10 plastic items to earn your first Bronze certificate!</p>
                            <a href="footprint.php" class="btn btn-primary" style="margin-top: 15px;">
                                Start Tracking
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="verification-box">
                    <h2><i class="fas fa-search"></i> Certificate Verification</h2>
                    <p style="color: #aaa; margin-bottom: 15px;">
                        Verify any WasteNot certificate using its unique ID.
                    </p>
                    
                    <form method="POST" class="verification-form">
                        <div class="form-group">
                            <input type="text" name="certificate_id" 
                                   placeholder="Certificate ID" 
                                   required>
                        </div>
                        <button type="submit" name="verify_certificate" class="btn btn-primary" style="width: 100%;">
                            Verify Certificate
                        </button>
                    </form>
                    
                    <?php if (!empty($item_breakdown)): ?>
                        <div style="margin-top: 25px;">
                            <h3 style="color: white; margin-bottom: 15px;">Your Impact Breakdown</h3>
                            <ul class="breakdown-list">
                                <?php foreach ($item_breakdown as $type => $count): ?>
                                <li class="breakdown-item">
                                    <span><?= $type ?></span>
                                    <span class="item-count"><?= $count ?> items</span>
                                </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div style="margin-top: 30px;">
                <h2 style="color: white; margin-bottom: 15px;">Certificate History</h2>
                
                <?php if ($has_certificates): ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Certificate ID</th>
                                <th>Level</th>
                                <th>Items</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            mysqli_data_seek($certificates, 0);
                            while ($cert = mysqli_fetch_assoc($certificates)): 
                                $level_class = strtolower($cert['level']);
                            ?>
                            <tr>
                                <td><?= substr($cert['certificate_id'], 0, 12) ?>...</td>
                                <td>
                                    <span class="badge badge-<?= $level_class ?>"><?= $cert['level'] ?></span>
                                </td>
                                <td><?= $cert['total_items_saved'] ?></td>
                                <td><?= date('M d, Y', strtotime($cert['issued_date'])) ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div style="text-align: center; padding: 30px; color: #666;">
                    <i class="fas fa-history" style="font-size: 3rem; margin-bottom: 15px;"></i>
                    <p>No certificate history yet.</p>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.querySelector('.dashboard-sidebar');
            const overlay = document.querySelector('.sidebar-overlay');
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
        }
        
        async function downloadPDF() {
            const element = document.getElementById('certificateCanvas');
            const certificateId = document.getElementById('certificateIdDisplay').textContent;
            
            element.style.boxShadow = 'none';
            
            try {
                const canvas = await html2canvas(element, {
                    scale: 2,
                    useCORS: true,
                    logging: false,
                    backgroundColor: '#ffffff'
                });
                
                const imgData = canvas.toDataURL('image/png');
                const { jsPDF } = window.jspdf;
                const pdf = new jsPDF('landscape', 'mm', 'a4');
                
                const pdfWidth = pdf.internal.pageSize.getWidth();
                const pdfHeight = pdf.internal.pageSize.getHeight();
                const imgWidth = canvas.width;
                const imgHeight = canvas.height;
                const ratio = Math.min(pdfWidth / imgWidth, pdfHeight / imgHeight);
                const imgX = (pdfWidth - imgWidth * ratio) / 2;
                const imgY = (pdfHeight - imgHeight * ratio) / 2;
                
                pdf.addImage(imgData, 'PNG', imgX, imgY, imgWidth * ratio, imgHeight * ratio);
                pdf.save(`WasteNot_Certificate_${certificateId}.pdf`);
                
                showNotification('PDF downloaded!', 'success');
            } catch (error) {
                showNotification('Error generating PDF', 'error');
            } finally {
                element.style.boxShadow = '';
            }
        }
        
        async function downloadPNG() {
            const element = document.getElementById('certificateCanvas');
            const certificateId = document.getElementById('certificateIdDisplay').textContent;
            
            element.style.boxShadow = 'none';
            
            try {
                const canvas = await html2canvas(element, {
                    scale: 2,
                    useCORS: true,
                    logging: false,
                    backgroundColor: '#ffffff'
                });
                
                const link = document.createElement('a');
                link.download = `WasteNot_Certificate_${certificateId}.png`;
                link.href = canvas.toDataURL('image/png');
                link.click();
                
                showNotification('PNG downloaded!', 'success');
            } catch (error) {
                showNotification('Error generating PNG', 'error');
            } finally {
                element.style.boxShadow = '';
            }
        }
        
        function showNotification(message, type) {
            const notification = document.createElement('div');
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 12px 20px;
                background: ${type === 'success' ? '#4CAF50' : '#F44336'};
                color: white;
                border-radius: 5px;
                z-index: 10000;
                box-shadow: 0 4px 12px rgba(0,0,0,0.3);
            `;
            notification.textContent = message;
            document.body.appendChild(notification);
            
            setTimeout(() => notification.remove(), 3000);
        }
    </script>
</body>
</html>
<?php mysqli_close($conn); ?>

