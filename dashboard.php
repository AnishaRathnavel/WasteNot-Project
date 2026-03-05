<?php
require_once '../auth/auth_check.php';
require_once '../config/db.php';

if ($_SESSION['role'] !== 'Student') {
    header('Location: ../index.php');
    exit();
}

$user_id = $_SESSION['user_id'];

$user_query = mysqli_query($conn, 
    "SELECT total_credits, certification_level FROM users WHERE user_id = $user_id"
);

$user = mysqli_fetch_assoc($user_query);

$plastic_query = mysqli_query($conn, 
    "SELECT SUM(item_count) as total_items, COUNT(*) as total_logs 
     FROM plastic_item WHERE user_id = $user_id"
);
$plastic_stats = mysqli_fetch_assoc($plastic_query);

$challenge_query = mysqli_query($conn, 
    "SELECT COUNT(*) as active_challenges FROM challenge WHERE status = 'active'"
);
$challenges = mysqli_fetch_assoc($challenge_query);

$activity_query = mysqli_query($conn, 
    "SELECT activity_type, details, activity_time 
     FROM user_activity_log 
     WHERE user_id = $user_id 
     ORDER BY activity_time DESC 
     LIMIT 5"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Student Dashboard - WasteNot</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --sidebar-bg: #2e7d32;
            --sidebar-hover: #1b5e20;
            --body-bg: #f8f9fa;
            --card-bg: #ffffff;
            --card-border: #e0e0e0;
            --text-primary: #1a1a1a;
            --text-secondary: #666666;
            --primary-green: #4CAF50;
            --dark-green: #2E7D32;
            --radius: 10px;
            --shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
        }
        
        body {
            background: var(--body-bg);
            color: var(--text-primary);
            min-height: 100vh;
            font-size: 15px;
            line-height: 1.4;
            overflow-x: hidden;
        }
        
        .dashboard-container {
            display: flex;
            min-height: 100vh;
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
        
        .dashboard-sidebar {
            width: 240px;
            background: linear-gradient(135deg, var(--sidebar-bg), var(--dark-green));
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
            width: 100%;
            max-width: 100%;
            min-height: 100vh;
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
        
        .credit-display p:last-child {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.8rem;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }
        
        .content-header {
            background: var(--card-bg);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            border: 1px solid var(--card-border);
            margin-bottom: 20px;
            padding: 20px;
        }
        
        .content-header h1 {
            margin: 0 0 6px 0;
            color: var(--text-primary);
            font-size: 1.5rem;
            line-height: 1.2;
        }
        
        .content-header .text-muted {
            color: var(--text-secondary);
            margin: 0 0 15px 0;
            font-size: 0.95rem;
            line-height: 1.3;
        }
        
        .header-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
        }
        
        .btn-success {
            background: linear-gradient(135deg, var(--primary-green), var(--dark-green));
            color: white;
            border: none;
            padding: 10px 16px;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s ease;
            font-size: 0.9rem;
            line-height: 1;
        }
        
        .btn-success:hover {
            background: linear-gradient(135deg, var(--dark-green), #1B5E20);
            transform: translateY(-1px);
        }
        
        .badge {
            padding: 6px 12px;
            border-radius: 16px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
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
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            margin-bottom: 20px;
        }
        
        .stat-card {
            background: var(--card-bg);
            border-radius: var(--radius);
            padding: 18px;
            border: 1px solid var(--card-border);
            box-shadow: var(--shadow);
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .stat-card:hover {
            transform: translateY(-2px);
            border-color: var(--primary-green);
        }
        
        .stat-icon {
            width: 46px;
            height: 46px;
            background: linear-gradient(135deg, rgba(76, 175, 80, 0.1), rgba(46, 125, 50, 0.1));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary-green);
            font-size: 18px;
            flex-shrink: 0;
        }
        
        .stat-content h3 {
            color: var(--text-secondary);
            font-size: 0.85rem;
            margin-bottom: 4px;
            line-height: 1.2;
        }
        
        .stat-value {
            font-size: 1.6rem;
            font-weight: bold;
            color: var(--text-primary);
            margin-bottom: 4px;
            line-height: 1;
        }
        
        .stat-change {
            display: flex;
            align-items: center;
            gap: 4px;
            font-size: 0.8rem;
            line-height: 1;
        }
        
        .stat-change.positive {
            color: var(--primary-green);
        }
        
        .quick-actions {
            background: var(--card-bg);
            border-radius: var(--radius);
            padding: 20px;
            margin-bottom: 20px;
            border: 1px solid var(--card-border);
            box-shadow: var(--shadow);
        }
        
        .quick-actions h2 {
            color: var(--text-primary);
            font-size: 1.3rem;
            margin-bottom: 8px;
            line-height: 1.2;
        }
        
        .quick-actions .text-muted {
            color: var(--text-secondary);
            margin-bottom: 15px;
            font-size: 0.9rem;
            line-height: 1.3;
        }
        
        .action-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }
        
        .action-card {
            background: #f8f9fa;
            border-radius: var(--radius);
            padding: 18px;
            text-decoration: none;
            transition: all 0.2s ease;
            border: 1px solid var(--card-border);
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
        }
        
        .action-card:hover {
            transform: translateY(-2px);
            border-color: var(--primary-green);
            background: #ffffff;
        }
        
        .action-card i {
            font-size: 1.8rem;
            color: var(--primary-green);
            margin-bottom: 8px;
        }
        
        .action-card span {
            color: var(--text-primary);
            font-weight: 600;
            font-size: 0.95rem;
            margin-bottom: 4px;
            line-height: 1.2;
        }
        
        .action-card small {
            color: var(--text-secondary);
            font-size: 0.8rem;
            line-height: 1.2;
        }
        
        .row {
            display: grid;
            grid-template-columns: 1fr;
            gap: 15px;
            margin: 15px 0;
        }
        
        .card {
            background: var(--card-bg);
            border-radius: var(--radius);
            border: 1px solid var(--card-border);
            box-shadow: var(--shadow);
            overflow: hidden;
            margin-bottom: 15px;
        }
        
        .card-header {
            padding: 16px;
            border-bottom: 1px solid var(--card-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #f8f9fa;
        }
        
        .card-title {
            color: var(--text-primary);
            font-size: 1.1rem;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 8px;
            line-height: 1;
        }
        
        .btn {
            padding: 7px 14px;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 600;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: all 0.2s ease;
            line-height: 1;
        }
        
        .btn-primary {
            background: var(--primary-green);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--dark-green);
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-sm {
            padding: 6px 12px;
            font-size: 0.8rem;
        }
        
        .activity-list {
            max-height: 220px;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
        }
        
        .activity-item {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 16px;
            border-bottom: 1px solid var(--card-border);
            transition: all 0.2s ease;
        }
        
        .activity-item:hover {
            background: #f8f9fa;
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-icon {
            width: 36px;
            height: 36px;
            background: linear-gradient(135deg, rgba(76, 175, 80, 0.1), rgba(46, 125, 50, 0.1));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary-green);
            font-size: 1rem;
            flex-shrink: 0;
        }
        
        .activity-content h4 {
            margin: 0 0 4px 0;
            color: var(--text-primary);
            font-size: 0.9rem;
            line-height: 1.2;
        }
        
        .activity-content p {
            margin: 0 0 4px 0;
            color: var(--text-secondary);
            font-size: 0.85rem;
            line-height: 1.3;
        }
        
        .activity-content small {
            color: var(--text-secondary);
            font-size: 0.8rem;
            line-height: 1.2;
        }
        
        .progress-section {
            padding: 16px;
        }
        
        .progress-item {
            margin-bottom: 14px;
        }
        
        .progress-item:last-child {
            margin-bottom: 0;
        }
        
        .progress-label {
            display: flex;
            justify-content: space-between;
            margin-bottom: 6px;
            font-size: 0.85rem;
            color: var(--text-secondary);
            line-height: 1.2;
        }
        
        .progress {
            height: 8px;
            background: #e9ecef;
            border-radius: 4px;
            overflow: hidden;
        }
        
        .progress-bar {
            height: 100%;
            background: linear-gradient(90deg, var(--primary-green), var(--dark-green));
            border-radius: 4px;
            transition: width 0.5s ease;
        }
        
        .challenge-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 12px;
            padding: 16px;
        }
        
        .challenge-card {
            display: flex;
            gap: 12px;
            padding: 16px;
            background: #f8f9fa;
            border-radius: var(--radius);
            border: 1px solid var(--card-border);
            transition: all 0.2s ease;
        }
        
        .challenge-card:hover {
            transform: translateY(-2px);
            border-color: var(--primary-green);
        }
        
        .challenge-icon {
            width: 48px;
            height: 48px;
            border-radius: var(--radius);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.1rem;
            flex-shrink: 0;
        }
        
        .challenge-content h4 {
            margin: 0 0 4px 0;
            color: var(--text-primary);
            font-size: 1rem;
            line-height: 1.2;
        }
        
        .challenge-content p {
            margin: 0 0 8px 0;
            color: var(--text-secondary);
            font-size: 0.85rem;
            line-height: 1.3;
        }
        
        .challenge-progress {
            margin-top: 8px;
        }
        
        .challenge-progress small {
            display: block;
            margin-top: 4px;
            color: var(--text-secondary);
            font-size: 0.8rem;
            line-height: 1.2;
        }
        
        .text-center {
            text-align: center;
        }
        
        .mt-3 {
            margin-top: 12px;
        }
        
        .empty-state {
            text-align: center;
            padding: 30px 16px;
            color: var(--text-secondary);
        }
        
        .empty-state i {
            font-size: 2.2rem;
            color: #bdbdbd;
            margin-bottom: 10px;
        }
        
        .empty-state p {
            font-size: 0.9rem;
            line-height: 1.3;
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
                gap: 15px;
            }
            
            .action-grid {
                grid-template-columns: repeat(4, 1fr);
                gap: 15px;
            }
            
            .row {
                grid-template-columns: repeat(2, 1fr);
                gap: 15px;
            }
            
            .challenge-grid {
                grid-template-columns: repeat(2, 1fr);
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
                padding-top: 70px;
                padding-left: 15px;
                padding-right: 15px;
                max-width: 100vw;
                overflow-x: hidden;
            }
            
            .content-header {
                padding: 16px;
                margin-bottom: 16px;
            }
            
            .content-header h1 {
                font-size: 1.3rem;
                margin-bottom: 4px;
            }
            
            .content-header .text-muted {
                font-size: 0.9rem;
                margin-bottom: 12px;
            }
            
            .header-actions {
                gap: 8px;
            }
            
            .btn-success {
                padding: 9px 14px;
                font-size: 0.85rem;
            }
            
            .badge {
                padding: 5px 10px;
                font-size: 0.75rem;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
            }
            
            .stat-card {
                padding: 14px;
                gap: 10px;
            }
            
            .stat-icon {
                width: 40px;
                height: 40px;
                font-size: 16px;
            }
            
            .stat-value {
                font-size: 1.4rem;
            }
            
            .stat-content h3 {
                font-size: 0.8rem;
            }
            
            .action-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
            }
            
            .action-card {
                padding: 14px;
            }
            
            .action-card i {
                font-size: 1.6rem;
            }
            
            .action-card span {
                font-size: 0.9rem;
            }
            
            .card-header {
                padding: 14px;
            }
            
            .card-title {
                font-size: 1rem;
            }
            
            .btn {
                padding: 6px 12px;
                font-size: 0.8rem;
            }
        }
        
        @media (max-width: 428px) {
            .dashboard-main {
                padding: 70px 12px 12px;
            }
            
            .content-header {
                padding: 14px;
            }
            
            .content-header h1 {
                font-size: 1.2rem;
            }
            
            .header-actions {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .btn-success {
                width: 100%;
                justify-content: center;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
                gap: 8px;
            }
            
            .action-grid {
                grid-template-columns: 1fr;
                gap: 8px;
            }
            
            .stat-card {
                padding: 12px;
            }
            
            .stat-content h3 {
                font-size: 0.75rem;
                margin-bottom: 3px;
                line-height: 1.1;
            }
            
            .stat-value {
                font-size: 1.2rem;
                margin-bottom: 2px;
            }
            
            .stat-change {
                font-size: 0.7rem;
                gap: 3px;
            }
            
            .stat-icon {
                width: 36px;
                height: 36px;
                font-size: 14px;
            }
            
            .action-card {
                padding: 12px;
            }
            
            .card-header {
                padding: 12px;
                flex-direction: column;
                gap: 8px;
                align-items: flex-start;
            }
            
            .challenge-card {
                flex-direction: column;
                text-align: center;
                gap: 10px;
            }
            
            .challenge-icon {
                width: 40px;
                height: 40px;
                align-self: center;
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
                text-overflow: unset;
            }
            
            .nav-item i {
                width: 24px;
                font-size: 1.1rem;
            }
            
            .sidebar-header h3 {
                font-size: 1.3rem;
                flex-wrap: wrap;
                justify-content: center;
                gap: 8px;
            }
            
            .user-info h4 {
                font-size: 0.95rem;
                white-space: normal;
                word-break: break-word;
            }
            
            .user-info p {
                font-size: 0.8rem;
                white-space: normal;
                word-break: break-word;
            }
        }
        
        @media (max-width: 428px) and (min-width: 390px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
            }
            
            .stat-card {
                min-height: 85px;
            }
            
            .stat-content h3 {
                font-size: 0.7rem;
            }
            
            .stat-value {
                font-size: 1.1rem;
            }
            
            .stat-change {
                font-size: 0.65rem;
            }
        }
        
        @media (max-width: 375px) {
            .dashboard-sidebar {
                width: 260px;
            }
            
            .dashboard-main {
                padding: 70px 10px 10px;
            }
            
            .sidebar-toggle {
                width: 40px;
                height: 40px;
                font-size: 18px;
            }
            
            .stat-content h3 {
                font-size: 0.7rem;
            }
            
            .stat-value {
                font-size: 1.1rem;
            }
            
            .stat-change {
                font-size: 0.65rem;
            }
            
            .stat-icon {
                width: 32px;
                height: 32px;
                font-size: 13px;
            }
            
            .nav-item {
                padding: 12px 18px;
                font-size: 0.9rem;
            }
            
            .action-card span {
                font-size: 0.85rem;
            }
        }
        
        @media (max-width: 320px) {
            .dashboard-sidebar {
                width: 240px;
            }
            
            .stat-content h3 {
                font-size: 0.65rem;
            }
            
            .stat-value {
                font-size: 1rem;
            }
            
            .stat-change {
                font-size: 0.6rem;
            }
            
            .stat-icon {
                width: 30px;
                height: 30px;
                font-size: 12px;
            }
            
            .nav-item {
                padding: 10px 16px;
                font-size: 0.85rem;
            }
            
            .nav-item i {
                font-size: 1rem;
                width: 22px;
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
                <a href="dashboard.php" class="nav-item active">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
                <a href="footprint.php" class="nav-item">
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
                    <div class="credit-amount"><?= $user['total_credits'] ?></div>
                    <p><i class="fas fa-coins"></i> Available to redeem</p>
                </div>
            </div>
        </aside>

        <main class="dashboard-main">
            <header class="content-header">
                <div>
                    <h1>Welcome back, <?= htmlspecialchars($_SESSION['name']) ?>!</h1>
                    <p class="text-muted">Track your sustainability progress</p>
                </div>
                <div class="header-actions">
                    <a href="catalogue.php" class="btn-success">
                        <i class="fas fa-leaf"></i> Browse Catalogue
                    </a>
                    <span class="badge badge-primary">
                        <i class="fas fa-user-graduate"></i> <?= $_SESSION['role'] ?>
                    </span>
                    <span class="badge badge-success">
                        <i class="fas fa-award"></i> <?= $user['certification_level'] ?> Level
                    </span>
                </div>
            </header>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-recycle"></i>
                    </div>
                    <div class="stat-content">
                        <h3>Plastic Items Saved</h3>
                        <div class="stat-value"><?= $plastic_stats['total_items'] ?: 0 ?></div>
                        <div class="stat-change positive">
                            <i class="fas fa-arrow-up"></i>
                            <span>+12% this week</span>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-medal"></i>
                    </div>
                    <div class="stat-content">
                        <h3>Certification Level</h3>
                        <div class="stat-value"><?= $user['certification_level'] ?></div>
                        <div class="stat-change positive">
                            <i class="fas fa-chart-line"></i>
                            <span>65% to next level</span>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-coins"></i>
                    </div>
                    <div class="stat-content">
                        <h3>Credits Balance</h3>
                        <div class="stat-value"><?= $user['total_credits'] ?></div>
                        <div class="stat-change positive">
                            <i class="fas fa-plus-circle"></i>
                            <span>+350 this month</span>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-trophy"></i>
                    </div>
                    <div class="stat-content">
                        <h3>Active Challenges</h3>
                        <div class="stat-value"><?= $challenges['active_challenges'] ?></div>
                        <div class="stat-change positive">
                            <i class="fas fa-fire"></i>
                            <span>3 challenges ongoing</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="quick-actions">
                <h2>Quick Actions</h2>
                <p class="text-muted">Start making a difference</p>
                
                <div class="action-grid">
                    <a href="footprint.php" class="action-card">
                        <i class="fas fa-plus-circle"></i>
                        <span>Log Plastic</span>
                        <small>Track daily consumption</small>
                    </a>
                    
                    <a href="heatmap.php" class="action-card">
                        <i class="fas fa-map-marked-alt"></i>
                        <span>Campus Heatmap</span>
                        <small>See active zones</small>
                    </a>
                    
                    <a href="catalogue.php" class="action-card">
                        <i class="fas fa-leaf"></i>
                        <span>Alternatives</span>
                        <small>Discover eco products</small>
                    </a>
                    
                    <a href="credits.php" class="action-card">
                        <i class="fas fa-gift"></i>
                        <span>Redeem Credits</span>
                        <small>Claim rewards</small>
                    </a>
                </div>
            </div>

            <div class="row">
                <div class="col">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-history"></i> Recent Activity
                            </h3>
                            <a href="#" class="btn btn-sm btn-secondary">View All</a>
                        </div>
                        
                        <div class="activity-list">
                            <?php if (mysqli_num_rows($activity_query) > 0): ?>
                                <?php while ($activity = mysqli_fetch_assoc($activity_query)): ?>
                                <div class="activity-item">
                                    <div class="activity-icon">
                                        <i class="fas fa-<?= 
                                            strpos($activity['activity_type'], 'Plastic') !== false ? 'recycle' : 
                                            (strpos($activity['activity_type'], 'Certificate') !== false ? 'award' : 'check-circle')
                                        ?>"></i>
                                    </div>
                                    <div class="activity-content">
                                        <h4><?= $activity['activity_type'] ?></h4>
                                        <p><?= $activity['details'] ?></p>
                                        <small class="text-muted"><?= $activity['activity_time'] ?></small>
                                    </div>
                                </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div class="empty-state">
                                    <i class="fas fa-inbox"></i>
                                    <p>No recent activities</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="col">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-chart-line"></i> Weekly Progress
                            </h3>
                            <span class="badge badge-primary">This Week</span>
                        </div>
                        
                        <div class="progress-section">
                            <div class="progress-item">
                                <div class="progress-label">
                                    <span>Plastic Reduction</span>
                                    <span>65%</span>
                                </div>
                                <div class="progress">
                                    <div class="progress-bar" style="width: 65%"></div>
                                </div>
                            </div>
                            
                            <div class="progress-item">
                                <div class="progress-label">
                                    <span>Challenge Participation</span>
                                    <span>40%</span>
                                </div>
                                <div class="progress">
                                    <div class="progress-bar" style="width: 40%"></div>
                                </div>
                            </div>
                            
                            <div class="progress-item">
                                <div class="progress-label">
                                    <span>Credit Earnings</span>
                                    <span>85%</span>
                                </div>
                                <div class="progress">
                                    <div class="progress-bar" style="width: 85%"></div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="text-center mt-3">
                            <a href="footprint.php" class="btn btn-primary">
                                <i class="fas fa-rocket"></i> Boost Progress
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-fire"></i> Active Challenges
                    </h3>
                    <a href="#" class="btn btn-sm btn-primary">Join More</a>
                </div>
                
                <div class="challenge-grid">
                    <div class="challenge-card">
                        <div class="challenge-icon" style="background: linear-gradient(135deg, #4CAF50, #2E7D32);">
                            <i class="fas fa-bottle-water"></i>
                        </div>
                        <div class="challenge-content">
                            <h4>Plastic-Free Week</h4>
                            <p>Avoid single-use plastics for 7 days</p>
                            <div class="challenge-progress">
                                <div class="progress">
                                    <div class="progress-bar" style="width: 78%"></div>
                                </div>
                                <small>78% complete • 3 days left</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="challenge-card">
                        <div class="challenge-icon" style="background: linear-gradient(135deg, #2196F3, #0D47A1);">
                            <i class="fas fa-shopping-bag"></i>
                        </div>
                        <div class="challenge-content">
                            <h4>BYO Container Month</h4>
                            <p>Bring your own containers to campus</p>
                            <div class="challenge-progress">
                                <div class="progress">
                                    <div class="progress-bar" style="width: 45%"></div>
                                </div>
                                <small>45% complete • 15 days left</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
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
        
        document.querySelectorAll('.progress-bar').forEach(bar => {
            const width = bar.style.width;
            bar.style.width = '0';
            setTimeout(() => {
                bar.style.width = width;
            }, 300);
        });
        
        document.querySelectorAll('.stat-card').forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(8px)';
            card.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
            
            setTimeout(() => {
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, index * 50);
        });
        
        window.addEventListener('load', () => {
            if (window.innerWidth <= 768) {
                const navItems = document.querySelectorAll('.nav-item span');
                navItems.forEach(span => {
                    span.style.display = 'block';
                    span.style.visibility = 'visible';
                    span.style.opacity = '1';
                });
                
                if (window.innerWidth <= 428) {
                    sidebar.style.width = '280px';
                } else if (window.innerWidth <= 375) {
                    sidebar.style.width = '260px';
                }
            }
        });
        
        window.addEventListener('resize', () => {
            if (window.innerWidth > 768) {
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
                document.body.style.overflow = '';
                sidebar.style.width = '';
            } else {
                const navItems = document.querySelectorAll('.nav-item span');
                navItems.forEach(span => {
                    span.style.display = 'block';
                    span.style.visibility = 'visible';
                    span.style.opacity = '1';
                });
            }
        });
    </script>
</body>
</html>