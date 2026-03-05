<?php
session_start();
require_once '../config/db.php';

$error = '';
$success = '';
$valid_token = false;
$user_id = null;

// Check if token is provided
if (!isset($_GET['token']) || empty($_GET['token'])) {
    header('Location: forgot.php');
    exit();
}

$token = mysqli_real_escape_string($conn, $_GET['token']);

// Validate token
$sql = "SELECT prt.*, u.email, u.name 
        FROM password_reset_tokens prt
        JOIN users u ON prt.user_id = u.user_id
        WHERE prt.token = '$token' 
        AND prt.expires_at > NOW() 
        AND prt.used = FALSE
        LIMIT 1";
        
$result = mysqli_query($conn, $sql);

if (mysqli_num_rows($result) == 1) {
    $token_data = mysqli_fetch_assoc($result);
    $valid_token = true;
    $user_id = $token_data['user_id'];
    $user_email = $token_data['email'];
    $user_name = $token_data['name'];
} else {
    $error = "Invalid or expired reset link. Please request a new reset link.";
}

// Handle password reset
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $valid_token) {
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validate passwords
    if (empty($password) || empty($confirm_password)) {
        $error = "Please fill in both password fields.";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        // Hash new password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Update user password
        $update_sql = "UPDATE users SET password_hash = '$hashed_password' WHERE user_id = $user_id";
        
        if (mysqli_query($conn, $update_sql)) {
            // Mark token as used
            mysqli_query($conn, "UPDATE password_reset_tokens SET used = TRUE WHERE token = '$token'");
            
            // Delete all used tokens for this user
            mysqli_query($conn, "DELETE FROM password_reset_tokens WHERE user_id = $user_id AND used = TRUE");
            
            $success = "Password has been reset successfully! You can now login with your new password.";
            $valid_token = false; // Prevent further use
        } else {
            $error = "Failed to reset password. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - WasteNot</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .auth-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #0d3b1c 0%, #1b5e20 25%, #2e7d32 50%, #4caf50 75%, #66bb6a 100%);
            padding: 20px;
        }
        
        .auth-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 500px;
            padding: 40px;
        }
        
        .auth-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .auth-header .icon {
            background: #4CAF50;
            color: white;
            width: 70px;
            height: 70px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 2rem;
        }
        
        .auth-header h2 {
            color: #333;
            margin-bottom: 10px;
        }
        
        .auth-header p {
            color: #666;
            font-size: 1rem;
        }
        
        .user-info {
            background: #e8f5e9;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .user-info p {
            margin: 5px 0;
        }
        
        .password-strength {
            margin-top: 10px;
            padding: 10px;
            border-radius: 5px;
            font-size: 0.9rem;
        }
        
        .strength-weak { background: #ffcdd2; color: #c62828; }
        .strength-medium { background: #fff3e0; color: #ef6c00; }
        .strength-strong { background: #e8f5e9; color: #2e7d32; }
        
        .password-requirements {
            background: #f5f5f5;
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
            font-size: 0.9rem;
        }
        
        .password-requirements ul {
            margin: 10px 0;
            padding-left: 20px;
        }
        
        .password-requirements li {
            margin-bottom: 5px;
        }
        
        .password-requirements li.valid {
            color: #4CAF50;
        }
        
        .password-requirements li.valid::before {
            content: "✓ ";
            font-weight: bold;
        }
        
        .btn-block {
            width: 100%;
            padding: 12px;
            font-size: 1.1rem;
        }
        
        .back-link {
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }
        
        .back-link a {
            color: #4CAF50;
            text-decoration: none;
            font-weight: 600;
        }

        <style>
    /* Add this to your reset.php CSS section */
    
    /* Make all text black */
    .auth-header p,
    .user-info p,
    .user-info strong,
    .form-group label,
    .password-strength,
    .password-requirements,
    .password-requirements strong,
    .password-requirements ul,
    .password-requirements li {
        color: black !important;
    }
    
    /* Specific elements */
    .user-info {
        color: black !important;
    }
    
    /* Make placeholder text darker */
    .form-control::placeholder {
        color: #666 !important;
    }
    
    /* Update requirement list colors */
    #requirementsList li {
        color: black !important;
    }
    
    #requirementsList li.valid {
        color: #4CAF50 !important;
    }
</style>
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <div class="icon">
                    <i class="fas fa-lock"></i>
                </div>
                <h2>Reset Your Password</h2>
                <p>Create a new password for your account</p>
            </div>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= $error ?>
                    <?php if (strpos($error, 'Invalid or expired') !== false): ?>
                        <br><br>
                        <a href="forgot.php" class="btn btn-sm btn-primary">
                            <i class="fas fa-redo"></i> Request New Reset Link
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($success)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?= $success ?>
                    <br><br>
                    <a href="login.php" class="btn btn-success">
                        <i class="fas fa-sign-in-alt"></i> Go to Login
                    </a>
                </div>
            <?php endif; ?>
            
            <?php if ($valid_token && empty($success)): ?>
                <div class="user-info" style="color: black !important;">
    <p style="color: black !important;"><strong style="color: black !important;">Account:</strong> <?= htmlspecialchars($user_name) ?></p>
    <p style="color: black !important;"><strong style="color: black !important;">Email:</strong> <?= htmlspecialchars($user_email) ?></p>
</div>
                
                <form method="POST" action="" id="resetForm">
                    <div class="form-group">
    <label style="color: black !important;">New Password</label>
    <div class="input-with-icon">
        <i class="fas fa-key"></i>
        <input type="password" name="password" id="password" class="form-control" 
               placeholder="Enter new password" required
               minlength="8" style="color: black !important;">
    </div>
    <div id="passwordStrength" class="password-strength" style="color: black !important;"></div>
</div>

<div class="form-group">
    <label style="color: black !important;">Confirm New Password</label>
    <div class="input-with-icon">
        <i class="fas fa-key"></i>
        <input type="password" name="confirm_password" id="confirm_password" 
               class="form-control" placeholder="Confirm new password" required
               style="color: black !important;">
    </div>
    <div id="passwordMatch" style="margin-top: 5px; color: black !important;"></div>
</div>
                   <div class="password-requirements" style="color: black !important;">
    <strong style="color: black !important;">Password Requirements:</strong>
    <ul id="requirementsList" style="color: black !important;">
        <li id="reqLength" style="color: black !important;">At least 8 characters</li>
        <li id="reqUppercase" style="color: black !important;">At least one uppercase letter</li>
        <li id="reqLowercase" style="color: black !important;">At least one lowercase letter</li>
        <li id="reqNumber" style="color: black !important;">At least one number</li>
        <li id="reqSpecial" style="color: black !important;">At least one special character</li>
    </ul>
</div>
                    
                    <button type="submit" class="btn btn-primary btn-block" id="submitBtn">
                        <i class="fas fa-save"></i> Reset Password
                    </button>
                </form>
            <?php endif; ?>
            
            <div class="back-link">
                <a href="login.php">
                    <i class="fas fa-arrow-left"></i> Back to Login
                </a>
            </div>
        </div>
    </div>
    
    <script>
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirm_password');
    const passwordStrength = document.getElementById('passwordStrength');
    const passwordMatch = document.getElementById('passwordMatch');
    const submitBtn = document.getElementById('submitBtn');
    const requirementsList = document.getElementById('requirementsList');
    
    // Check password strength
    password.addEventListener('input', function() {
        const pass = this.value;
        let strength = 0;
        let messages = [];
        
        // Check requirements
        const hasLength = pass.length >= 8;
        const hasUpper = /[A-Z]/.test(pass);
        const hasLower = /[a-z]/.test(pass);
        const hasNumber = /\d/.test(pass);
        const hasSpecial = /[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]/.test(pass);
        
        // Update requirement indicators
        document.getElementById('reqLength').className = hasLength ? 'valid' : '';
        document.getElementById('reqUppercase').className = hasUpper ? 'valid' : '';
        document.getElementById('reqLowercase').className = hasLower ? 'valid' : '';
        document.getElementById('reqNumber').className = hasNumber ? 'valid' : '';
        document.getElementById('reqSpecial').className = hasSpecial ? 'valid' : '';
        
        // Calculate strength
        if (hasLength) strength++;
        if (hasUpper) strength++;
        if (hasLower) strength++;
        if (hasNumber) strength++;
        if (hasSpecial) strength++;
        
        // Display strength
        let strengthText = '';
        let strengthClass = '';
        
        if (pass.length === 0) {
            strengthText = '';
            strengthClass = '';
        } else if (strength <= 2) {
            strengthText = 'Weak password';
            strengthClass = 'strength-weak';
        } else if (strength <= 4) {
            strengthText = 'Medium strength password';
            strengthClass = 'strength-medium';
        } else {
            strengthText = 'Strong password';
            strengthClass = 'strength-strong';
        }
        
        passwordStrength.textContent = strengthText;
        passwordStrength.className = 'password-strength ' + strengthClass;
    });
    
    // Check password match
    confirmPassword.addEventListener('input', function() {
        if (password.value !== this.value) {
            passwordMatch.innerHTML = '<span style="color: #f44336;"><i class="fas fa-times-circle"></i> Passwords do not match</span>';
            submitBtn.disabled = true;
        } else if (password.value === this.value && password.value.length > 0) {
            passwordMatch.innerHTML = '<span style="color: #4CAF50;"><i class="fas fa-check-circle"></i> Passwords match</span>';
            submitBtn.disabled = false;
        } else {
            passwordMatch.innerHTML = '';
            submitBtn.disabled = false;
        }
    });
    
    // Form validation
    document.getElementById('resetForm').addEventListener('submit', function(e) {
        const pass = password.value;
        const confirmPass = confirmPassword.value;
        
        if (pass.length < 8) {
            e.preventDefault();
            alert('Password must be at least 8 characters long.');
            return false;
        }
        
        if (pass !== confirmPass) {
            e.preventDefault();
            alert('Passwords do not match.');
            return false;
        }
        
        return true;
    });
    
    // Show password toggle
    function togglePasswordVisibility(fieldId) {
        const field = document.getElementById(fieldId);
        field.type = field.type === 'password' ? 'text' : 'password';
    }
    </script>
</body>
</html>