<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - WasteNot</title>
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

        .about-hero {
            background: linear-gradient(135deg, #2e7d32 0%, #66bb6a 100%);
            color: white;
            padding: 100px 0 80px;
            text-align: center;
        }

        .about-hero h1 {
            font-size: 3rem;
            margin-bottom: 1rem;
            font-weight: 700;
            color: white;
        }

        .about-hero p {
            font-size: 1.2rem;
            max-width: 800px;
            margin: 0 auto 2rem;
            opacity: 0.9;
            color: white;
        }

        .mission-section {
            padding: 80px 0;
            background-color: #f8f9fa;
        }

        .mission-card {
            background: white;
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-top: -50px;
            position: relative;
            z-index: 1;
        }

        .team-section {
            padding: 80px 0;
            background: white;
        }

        .team-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .team-header {
            text-align: center;
            margin-bottom: 60px;
        }

        .team-header h2 {
            font-size: 2.5rem;
            color: #2e7d32;
            margin-bottom: 1rem;
        }

        .team-header p {
            font-size: 1.1rem;
            color: #666;
            max-width: 700px;
            margin: 0 auto;
        }

        .contact-section {
            padding: 80px 0;
            background: linear-gradient(135deg, #2e7d32 0%, #388e3c 100%);
            color: white;
            text-align: center;
        }

        .contact-section h2 {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            color: white;
        }

        .contact-section p {
            font-size: 1.1rem;
            max-width: 700px;
            margin: 0 auto 40px;
            opacity: 0.9;
            color: white;
        }

        .contact-info {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 40px;
            margin-top: 40px;
        }

        .contact-item {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .contact-item i {
            font-size: 1.5rem;
            color: #c8e6c9;
        }

        .contact-item strong {
            color: white;
            display: block;
            margin-bottom: 5px;
        }

        .contact-item p {
            color: white;
            margin: 0;
            opacity: 0.9;
        }

        .back-to-home {
            text-align: center;
            margin-top: 40px;
            padding: 40px 0;
        }

        .back-to-home a {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: #43a047;
            color: white;
            padding: 15px 30px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .back-to-home a:hover {
            background: #388e3c;
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
        }

        .team-with-pics {
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
        }

        .team-member-pic {
            display: flex;
            align-items: center;
            margin: 50px 0;
            gap: 40px;
        }

        .team-member-pic:nth-child(even) {
            flex-direction: row-reverse;
        }

        .member-image-container {
            flex: 0 0 250px;
            height: 250px;
            border-radius: 20px;
            overflow: hidden;
            background: linear-gradient(135deg, #43a047 0%, #66bb6a 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            position: relative;
        }

        .member-image-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .member-details {
            flex: 1;
            padding: 20px;
        }

        .member-details h3 {
            font-size: 2rem;
            color: #2e7d32;
            margin-bottom: 10px;
        }

        .member-details .role {
            font-size: 1.3rem;
            color: #43a047;
            font-weight: 600;
            margin-bottom: 15px;
        }

        .member-details .id {
            font-size: 1rem;
            color: #666;
            background: #f1f8e9;
            padding: 5px 15px;
            border-radius: 20px;
            display: inline-block;
            margin-bottom: 20px;
        }

        .member-details p {
            font-size: 1.1rem;
            color: #555;
            line-height: 1.6;
        }

        @media (max-width: 768px) {
            .about-hero h1 {
                font-size: 2.2rem;
            }
            
            .about-hero p {
                font-size: 1.1rem;
                padding: 0 20px;
            }
            
            .mission-card {
                margin: -30px 20px 0;
                padding: 30px 25px;
            }
            
            .team-header h2 {
                font-size: 2rem;
            }
            
            .contact-info {
                flex-direction: column;
                align-items: center;
                gap: 25px;
            }
            
            .contact-item {
                flex-direction: column;
                text-align: center;
            }
            
            .team-member-pic {
                flex-direction: column;
                gap: 30px;
                margin: 40px 0;
                text-align: center;
            }
            
            .team-member-pic:nth-child(even) {
                flex-direction: column;
            }
            
            .member-image-container {
                flex: 0 0 200px;
                width: 200px;
                height: 200px;
                margin: 0 auto;
            }
            
            .member-details h3 {
                font-size: 1.8rem;
            }
            
            .member-details .role {
                font-size: 1.2rem;
            }
        }

        @media (max-width: 480px) {
            .about-hero {
                padding: 80px 0 60px;
            }
            
            .team-section {
                padding: 60px 0;
            }
            
            .member-image-container {
                width: 180px;
                height: 180px;
            }
            
            .member-details h3 {
                font-size: 1.6rem;
            }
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
                    <a href="index.php" class="nav-link">Home</a>
                    <a href="index.php#features" class="nav-link">Features</a>
                    <a href="index.php#how-it-works" class="nav-link">How It Works</a>
                    <a href="about.php" class="nav-link active">About Us</a>
                </nav>
                
                <div class="user-menu">
                    <a href="auth/login.php" class="btn btn-secondary">Login</a>
                    <a href="auth/register.php" class="btn btn-primary">Get Started</a>
                </div>
            </div>
        </div>
    </header>

    <section class="about-hero">
        <div class="container">
            <h1>About WasteNot</h1>
            <p style="color: white;">We're a passionate team of APU students dedicated to creating a sustainable campus through innovative technology and community engagement.</p>
        </div>
    </section>

    <section class="mission-section">
        <div class="container">
            <div class="mission-card">
                <h2 style="color: #2e7d32; text-align: center; margin-bottom: 30px;">Our Mission</h2>
                <p style="font-size: 1.2rem; line-height: 1.8; color: #444; text-align: center;">
                    At WasteNot, our mission is to empower APU students to make sustainable choices by providing an engaging platform 
                    that tracks, rewards, and celebrates plastic reduction efforts. We believe that small individual actions, when multiplied 
                    across our campus community, can create significant environmental impact.
                </p>
                <div style="text-align: center; margin-top: 40px;">
                    <div style="display: inline-flex; gap: 30px; flex-wrap: wrap; justify-content: center;">
                        <div style="text-align: center;">
                            <div style="font-size: 2.5rem; color: #43a047; font-weight: bold;">1,250+</div>
                            <div style="color: #666;">Active Students</div>
                        </div>
                        <div style="text-align: center;">
                            <div style="font-size: 2.5rem; color: #43a047; font-weight: bold;">45,800+</div>
                            <div style="color: #666;">Plastic Items Reduced</div>
                        </div>
                        <div style="text-align: center;">
                            <div style="font-size: 2.5rem; color: #43a047; font-weight: bold;">320+</div>
                            <div style="color: #666;">Certificates Earned</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="team-section">
        <div class="team-container">
            <div class="team-header">
                <h2>Meet Our Team</h2>
                <p>The dedicated individuals behind WasteNot's mission to create a sustainable APU campus.</p>
            </div>
            
            <div class="team-with-pics">
                <div class="team-member-pic">
                    <div class="member-image-container">
                        <img src="assets/images/team/anisha.jpg" alt="Anisha Rathnavel">
                    </div>
                    <div class="member-details">
                        <h3>Anisha Rathnavel</h3>
                        <div class="role">Student</div>
                        <div class="id">TP084052</div>
                        <p>Engages in sustainable practices by tracking plastic usage and participating in eco-friendly initiatives while inspiring peers and monitoring personal progress toward plastic reduction goals.</p>
                    </div>
                </div>
                
                <div class="team-member-pic">
                    <div class="member-image-container">
                        <img src="assets/images/team/daarvish.jpg" alt="Daarvish Thangaraja">
                    </div>
                    <div class="member-details">
                        <h3>Daarvish Thangaraja</h3>
                        <div class="role">Moderator</div>
                        <div class="id">TP084438</div>
                        <p>Guides sustainability discussions, encourages participation in workshops and campaigns, and maintains a positive environment for constructive conversations about plastic waste reduction.</p>
                    </div>
                </div>
                
                <div class="team-member-pic">
                    <div class="member-image-container">
                        <img src="assets/images/team/lakshman.jpg" alt="Lakshman Prasad A/L Chandra Segaran">
                    </div>
                    <div class="member-details">
                        <h3>Lakshman Prasad A/L Chandra Segaran</h3>
                        <div class="role">Challenge Manager</div>
                        <div class="id">TP084743</div>
                        <p>Oversees plastic reduction activities by defining goals, organizing events, coordinating team efforts, and monitoring progress to achieve measurable sustainability results.</p>
                    </div>
                </div>
                
                <div class="team-member-pic">
                    <div class="member-image-container">
                        <img src="assets/images/team/laniesha.jpg" alt="Laniesha Loganathan">
                    </div>
                    <div class="member-details">
                        <h3>Laniesha Loganathan</h3>
                        <div class="role">System Analyst</div>
                        <div class="id">TP083576</div>
                        <p>Analyzes plastic consumption data, identifies trends, and designs tools for tracking plastic footprints while collaborating with stakeholders to optimize sustainability efforts.</p>
                    </div>
                </div>
                
                <div class="team-member-pic">
                    <div class="member-image-container">
                        <img src="assets/images/team/rheashanaa.jpg" alt="Rheashanaa A/P Shailentrann">
                    </div>
                    <div class="member-details">
                        <h3>Rheashanaa A/P Shailentrann</h3>
                        <div class="role">Administrator</div>
                        <div class="id">TP084788</div>
                        <p>Manages the WasteNot platform by overseeing user accounts, updating sustainability guidelines, monitoring system functionality, and ensuring educational resources are current.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="contact-section">
        <div class="container">
            <h2>Get In Touch</h2>
            <p style="color: white;">Have questions or suggestions? We'd love to hear from you. Contact our team for more information.</p>
            
            <div class="contact-info">
                <div class="contact-item">
                    <i class="fas fa-envelope"></i>
                    <div>
                        <strong>Email</strong>
                        <p style="color: white;">team@wastenot.edu</p>
                    </div>
                </div>
                
                <div class="contact-item">
                    <i class="fas fa-phone"></i>
                    <div>
                        <strong>Phone</strong>
                        <p style="color: white;">+603 1234 5678</p>
                    </div>
                </div>
                
                <div class="contact-item">
                    <i class="fas fa-map-marker-alt"></i>
                    <div>
                        <strong>Location</strong>
                        <p style="color: white;">APU Campus, Technology Park Malaysia</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="back-to-home">
        <a href="index.php">
            <i class="fas fa-arrow-left"></i> Back to Homepage
        </a>
    </div>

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
                <p style="color: black;">&copy; 2025 WasteNot | Asia Pacific University | Responsive Web Design & Development</p>
                <p style="color: black;">Made with <i class="fas fa-heart" style="color: #ff4444;"></i> for a sustainable future</p>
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
    </script>
</body>
</html>