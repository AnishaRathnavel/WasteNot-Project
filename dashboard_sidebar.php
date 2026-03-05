<?php

$current_page = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar">
    <div class="sidebar-header">
        <h3><i class="fas fa-leaf"></i> WasteNot</h3>
        <p>Student Dashboard</p>
        <div class="user-brief">
            <p><strong><?= $_SESSION['name'] ?></strong></p>
            <p class="user-email"><?= $_SESSION['email'] ?></p>
        </div>
    </div>
    <nav class="sidebar-nav">
        <a href="dashboard.php" class="<?= $current_page == 'dashboard.php' ? 'active' : '' ?>">
            <i class="fas fa-home"></i> Dashboard
        </a>
        <a href="footprint.php" class="<?= $current_page == 'footprint.php' ? 'active' : '' ?>">
            <i class ="fas fa-recycle"></i> Plastic Tracker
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
        <p>Credits: <strong><?php 
            $credits = mysqli_query($GLOBALS['conn'], 
                "SELECT total_credits FROM users WHERE user_id = {$_SESSION['user_id']}"
            );
            echo mysqli_fetch_assoc($credits)['total_credits'] ?? 0;
        ?></strong></p>
    </div>
</aside>