<?php
session_start();
require_once '../config/db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        // Check if user exists
        $sql = "SELECT user_id, name, email FROM users WHERE email = '$email'";
        $result = mysqli_query($conn, $sql);
        
        if (mysqli_num_rows($result) == 1) {
            $user = mysqli_fetch_assoc($result);
            
            // Generate unique token
            $token = bin2hex(random_bytes(32));
            $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            mysqli_query($conn, "DELETE FROM password_reset_tokens WHERE user_id = {$user['user_id']} OR expires_at < NOW()");
            
            // Insert new token
            $insert_sql = "INSERT INTO password_reset_tokens (user_id, token, expires_at) 
                          VALUES ({$user['user_id']}, '$token', '$expires_at')";
            
            if (mysqli_query($conn, $insert_sql)) {
                // Send email (in production)
                $reset_link = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/reset.php?token=$token";
                
                // For demo purposes, we'll show the link
               $success = "<div class='success-content'>
    <h4>Password reset link has been generated!</h4>
    
    <div class='link-section'>
        <p class='link-label'><strong>Demo Link:</strong></p>
        <div class='link-container'>
            <code class='reset-link'>$reset_link</code>
            <button class='btn-copy' onclick='copyToClipboard(this)'>
                <i class='fas fa-copy'></i> Copy
            </button>
        </div>
    </div>
    
    <div class='demo-note'>
        <i class='fas fa-info-circle'></i>
        <p>In production, this link would be sent to your email address.</p>
    </div>
    
    <div class='action-buttons'>
        <a href='login.php' class='btn btn-sm btn-outline'>
            <i class='fas fa-arrow-left'></i> Back to Login
        </a>
        <a href='$reset_link' class='btn btn-sm btn-primary'>
            <i class='fas fa-external-link-alt'></i> Open Reset Page
        </a>
    </div>
</div>";
                
            } else {
                $error = "Failed to generate reset token. Please try again.";
            }
        } else {
            $error = "No account found with this email address.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - WasteNot</title>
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
        
        .demo-info {
            background: #fff3e0;
            border-left: 4px solid #ff9800;
            padding: 15px;
            margin: 20px 0;
            border-radius: 8px;
        }
        
        .demo-info h4 {
            margin-top: 0;
            color: #e65100;
        }
        
        .demo-accounts {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px dashed #ddd;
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
        
        .back-link a:hover {
            text-decoration: underline;
        }

    .form-group label,
    .form-group .text-muted,
    .demo-info h4,
    .demo-info p,
    .demo-accounts h4,
    .demo-accounts p,
    .demo-accounts ul,
    .demo-accounts li,
    .demo-accounts strong {
        color: black !important;
    }
    
    .auth-header p {
        color: black !important;
    }
    
    .demo-info *,
    .demo-accounts * {
        color: black !important;
    }
    
    .form-control::placeholder {
        color: #666 !important;
    }

    /* Add these styles to your existing CSS */
.alert-success {
    padding: 20px !important;
    border-radius: 10px !important;
    border-left: 5px solid #4CAF50 !important;
}

.success-content {
    margin-left: 10px;
}

.success-content h4 {
    margin: 0 0 15px 0;
    color: #2e7d32;
    font-size: 1.2rem;
}

.link-section {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 8px;
    margin: 15px 0;
    border: 1px solid #e0e0e0;
}

.link-label {
    margin: 0 0 10px 0;
    font-weight: 600;
    color: #333;
}

.link-container {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.reset-link {
    flex: 1;
    background: white;
    padding: 10px 15px;
    border-radius: 6px;
    border: 1px solid #ddd;
    font-family: monospace;
    font-size: 0.9rem;
    word-break: break-all;
    color: #333;
    min-width: 200px;
}

.btn-copy {
    background: #2196F3;
    color: white;
    border: none;
    padding: 10px 15px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 0.9rem;
    transition: all 0.3s ease;
    white-space: nowrap;
}

.btn-copy:hover {
    background: #0b7dda;
    transform: translateY(-2px);
}

.btn-copy.copied {
    background: #4CAF50;
}

.demo-note {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    background: #fff3e0;
    padding: 12px 15px;
    border-radius: 6px;
    margin: 15px 0;
    border-left: 4px solid #ff9800;
}

.demo-note i {
    color: #ff9800;
    margin-top: 2px;
}

.demo-note p {
    margin: 0;
    color: #e65100;
    font-size: 0.9rem;
    line-height: 1.4;
}

.action-buttons {
    display: flex;
    gap: 10px;
    margin-top: 20px;
    flex-wrap: wrap;
}

.btn-sm {
    padding: 8px 16px;
    font-size: 0.9rem;
}

.btn-outline {
    background: transparent;
    border: 2px solid #4CAF50;
    color: #4CAF50;
}

.btn-outline:hover {
    background: #4CAF50;
    color: white;
}
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <div class="icon">
                    <i class="fas fa-key"></i>
                </div>
                <h2>Forgot Your Password?</h2>
                <p>Enter your email to reset your password</p>
            </div>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= $error ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($success)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?= $success ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label>Email Address</label>
                    <div class="input-with-icon">
                        <i class="fas fa-envelope"></i>
                        <input type="email" name="email" class="form-control" 
                               placeholder="Enter your registered email" required
                               value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
                    </div>
                    <small class="text-muted">Enter the email address associated with your account.</small>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">
                    <i class="fas fa-paper-plane"></i> Send Reset Link
                </button>
            </form>
            
            <div class="demo-info">
                <h4><i class="fas fa-info-circle"></i> Demo Information</h4>
                <p>In this demo, the reset link will be shown on screen. In a production environment, this link would be sent to your email.</p>
            </div>
            
            <div class="demo-accounts">
                <h4><i class="fas fa-user-shield"></i> Demo Accounts</h4>
                <p>For testing, use these demo accounts:</p>
                <ul style="margin: 10px 0; padding-left: 20px;">
                    <li><strong>student@wastenot.edu</strong></li>
                    <li><strong>admin@wastenot.edu</strong></li>
                </ul>
                <p>Password for both: <strong>demo123</strong></p>
            </div>
            
            <div class="back-link">
                <a href="login.php">
                    <i class="fas fa-arrow-left"></i> Back to Login
                </a>
            </div>
        </div>
    </div>
    
    <script>
    // Form validation
    document.querySelector('form').addEventListener('submit', function(e) {
        const email = document.querySelector('input[name="email"]').value;
        
        if (!email) {
            e.preventDefault();
            alert('Please enter your email address.');
            return false;
        }
        
        if (!email.includes('@') || !email.includes('.')) {
            e.preventDefault();
            alert('Please enter a valid email address.');
            return false;
        }
        
        return true;
    });
    
    document.querySelectorAll('.demo-accounts li').forEach(item => {
        item.addEventListener('click', function() {
            const email = this.textContent.trim();
            document.querySelector('input[name="email"]').value = email;
        });
    });
    </script>

    <script>
function copyToClipboard(button) {
    const linkElement = button.previousElementSibling;
    const linkText = linkElement.textContent;
    
    // Create temporary input
    const tempInput = document.createElement('input');
    tempInput.value = linkText;
    document.body.appendChild(tempInput);
    tempInput.select();
    document.execCommand('copy');
    document.body.removeChild(tempInput);
    
    // Update button
    const originalHTML = button.innerHTML;
    button.innerHTML = '<i class="fas fa-check"></i> Copied!';
    button.classList.add('copied');
    
    // Show notification
    showNotification('Link copied to clipboard!', 'success');
    
    // Reset button after 2 seconds
    setTimeout(() => {
        button.innerHTML = originalHTML;
        button.classList.remove('copied');
    }, 2000);
}

function showNotification(message, type) {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : 'info-circle'}"></i>
        ${message}
    `;
    
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: ${type === 'success' ? '#4CAF50' : '#2196F3'};
        color: white;
        padding: 15px 20px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        z-index: 10000;
        animation: slideIn 0.3s ease-out;
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.animation = 'slideOut 0.3s ease-out';
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

// Add animation keyframes
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
`;
document.head.appendChild(style);
</script>
</body>
</html>