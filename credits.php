<?php
require_once '../auth/auth_check.php';
require_once '../config/db.php';

if ($_SESSION['role'] !== 'Student') {
    header('Location: ../index.php');
    exit();
}

$user_id = $_SESSION['user_id'];

$user_query = mysqli_query($conn, 
    "SELECT u.total_credits, u.byo_total_credits, u.byo_total_avoided, u.qr_code_path,
            COUNT(DISTINCT DATE(t.transaction_time)) as scan_days,
            COUNT(t.transaction_id) as total_scans
     FROM users u
     LEFT JOIN byo_transactions t ON u.user_id = t.user_id
     WHERE u.user_id = $user_id
     GROUP BY u.user_id"
);
$user = mysqli_fetch_assoc($user_query);

$current_credits = $user['total_credits'] ?? 0;
$byo_credits = $user['byo_total_credits'] ?? 0;
$plastic_avoided = $user['byo_total_avoided'] ?? 0;
$qr_code = $user['qr_code_path'] ?? null;

if (!$qr_code) {
    $base_path = dirname(dirname(__FILE__)); 
    $qr_code = $base_path . '/assets/qrcodes/student_qr.png';
    
    if (!file_exists($qr_code)) {
        $qr_code = '../assets/qrcodes/student_qr.png';
    }
    

    if (file_exists($qr_code)) {
        mysqli_query($conn, 
            "UPDATE users SET qr_code_path = '$qr_code' WHERE user_id = $user_id"
        );
    } else {
        $qr_code = null;
    }
}

$display_qr = '../assets/qrcodes/student_qr.png';

$campus_rewards = mysqli_query($conn, 
    "SELECT * FROM campus_rewards WHERE is_available = TRUE ORDER BY credit_cost"
);

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['redeem_campus'])) {
    $reward_id = (int)$_POST['reward_id'];
    $reward_query = mysqli_query($conn, 
        "SELECT * FROM campus_rewards WHERE reward_id = $reward_id AND is_available = TRUE"
    );
    
    if (mysqli_num_rows($reward_query) > 0) {
        $reward = mysqli_fetch_assoc($reward_query);
        
        if ($current_credits >= $reward['credit_cost']) {
            $new_balance = $current_credits - $reward['credit_cost'];
            
            mysqli_query($conn, 
                "UPDATE users SET total_credits = $new_balance WHERE user_id = $user_id"
            );
            
            $redemption_code = strtoupper(substr(md5(time()), 0, 8));
            
            mysqli_query($conn, 
                "INSERT INTO credit_redemptions (user_id, item, credit_amount, redemption_code, redeemed_at) 
                 VALUES ($user_id, '{$reward['reward_name']}', {$reward['credit_cost']}, 
                        '$redemption_code', NOW())"
            );
            
            $success = "Successfully redeemed {$reward['reward_name']}!<br>
                       <strong>Redemption Code:</strong> $redemption_code<br>
                       Show this code at: " . getRedemptionLocation($reward['reward_type']);
            
            $current_credits = $new_balance;
            
            mysqli_query($conn, 
                "INSERT INTO user_activity_log (user_id, activity_type, details, activity_time) 
                 VALUES ($user_id, 'Campus Reward Redemption', 
                        'Redeemed {$reward['reward_name']} for {$reward['credit_cost']} credits', NOW())"
            );
        } else {
            $error = "Insufficient credits. You need {$reward['credit_cost']} credits.";
        }
    }
}

$byo_history = mysqli_query($conn, 
    "SELECT t.*, v.vendor_name 
     FROM byo_transactions t
     JOIN vendors v ON t.vendor_id = v.vendor_id
     WHERE t.user_id = $user_id 
     ORDER BY t.transaction_time DESC LIMIT 10"
);

$vendors = mysqli_query($conn, 
    "SELECT vendor_name, location FROM vendors WHERE is_active = TRUE"
);

$impact_stats = mysqli_query($conn, 
    "SELECT 
        SUM(plastic_items_avoided) as total_campus_avoided,
        COUNT(DISTINCT user_id) as active_users,
        COUNT(*) as total_transactions
     FROM byo_transactions 
     WHERE DATE(transaction_time) = CURDATE()"
);
$stats = mysqli_fetch_assoc($impact_stats);

function getRedemptionLocation($type) {
    $locations = [
        'printing_credit' => 'Library Printing Station',
        'bookstore_discount' => 'APU Bookstore Counter',
        'cafeteria_priority' => 'Cafeteria Express Lane',
        'parking_discount' => 'Security Office',
        'event_access' => 'Event Registration Desk'
    ];
    return $locations[$type] ?? 'Student Affairs Office';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Credit System - WasteNot</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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
            --light-green: #E8F5E9;
            --accent-blue: #2196F3;
            --accent-orange: #FF9800;
            --success-bg: rgba(40, 133, 65, 0.1);
            --success-border: rgba(40, 133, 65, 0.3);
            --error-bg: rgba(244, 67, 54, 0.1);
            --error-border: rgba(244, 67, 54, 0.3);
            --shadow: 0 4px 12px rgba(0, 0, 0, 0.4);
            --radius: 10px;
            --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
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
            font-size: 15px;
            line-height: 1.6;
        }
        
        .mobile-header {
            display: none;
            background: var(--sidebar-bg);
            color: white;
            padding: 15px 20px;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }
        
        .mobile-header-content {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .mobile-menu-btn {
            background: none;
            border: none;
            color: white;
            font-size: 24px;
            cursor: pointer;
            padding: 5px;
        }
        
        .mobile-header h3 {
            font-size: 20px;
            font-weight: 600;
        }
        
        .sidebar {
            width: 280px;
            background: var(--sidebar-bg);
            color: var(--text-primary);
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            overflow-y: auto;
            z-index: 1001;
            border-right: 1px solid rgba(0, 0, 0, 0.1);
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
            display: flex;
            flex-direction: column;
            transition: transform 0.3s ease;
        }
        
        .sidebar.hidden {
            transform: translateX(-100%);
        }
        
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
        }
        
        .sidebar-header {
            padding: 25px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(0, 0, 0, 0.1);
        }
        
        .sidebar-header h3 {
            font-size: 24px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 5px;
            display: flex;
            align-items: center;
        }
        
        .sidebar-header h3 i {
            margin-right: 10px;
            font-size: 22px;
        }
        
        .user-brief {
            background: rgba(0, 0, 0, 0.2);
            padding: 15px;
            border-radius: var(--radius);
            border: 1px solid rgba(255, 255, 255, 0.1);
            margin-top: 10px;
        }
        
        .user-brief strong {
            font-size: 16px;
            display: block;
            margin-bottom: 5px;
        }
        
        .user-email {
            font-size: 13px;
            color: rgba(255, 255, 255, 0.7);
        }
        
        .sidebar-nav {
            padding: 20px 0;
            flex: 1;
        }
        
        .sidebar-nav a {
            display: flex;
            align-items: center;
            padding: 14px 25px;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            font-size: 15px;
            font-weight: 500;
            transition: var(--transition);
            border-left: 4px solid transparent;
        }
        
        .sidebar-nav a.active {
            background: rgba(255, 255, 255, 0.15);
            color: var(--text-primary);
            border-left-color: white;
            font-weight: 600;
        }
        
        .sidebar-nav a i {
            width: 24px;
            font-size: 16px;
            margin-right: 12px;
        }
        
        .sidebar-footer {
            padding: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(0, 0, 0, 0.2);
        }
        
        .sidebar-footer strong {
            color: white;
            font-size: 20px;
        }
        
        .main-content {
            flex: 1;
            padding: 20px;
            background: var(--body-bg);
            margin-left: 280px;
            min-height: 100vh;
        }
        
        .content-header {
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--card-border);
        }
        
        .content-header h1 {
            font-size: 26px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 8px;
            display: flex;
            align-items: center;
        }
        
        .content-header h1 i {
            color: var(--primary-green);
            margin-right: 12px;
            font-size: 24px;
        }
        
        .content-header p {
            color: #000000;
            font-size: 16px;
        }
        
        .alert {
            padding: 15px;
            border-radius: var(--radius);
            margin-bottom: 20px;
            border: 1px solid;
            display: flex;
            align-items: center;
            font-size: 15px;
        }
        
        .alert i {
            margin-right: 12px;
            font-size: 18px;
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
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-bottom: 25px;
        }
        
        .stat-card {
            background: var(--card-bg);
            border-radius: var(--radius);
            padding: 20px;
            border: 1px solid var(--card-border);
            text-align: center;
        }
        
        .stat-card i {
            font-size: 26px;
            color: var(--primary-green);
            margin-bottom: 12px;
        }
        
        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: var(--text-primary);
            margin: 10px 0;
            line-height: 1;
        }
        
        .stat-label {
            color: var(--text-muted);
            font-size: 13px;
        }
        
        .tracker-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .tracker-form, .tracker-stats {
            background: var(--card-bg);
            border-radius: var(--radius);
            border: 1px solid var(--card-border);
            padding: 20px;
        }
        
        .tracker-form h2, .tracker-stats h2 {
            font-size: 18px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
        }
        
        .tracker-form h2 i, .tracker-stats h2 i {
            color: var(--primary-green);
            margin-right: 10px;
            font-size: 17px;
        }
        
        .qr-section {
            text-align: center;
            padding: 20px 0;
        }
        
        .qr-display {
            max-width: 200px;
            margin: 0 auto 20px;
            padding: 15px;
            background: white;
            border-radius: 8px;
            border: 3px solid var(--primary-green);
        }
        
        .qr-display img {
            width: 100%;
            height: auto;
        }
        
        .action-buttons {
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 20px;
            border-radius: 6px;
            font-size: 15px;
            font-weight: 500;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: var(--transition);
        }
        
        .btn i {
            margin-right: 8px;
            font-size: 16px;
        }
        
        .btn-primary {
            background: var(--primary-green);
            color: white;
        }
        
        .btn-secondary {
            background: transparent;
            color: var(--text-primary);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        
        .instructions-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }
        
        .instruction-step {
            background: var(--card-bg);
            border-radius: var(--radius);
            padding: 15px;
            border: 1px solid var(--card-border);
            text-align: center;
        }
        
        .step-number {
            width: 36px;
            height: 36px;
            background: var(--primary-green);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            margin: 0 auto 12px;
            font-size: 16px;
        }
        
        .step-title {
            font-size: 14px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 6px;
        }
        
        .step-desc {
            font-size: 13px;
            color: var(--text-secondary);
        }
        
        .recent-logs {
            margin-top: 30px;
        }
        
        .recent-logs h2 {
            font-size: 20px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
        }
        
        .recent-logs h2 i {
            margin-right: 12px;
            font-size: 18px;
            color: var(--primary-green);
        }
        
        .rewards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 15px;
            margin: 15px 0;
        }
        
        .reward-card {
            background: var(--card-bg);
            border-radius: var(--radius);
            padding: 18px;
            border: 1px solid var(--card-border);
        }
        
        .reward-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: var(--primary-green);
            color: white;
            padding: 4px 10px;
            border-radius: 10px;
            font-size: 11px;
            font-weight: 600;
        }
        
        .reward-name {
            font-size: 16px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 8px;
        }
        
        .reward-cost {
            display: inline-block;
            background: rgba(40, 133, 65, 0.1);
            color: var(--primary-green);
            padding: 6px 14px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 18px;
            margin: 10px 0;
        }
        
        .reward-description {
            color: var(--text-secondary);
            font-size: 14px;
            margin-bottom: 12px;
        }
        
        .data-table {
            width: 100%;
            background: var(--card-bg);
            border-radius: var(--radius);
            overflow: hidden;
            border: 1px solid var(--card-border);
            font-size: 14px;
        }
        
        .data-table th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: var(--text-primary);
            font-size: 13px;
            border-bottom: 1px solid var(--card-border);
        }
        
        .data-table td {
            padding: 15px;
            color: var(--text-secondary);
            font-size: 14px;
            border-bottom: 1px solid var(--card-border);
        }
        
        .table-credits {
            color: var(--primary-green);
            font-weight: 600;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--text-muted);
        }
        
        .empty-state i {
            font-size: 40px;
            margin-bottom: 15px;
        }
        
        .disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        @media (max-width: 1024px) {
            .sidebar {
                width: 250px;
            }
            
            .main-content {
                margin-left: 250px;
            }
        }
        
        @media (max-width: 768px) {
            .mobile-header {
                display: flex;
            }
            
            .sidebar {
                width: 280px;
                transform: translateX(-100%);
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .sidebar-overlay.active {
                display: block;
            }
            
            .main-content {
                margin-left: 0;
                padding: 20px;
                padding-top: 75px;
            }
            
            .content-header h1 {
                font-size: 24px;
            }
            
            .content-header p {
                font-size: 15px;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .stat-value {
                font-size: 28px;
            }
            
            .rewards-grid {
                grid-template-columns: 1fr;
            }
            
            .instructions-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .instructions-grid {
                grid-template-columns: 1fr;
            }
            
            .content-header h1 {
                font-size: 22px;
            }
            
            .stat-value {
                font-size: 26px;
            }
            
            .btn {
                padding: 8px 16px;
                font-size: 14px;
            }
            
            .qr-display {
                max-width: 180px;
            }
            
            .data-table {
                font-size: 13px;
            }
            
            .data-table th,
            .data-table td {
                padding: 12px;
            }
        }
        
        @media (max-width: 375px) {
            .action-buttons {
                flex-direction: column;
                width: 100%;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
            
            .stat-card {
                padding: 15px;
            }
            
            .stat-value {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
    <div class="mobile-header">
        <div class="mobile-header-content">
            <button class="mobile-menu-btn" id="mobileMenuBtn">
                <i class="fas fa-bars"></i>
            </button>
            <h3>Credit System</h3>
        </div>
    </div>
    
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h3><i class="fas fa-leaf"></i> WasteNot</h3>
            <p>Student Dashboard</p>
            <div class="user-brief">
                <p><strong><?= htmlspecialchars($_SESSION['name']) ?></strong></p>
                <p class="user-email"><?= htmlspecialchars($_SESSION['email']) ?></p>
            </div>
        </div>
        <nav class="sidebar-nav">
            <?php $current_page = basename($_SERVER['PHP_SELF']); ?>
            <a href="dashboard.php" class="<?= $current_page == 'dashboard.php' ? 'active' : '' ?>">
                <i class="fas fa-home"></i> Dashboard
            </a>
            <a href="footprint.php" class="<?= $current_page == 'footprint.php' ? 'active' : '' ?>">
                <i class="fas fa-recycle"></i> Plastic Tracker
            </a>
            <a href="heatmap.php" class="<?= $current_page == 'heatmap.php' ? 'active' : '' ?>">
                <i class="fas fa-map-marked-alt"></i> Campus Heatmap
            </a>
            <a href="catalogue.php" class="<?= $current_page == 'catalogue.php' ? 'active' : '' ?>">
                <i class="fas fa-leaf"></i> Plastic Alternative Catalogue
            </a>
            <a href="certificate.php" class="<?= $current_page == 'certificate.php' ? 'active' : '' ?>">
                <i class="fas fa-certificate"></i> Certificates
            </a>
            <a href="credits.php" class="<?= $current_page == 'credits.php' ? 'active' : '' ?>">
                <i class="fas fa-coins"></i> Credit System
            </a>
            <a href="profile.php" class="<?= $current_page == 'profile.php' ? 'active' : '' ?>">
                <i class="fas fa-user"></i> Profile
            </a>
            <a href="../auth/logout.php">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </nav>
        <div class="sidebar-footer">
            <p>Credits: <strong><?= $current_credits ?></strong></p>
        </div>
    </aside>
    
    <main class="main-content">
        <header class="content-header">
            <h1><i class="fas fa-coins"></i> Smart Credit System</h1>
            <p>Bring Your Own (BYO) Container • Earn Real-Time Rewards • Reduce Single-Use Plastic</p>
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

        <div class="stats-grid">
            <div class="stat-card">
                <i class="fas fa-coins"></i>
                <h3>BYO Credits</h3>
                <p class="stat-value"><?= $byo_credits ?></p>
                <p class="stat-label">Total from BYO</p>
            </div>
            
            <div class="stat-card">
                <i class="fas fa-trash-alt"></i>
                <h3>Plastic Avoided</h3>
                <p class="stat-value"><?= $plastic_avoided ?></p>
                <p class="stat-label">Reusable containers</p>
            </div>
            
            <div class="stat-card">
                <i class="fas fa-store"></i>
                <h3>Total Scans</h3>
                <p class="stat-value"><?= $user['total_scans'] ?? 0 ?></p>
                <p class="stat-label">At vendors</p>
            </div>
            
            <div class="stat-card">
                <i class="fas fa-calendar-alt"></i>
                <h3>Scan Days</h3>
                <p class="stat-value"><?= $user['scan_days'] ?? 0 ?></p>
                <p class="stat-label">Active days</p>
            </div>
        </div>

        <div class="tracker-grid">
            <div class="tracker-form">
                <h2><i class="fas fa-qrcode"></i> Your BYO ID</h2>
                <div class="qr-section">
                    <p>Show QR code at vendors when using reusable container.</p>
                    
                    <div class="qr-display">
                        <?php if (file_exists('../assets/qrcodes/student_qr.png')): ?>
                            <img src="../assets/qrcodes/student_qr.png" alt="BYO QR Code">
                        <?php else: ?>
                            <div style="width: 150px; height: 150px; background: #f0f0f0; border-radius: 8px; display: flex; align-items: center; justify-content: center; margin: 0 auto;">
                                <div style="text-align: center;">
                                    <i class="fas fa-qrcode" style="font-size: 40px; color: #ccc;"></i>
                                    <p style="margin-top: 8px; font-size: 11px; color: #666;">QR code not found</p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="action-buttons">
                        <button onclick="downloadQR()" class="btn btn-secondary">
                            <i class="fas fa-download"></i> Download QR
                        </button>
                        <a href="profile.php" class="btn btn-primary">
                            <i class="fas fa-user"></i> Profile
                        </a>
                    </div>
                </div>
            </div>

            <div class="tracker-stats">
                <h2><i class="fas fa-graduation-cap"></i> How It Works</h2>
                <div class="instructions-grid">
                    <div class="instruction-step">
                        <div class="step-number">1</div>
                        <div class="step-title">Bring Container</div>
                        <div class="step-desc">Use reusable container</div>
                    </div>
                    <div class="instruction-step">
                        <div class="step-number">2</div>
                        <div class="step-title">Show QR Code</div>
                        <div class="step-desc">Present QR to cashier</div>
                    </div>
                    <div class="instruction-step">
                        <div class="step-number">3</div>
                        <div class="step-title">Get Rewards</div>
                        <div class="step-desc">Earn credits + discount</div>
                    </div>
                    <div class="instruction-step">
                        <div class="step-number">4</div>
                        <div class="step-title">Redeem Perks</div>
                        <div class="step-desc">Exchange for benefits</div>
                    </div>
                </div>
            </div>
        </div>

        <section class="recent-logs">
            <h2><i class="fas fa-university"></i> Campus Rewards</h2>
            <div class="rewards-grid">
                <?php 
                if (mysqli_num_rows($campus_rewards) == 0) {
                    $default_rewards = [
                        ['id' => 1, 'name' => 'Free Printing (20 pages)', 'cost' => 100, 'type' => 'printing_credit', 'desc' => 'Print at library'],
                        ['id' => 2, 'name' => 'Bookstore Discount 15%', 'cost' => 200, 'type' => 'bookstore_discount', 'desc' => '15% off purchase'],
                        ['id' => 3, 'name' => 'Cafeteria Priority Lane', 'cost' => 150, 'type' => 'cafeteria_priority', 'desc' => 'Skip queue'],
                        ['id' => 4, 'name' => 'Parking Discount Voucher', 'cost' => 120, 'type' => 'parking_discount', 'desc' => 'RM5 off parking'],
                        ['id' => 5, 'name' => 'Sports Complex Day Pass', 'cost' => 180, 'type' => 'event_access', 'desc' => 'Free day pass'],
                    ];
                    
                    foreach ($default_rewards as $reward): ?>
                    <div class="reward-card">
                        <div class="reward-badge">Campus</div>
                        <div class="reward-name"><?= $reward['name'] ?></div>
                        <div class="reward-cost"><?= $reward['cost'] ?> credits</div>
                        <div class="reward-description"><?= $reward['desc'] ?></div>
                        <div class="reward-location">
                            <i class="fas fa-map-marker-alt"></i>
                            <?= getRedemptionLocation($reward['type']) ?>
                        </div>
                        <form method="POST">
                            <input type="hidden" name="reward_id" value="<?= $reward['id'] ?>">
                            <button type="submit" name="redeem_campus" 
                                    class="btn btn-primary <?= $current_credits < $reward['cost'] ? 'disabled' : '' ?>"
                                    <?= $current_credits < $reward['cost'] ? 'disabled' : '' ?>
                                    style="width: 100%; padding: 10px; font-size: 14px;">
                                <?php if ($current_credits >= $reward['cost']): ?>
                                    <i class="fas fa-gift"></i> Redeem Now
                                <?php else: ?>
                                    <i class="fas fa-lock"></i> Need <?= $reward['cost'] - $current_credits ?> more
                                <?php endif; ?>
                            </button>
                        </form>
                    </div>
                    <?php endforeach;
                } else {
                    while ($reward = mysqli_fetch_assoc($campus_rewards)): ?>
                    <div class="reward-card">
                        <div class="reward-badge">Campus</div>
                        <div class="reward-name"><?= $reward['reward_name'] ?></div>
                        <div class="reward-cost"><?= $reward['credit_cost'] ?> credits</div>
                        <div class="reward-description"><?= $reward['description'] ?></div>
                        <div class="reward-location">
                            <i class="fas fa-map-marker-alt"></i>
                            <?= $reward['redemption_location'] ?>
                        </div>
                        <form method="POST">
                            <input type="hidden" name="reward_id" value="<?= $reward['reward_id'] ?>">
                            <button type="submit" name="redeem_campus" 
                                    class="btn btn-primary <?= $current_credits < $reward['credit_cost'] ? 'disabled' : '' ?>"
                                    <?= $current_credits < $reward['credit_cost'] ? 'disabled' : '' ?>
                                    style="width: 100%; padding: 10px; font-size: 14px;">
                                <?php if ($current_credits >= $reward['credit_cost']): ?>
                                    <i class="fas fa-gift"></i> Redeem Now
                                <?php else: ?>
                                    <i class="fas fa-lock"></i> Need <?= $reward['credit_cost'] - $current_credits ?> more
                                <?php endif; ?>
                                </button>
                        </form>
                    </div>
                    <?php endwhile;
                }
                ?>
            </div>
        </section>

        <section class="recent-logs">
            <h2><i class="fas fa-history"></i> Transaction History</h2>
            <?php if (mysqli_num_rows($byo_history) > 0): ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Vendor</th>
                            <th>Container</th>
                            <th>Credits</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($transaction = mysqli_fetch_assoc($byo_history)): ?>
                        <tr>
                            <td><?= date('M d, H:i', strtotime($transaction['transaction_time'])) ?></td>
                            <td><?= $transaction['vendor_name'] ?></td>
                            <td>
                                <?php 
                                $icons = [
                                    'cup' => '☕',
                                    'bottle' => '💧',
                                    'food_container' => '🍱',
                                    'bag' => '🛍️',
                                    'other' => '📦'
                                ];
                                $icon = $icons[$transaction['container_type']] ?? '📦';
                                echo $icon;
                                ?>
                            </td>
                            <td class="table-credits">+<?= $transaction['credit_amount'] ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-shopping-bag"></i>
                <h3>No Transactions Yet</h3>
                <p>Start using reusable containers to see history!</p>
            </div>
            <?php endif; ?>
        </section>
    </main>

    <script>
    function downloadQR() {
        const qrImg = document.querySelector('.qr-display img');
        if (qrImg && qrImg.src) {
            const link = document.createElement('a');
            link.href = qrImg.src;
            link.download = 'BYO_QR_Code_WasteNot.png';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        } else {
            alert('QR code is not available.');
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.getElementById('sidebarOverlay');
        
        function toggleSidebar() {
            sidebar.classList.toggle('active');
            sidebarOverlay.classList.toggle('active');
        }
        
        mobileMenuBtn.addEventListener('click', toggleSidebar);
        sidebarOverlay.addEventListener('click', toggleSidebar);
        
        window.addEventListener('resize', function() {
            if (window.innerWidth > 768) {
                sidebar.classList.remove('active');
                sidebarOverlay.classList.remove('active');
            }
        });
    });
    </script>
</body>
</html>