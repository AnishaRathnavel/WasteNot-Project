<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WasteNot - Sustainable Campus Challenge</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
    .logo-text p,
    .main-nav .nav-link,
    .main-nav a {
        color: black !important;
    }

    .main-nav a.nav-link,
    .main-nav a:link,
    .main-nav a:visited {
        color: black !important;
        text-decoration: none;
    }

    .logo-text p {
        color: black !important;
        font-weight: 500;
        opacity: 0.9;
    }

    .main-nav a:hover,
    .main-nav a:focus,
    .main-nav a:active {
        color: black !important;
        text-decoration: underline;
    }

    .features h2,
    .features h3,
    .features p,
    .features .text-muted,
    .features .feature-card h3,
    .features .feature-card p,
    .features .card h3,
    .features .card p,
    .bg-light h2,
    .bg-light h3,
    .bg-light p,
    .bg-light .text-muted,
    .text-center,
    .feature-card h3,
    .feature-card p,
    .card h3,
    .card p {
        color: white !important;
    }

    .text-muted {
        color: rgba(255, 255, 255, 0.9) !important;
    }

    .feature-icon i,
    .card .feature-icon i,
    .features i,
    .features .feature-icon *,
    .features .card .feature-icon * {
        color: inherit !important;
    }

    .feature-card h3,
    .feature-card p,
    .card h3,
    .card p {
        color: white !important;
    }

    .features *:not(i):not(.feature-icon):not(.fa):not(.fas):not(.far):not(.fab):not(.fal) {
        color: white !important;
    }

    .main-footer {
        background: linear-gradient(135deg, #c1d7c2 0%, #43a047 100%) !important;
    }
    
    .main-footer,
    .main-footer *,
    .footer-section h4,
    .footer-section p,
    .footer-links a,
    .footer-bottom p,
    .footer-bottom i {
        color: black !important;
    }
    
    .footer-links a:hover {
        color: #1a1a1a !important;
        text-decoration: underline;
    }
    
    .fa-heart {
        color: #ff4444 !important;
    }

</style>

</head>
<body>
    <header class="main-header">
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <div class="logo-icon">
                        <i class="fas fa-leaf"></i>
                    </div>
                    <div class="logo-text">
                        <h1>WasteNot</h1>
                        <p>Campus Plastic Reduction Challenge</p>
                    </div>
                </div>
                
                <nav class="main-nav">
                    <a href="#features" class="nav-link">Features</a>
                    <a href="#how-it-works" class="nav-link">How It Works</a>
                    <a href="about.php" class="nav-link">About Us</a>
                </nav>
                
                <div class="user-menu">
                    <a href="auth/login.php" class="btn btn-secondary">Login</a>
                    <a href="auth/register.php" class="btn btn-primary">Get Started</a>
                </div>
            </div>
        </div>
    </header>

    <section class="hero">
        <div class="container">
            <div class="hero-content fade-in">
                <h1>Join APU's Sustainable Campus Revolution</h1>
                <p>Track your plastic footprint, earn rewards, and make a real impact on our environment. Together, we can create a greener campus.</p>
                
                <div class="hero-actions">
                    <a href="auth/register.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-user-plus"></i> Start Your Journey
                    </a>
                    <a href="#features" class="btn btn-secondary btn-lg">
                        <i class="fas fa-play-circle"></i> See How It Works
                    </a>
                </div>
                
                <div class="hero-stats">
                    <div class="stat-item">
                        <div class="stat-number">1,250+</div>
                        <div class="stat-label">Active Students</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number">45,800+</div>
                        <div class="stat-label">Plastic Items Reduced</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number">320+</div>
                        <div class="stat-label">Certificates Earned</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="features" class="features">
        <div class="container">
            <h2 class="text-center">Why Choose WasteNot?</h2>
            <p class="text-center text-muted mb-4">Discover how our platform helps you make a difference</p>
            
            <div class="feature-grid">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-footprint"></i>
                    </div>
                    <h3>Smart Tracking</h3>
                    <p>Easily log your daily plastic usage with our intuitive tracker. Get real-time insights into your environmental impact.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-trophy"></i>
                    </div>
                    <h3>Earn Rewards</h3>
                    <p>Collect credits for sustainable actions. Redeem them for eco-friendly products and campus rewards.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-certificate"></i>
                    </div>
                    <h3>Get Certified</h3>
                    <p>Earn digital certificates for your achievements. Share your sustainability milestones with friends and employers.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3>Community Impact</h3>
                    <p>Join campus-wide challenges. See your contribution to APU's collective sustainability goals on our heatmap.</p>
                </div>
            </div>
        </div>
    </section>

    <section id="how-it-works" class="features bg-light">
        <div class="container">
            <h2 class="text-center">How WasteNot Works</h2>
            <p class="text-center text-muted mb-4">Three simple steps to start making a difference</p>
            
            <div class="row">
                <div class="col">
                    <div class="card text-center">
                        <div class="feature-icon">
                            <i class="fas fa-user-plus"></i>
                        </div>
                        <h3>1. Create Account</h3>
                        <p>Register with your APU email to join the sustainability community.</p>
                    </div>
                </div>
                
                <div class="col">
                    <div class="card text-center">
                        <div class="feature-icon">
                            <i class="fas fa-recycle"></i>
                        </div>
                        <h3>2. Track & Log</h3>
                        <p>Use our smart tracker to log plastic items and find eco-friendly alternatives.</p>
                    </div>
                </div>
                
                <div class="col">
                    <div class="card text-center">
                        <div class="feature-icon">
                            <i class="fas fa-award"></i>
                        </div>
                        <h3>3. Earn & Grow</h3>
                        <p>Collect credits, earn certificates, and climb the sustainability leaderboard.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>


    <section class="hero" style="background: linear-gradient(135deg, #da9b58 0%, #f55200 100%); margin-top: 0;">
        <div class="container">
            <div class="hero-content">
                <h2>Ready to Make a Difference?</h2>
                <p>Join hundreds of APU students already reducing their plastic footprint. Start your sustainability journey today!</p>
                
                <div class="hero-actions">
                    <a href="auth/register.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-rocket"></i> Join Now - It's Free!
                    </a>
                </div>
            </div>
        </div>
    </section>

    <footer class="main-footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h4>WasteNot</h4>
                    <p>Asia Pacific University's official sustainability challenge platform. Making campus greener, one plastic item at a time.</p>
                </div>
                
                <div class="footer-section">
                    <h4>Quick Links</h4>
                    <ul class="footer-links">
                        <li><a href="auth/login.php"><i class="fas fa-sign-in-alt"></i> Login</a></li>
                        <li><a href="auth/register.php"><i class="fas fa-user-plus"></i> Register</a></li>
                        <li><a href="#"><i class="fas fa-question-circle"></i> Help Center</a></li>
                        <li><a href="#"><i class="fas fa-file-alt"></i> Terms of Service</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Contact Us</h4>
                    <p><i class="fas fa-envelope"></i> support@wastenot.edu</p>
                    <p><i class="fas fa-phone"></i> +603 1234 5678</p>
                    <p><i class="fas fa-map-marker-alt"></i> APU Campus, Technology Park Malaysia</p>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; 2025 WasteNot | Asia Pacific University | Responsive Web Design & Development</p>
                <p>Made with <i class="fas fa-heart" style="color: #ff4444;"></i> for a sustainable future</p>
            </div>
        </div>
    </footer>

    <script>
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });

    function animateStats() {
        const stats = document.querySelectorAll('.stat-number');
        stats.forEach(stat => {
            const finalValue = parseInt(stat.textContent);
            let currentValue = 0;
            const increment = finalValue / 50;
            const timer = setInterval(() => {
                currentValue += increment;
                if (currentValue >= finalValue) {
                    stat.textContent = finalValue.toLocaleString() + '+';
                    clearInterval(timer);
                } else {
                    stat.textContent = Math.floor(currentValue).toLocaleString() + '+';
                }
            }, 30);
        });
    }

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                animateStats();
                observer.unobserve(entry.target);
            }
        });
    });

    observer.observe(document.querySelector('.hero-stats'));
    </script>
</body>
</html>