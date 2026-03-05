<?php
require_once '../auth/auth_check.php';
require_once '../config/db.php';

if ($_SESSION['role'] !== 'Student') {
    header('Location: ../index.php');
    exit();
}

session_start();
require_once '../config/db.php';
$page_title = "Plastic Alternative Catalogue";

$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$category = isset($_GET['category']) ? mysqli_real_escape_string($conn, $_GET['category']) : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'name';

$query = "SELECT * FROM plastic_alternatives WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (name LIKE ? OR description LIKE ? OR original_plastic_item LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
}

if (!empty($category)) {
    $query .= " AND category = ?";
    $params[] = $category;
}

switch ($sort) {
    case 'price_low':
        $query .= " ORDER BY price ASC";
        break;
    case 'price_high':
        $query .= " ORDER BY price DESC";
        break;
    case 'rating':
        $query .= " ORDER BY sustainability_rating DESC";
        break;
    case 'savings':
        $query .= " ORDER BY plastic_waste_saved DESC";
        break;
    default:
        $query .= " ORDER BY name ASC";
}

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $types = str_repeat('s', count($params));
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$products_result = $stmt->get_result();

$categories_result = mysqli_query($conn, "SELECT DISTINCT category FROM plastic_alternatives ORDER BY category");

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
    <title><?= $page_title ?> - WasteNot</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            background: #000;
            color: #fff;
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
            font-size: 1.1rem;
            font-weight: 600;
            color: white;
            text-align: center;
            flex: 1;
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
        
        /* Main Content */
        .dashboard-main {
            margin-top: 60px;
            padding: 15px;
            min-height: calc(100vh - 60px);
        }
        
        .content-header {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .content-header h1 {
            color: #333;
            font-size: 1.4rem;
            margin-bottom: 10px;
        }
        
        .text-muted {
            color: #666;
            font-size: 0.95rem;
            margin-bottom: 15px;
        }
        
        .header-actions {
            display: flex;
            gap: 10px;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .badge {
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        
        .badge-primary {
            background: #e3f2fd;
            color: #1976d2;
        }
        
        .badge-success {
            background: #e8f5e9;
            color: #2e7d32;
        }
        
        .catalogue-header {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            text-align: center;
        }
        
        .catalogue-header h1 {
            color: #333;
            font-size: 1.3rem;
            margin-bottom: 10px;
        }
        
        .catalogue-header p {
            color: #666;
            margin-bottom: 15px;
            font-size: 0.9rem;
            line-height: 1.4;
        }
        
        .stats-bar {
            display: flex;
            justify-content: space-between;
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid #e0e0e0;
        }
        
        .stat-item {
            text-align: center;
            flex: 1;
        }
        
        .stat-number {
            font-size: 1.2rem;
            font-weight: bold;
            color: #4CAF50;
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 0.8rem;
            color: #666;
        }
        
        .filter-section {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .filter-row {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .filter-group {
            width: 100%;
        }
        
        .filter-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .form-control {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            background: white;
            color: #333;
            font-size: 0.95rem;
        }
        
        select.form-control {
            background: white url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='%23333' viewBox='0 0 16 16'%3E%3Cpath d='M8 11L3 6h10l-5 5z'/%3E%3C/svg%3E") no-repeat right 12px center;
            background-size: 12px;
            padding-right: 35px;
        }
        
        .btn {
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #4CAF50, #2E7D32);
            color: white;
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .filter-buttons {
            display: flex;
            gap: 10px;
            margin-top: 5px;
        }
        
        .products-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 15px;
        }
        
        .product-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }
        
        .product-image {
            height: 180px;
            background: #f5f5f5;
            overflow: hidden;
        }
        
        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .product-content {
            padding: 20px;
        }
        
        .product-category {
            background: #e8f5e9;
            color: #2e7d32;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-bottom: 10px;
            display: inline-block;
        }
        
        .product-title {
            font-size: 1.1rem;
            color: #000;
            margin-bottom: 10px;
            line-height: 1.3;
        }
        
        .product-description {
            color: #000;
            margin-bottom: 15px;
            line-height: 1.4;
            font-size: 0.9rem;
        }
        
        .replaces-section {
            background: #fff3e0;
            padding: 12px;
            border-radius: 8px;
            margin: 15px 0;
            border-left: 4px solid #ff9800;
            color: #000;
            font-size: 0.9rem;
        }
        
        .sustainability-rating {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 15px 0;
            color: #000;
            font-size: 0.9rem;
        }
        
        .savings-info {
            display: flex;
            justify-content: space-between;
            margin: 15px 0;
            padding: 12px;
            background: #f5f5f5;
            border-radius: 8px;
            border: 1px solid #e0e0e0;
        }
        
        .saving-item {
            text-align: center;
            flex: 1;
        }
        
        .saving-value {
            font-weight: bold;
            color: #2e7d32;
            font-size: 1rem;
            margin-bottom: 5px;
        }
        
        .saving-label {
            font-size: 0.8rem;
            color: #000;
        }
        
        .product-price {
            font-size: 1.3rem;
            font-weight: bold;
            color: #2e7d32;
            margin: 15px 0;
            text-align: center;
        }
        
        .product-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn-details, .btn-buy {
            flex: 1;
            padding: 12px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9rem;
            text-align: center;
        }
        
        .btn-details {
            background: linear-gradient(135deg, #4CAF50, #2E7D32);
            color: white;
        }
        
        .btn-buy {
            background: linear-gradient(135deg, #ff9800, #f57c00);
            color: white;
        }
        
        .btn-buy.disabled {
            opacity: 0.6;
            background: #9e9e9e;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            background: white;
            border-radius: 12px;
            border: 2px dashed #ddd;
        }
        
        .empty-state i {
            font-size: 3rem;
            color: #bdbdbd;
            margin-bottom: 15px;
        }
        
        .empty-state h3 {
            color: #000;
            font-size: 1.2rem;
            margin-bottom: 10px;
        }
        
        .empty-state p {
            color: #000;
            font-size: 0.9rem;
            margin-bottom: 20px;
            line-height: 1.4;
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
            
            .content-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                text-align: left;
                padding: 25px;
            }
            
            .content-header h1 {
                font-size: 1.6rem;
                margin-bottom: 5px;
            }
            
            .text-muted {
                margin-bottom: 0;
            }
            
            .header-actions {
                justify-content: flex-end;
            }
            
            .filter-row {
                flex-direction: row;
                flex-wrap: wrap;
                align-items: flex-end;
            }
            
            .filter-group {
                flex: 1;
                min-width: 180px;
            }
            
            .btn {
                width: auto;
                padding: 12px 20px;
            }
            
            .filter-buttons {
                margin-top: 0;
                flex-direction: row;
            }
            
            .products-grid {
                grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
                gap: 20px;
            }
            
            .catalogue-header {
                padding: 30px;
            }
            
            .catalogue-header h1 {
                font-size: 1.6rem;
            }
            
            .catalogue-header p {
                font-size: 1rem;
                max-width: 600px;
                margin-left: auto;
                margin-right: auto;
            }
            
            .stat-number {
                font-size: 1.5rem;
            }
        }
        
        @media (min-width: 1024px) {
            .products-grid {
                grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
                gap: 25px;
            }
            
            .catalogue-header h1 {
                font-size: 1.8rem;
            }
            
            .content-header h1 {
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
        <div class="mobile-title">Plastic Alternative Catalogue</div>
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
                <a href="catalogue.php" class="nav-item active">Plastic Alternative Catalogue</a>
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
            <header class="content-header">
                <div>
                    <h1>Plastic Alternative Catalogue</h1>
                    <p class="text-muted">Discover sustainable alternatives to single-use plastics</p>
                </div>
                <div class="header-actions">
                    <span class="badge badge-primary">
                        <i class="fas fa-user-graduate"></i> <?= $_SESSION['role'] ?>
                    </span>
                    <span class="badge badge-success">
                        <i class="fas fa-award"></i> <?= $user['certification_level'] ?> Level
                    </span>
                </div>
            </header>
            
            <div class="catalogue-container">
                <div class="catalogue-header">
                    <h1>Plastic Alternative Catalogue</h1>
                    <p>Discover sustainable alternatives to single-use plastics. Make eco-friendly choices that reduce plastic waste and help protect our environment.</p>
                    
                    <div class="stats-bar">
                        <div class="stat-item">
                            <div class="stat-number"><?= mysqli_num_rows($products_result) ?></div>
                            <div class="stat-label">Eco Products</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number">6</div>
                            <div class="stat-label">Categories</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number">100%</div>
                            <div class="stat-label">Plastic Free</div>
                        </div>
                    </div>
                </div>
                
                <div class="filter-section">
                    <form method="GET" action="" class="filter-row">
                        <div class="filter-group">
                            <label for="search">Search Products</label>
                            <input type="text" id="search" name="search" class="form-control" 
                                   placeholder="Search for alternatives..." value="<?= htmlspecialchars($search) ?>">
                        </div>
                        
                        <div class="filter-group">
                            <label for="category">Category</label>
                            <select id="category" name="category" class="form-control">
                                <option value="">All Categories</option>
                                <?php while($cat = mysqli_fetch_assoc($categories_result)): ?>
                                    <option value="<?= $cat['category'] ?>" <?= $category == $cat['category'] ? 'selected' : '' ?>>
                                        <?= $cat['category'] ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label for="sort">Sort By</label>
                            <select id="sort" name="sort" class="form-control">
                                <option value="name" <?= $sort == 'name' ? 'selected' : '' ?>>Name (A-Z)</option>
                                <option value="price_low" <?= $sort == 'price_low' ? 'selected' : '' ?>>Price (Low to High)</option>
                                <option value="price_high" <?= $sort == 'price_high' ? 'selected' : '' ?>>Price (High to Low)</option>
                                <option value="rating" <?= $sort == 'rating' ? 'selected' : '' ?>>Sustainability Rating</option>
                                <option value="savings" <?= $sort == 'savings' ? 'selected' : '' ?>>Plastic Waste Saved</option>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <div class="filter-buttons">
                                <button type="submit" class="btn btn-primary">Apply Filters</button>
                                <?php if($search || $category): ?>
                                    <a href="catalogue.php" class="btn btn-secondary">Clear Filters</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </form>
                </div>
                
                <?php if(mysqli_num_rows($products_result) > 0): ?>
                    <div class="products-grid">
                        <?php while($product = mysqli_fetch_assoc($products_result)): 
                            $hasPurchaseLink = !empty($product['purchase_link']) && 
                                               $product['purchase_link'] != '#' && 
                                               $product['purchase_link'] != '';
                        ?>
                            <div class="product-card">
                                <div class="product-image">
                                    <?php 
                                    $image_url = !empty($product['image_url']) ? $product['image_url'] : 'default_product.jpg';
                                    if (filter_var($image_url, FILTER_VALIDATE_URL)) {
                                        echo '<img src="' . htmlspecialchars($image_url) . '" alt="' . htmlspecialchars($product['name']) . '" 
                                              onerror="this.src=\'https://via.placeholder.com/500x300/e8f5e9/2e7d32?text=Eco+Product\'; this.onerror=null;" />';
                                    } else {
                                        echo '<img src="../assets/uploads/products/' . htmlspecialchars($image_url) . '" 
                                              alt="' . htmlspecialchars($product['name']) . '" 
                                              onerror="this.onerror=null; this.src=\'../assets/images/default_product.jpg\';" />';
                                    }
                                    ?>
                                </div>
                                
                                <div class="product-content">
                                    <span class="product-category"><?= htmlspecialchars($product['category']) ?></span>
                                    
                                    <h3 class="product-title"><?= htmlspecialchars($product['name']) ?></h3>
                                    
                                    <p class="product-description"><?= htmlspecialchars($product['description']) ?></p>
                                    
                                    <div class="replaces-section">
                                        <strong>Replaces:</strong> <?= htmlspecialchars($product['original_plastic_item']) ?>
                                    </div>
                                    
                                    <div class="sustainability-rating">
                                        <span>Sustainability:</span>
                                        <?php for($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star <?= $i <= $product['sustainability_rating'] ? 'star' : 'star empty' ?>"></i>
                                        <?php endfor; ?>
                                        <span>(<?= $product['sustainability_rating'] ?>/5)</span>
                                    </div>
                                    
                                    <div class="savings-info">
                                        <div class="saving-item">
                                            <div class="saving-value"><?= $product['plastic_waste_saved'] ?> kg</div>
                                            <div class="saving-label">Plastic Saved</div>
                                        </div>
                                        <div class="saving-item">
                                            <div class="saving-value"><?= $product['carbon_footprint_saved'] ?> kg</div>
                                            <div class="saving-label">CO₂ Saved</div>
                                        </div>
                                    </div>
                                    
                                    <div class="product-price">
                                        RM <?= number_format($product['price'], 2) ?>
                                    </div>
                                    
                                    <div class="product-actions">
                                        <a href="product_detail.php?id=<?= $product['product_id'] ?>" class="btn-details">Details</a>
                                        
                                        <?php if($hasPurchaseLink): ?>
                                            <a href="<?= htmlspecialchars($product['purchase_link']) ?>" 
                                               target="_blank" 
                                               class="btn-buy"
                                               onclick="trackPurchase(<?= $product['product_id'] ?>, '<?= htmlspecialchars($product['name']) ?>')">
                                                Buy Now
                                            </a>
                                        <?php else: ?>
                                            <a href="#" class="btn-buy disabled" onclick="alert('Purchase link coming soon!'); return false;">
                                                Coming Soon
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-search"></i>
                        <h3>No products found</h3>
                        <p>Try adjusting your search filters or check back later for new eco-friendly alternatives.</p>
                        <a href="catalogue.php" class="btn btn-primary">Reset Filters</a>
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
        
        document.getElementById('category').addEventListener('change', function() {
            this.form.submit();
        });
        
        document.getElementById('sort').addEventListener('change', function() {
            this.form.submit();
        });
        
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = 1;
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, { threshold: 0.1 });
        
        document.querySelectorAll('.product-card').forEach(card => {
            card.style.opacity = 0;
            card.style.transform = 'translateY(20px)';
            card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            observer.observe(card);
        });
    </script>
</body>
</html>
<?php mysqli_close($conn); ?>