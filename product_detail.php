<?php
require_once '../auth/auth_check.php';
require_once '../config/db.php';

if ($_SESSION['role'] !== 'Student') {
    header('Location: ../index.php');
    exit();
}

$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$query = "SELECT * FROM plastic_alternatives WHERE product_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$product_result = $stmt->get_result();

if ($product_result->num_rows === 0) {
    header('Location: catalogue.php');
    exit();
}

$product = $product_result->fetch_assoc();

$user_id = $_SESSION['user_id'];
$user_query = mysqli_query($conn, 
    "SELECT total_credits, certification_level FROM users WHERE user_id = $user_id"
);
$user = mysqli_fetch_assoc($user_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?= htmlspecialchars($product['name']) ?> - WasteNot</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            background: #000;
            color: #fff;
            overflow-x: hidden;
        }
        
        /* Mobile Header */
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
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            padding: 0 10px;
        }
        
        /* Sidebar */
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
            color: rgba(255,255,255,0.9);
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
        
        .user-info p {
            font-size: 0.85rem;
            color: rgba(255,255,255,0.8);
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
        
        /* Main Content */
        .dashboard-main {
            margin-top: 60px;
            padding: 15px;
            min-height: calc(100vh - 60px);
        }
        
        .back-link {
            color: #4CAF50;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 20px;
            font-size: 0.95rem;
        }
        
        .product-detail-container {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 3px 15px rgba(0,0,0,0.1);
        }
        
        .product-detail-content {
            padding: 20px;
        }
        
        .product-image-large {
            width: 100%;
            height: 250px;
            border-radius: 10px;
            overflow: hidden;
            background: #f5f5f5;
            margin-bottom: 20px;
        }
        
        .product-image-large img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .product-info {
            color: #000;
        }
        
        .product-info h1 {
            color: #000;
            margin: 0 0 10px 0;
            font-size: 1.5rem;
            line-height: 1.3;
        }
        
        .product-category-detail {
            display: inline-block;
            background: #e8f5e9;
            color: #2e7d32;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-bottom: 15px;
        }
        
        .product-price-detail {
            font-size: 1.8rem;
            font-weight: bold;
            color: #2e7d32;
            margin: 15px 0;
            text-align: center;
        }
        
        .product-description-detail {
            color: #000;
            line-height: 1.5;
            margin: 15px 0;
            font-size: 0.95rem;
        }
        
        .features-section {
            background: #f9f9f9;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            border-left: 4px solid #4CAF50;
        }
        
        .features-section h3 {
            color: #000;
            margin: 0 0 10px 0;
            font-size: 1.1rem;
        }
        
        .features-section p {
            color: #000;
            font-size: 0.9rem;
            line-height: 1.4;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin: 20px 0;
        }
        
        .stat-box {
            background: #f5f5f5;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            border: 1px solid #e0e0e0;
        }
        
        .stat-value {
            font-size: 1.3rem;
            font-weight: bold;
            color: #2e7d32;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #000;
            font-size: 0.75rem;
        }
        
        .product-actions-detail {
            display: flex;
            gap: 10px;
            margin-top: 25px;
            flex-direction: column;
        }
        
        .btn-detail {
            padding: 14px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            text-align: center;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }
        
        .btn-back {
            background: #6c757d;
            color: white;
        }
        
        .btn-buy-detail {
            background: linear-gradient(135deg, #ff9800, #f57c00);
            color: white;
        }
        
        .btn-back:hover {
            background: #5a6268;
        }
        
        .btn-buy-detail:hover {
            background: linear-gradient(135deg, #f57c00, #e65100);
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
            
            .product-detail-content {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 40px;
                padding: 30px;
            }
            
            .product-image-large {
                height: 350px;
                margin-bottom: 0;
            }
            
            .product-info h1 {
                font-size: 1.8rem;
            }
            
            .product-price-detail {
                font-size: 2rem;
                text-align: left;
            }
            
            .stats-grid {
                grid-template-columns: repeat(3, 1fr);
                gap: 15px;
            }
            
            .stat-value {
                font-size: 1.5rem;
            }
            
            .stat-label {
                font-size: 0.85rem;
            }
            
            .product-actions-detail {
                flex-direction: row;
            }
            
            .btn-detail {
                flex: 1;
                padding: 15px;
            }
        }
        
        @media (min-width: 992px) {
            .product-detail-content {
                gap: 50px;
                padding: 40px;
            }
            
            .product-image-large {
                height: 400px;
            }
            
            .product-info h1 {
                font-size: 2rem;
            }
            
            .product-price-detail {
                font-size: 2.2rem;
            }
            
            .stats-grid {
                gap: 20px;
            }
            
            .stat-box {
                padding: 20px;
            }
            
            .stat-value {
                font-size: 1.8rem;
            }
        }
    </style>
</head>
<body>
    <div class="mobile-header">
        <button class="hamburger-btn" onclick="toggleSidebar()">
            <i class="fas fa-bars"></i>
        </button>
        <div class="mobile-title"><?= htmlspecialchars($product['name']) ?></div>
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
                <a href="certificate.php" class="nav-item">Certificates</a>
                <a href="credits.php" class="nav-item">Credit System</a>
                <a href="profile.php" class="nav-item">Profile Settings</a>
                <a href="../auth/logout.php" class="nav-item">Logout</a>
            </nav>
            
            <div class="sidebar-footer">
                <div class="credit-display">
                    <p>Your Credits Balance</p>
                    <div class="credit-amount"><?= $user['total_credits'] ?></div>
                    <p>Available to redeem</p>
                </div>
            </div>
        </aside>

        <main class="dashboard-main">
            <a href="catalogue.php" class="back-link">
                <i class="fas fa-arrow-left"></i> Back to Catalogue
            </a>
            
            <div class="product-detail-container">
                <div class="product-detail-content">
                    <div class="product-image-large">
                        <?php 
                        $image_url = !empty($product['image_url']) ? $product['image_url'] : 'default_product.jpg';
                        
                        if (filter_var($image_url, FILTER_VALIDATE_URL)) {
                            echo '<img src="' . htmlspecialchars($image_url) . '" alt="' . htmlspecialchars($product['name']) . '" 
                                  onerror="this.src=\'https://via.placeholder.com/600x400/e8f5e9/2e7d32?text=Eco+Product\';" />';
                        } else {
                            echo '<img src="../assets/uploads/products/' . htmlspecialchars($image_url) . '" 
                                  alt="' . htmlspecialchars($product['name']) . '" 
                                  onerror="this.onerror=null; this.src=\'../assets/images/default_product.jpg\';" />';
                        }
                        ?>
                    </div>
                    
                    <div class="product-info">
                        <span class="product-category-detail">
                            <?= htmlspecialchars($product['category']) ?>
                        </span>
                        
                        <h1><?= htmlspecialchars($product['name']) ?></h1>
                        
                        <div class="product-price-detail">
                            RM <?= number_format($product['price'], 2) ?>
                        </div>
                        
                        <p class="product-description-detail">
                            <?= htmlspecialchars($product['description']) ?>
                        </p>
                        
                        <div class="features-section">
                            <h3>What This Replaces</h3>
                            <p>This eco-friendly alternative replaces <strong><?= htmlspecialchars($product['original_plastic_item']) ?></strong>, helping to reduce plastic pollution and environmental impact.</p>
                        </div>
                        
                        <div class="stats-grid">
                            <div class="stat-box">
                                <div class="stat-value"><?= $product['sustainability_rating'] ?>/5</div>
                                <div class="stat-label">Sustainability Rating</div>
                            </div>
                            
                            <div class="stat-box">
                                <div class="stat-value"><?= $product['plastic_waste_saved'] ?> kg</div>
                                <div class="stat-label">Plastic Waste Prevented</div>
                            </div>
                            
                            <div class="stat-box">
                                <div class="stat-value"><?= $product['carbon_footprint_saved'] ?> kg</div>
                                <div class="stat-label">CO₂ Emissions Saved</div>
                            </div>
                        </div>
                        
                        <div class="product-actions-detail">
                            <a href="catalogue.php" class="btn-detail btn-back">
                                Back to Catalogue
                            </a>
                            
                            <?php if(!empty($product['purchase_link']) && $product['purchase_link'] != '#'): ?>
                                <a href="<?= htmlspecialchars($product['purchase_link']) ?>" 
                                   target="_blank" 
                                   class="btn-detail btn-buy-detail">
                                    Buy Now
                                </a>
                            <?php else: ?>
                                <a href="#" class="btn-detail btn-buy-detail" style="opacity: 0.7; cursor: not-allowed;">
                                    Coming Soon
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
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
    </script>
</body>
</html>
<?php mysqli_close($conn); ?>