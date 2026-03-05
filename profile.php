<?php
require_once '../auth/auth_check.php';
require_once '../config/db.php';

if ($_SESSION['role'] !== 'Student') {
    header('Location: ../index.php');
    exit();
}

$user_id = $_SESSION['user_id'];

$user_query = mysqli_query($conn, "SELECT * FROM users WHERE user_id = $user_id");
$user = mysqli_fetch_assoc($user_query);

$stats_query = mysqli_query($conn, 
    "SELECT 
        total_credits,
        byo_total_credits,
        byo_total_avoided,
        (SELECT COUNT(*) FROM byo_transactions WHERE user_id = $user_id) as total_scans,
        (SELECT COUNT(DISTINCT DATE(transaction_time)) FROM byo_transactions WHERE user_id = $user_id) as scan_days
     FROM users WHERE user_id = $user_id"
);
$stats = mysqli_fetch_assoc($stats_query);

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    
    $sql = "UPDATE users SET name = '$name', email = '$email' WHERE user_id = $user_id";
    if (mysqli_query($conn, $sql)) {
        $_SESSION['name'] = $name;
        $success = "Profile updated successfully!";
        $user['name'] = $name;
        $user['email'] = $email;
    } else {
        $error = "Error updating profile: " . mysqli_error($conn);
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];
    
    if (!password_verify($current, $user['password_hash'])) {
        $pass_error = "Current password is incorrect.";
    } elseif ($new !== $confirm) {
        $pass_error = "New passwords do not match.";
    } elseif (strlen($new) < 6) {
        $pass_error = "Password must be at least 6 characters.";
    } else {
        $hashed = password_hash($new, PASSWORD_DEFAULT);
        mysqli_query($conn, "UPDATE users SET password_hash = '$hashed' WHERE user_id = $user_id");
        $pass_success = "Password changed successfully!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile Settings - WasteNot</title>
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
        
        .profile-sections {
            display: grid;
            grid-template-columns: 1fr;
            gap: 20px;
        }
        
        .profile-section {
            background: var(--card-bg);
            border-radius: var(--radius);
            padding: 20px;
            border: 1px solid var(--card-border);
        }
        
        .profile-section h2 {
            font-size: 18px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--card-border);
        }
        
        .profile-section h2 i {
            color: var(--primary-green);
            margin-right: 10px;
            font-size: 17px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--text-primary);
            font-weight: 500;
            font-size: 15px;
        }
        
        .form-group input[type="text"],
        .form-group input[type="email"],
        .form-group input[type="password"],
        .form-group select {
            width: 100%;
            padding: 12px 14px;
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid var(--card-border);
            border-radius: var(--radius);
            color: var(--text-primary);
            font-size: 15px;
            transition: var(--transition);
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--primary-green);
            box-shadow: 0 0 0 3px rgba(40, 133, 65, 0.2);
        }
        
        .form-group input:disabled {
            background: rgba(0, 0, 0, 0.2);
            color: var(--text-muted);
            cursor: not-allowed;
        }
        
        .text-muted {
            color: var(--text-muted);
            font-size: 13px;
            margin-top: 5px;
        }
        
        .form-group div label {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
            font-weight: normal;
            cursor: pointer;
        }
        
        .form-group div label input[type="checkbox"] {
            margin-right: 10px;
            width: 18px;
            height: 18px;
            accent-color: var(--primary-green);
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
        }
        
        @media (max-width: 480px) {
            .stats-grid {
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
        }
        
        @media (max-width: 375px) {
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
            <h3>Profile Settings</h3>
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
            <p>Credits: <strong><?= $stats['total_credits'] ?? 0 ?></strong></p>
        </div>
    </aside>
    
    <main class="main-content">
        <header class="content-header">
            <h1><i class="fas fa-user-cog"></i> Profile Settings</h1>
            <p style="color: #000000;">Manage your account information, security, and preferences</p>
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
                <h3>Total Credits</h3>
                <p class="stat-value"><?= $stats['total_credits'] ?? 0 ?></p>
                <p class="stat-label">Available for rewards</p>
            </div>
            
            <div class="stat-card">
                <i class="fas fa-trash-alt"></i>
                <h3>Plastic Avoided</h3>
                <p class="stat-value"><?= $stats['byo_total_avoided'] ?? 0 ?></p>
                <p class="stat-label">Through reusable containers</p>
            </div>
            
            <div class="stat-card">
                <i class="fas fa-store"></i>
                <h3>Total BYO Scans</h3>
                <p class="stat-value"><?= $stats['total_scans'] ?? 0 ?></p>
                <p class="stat-label">At campus vendors</p>
            </div>
            
            <div class="stat-card">
                <i class="fas fa-calendar-alt"></i>
                <h3>Active Scan Days</h3>
                <p class="stat-value"><?= $stats['scan_days'] ?? 0 ?></p>
                <p class="stat-label">Days with BYO usage</p>
            </div>
        </div>

        <div class="profile-sections">
            <section class="profile-section">
                <h2><i class="fas fa-user"></i> Personal Information</h2>
                <form method="POST">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Account Role</label>
                        <input type="text" value="<?= $user['role'] ?>" disabled>
                        <small class="text-muted">Role cannot be changed</small>
                    </div>
                    <div class="form-group">
                        <label>Member Since</label>
                        <input type="text" value="<?= date('F d, Y', strtotime($user['created_at'])) ?>" disabled>
                    </div>
                    <button type="submit" name="update_profile" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                </form>
            </section>

            <section class="profile-section">
                <h2><i class="fas fa-lock"></i> Security Settings</h2>
                <?php if (isset($pass_success)): ?>
                    <div class="alert alert-success"><?= $pass_success ?></div>
                <?php endif; ?>
                <?php if (isset($pass_error)): ?>
                    <div class="alert alert-error"><?= $pass_error ?></div>
                <?php endif; ?>
                <form method="POST">
                    <div class="form-group">
                        <label>Current Password</label>
                        <input type="password" name="current_password" required>
                    </div>
                    <div class="form-group">
                        <label>New Password</label>
                        <input type="password" name="new_password" required minlength="6">
                    </div>
                    <div class="form-group">
                        <label>Confirm New Password</label>
                        <input type="password" name="confirm_password" required>
                    </div>
                    <button type="submit" name="change_password" class="btn btn-primary">
                        <i class="fas fa-key"></i> Change Password
                    </button>
                </form>
            </section>

            <section class="profile-section">
                <h2><i class="fas fa-bullseye"></i> Sustainability Goals</h2>
                <form id="preferencesForm">
                    <div class="form-group">
                        <label>Daily Plastic Target</label>
                        <select name="daily_target" class="form-select">
                            <option value="0">No target</option>
                            <option value="1">Max 1 item/day</option>
                            <option value="3" selected>Max 3 items/day</option>
                            <option value="5">Max 5 items/day</option>
                            <option value="10">Max 10 items/day</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Weekly Reduction Goal</label>
                        <select name="weekly_goal" class="form-select">
                            <option value="0">No goal</option>
                            <option value="5">Reduce 5 items/week</option>
                            <option value="10" selected>Reduce 10 items/week</option>
                            <option value="20">Reduce 20 items/week</option>
                            <option value="50">Reduce 50 items/week</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Notification Preferences</label>
                        <div>
                            <label><input type="checkbox" name="notif_challenge" checked> Challenge reminders</label><br>
                            <label><input type="checkbox" name="notif_certificate" checked> Certificate updates</label><br>
                            <label><input type="checkbox" name="notif_newsletter" checked> Sustainability tips</label><br>
                            <label><input type="checkbox" name="notif_rewards"> Reward alerts</label>
                        </div>
                    </div>
                    <button type="button" class="btn btn-secondary" onclick="savePreferences()">
                        <i class="fas fa-bell"></i> Save Preferences
                    </button>
                </form>
            </section>
        </div>
    </main>

    <script>
    function savePreferences() {
        const form = document.getElementById('preferencesForm');
        alert('Preferences saved successfully!');
        const btn = event.target;
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-check"></i> Saved!';
        btn.classList.add('btn-primary');
        btn.classList.remove('btn-secondary');
        
        setTimeout(() => {
            btn.innerHTML = originalText;
            btn.classList.remove('btn-primary');
            btn.classList.add('btn-secondary');
        }, 2000);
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
