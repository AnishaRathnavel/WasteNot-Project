<?php
require_once '../auth/auth_check.php';
require_once '../config/db.php';

$allowed_roles = ['Student', 'Moderator'];
if (!in_array($_SESSION['role'], $allowed_roles)) {
    header('Location: ../index.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campus Heatmap - WasteNot</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
            --shadow: 0 4px 12px rgba(0, 0, 0, 0.4);
            --radius: 8px;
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
            font-size: 14px;
            line-height: 1.5;
        }
        
        .sidebar-toggle {
            display: none;
            position: fixed;
            top: 12px;
            left: 12px;
            z-index: 1001;
            background: var(--primary-green);
            color: white;
            border: none;
            border-radius: 6px;
            width: 40px;
            height: 40px;
            font-size: 18px;
            cursor: pointer;
            box-shadow: 0 2px 6px rgba(0,0,0,0.2);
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
            width: 240px;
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
            padding: 20px;
            background: var(--body-bg);
            margin-left: 240px;
            min-height: 100vh;
            width: calc(100% - 240px);
        }
        
        .sidebar-header {
            padding: 20px 15px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
        }
        
        .sidebar-header h3 {
            margin: 0 0 6px 0;
            color: white;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .sidebar-header p {
            margin: 0;
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.8rem;
        }
        
        .user-profile {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 15px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .user-avatar-sm {
            width: 38px;
            height: 38px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1.1rem;
        }
        
        .user-info h4 {
            margin: 0;
            color: white;
            font-size: 0.9rem;
            font-weight: 600;
            line-height: 1.2;
        }
        
        .user-info p {
            margin: 2px 0 0 0;
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.75rem;
            line-height: 1.2;
        }
        
        .sidebar-nav {
            flex: 1;
            padding: 12px 0;
        }
        
        .nav-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 15px;
            color: rgba(255, 255, 255, 0.9);
            text-decoration: none;
            font-size: 0.85rem;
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
            width: 18px;
            text-align: center;
            font-size: 0.9rem;
            flex-shrink: 0;
        }
        
        .nav-item span {
            flex: 1;
            word-break: break-word;
        }
        
        .sidebar-footer {
            padding: 15px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(0, 0, 0, 0.2);
        }
        
        .credit-display {
            text-align: center;
        }
        
        .credit-display p:first-child {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.75rem;
            margin: 0 0 4px 0;
        }
        
        .credit-display .credit-amount {
            color: white;
            font-size: 1.5rem;
            font-weight: bold;
            margin: 0 0 4px 0;
            line-height: 1;
        }
        
        .credit-display p:last-child {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.7rem;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
        }
        
        .heatmap-header {
            background: linear-gradient(135deg, #cbccdc 0%, #60be66 100%);
            color: white;
            padding: 20px 0;
            border-radius: 0 0 12px 12px;
            margin-bottom: 20px;
        }
        
        .container {
            max-width: 100%;
            padding: 0 15px;
        }
        
        .heatmap-header h1 {
            font-size: 1.4rem;
            font-weight: 600;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            text-align: center;
        }
        
        .heatmap-header p {
            color: #000000;
            font-size: 0.85rem;
            text-align: center;
            max-width: 600px;
            margin: 0 auto;
            padding: 0 10px;
        }
        
        .card {
            background: var(--card-bg);
            border-radius: var(--radius);
            border: 1px solid var(--card-border);
            margin-bottom: 15px;
        }
        
        .card-header {
            padding: 12px 15px;
            border-bottom: 1px solid var(--card-border);
            background: rgba(37, 37, 37, 0.8);
        }
        
        .card-title {
            color: var(--text-primary);
            font-size: 0.95rem;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .card-body {
            padding: 12px 15px;
        }
        
        .heatmap-controls {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }
        
        .time-filter {
            padding: 6px 12px;
            border: 2px solid #ddd;
            border-radius: 18px;
            background: white;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.8rem;
            transition: all 0.3s;
            flex: 1;
            min-width: 80px;
            text-align: center;
        }
        
        .time-filter:hover {
            border-color: var(--primary-green);
            color: var(--primary-green);
        }
        
        .time-filter.active {
            background: var(--primary-green);
            color: white;
            border-color: var(--primary-green);
        }
        
        .map-container {
            background: white;
            border-radius: var(--radius);
            padding: 12px;
            margin-bottom: 15px;
            border: 1px solid var(--card-border);
        }
        
        .map-container h3 {
            color: #000000;
            font-size: 0.95rem;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        .campus-map {
    position: relative;
    width: 100%;
    height: 250px;
    background: #f8f9fa url('../assets/images/apu-campus-map.jpg') no-repeat center center;
    background-size: contain;
    border: 1px solid #ddd;
    border-radius: 6px;
    margin: 12px 0;
    overflow: hidden;
}

@media (max-width: 768px) {
    .campus-map {
        height: 200px;
        background-size: cover; 
    }
}

@media (max-width: 428px) {
    .campus-map {
        height: 180px;
    }
}
        
        .heat-point {
            position: absolute;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            cursor: pointer;
            transform: translate(-50%, -50%);
            transition: all 0.3s;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
            border: 2px solid white;
            z-index: 10;
            font-size: 0.7rem;
        }
        
        .heat-low { 
            background: linear-gradient(135deg, #4CAF50, #2E7D32);
        }
        
        .heat-medium { 
            background: linear-gradient(135deg, #FFC107, #FF9800);
        }
        
        .heat-high { 
            background: linear-gradient(135deg, #F44336, #D32F2F);
        }
        
        .heat-legend {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin: 10px 0;
            padding: 8px;
            background: #f8f9fa;
            border-radius: 6px;
            flex-wrap: wrap;
        }
        
        .legend-item {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .legend-color {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            border: 2px solid white;
            flex-shrink: 0;
        }
        
        .legend-low { background: #4CAF50; }
        .legend-medium { background: #FFC107; }
        .legend-high { background: #F44336; }
        
        .legend-item span {
            color: #000000;
            font-size: 0.7rem;
            white-space: nowrap;
        }
        
        .legend-item span strong {
            color: #000000;
            font-size: 0.7rem;
        }
        
        .zone-details-card {
            background: white;
            padding: 10px;
            border-radius: var(--radius);
            margin-top: 12px;
            border-left: 3px solid var(--primary-green);
            display: none;
        }
        
        .zone-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
        }
        
        .zone-title-container {
            flex: 1;
            min-width: 0;
        }
        
        .zone-details-card h3 {
            color: #000000;
            font-size: 0.95rem;
            margin-bottom: 3px;
            line-height: 1.2;
        }
        
        .zone-details-card p {
            color: #666666;
            font-size: 0.75rem;
            margin-bottom: 0;
            line-height: 1.2;
        }
        
        .btn {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 500;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: all 0.2s ease;
            flex-shrink: 0;
            margin-left: 8px;
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-sm {
            padding: 3px 6px;
            font-size: 0.7rem;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 6px;
            margin: 8px 0;
        }
        
        .stat-card-small {
            background: white;
            border-radius: 5px;
            padding: 8px;
            border: 1px solid #ddd;
            display: flex;
            align-items: center;
            gap: 6px;
            min-height: 60px;
        }
        
        .stat-icon-small {
            width: 28px;
            height: 28px;
            background: rgba(40, 133, 65, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary-green);
            font-size: 0.8rem;
            flex-shrink: 0;
        }
        
        .stat-content-small {
            flex: 1;
            min-width: 0;
        }
        
        .stat-content-small h3 {
            color: #666666;
            font-size: 0.7rem;
            margin-bottom: 2px;
            line-height: 1.1;
        }
        
        .stat-value-small {
            font-size: 0.95rem;
            font-weight: bold;
            color: #000000;
            line-height: 1;
        }
        
        .data-table {
            width: 100%;
            background: var(--card-bg);
            border-radius: var(--radius);
            overflow: hidden;
            border: 1px solid var(--card-border);
            font-size: 0.75rem;
        }
        
        .data-table thead {
            background: rgba(37, 37, 37, 0.8);
        }
        
        .data-table th {
            padding: 8px 10px;
            text-align: left;
            font-weight: 600;
            color: var(--text-primary);
            font-size: 0.7rem;
            border-bottom: 1px solid var(--card-border);
        }
        
        .data-table td {
            padding: 8px 10px;
            color: var(--text-secondary);
            font-size: 0.75rem;
            border-bottom: 1px solid var(--card-border);
        }
        
        .data-table tbody tr:hover {
            background: rgba(40, 133, 65, 0.1);
        }
        
        .badge {
            padding: 2px 5px;
            border-radius: 8px;
            font-size: 0.65rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 2px;
            line-height: 1;
        }
        
        .badge-primary {
            background: #e3f2fd;
            color: #1976d2;
            border: 1px solid #bbdefb;
        }
        
        .badge-success {
            background: #e8f5e9;
            color: var(--dark-green);
            border: 1px solid #c8e6c9;
        }
        
        .badge-warning {
            background: #fff3e0;
            color: #FF9800;
            border: 1px solid #ffe0b2;
        }
        
        .flex-between {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        @media (min-width: 769px) {
            .dashboard-container {
                margin-left: 240px;
            }
            
            .dashboard-sidebar {
                position: fixed;
                left: 0;
            }
            
            .dashboard-main {
                margin-left: 240px;
                width: calc(100% - 240px);
            }
            
            .sidebar-toggle,
            .overlay {
                display: none;
            }
            
            .stats-grid {
                grid-template-columns: repeat(4, 1fr);
                gap: 10px;
            }
            
            .campus-map {
                height: 300px;
            }
            
            .heat-point {
                width: 36px;
                height: 36px;
                font-size: 0.8rem;
            }
            
            .time-filter {
                flex: none;
                min-width: auto;
            }
            
            .stat-card-small {
                min-height: 65px;
                padding: 10px;
            }
            
            .stat-icon-small {
                width: 32px;
                height: 32px;
                font-size: 0.9rem;
            }
            
            .stat-value-small {
                font-size: 1rem;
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
                padding: 65px 15px 15px;
                width: 100%;
                margin-left: 0;
            }
            
            .heatmap-header {
                padding: 18px 0;
                margin-top: -20px;
            }
            
            .heatmap-header h1 {
                font-size: 1.2rem;
            }
            
            .heatmap-header p {
                font-size: 0.8rem;
            }
            
            .campus-map {
                height: 230px;
            }
            
            .heat-point {
                width: 30px;
                height: 30px;
                font-size: 0.65rem;
            }
            
            .data-table th,
            .data-table td {
                padding: 6px 8px;
                font-size: 0.7rem;
            }
            
            .dashboard-sidebar {
                width: 260px;
            }
            
            .nav-item {
                padding: 10px 12px;
                gap: 8px;
            }
            
            .nav-item span {
                display: block;
                opacity: 1;
                visibility: visible;
                white-space: normal;
                overflow: visible;
            }
            
            .nav-item i {
                width: 18px;
                font-size: 0.9rem;
            }
            
            .time-filter {
                font-size: 0.75rem;
                padding: 5px 10px;
            }
        }
        
        @media (max-width: 428px) {
            .dashboard-main {
                padding: 65px 10px 10px;
            }
            
            .heatmap-header {
                padding: 15px 0;
            }
            
            .heatmap-header h1 {
                font-size: 1.1rem;
                gap: 6px;
            }
            
            .heatmap-header p {
                font-size: 0.75rem;
                padding: 0 8px;
            }
            
            .card-title {
                font-size: 0.9rem;
            }
            
            .campus-map {
                height: 200px;
            }
            
            .heat-point {
                width: 26px;
                height: 26px;
                font-size: 0.6rem;
            }
            
            .time-filter {
                padding: 4px 8px;
                font-size: 0.7rem;
            }
            
            .heat-legend {
                gap: 6px;
            }
            
            .legend-item span {
                font-size: 0.65rem;
            }
            
            .dashboard-sidebar {
                width: 240px;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .data-table {
                font-size: 0.7rem;
            }
            
            .stat-card-small {
                padding: 6px;
                gap: 5px;
                min-height: 55px;
            }
            
            .stat-icon-small {
                width: 26px;
                height: 26px;
                font-size: 0.75rem;
            }
            
            .stat-value-small {
                font-size: 0.9rem;
            }
            
            .zone-details-card h3 {
                font-size: 0.9rem;
            }
            
            .zone-details-card p {
                font-size: 0.7rem;
            }
        }
        
        @media (max-width: 375px) {
            .dashboard-sidebar {
                width: 220px;
            }
            
            .sidebar-toggle {
                width: 36px;
                height: 36px;
                font-size: 16px;
            }
            
            .campus-map {
                height: 180px;
            }
            
            .heat-point {
                width: 24px;
                height: 24px;
                font-size: 0.55rem;
            }
            
            .time-filter {
                font-size: 0.65rem;
                padding: 4px 6px;
            }
            
            .legend-item span {
                font-size: 0.6rem;
            }
            
            .stats-grid {
                gap: 4px;
            }
            
            .stat-card-small {
                min-height: 50px;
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
                <p>Campus Heatmap</p>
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
                <a href="footprint.php" class="nav-item">
                    <i class="fas fa-recycle"></i>
                    <span>Plastic Tracker</span>
                </a>
                <a href="heatmap.php" class="nav-item active">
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
                    <div class="credit-amount">0</div>
                    <p><i class="fas fa-coins"></i> Available to redeem</p>
                </div>
            </div>
        </aside>

        <main class="dashboard-main">
            <div class="heatmap-header">
                <div class="container">
                    <h1><i class="fas fa-map-marked-alt"></i> Campus Plastic Reduction Heatmap</h1>
                    <p>Track sustainability activities across APU campus zones in real-time</p>
                </div>
            </div>

            <div class="container">
                <div class="card mb-4">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-sliders-h"></i> Heatmap Controls</h3>
                    </div>
                    <div class="card-body">
                        <div class="heatmap-controls">
                            <button class="time-filter active" data-period="today">
                                <i class="fas fa-calendar-day"></i> Today
                            </button>
                            <button class="time-filter" data-period="week">
                                <i class="fas fa-calendar-week"></i> This Week
                            </button>
                            <button class="time-filter" data-period="month">
                                <i class="fas fa-calendar-alt"></i> This Month
                            </button>
                        </div>
                    </div>
                </div>

                <div class="map-container">
                    <div class="flex-between" style="margin-bottom: 8px;">
                        <h3><i class="fas fa-university"></i> APU Campus Activity Heatmap</h3>
                        <div style="color: #666; font-size: 0.7rem;">
                            <i class="fas fa-sync-alt"></i> Updated: Just now
                        </div>
                    </div>
                    
                    <div class="campus-map" id="campusMap">
                    </div>
                    
                    <div class="heat-legend">
                        <div class="legend-item">
                            <div class="legend-color legend-high"></div>
                            <span><strong>High</strong> (600+)</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-color legend-medium"></div>
                            <span><strong>Medium</strong> (300-600)</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-color legend-low"></div>
                            <span><strong>Low</strong> (0-300)</span>
                        </div>
                    </div>
                </div>

                <div class="zone-details-card" id="zoneDetails">
                    <div class="zone-header">
                        <div class="zone-title-container">
                            <h3 id="zoneTitle">Zone Details</h3>
                            <p id="zoneLocation" style="color: #666; font-size: 0.75rem; word-break: break-word;"></p>
                        </div>
                        <button onclick="hideZoneDetails()" class="btn btn-sm btn-secondary">
                            <i class="fas fa-times"></i> Close
                        </button>
                    </div>
                    
                    <div class="stats-grid">
                        <div class="stat-card-small">
                            <div class="stat-icon-small">
                                <i class="fas fa-chart-line"></i>
                            </div>
                            <div class="stat-content-small">
                                <h3>Activity Score</h3>
                                <div class="stat-value-small" id="zoneScore">0</div>
                            </div>
                        </div>
                        
                        <div class="stat-card-small">
                            <div class="stat-icon-small">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="stat-content-small">
                                <h3>Active Users</h3>
                                <div class="stat-value-small" id="zoneUsers">0</div>
                            </div>
                        </div>
                        
                        <div class="stat-card-small">
                            <div class="stat-icon-small">
                                <i class="fas fa-recycle"></i>
                            </div>
                            <div class="stat-content-small">
                                <h3>Items Reduced</h3>
                                <div class="stat-value-small" id="zoneItems">0</div>
                            </div>
                        </div>
                        
                        <div class="stat-card-small">
                            <div class="stat-icon-small">
                                <i class="fas fa-trophy"></i>
                            </div>
                            <div class="stat-content-small">
                                <h3>Campus Rank</h3>
                                <div class="stat-value-small" id="zoneRank">#0</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mt-4">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-trophy"></i> Top Performing Zones
                        </h3>
                        <span class="badge badge-primary">Live Ranking</span>
                    </div>
                    
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Rank</th>
                                <th>Zone Name</th>
                                <th>Location</th>
                                <th>Score</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="leaderboardBody">
                            <tr>
                                <td><span class="badge badge-primary">1</span></td>
                                <td><strong>Main Cafeteria</strong></td>
                                <td>Block A</td>
                                <td><strong style="color: #F44336">850</strong></td>
                                <td><span class="badge badge-success">Very Active</span></td>
                            </tr>
                            <tr>
                                <td><span class="badge badge-primary">2</span></td>
                                <td><strong>Library</strong></td>
                                <td>Block B</td>
                                <td><strong style="color: #FFC107">520</strong></td>
                                <td><span class="badge badge-warning">Active</span></td>
                            </tr>
                            <tr>
                                <td><span class="badge badge-primary">3</span></td>
                                <td><strong>Student Lounge</strong></td>
                                <td>Block D</td>
                                <td><strong style="color: #FFC107">480</strong></td>
                                <td><span class="badge badge-warning">Active</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <script>
    const campusZones = [
        {id: 1, name: "Main Cafeteria", location: "Block A, Ground Floor", x: 25, y: 60, score: 850, users: 45, items: 1250},
        {id: 2, name: "Library", location: "Block B, Level 2", x: 45, y: 30, score: 520, users: 32, items: 780},
        {id: 3, name: "Sports Complex", location: "Block C", x: 70, y: 70, score: 380, users: 28, items: 520},
        {id: 4, name: "Student Lounge", location: "Block D, Level 1", x: 60, y: 45, score: 480, users: 35, items: 650},
        {id: 5, name: "Lecture Halls", location: "Academic Block", x: 35, y: 40, score: 420, users: 40, items: 580}
    ];

    function generateHeatmap() {
        const map = document.getElementById('campusMap');
        document.querySelectorAll('.heat-point').forEach(point => point.remove());
        
        campusZones.forEach(zone => {
            const heatPoint = document.createElement('div');
            heatPoint.className = 'heat-point';
            
            let heatClass = 'heat-low';
            let emoji = '🌱';
            
            if (zone.score > 600) {
                heatClass = 'heat-high';
                emoji = '🔥';
            } else if (zone.score > 300) {
                heatClass = 'heat-medium';
                emoji = '⭐';
            }
            
            heatPoint.classList.add(heatClass);
            
            heatPoint.innerHTML = `
                <div style="text-align: center; line-height: 1;">
                    <div style="font-size: 0.9em;">${emoji}</div>
                    <div style="font-size: 0.55em; margin-top: 1px;">${zone.score}</div>
                </div>
            `;
            
            heatPoint.style.left = zone.x + '%';
            heatPoint.style.top = zone.y + '%';
            
            heatPoint.addEventListener('click', () => showZoneDetails(zone));
            
            heatPoint.title = `${zone.name}\nScore: ${zone.score}`;
            
            map.appendChild(heatPoint);
        });
    }

    function showZoneDetails(zone) {
        document.getElementById('zoneDetails').style.display = 'block';
        document.getElementById('zoneTitle').textContent = zone.name;
        document.getElementById('zoneLocation').textContent = zone.location;
        document.getElementById('zoneScore').textContent = zone.score;
        document.getElementById('zoneUsers').textContent = zone.users;
        document.getElementById('zoneItems').textContent = zone.items;
        
        const sortedZones = [...campusZones].sort((a, b) => b.score - a.score);
        const rank = sortedZones.findIndex(z => z.id === zone.id) + 1;
        document.getElementById('zoneRank').textContent = `#${rank}`;
        
        document.getElementById('zoneDetails').scrollIntoView({ behavior: 'smooth' });
    }

    function hideZoneDetails() {
        document.getElementById('zoneDetails').style.display = 'none';
    }

    document.querySelectorAll('.time-filter').forEach(button => {
        button.addEventListener('click', function() {
            document.querySelectorAll('.time-filter').forEach(btn => {
                btn.classList.remove('active');
            });
            
            this.classList.add('active');
            
            const period = this.getAttribute('data-period');
            
            let multiplier = 1;
            switch(period) {
                case 'today': multiplier = 0.3; break;
                case 'week': multiplier = 0.7; break;
                case 'month': multiplier = 1; break;
            }
            
            campusZones.forEach(zone => {
                zone.score = Math.floor(zone.score * multiplier);
                zone.users = Math.floor(zone.users * multiplier);
                zone.items = Math.floor(zone.items * multiplier);
            });
            
            generateHeatmap();
        });
    });

    document.addEventListener('DOMContentLoaded', function() {
        generateHeatmap();
        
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