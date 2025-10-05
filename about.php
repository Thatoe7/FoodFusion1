<?php
require_once 'includes/session.php';
require_once 'includes/db_connect.php';

$user = getCurrentUser();
$user_logged_in = isLoggedIn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - FoodFusion</title>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/swiper/swiper-bundle.min.css">
    <link rel="stylesheet" href="assets/css/header.css">
    <style>
        :root {
            --primary: #1C1C1C;
            --secondary: #2d2d2d;
            --light: #f5f6fa;
            --dark: #1a1d29;
            --gray: #6b7280;
            --accent: #6C5CE7;
            --accent-light: #A29BFE;
            --card-radius: 15px;
            --transition: all 0.3s ease;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Poppins', sans-serif;
            color: var(--light);
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            line-height: 1.6;
            overflow-x: hidden;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Header Styling */
        .page-header {
            padding: 150px 0 80px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .page-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image: linear-gradient(rgba(0,0,0,0.7), rgba(0,0,0,0.7)), 
                              url('https://images.unsplash.com/photo-1556911220-bff31c812dba?q=80&w=2068&auto=format&fit=crop');
            background-size: cover;
            background-position: center;
            z-index: -1;
        }

        .page-header h1 {
            font-size: 3.5rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            text-shadow: 0 2px 8px rgba(0,0,0,0.5);
        }

        .page-header p {
            font-size: 1.35rem;
            max-width: 800px;
            margin: 0 auto;
            text-shadow: 0 1px 3px rgba(0,0,0,0.5);
            color: rgba(255, 255, 255, 0.8);
        }

        /* Section Styling */
        .about-section {
            padding: 80px 0;
            position: relative;
        }

        .section-title {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            position: relative;
            display: inline-block;
        }

        .section-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 0;
            width: 60px;
            height: 4px;
            background: var(--accent);
            border-radius: 2px;
        }

        .section-subtitle {
            font-size: 1.1rem;
            color: rgba(255, 255, 255, 0.7);
            font-weight: 400;
            margin-bottom: 2rem;
        }

        /* Content Grid */
        .about-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4rem;
            align-items: center;
        }

        .about-text h2 {
            font-size: 2.2rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
            color: var(--light);
        }

        .about-text p {
            font-size: 1.1rem;
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 1.5rem;
            line-height: 1.7;
        }

        .about-visual {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 300px;
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: var(--card-radius);
            color: white;
            font-size: 4rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.4);
            transition: var(--transition);
        }

        .about-visual:hover {
            transform: translateY(-5px);
            box-shadow: 0 35px 60px -12px rgba(0, 0, 0, 0.5);
        }

        /* Stats Section */
        .stats-section {
            padding: 80px 0;
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            margin: 40px 0;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 3rem;
            text-align: center;
            margin-top: 2rem;
        }

        .stat-card {
            padding: 2rem;
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: var(--card-radius);
            transition: var(--transition);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.2);
        }

        .stat-number {
            font-size: 3rem;
            font-weight: 700;
            color: var(--accent);
            margin-bottom: 0.5rem;
        }

        .stat-label {
            font-size: 1.1rem;
            color: rgba(255, 255, 255, 0.8);
        }

        /* Values Section */
        .values-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-top: 3rem;
        }

        .value-card {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            padding: 2rem;
            border-radius: var(--card-radius);
            text-align: center;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
            transition: var(--transition);
        }

        .value-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2);
        }

        .value-icon {
            font-size: 3rem;
            color: var(--accent);
            margin-bottom: 1rem;
        }

        .value-title {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 1rem;
            color: var(--light);
        }

        .value-description {
            color: rgba(255, 255, 255, 0.8);
            line-height: 1.6;
        }

        /* Team Section */
        .team-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
            margin-top: 3rem;
        }

        .team-card {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: var(--card-radius);
            padding: 2rem;
            text-align: center;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
            transition: var(--transition);
        }

        .team-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2);
        }

        .team-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent), var(--accent-light));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            margin: 0 auto 1.5rem;
        }

        .team-name {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--light);
        }

        .team-role {
            color: var(--accent);
            font-weight: 500;
            margin-bottom: 1rem;
        }

        .team-bio {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.95rem;
            line-height: 1.6;
        }

        /* Buttons */
        .btn {
            padding: 12px 28px;
            border-radius: 50px;
            font-weight: 600;
            transition: var(--transition);
            text-decoration: none;
            display: inline-block;
            text-align: center;
            cursor: pointer;
            border: none;
            font-size: 1.1rem;
        }

        .btn-primary {
            background-color: rgba(108, 92, 231, 0.8);
            backdrop-filter: blur(1px);
            color: var(--light);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .btn-primary:hover {
            background-color: rgba(108, 92, 231, 0.9);
            backdrop-filter: blur(10px);
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.4);
        }

        .btn-outline {
            background: transparent;
            color: var(--light);
            border: 2px solid var(--light);
        }

        .btn-outline:hover {
            background-color: var(--light);
            color: var(--dark);
            transform: translateY(-3px);
        }

        /* Footer */
        footer {
            background-color: var(--primary);
            color: #fff;
            border-radius: 10px;
            margin-top: 50px;
            padding: 30px;
        }

        .social-icons {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-bottom: 20px;
        }

        .social-icons a {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            transition: var(--transition);
            color: white;
            text-decoration: none;
        }

        .social-icons a:hover {
            background: var(--accent);
            transform: translateY(-3px);
        }

        .footer-links {
            display: flex;
            justify-content: center;
            gap: 25px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .footer-links a {
            color: #fff;
            text-decoration: none;
            transition: var(--transition);
        }

        .footer-links a:hover {
            color: var(--accent);
        }

        .copyright {
            font-size: 0.9rem;
            color: rgba(255, 255, 255, 0.7);
            text-align: center;
        }

        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .animate-fade {
            animation: fadeIn 0.8s ease forwards;
        }
        
        .delay-1 { animation-delay: 0.1s; }
        .delay-2 { animation-delay: 0.2s; }
        .delay-3 { animation-delay: 0.3s; }
        .delay-4 { animation-delay: 0.4s; }

        /* Responsive Design */
        @media (max-width: 992px) {
            .about-content {
                grid-template-columns: 1fr;
                gap: 2rem;
                text-align: center;
            }

            .page-header h1 {
                font-size: 2.8rem;
            }

            .section-title {
                font-size: 2.2rem;
            }
        }

        @media (max-width: 768px) {
            .page-header {
                padding: 120px 0 60px;
            }

            .page-header h1 {
                font-size: 2.2rem;
            }

            .page-header p {
                font-size: 1.1rem;
            }

            .about-section {
                padding: 60px 0;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 1.5rem;
            }

            .values-grid {
                grid-template-columns: 1fr;
            }

            .team-grid {
                grid-template-columns: 1fr;
            }

            .footer-links {
                flex-direction: column;
                gap: 15px;
            }
        }

        @media (max-width: 576px) {
            .page-header h1 {
                font-size: 1.8rem;
            }

            .section-title {
                font-size: 1.8rem;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php require_once 'includes/header.php'; ?>

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <h1 class="animate-fade">About FoodFusion</h1>
            <p class="animate-fade delay-1">Discover our passion for bringing food lovers together through shared culinary experiences</p>
        </div>
    </section>

    <!-- Mission Section -->
    <section class="about-section">
        <div class="container">
            <div class="about-content">
                <div class="about-text animate-fade">
                    <h2>Our Mission</h2>
                    <p>At FoodFusion, we believe that food is more than sustenance—it's a universal language that brings people together, tells stories, and creates lasting memories. Our mission is to build a vibrant global community where culinary enthusiasts can discover, share, and celebrate the diverse world of cooking.</p>
                    <p>We're passionate about breaking down barriers between different culinary traditions, encouraging home cooks to experiment with new flavors, and preserving family recipes for future generations. Whether you're a beginner looking for simple weeknight dinners or an experienced chef seeking inspiration, FoodFusion is your culinary home.</p>
                </div>
                <div class="about-visual animate-fade delay-1">
                    <i class="fas fa-globe-americas"></i>
                </div>
            </div>
        </div>
    </section>

    <!-- Story Section -->
    <section class="about-section">
        <div class="container">
            <div class="about-content">
                <div class="about-visual animate-fade">
                    <i class="fas fa-lightbulb"></i>
                </div>
                <div class="about-text animate-fade delay-1">
                    <h2>Our Story</h2>
                    <p>FoodFusion was born from a simple observation: in our increasingly connected world, food remains one of the most powerful ways to bridge cultural divides and create meaningful connections. Founded in 2024 by a group of food enthusiasts and technology professionals, we saw an opportunity to create something special.</p>
                    <p>What started as weekend cooking sessions among friends evolved into a vision for a platform where anyone could share their grandmother's secret recipe, learn about cuisines from around the world, and connect with fellow food lovers who share their passion for culinary exploration.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats-section">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="section-title animate-fade">FoodFusion by the Numbers</h2>
                <p class="section-subtitle animate-fade delay-1">Join thousands of food enthusiasts in our growing community</p>
            </div>
            <div class="stats-grid">
                <div class="stat-card animate-fade delay-1">
                    <div class="stat-number">5,000+</div>
                    <div class="stat-label">Registered Users</div>
                </div>
                <div class="stat-card animate-fade delay-2">
                    <div class="stat-number">2,500+</div>
                    <div class="stat-label">Shared Recipes</div>
                </div>
                <div class="stat-card animate-fade delay-3">
                    <div class="stat-number">50+</div>
                    <div class="stat-label">Countries Represented</div>
                </div>
                <div class="stat-card animate-fade delay-4">
                    <div class="stat-number">100+</div>
                    <div class="stat-label">Cooking Events</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Values Section -->
    <section class="about-section">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="section-title animate-fade">Our Core Values</h2>
                <p class="section-subtitle animate-fade delay-1">These principles guide everything we do at FoodFusion</p>
            </div>
            <div class="values-grid">
                <div class="value-card animate-fade delay-1">
                    <div class="value-icon">
                        <i class="fas fa-heart"></i>
                    </div>
                    <h3 class="value-title">Community First</h3>
                    <p class="value-description">We prioritize building genuine connections between food enthusiasts, fostering an inclusive environment where everyone feels welcome to share their culinary journey.</p>
                </div>

                <div class="value-card animate-fade delay-2">
                    <div class="value-icon">
                        <i class="fas fa-leaf"></i>
                    </div>
                    <h3 class="value-title">Sustainability</h3>
                    <p class="value-description">We promote sustainable cooking practices, seasonal ingredients, and mindful consumption to help protect our planet while enjoying delicious food.</p>
                </div>

                <div class="value-card animate-fade delay-3">
                    <div class="value-icon">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <h3 class="value-title">Learning & Growth</h3>
                    <p class="value-description">We believe cooking is a lifelong journey of discovery. Every recipe shared and every technique learned makes our community stronger and more knowledgeable.</p>
                </div>

                <div class="value-card animate-fade delay-4">
                    <div class="value-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3 class="value-title">Cultural Celebration</h3>
                    <p class="value-description">Food tells the story of our cultures and traditions. We celebrate diversity by encouraging members to share authentic recipes from their heritage.</p>
                </div>

                <div class="value-card animate-fade delay-1">
                    <div class="value-icon">
                        <i class="fas fa-rocket"></i>
                    </div>
                    <h3 class="value-title">Innovation</h3>
                    <p class="value-description">While honoring traditional methods, we embrace culinary innovation and encourage creative fusion that respects the essence of different cuisines.</p>
                </div>

                <div class="value-card animate-fade delay-2">
                    <div class="value-icon">
                        <i class="fas fa-handshake"></i>
                    </div>
                    <h3 class="value-title">Quality & Trust</h3>
                    <p class="value-description">We maintain high standards for content quality and foster a trustworthy environment where members can confidently share and learn from each other.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Team Section -->
    <section class="about-section">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="section-title animate-fade">Meet Our Team</h2>
                <p class="section-subtitle animate-fade delay-1">The passionate individuals behind FoodFusion's culinary community</p>
            </div>
            <div class="team-grid">
                <div class="team-card animate-fade delay-1">
                    <div class="team-avatar">
                        <i class="fas fa-user-tie"></i>
                    </div>
                    <h3 class="team-name">Elena Martinez</h3>
                    <p class="team-role">Founder & CEO</p>
                    <p class="team-bio">A former chef turned tech entrepreneur, Elena combines her culinary background with a vision for connecting food lovers worldwide through technology.</p>
                </div>

                <div class="team-card animate-fade delay-2">
                    <div class="team-avatar">
                        <i class="fas fa-code"></i>
                    </div>
                    <h3 class="team-name">James Chen</h3>
                    <p class="team-role">CTO & Co-Founder</p>
                    <p class="team-bio">A full-stack developer and passionate home cook, James ensures our platform provides the best user experience for sharing culinary adventures.</p>
                </div>

                <div class="team-card animate-fade delay-3">
                    <div class="team-avatar">
                        <i class="fas fa-chef-hat"></i>
                    </div>
                    <h3 class="team-name">Marco Rossi</h3>
                    <p class="team-role">Head of Culinary Content</p>
                    <p class="team-bio">With 15 years of professional cooking experience, Marco curates our featured recipes and leads our cooking workshops and masterclasses.</p>
                </div>

                <div class="team-card animate-fade delay-4">
                    <div class="team-avatar">
                        <i class="fas fa-users-cog"></i>
                    </div>
                    <h3 class="team-name">Priya Sharma</h3>
                    <p class="team-role">Community Manager</p>
                    <p class="team-bio">Priya fosters our vibrant community spirit, moderates discussions, and organizes events that bring food enthusiasts together both online and offline.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Call to Action Section -->
    <section class="about-section">
        <div class="container">
            <div class="text-center animate-fade">
                <h2 class="section-title">Ready to Join Our Culinary Journey?</h2>
                <p class="section-subtitle" style="max-width: 600px; margin-left: auto; margin-right: auto;">
                    Whether you're here to discover new recipes, share family traditions, or connect with fellow food enthusiasts, we'd love to have you as part of our community.
                </p>
                <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap; margin-top: 2rem;">
                    <?php if (!$user_logged_in): ?>
                        <a href="auth/register.php" class="btn btn-primary">Join FoodFusion</a>
                        <a href="contact.php" class="btn btn-outline">Get in Touch</a>
                    <?php else: ?>
                        <a href="recipes/create.php" class="btn btn-primary">Share Your Recipe</a>
                        <a href="community.php" class="btn btn-outline">Join the Discussion</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="text-white py-4">
        <div class="container text-center">
            <div class="social-icons mb-3">
                <a href="#"><i class="fab fa-instagram"></i></a>
                <a href="#"><i class="fab fa-facebook-f"></i></a>
                <a href="#"><i class="fab fa-twitter"></i></a>
                <a href="#"><i class="fab fa-youtube"></i></a>
                <a href="#"><i class="fab fa-tiktok"></i></a>
            </div>
            <div class="footer-links mb-3">
                <a href="#">Privacy Policy</a>
                <a href="#">Terms of Service</a>
                <a href="about.php">About Us</a>
                <a href="contact.php">Contact</a>
                <a href="#">Careers</a>
            </div>
            <p class="copyright">© 2025 Food Fusion. All Rights Reserved.</p>
        </div>
    </footer>
    <script src="assets/js/dropdown.js"></script>

    <script>
        // Scroll animations
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('animate-fade');
                }
            });
        }, {
            threshold: 0.1
        });
        
        document.addEventListener('DOMContentLoaded', function() {
            // Observe elements for animation
            document.querySelectorAll('.about-text, .about-visual, .stat-card, .value-card, .team-card').forEach(el => {
                observer.observe(el);
            });

            // Counter animation for stats
            const statNumbers = document.querySelectorAll('.stat-number');
            statNumbers.forEach(stat => {
                const target = parseInt(stat.textContent.replace(/\D/g, ''));
                const suffix = stat.textContent.replace(/\d/g, '');
                let current = 0;
                const increment = target / 100;
                const timer = setInterval(() => {
                    current += increment;
                    if (current >= target) {
                        stat.textContent = target + suffix;
                        clearInterval(timer);
                    } else {
                        stat.textContent = Math.floor(current) + suffix;
                    }
                }, 20);
            });
        });
    </script>
</body>
</html>