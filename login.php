<?php
session_start();
require_once '../config/db.php';

$error = '';

$demo_users = [
    'student@wastenot.edu' => ['name' => 'John Student', 'role' => 'Student', 'credits' => 350],
    'admin@wastenot.edu' => ['name' => 'Admin User', 'role' => 'Administrator', 'credits' => 1000],
    'challenge@wastenot.edu' => ['name' => 'Challenge Manager', 'role' => 'Challenge Manager', 'credits' => 500],
    'moderator@wastenot.edu' => ['name' => 'Moderator User', 'role' => 'Moderator', 'credits' => 750],
    'analyst@wastenot.edu' => ['name' => 'System Analyst', 'role' => 'System Analyst', 'credits' => 0],
];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];
    
    $is_demo_user = isset($demo_users[$email]);
    
    if ($is_demo_user) {
        $user_info = $demo_users[$email];
        
        $sql = "SELECT * FROM users WHERE email = '$email'";
        $result = mysqli_query($conn, $sql);
        
        if (mysqli_num_rows($result) == 1) {
            $user = mysqli_fetch_assoc($result);
            
            if ($user['role'] !== $user_info['role']) {
                $update_sql = "UPDATE users SET role = '{$user_info['role']}', name = '{$user_info['name']}' WHERE email = '$email'";
                mysqli_query($conn, $update_sql);
                $user['role'] = $user_info['role'];
                $user['name'] = $user_info['name'];
            }
        } else {
            $name = $user_info['name'];
            $role = $user_info['role'];
            $hashed_password = password_hash('demo123', PASSWORD_DEFAULT);
            
            $check_column = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'byo_total_avoided'");
            $has_byo_column = mysqli_num_rows($check_column) > 0;
            
            if ($has_byo_column) {
                $sql = "INSERT INTO users (name, email, password_hash, role, total_credits, byo_total_avoided) 
                        VALUES ('$name', '$email', '$hashed_password', '$role', {$user_info['credits']}, 0)";
            } else {
                $sql = "INSERT INTO users (name, email, password_hash, role, total_credits) 
                        VALUES ('$name', '$email', '$hashed_password', '$role', {$user_info['credits']})";
            }
            
            if (mysqli_query($conn, $sql)) {
                $user = [
                    'user_id' => mysqli_insert_id($conn),
                    'name' => $name,
                    'email' => $email,
                    'role' => $role
                ];
            } else {
                $error = "Failed to create demo user: " . mysqli_error($conn);
            }
        }
        
        if (empty($error) && isset($user)) {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['email'] = $user['email'];
            
            redirectUser($user['role']);
        }
        
    } else {
        $sql = "SELECT * FROM users WHERE email = '$email'";
        $result = mysqli_query($conn, $sql);
        
        if (mysqli_num_rows($result) == 1) {
            $user = mysqli_fetch_assoc($result);
            
            if (password_verify($password, $user['password_hash'])) {
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['email'] = $user['email'];
                
                redirectUser($user['role']);
                
            } else {
                $error = "Invalid email or password. Please try again.";
            }
        } else {
            $error = "No account found with this email. <a href='register.php'>Register here</a>";
        }
    }
}

function redirectUser($role) {
    $role = trim($role);
    
    // Get the base URL dynamically
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
    $host = $_SERVER['HTTP_HOST'];
    $base_url = "$protocol://$host/wastenot";
    
    switch ($role) {
        case 'Student':
            header("Location: $base_url/student/dashboard.php");
            break;
        case 'Administrator':
            header("Location: $base_url/admin/dashboard.php");
            break;
        case 'Moderator':
            header("Location: $base_url/moderator/moderator_dashboard.php");
            break;
        case 'Challenge Manager':
            header("Location: $base_url/challenge_manager/dashboard.php");
            break;
        case 'System Analyst':
            header("Location: $base_url/system_analyst/dashboard.php");
            break;
        default:
            if (stripos($role, 'analyst') !== false) {
                header("Location: $base_url/system_analyst/dashboard.php");
            } else {
                header("Location: $base_url/index.php");
            }
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - WasteNot</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .auth-container {
            background: transparent !important;
        }
        
        .auth-card {
            background: white !important;
            padding: var(--spacing-xl) !important;
            border-radius: var(--radius-xl) !important;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1) !important;
            width: 100% !important;
            max-width: 450px !important;
            position: relative !important;
            overflow: hidden !important;
        }
        
        .auth-card h2,
        .auth-card p,
        .auth-card label,
        .auth-card .form-check span,
        .auth-footer p {
            color: black !important;
        }
        
        .auth-footer a {
            color: var(--primary-color) !important;
            text-decoration: underline;
        }
        
        .text-primary {
            color: var(--primary-color) !important;
        }
        
        body {
            background: 
                radial-gradient(circle at 10% 20%, rgba(255,255,255,0.15) 1px, transparent 1px),
                radial-gradient(circle at 90% 80%, rgba(255,255,255,0.15) 1px, transparent 1px),
                radial-gradient(circle at 50% 50%, rgba(255,255,255,0.1) 2px, transparent 2px),
                
                linear-gradient(135deg, 
                    #0d3b1c 0%, 
                    #1b5e20 25%, 
                    #2e7d32 50%, 
                    #4caf50 75%, 
                    #66bb6a 100%);
            
            background-size: 
                60px 60px, 
                60px 60px,
                120px 120px,
                100% 100%;
            
            background-attachment: fixed;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
            position: relative;
        }
        
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: 
                url("data:image/svg+xml,%3Csvg width='100' height='100' viewBox='0 0 100 100' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M11 18c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm48 25c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm-43-7c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm63 31c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM34 90c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm56-76c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM12 86c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm28-65c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm23-11c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-6 60c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm29 22c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zM32 63c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm57-13c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-9-21c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM60 91c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM35 41c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM12 60c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2z' fill='%231a5f23' fill-opacity='0.1' fill-rule='evenodd'/%3E%3C/svg%3E");
            opacity: 0.4;
            z-index: -1;
            animation: float 20s linear infinite;
        }
        
        @keyframes float {
            0% { transform: translate(0, 0) rotate(0deg); }
            100% { transform: translate(30px, 20px) rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <div class="auth-logo">
                    <i class="fas fa-sign-in-alt"></i>
                </div>
                <h2 style="color: black !important;">Welcome Back</h2>
                <p style="color: black !important;">Login to continue your sustainability journey</p>
            </div>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= $error ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" class="mt-3">
                <div class="form-group">
                    <label style="color: black !important;">Email Address</label>
                    <div class="input-with-icon">
                        <i class="fas fa-envelope"></i>
                        <input type="email" name="email" class="form-control" 
                               placeholder="Enter your email" required 
                               value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label style="color: black !important;">Password</label>
                    <div class="input-with-icon">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password" class="form-control" 
                               placeholder="Enter your password" required>
                    </div>
                </div>
                
                <div class="form-group d-flex justify-between align-center">
                    <label class="form-check">
                        <input type="checkbox" name="remember" class="form-check-input">
                        <span style="color: black !important;">Remember me</span>
                    </label>
                    <a href="forgot.php" class="text-primary" style="color: var(--primary-color) !important; text-decoration: underline;">Forgot password?</a>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">
                    <i class="fas fa-sign-in-alt"></i> Login to Account
                </button>
            </form>
            
            <div class="auth-footer">
                <p style="color: black !important;">Don't have an account? <a href="register.php" style="color: var(--primary-color) !important; text-decoration: underline;">Create one here</a></p>
            </div>
            
            <div class="demo-credentials mt-3">
                <h4 style="color: black !important;"><i class="fas fa-user-shield"></i> Demo Accounts</h4>
                <div class="credential-item">
                    <span style="color: black !important;">Student Account:</span>
                    <strong style="color: black !important;">student@wastenot.edu</strong>
                </div>
                <div class="credential-item">
                    <span style="color: black !important;">Admin Account:</span>
                    <strong style="color: black !important;">admin@wastenot.edu</strong>
                </div>
                <div class="credential-item">
                    <span style="color: black !important;">Moderator Account:</span>
                    <strong style="color: black !important;">moderator@wastenot.edu</strong>
                </div>
                <div class="credential-item">
                    <span style="color: black !important;">Challenge Manager:</span>
                    <strong style="color: black !important;">challenge@wastenot.edu</strong>
                </div>
                <div class="credential-item">
                    <span style="color: black !important;">System Analyst:</span>
                    <strong style="color: black !important;">analyst@wastenot.edu</strong>
                </div>
                <div class="credential-item">
                    <span style="color: black !important;">Password for all accounts:</span>
                    <strong style="color: black !important;">demo123</strong>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.querySelector('form').addEventListener('submit', function(e) {
            const email = document.querySelector('input[name="email"]').value;
            const password = document.querySelector('input[name="password"]').value;
            
            if (!email || !password) {
                e.preventDefault();
                alert('Please fill in both email and password fields.');
                return false;
            }
            
            if (!email.includes('@')) {
                e.preventDefault();
                alert('Please enter a valid email address.');
                return false;
            }
            
            return true;
        });
        
        document.querySelectorAll('.credential-item').forEach(item => {
            item.addEventListener('click', function() {
                const text = this.querySelector('strong').textContent;
                if (text.includes('@')) {
                    document.querySelector('input[name="email"]').value = text;
                } else if (text === 'demo123') {
                    document.querySelector('input[name="password"]').value = text;
                }
            });
        });
        
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('test') === 'analyst') {
                document.querySelector('input[name="email"]').value = 'analyst@wastenot.edu';
                document.querySelector('input[name="password"]').value = 'demo123';
            }
        });
    </script>
</body>
</html>