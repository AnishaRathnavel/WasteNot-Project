<?php
session_start();
require_once '../config/db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation
    $errors = [];
    
    if (empty($name) || strlen($name) < 2) {
        $errors[] = "Please enter your full name (min. 2 characters)";
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address";
    }
    
    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }
    
    if (empty($errors)) {
      
        $check_sql = "SELECT * FROM users WHERE email = '$email'";
        $check_result = mysqli_query($conn, $check_sql);
        
        if (mysqli_num_rows($check_result) > 0) {
            $error = "This email is already registered. Please login instead.";
        } else {
          
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $role = 'Student';
            
            $sql = "INSERT INTO users (name, email, password_hash, role, total_credits, certification_level) 
                    VALUES ('$name', '$email', '$hashed_password', '$role', 100, 'None')";
            
            if (mysqli_query($conn, $sql)) {
                $success = "Account created successfully! Redirecting to login...";
                $_SESSION['registered_email'] = $email;
                
                header("refresh:2;url=login.php");
            } else {
                $error = "Registration failed. Please try again.";
            }
        }
    } else {
        $error = implode("<br>", $errors);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - WasteNot</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .password-strength {
            margin-top: 8px;
            height: 4px;
            background: #eee;
            border-radius: 2px;
            overflow: hidden;
        }
        
        .strength-bar {
            height: 100%;
            width: 0;
            transition: width 0.3s;
            border-radius: 2px;
        }
        
        .strength-0 { width: 20%; background: #f44336; }
        .strength-1 { width: 40%; background: #ff9800; }
        .strength-2 { width: 60%; background: #ffc107; }
        .strength-3 { width: 80%; background: #8bc34a; }
        .strength-4 { width: 100%; background: #4caf50; }
        
        .strength-text {
            font-size: 0.85rem;
            margin-top: 4px;
            text-align: right;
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

     .auth-container {
        background: transparent !important;
        box-shadow: none !important;
    }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <div class="auth-logo">
                    <i class="fas fa-user-plus"></i>
                </div>
                <h2>Create Account</h2>
                <p style="color: white !important;">Join APU's sustainability movement today</p>
            </div>
            
            <?php if (!empty($success)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?= $success ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= $error ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" id="registerForm" class="mt-3">
                <div class="form-group">
                    <label>Full Name</label>
                    <div class="input-with-icon">
                        <i class="fas fa-user"></i>
                        <input type="text" name="name" class="form-control" 
                               placeholder="Enter your full name" required 
                               value="<?= isset($_POST['name']) ? htmlspecialchars($_POST['name']) : '' ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Email Address</label>
                    <div class="input-with-icon">
                        <i class="fas fa-envelope"></i>
                        <input type="email" name="email" class="form-control" 
                               placeholder="Enter your APU email" required 
                               value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
                    </div>
                    <small class="text-muted" style="color: white !important;">Use your APU email for verification</small>
                </div>
                
                <div class="form-group">
                    <label>Password</label>
                    <div class="input-with-icon">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password" id="password" 
                               class="form-control" placeholder="Create a password" required>
                    </div>
                    <div class="password-strength">
                        <div class="strength-bar" id="strengthBar"></div>
                    </div>
                    <div class="strength-text" id="strengthText">Password strength</div>
                </div>
                
                <div class="form-group">
                    <label>Confirm Password</label>
                    <div class="input-with-icon">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="confirm_password" id="confirmPassword" 
                               class="form-control" placeholder="Confirm your password" required>
                    </div>
                    <div id="passwordMatch" class="strength-text"></div>
                </div>
                
                <div class="form-group">
                    <label class="form-check">
                        <input type="checkbox" name="terms" required class="form-check-input">
                        <span>I agree to the <a href="#" class="text-primary">Terms of Service</a> and <a href="#" class="text-primary">Privacy Policy</a></span>
                    </label>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">
                    <i class="fas fa-user-plus"></i> Create My Account
                </button>
            </form>
            
            <div class="auth-footer">
                <p style="color: white !important;">Already have an account? <a href="login.php" style="color: white !important;">Login here</a></p>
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
        <span style="color: black !important;">Password for both:</span>
        <strong style="color: black !important;">demo123</strong>
    </div>
</div>

    <script>
    // Password strength checker
    const passwordInput = document.getElementById('password');
    const strengthBar = document.getElementById('strengthBar');
    const strengthText = document.getElementById('strengthText');
    
    passwordInput.addEventListener('input', function() {
        const password = this.value;
        let strength = 0;
        
        // Length check
        if (password.length >= 6) strength++;
        if (password.length >= 8) strength++;
        
        if (/[a-z]/.test(password)) strength++;
        if (/[A-Z]/.test(password)) strength++;
        if (/[0-9]/.test(password)) strength++;
        if (/[^a-zA-Z0-9]/.test(password)) strength++;
        
        strength = Math.min(strength, 4);
        
        strengthBar.className = 'strength-bar strength-' + strength;
        
        const texts = ['Very Weak', 'Weak', 'Fair', 'Good', 'Strong'];
        const colors = ['#f44336', '#ff9800', '#ffc107', '#8bc34a', '#4caf50'];
        strengthText.textContent = texts[strength];
        strengthText.style.color = colors[strength];
    });
    
    // Password confirmation check
    const confirmInput = document.getElementById('confirmPassword');
    const matchText = document.getElementById('passwordMatch');
    
    confirmInput.addEventListener('input', function() {
        const password = passwordInput.value;
        const confirm = this.value;
        
        if (confirm.length === 0) {
            matchText.textContent = '';
            return;
        }
        
        if (password === confirm) {
            matchText.innerHTML = '<span style="color:#4CAF50"><i class="fas fa-check-circle"></i> Passwords match</span>';
        } else {
            matchText.innerHTML = '<span style="color:#f44336"><i class="fas fa-times-circle"></i> Passwords do not match</span>';
        }
    });
    
    // Form validation
    document.getElementById('registerForm').addEventListener('submit', function(e) {
        const password = passwordInput.value;
        const confirm = confirmInput.value;
        const terms = document.querySelector('input[name="terms"]');
        
        if (password !== confirm) {
            e.preventDefault();
            alert('Passwords do not match. Please check and try again.');
            return false;
        }
        
        if (password.length < 6) {
            e.preventDefault();
            alert('Password must be at least 6 characters long.');
            return false;
        }
        
        if (!terms.checked) {
            e.preventDefault();
            alert('Please agree to the Terms of Service and Privacy Policy.');
            return false;
        }
        
        return true;
    });
    </script>
</body>
</html>