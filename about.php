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
    <link rel=stylesheet href="assets/css/header.css">
    <style>
        :root {
            --primary-bg: #FAFBFC;
            --primary-text: #2C3E50;
            --secondary-text: #7F8C8D;
            --accent-color: #6C5CE7;
            --hover-color: #A29BFE;
            --divider-color: #E0E0E0;
            --card-shadow: rgba(0, 0, 0, 0.05);
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--primary-bg);
            color: var(--primary-text);
            line-height: 1.6;
        }


        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            text-decoration: none;
            transition: var(--transition);
            cursor: pointer;
            display: inline-block;
            text-align: center;
        }

        .btn-primary {
            background: var(--accent-color);
            color: white;
        }

        .btn-primary:hover {
            background: var(--hover-color);
            transform: translateY(-2px);
        }

        .btn-outline {
            background: transparent;
            color: var(--primary-text);
            border: 2px solid var(--divider-color);
        }

        .btn-outline:hover {
            border-color: var(--accent-color);
            color: var(--accent-color);
        }

        /* Page Content */
        .page-header {
            padding: 150px 0 80px;
            background: linear-gradient(135deg, #fff 0%, #f8f9fa 100%);
            text-align: center;
        }

        .page-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
        }

        .page-header h1 {
            font-family: 'Poppins', sans-serif;
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, var(--primary-text) 0%, var(--accent-color) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .page-header p {
            font-size: 1.2rem;
            color: var(--secondary-text);
            max-width: 600px;
            margin: 0 auto;
        }

        /* About Sections */
        .about-section {
            padding: 80px 0;
        }

        .about-section:nth-child(even) {
            background: #f8f9fa;
        }

        .about-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4rem;
            align-items: center;
        }

        .about-content.reverse {
            grid-template-columns: 1fr 1fr;
        }

        .about-text h2 {
            font-family: 'Poppins', sans-serif;
            font-size: 2.2rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
            color: var(--primary-text);
        }

        .about-text p {
            font-size: 1.1rem;
            color: var(--secondary-text);
            margin-bottom: 1.5rem;
            line-height: 1.7;
        }

        .about-visual {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 300px;
            background: linear-gradient(135deg, var(--accent-color), var(--hover-color));
            border-radius: 16px;
            color: white;
            font-size: 4rem;
        }

        /* Stats Section */
        .stats-section {
            padding: 80px 0;
            background: var(--primary-text);
            color: white;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 3rem;
            text-align: center;
            margin-top: 2rem;
        }

        .stat-card {
            padding: 1rem;
        }

        .stat-number {
            font-family: 'Poppins', sans-serif;
            font-size: 3rem;
            font-weight: 700;
            color: var(--accent-color);
            margin-bottom: 0.5rem;
        }

        .stat-label {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        /* Team Section */
        .team-section {
            padding: 80px 0;
        }

        .team-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
            margin-top: 3rem;
        }

        .team-card {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            text-align: center;
            box-shadow: 0 8px 30px var(--card-shadow);
            transition: var(--transition);
        }

        .team-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.1);
        }

        .team-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent-color), var(--hover-color));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            margin: 0 auto 1.5rem;
        }

        .team-name {
            font-family: 'Poppins', sans-serif;
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .team-role {
            color: var(--accent-color);
            font-weight: 500;
            margin-bottom: 1rem;
        }

        .team-bio {
            color: var(--secondary-text);
            font-size: 0.95rem;
            line-height: 1.6;
        }

        /* Values Section */
        .values-section {
            padding: 80px 0;
            background: #f8f9fa;
        }

        .values-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-top: 3rem;
        }

        .value-card {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 4px 20px var(--card-shadow);
        }

        .value-icon {
            font-size: 3rem;
            color: var(--accent-color);
            margin-bottom: 1rem;
        }

        .value-title {
            font-family: 'Poppins', sans-serif;
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .value-description {
            color: var(--secondary-text);
            line-height: 1.6;
        }

        /* Footer - Same as index.php */
        .footer {
            background: var(--primary-text);
            color: white;
            padding: 3rem 0 2rem;
        }

        .footer-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
        }

        .footer-section h3 {
            font-family: 'Poppins', sans-serif;
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .footer-links {
            list-style: none;
        }

        .footer-links li {
            margin-bottom: 0.5rem;
        }

        .footer-links a {
            color: #ccc;
            text-decoration: none;
            transition: var(--transition);
        }

        .footer-links a:hover {
            color: var(--accent-color);
        }

        .social-links {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
        }

        .social-link {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--accent-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: var(--transition);
        }

        .social-link:hover {
            background: var(--hover-color);
            transform: translateY(-2px);
        }

        .footer-bottom {
            border-top: 1px solid #333;
            margin-top: 2rem;
            padding-top: 2rem;
            text-align: center;
            color: #ccc;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .nav-menu {
                display: none;
            }

            .page-header h1 {
                font-size: 2.2rem;
            }

            .about-content {
                grid-template-columns: 1fr;
                gap: 2rem;
                text-align: center;
            }

            .about-content.reverse {
                grid-template-columns: 1fr;
            }

            .about-content.reverse .about-text {
                order: 1;
            }

            .about-content.reverse .about-visual {
                order: 2;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 1.5rem;
            }

            .team-grid {
                grid-template-columns: 1fr;
            }

            .values-grid {
                grid-template-columns: 1fr;
            }

            .footer-container {
                grid-template-columns: 1fr;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <?php require_once 'includes/header.php'; ?>

    <!-- Page Header -->
    <section class="page-header">
        <div class="page-container">
            <h1>About FoodFusion</h1>
            <p>Discover our passion for bringing food lovers together through shared culinary experiences</p>
        </div>
    </section>

    <!-- Mission Section -->
    <section class="about-section">
        <div class="page-container">
            <div class="about-content">
                <div class="about-text">
                    <h2>Our Mission</h2>
                    <p>At FoodFusion, we believe that food is more than sustenance—it's a universal language that brings people together, tells stories, and creates lasting memories. Our mission is to build a vibrant global community where culinary enthusiasts can discover, share, and celebrate the diverse world of cooking.</p>
                    <p>We're passionate about breaking down barriers between different culinary traditions, encouraging home cooks to experiment with new flavors, and preserving family recipes for future generations. Whether you're a beginner looking for simple weeknight dinners or an experienced chef seeking inspiration, FoodFusion is your culinary home.</p>
                </div>
                <div class="about-visual">
                    <i class="fas fa-globe-americas"></i>
                </div>
            </div>
        </div>
    </section>

    <!-- Story Section -->
    <section class="about-section">
        <div class="page-container">
            <div class="about-content reverse">
                <div class="about-visual">
                    <i class="fas fa-lightbulb"></i>
                </div>
                <div class="about-text">
                    <h2>Our Story</h2>
                    <p>FoodFusion was born from a simple observation: in our increasingly connected world, food remains one of the most powerful ways to bridge cultural divides and create meaningful connections. Founded in 2024 by a group of food enthusiasts and technology professionals, we saw an opportunity to create something special.</p>
                    <p>What started as weekend cooking sessions among friends evolved into a vision for a platform where anyone could share their grandmother's secret recipe, learn about cuisines from around the world, and connect with fellow food lovers who share their passion for culinary exploration.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats-section">
        <div class="page-container">
            <div class="about-text" style="text-align: center; margin-bottom: 2rem;">
                <h2 style="color: white;">FoodFusion by the Numbers</h2>
                <p style="color: #ccc;">Join thousands of food enthusiasts in our growing community</p>
            </div>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number">5,000+</div>
                    <div class="stat-label">Registered Users</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">2,500+</div>
                    <div class="stat-label">Shared Recipes</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">50+</div>
                    <div class="stat-label">Countries Represented</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">100+</div>
                    <div class="stat-label">Cooking Events</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Values Section -->
    <section class="values-section">
        <div class="page-container">
            <div class="about-text" style="text-align: center; margin-bottom: 2rem;">
                <h2>Our Core Values</h2>
                <p>These principles guide everything we do at FoodFusion</p>
            </div>
            <div class="values-grid">
                <div class="value-card">
                    <div class="value-icon">
                        <i class="fas fa-heart"></i>
                    </div>
                    <h3 class="value-title">Community First</h3>
                    <p class="value-description">We prioritize building genuine connections between food enthusiasts, fostering an inclusive environment where everyone feels welcome to share their culinary journey.</p>
                </div>

                <div class="value-card">
                    <div class="value-icon">
                        <i class="fas fa-leaf"></i>
                    </div>
                    <h3 class="value-title">Sustainability</h3>
                    <p class="value-description">We promote sustainable cooking practices, seasonal ingredients, and mindful consumption to help protect our planet while enjoying delicious food.</p>
                </div>

                <div class="value-card">
                    <div class="value-icon">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <h3 class="value-title">Learning & Growth</h3>
                    <p class="value-description">We believe cooking is a lifelong journey of discovery. Every recipe shared and every technique learned makes our community stronger and more knowledgeable.</p>
                </div>

                <div class="value-card">
                    <div class="value-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3 class="value-title">Cultural Celebration</h3>
                    <p class="value-description">Food tells the story of our cultures and traditions. We celebrate diversity by encouraging members to share authentic recipes from their heritage.</p>
                </div>

                <div class="value-card">
                    <div class="value-icon">
                        <i class="fas fa-rocket"></i>
                    </div>
                    <h3 class="value-title">Innovation</h3>
                    <p class="value-description">While honoring traditional methods, we embrace culinary innovation and encourage creative fusion that respects the essence of different cuisines.</p>
                </div>

                <div class="value-card">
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
    <section class="team-section">
        <div class="page-container">
            <div class="about-text" style="text-align: center; margin-bottom: 2rem;">
                <h2>Meet Our Team</h2>
                <p>The passionate individuals behind FoodFusion's culinary community</p>
            </div>
            <div class="team-grid">
                <div class="team-card">
                    <div class="team-avatar">
                        <i class="fas fa-user-tie"></i>
                    </div>
                    <h3 class="team-name">Elena Martinez</h3>
                    <p class="team-role">Founder & CEO</p>
                    <p class="team-bio">A former chef turned tech entrepreneur, Elena combines her culinary background with a vision for connecting food lovers worldwide through technology.</p>
                </div>

                <div class="team-card">
                    <div class="team-avatar">
                        <i class="fas fa-code"></i>
                    </div>
                    <h3 class="team-name">James Chen</h3>
                    <p class="team-role">CTO & Co-Founder</p>
                    <p class="team-bio">A full-stack developer and passionate home cook, James ensures our platform provides the best user experience for sharing culinary adventures.</p>
                </div>

                <div class="team-card">
                    <div class="team-avatar">
                        <i class="fas fa-chef-hat"></i>
                    </div>
                    <h3 class="team-name">Marco Rossi</h3>
                    <p class="team-role">Head of Culinary Content</p>
                    <p class="team-bio">With 15 years of professional cooking experience, Marco curates our featured recipes and leads our cooking workshops and masterclasses.</p>
                </div>

                <div class="team-card">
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
        <div class="page-container">
            <div style="text-align: center;">
                <h2>Ready to Join Our Culinary Journey?</h2>
                <p style="font-size: 1.1rem; color: var(--secondary-text); margin-bottom: 2rem; max-width: 600px; margin-left: auto; margin-right: auto;">
                    Whether you're here to discover new recipes, share family traditions, or connect with fellow food enthusiasts, we'd love to have you as part of our community.
                </p>
                <?php if (!$user_logged_in): ?>
                    <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
                        <a href="auth/register.php" class="btn btn-primary">Join FoodFusion</a>
                        <a href="contact.php" class="btn btn-outline">Get in Touch</a>
                    </div>
                <?php else: ?>
                    <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
                        <a href="recipes/create.php" class="btn btn-primary">Share Your Recipe</a>
                        <a href="community.php" class="btn btn-outline">Join the Discussion</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-container">
            <div class="footer-section">
                <h3>FoodFusion</h3>
                <p>Bringing culinary enthusiasts together to share, learn, and celebrate the art of cooking.</p>
                <div class="social-links">
                    <a href="#" class="social-link"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="social-link"><i class="fab fa-twitter"></i></a>
                    <a href="#" class="social-link"><i class="fab fa-youtube"></i></a>
                </div>
            </div>

            <div class="footer-section">
                <h3>Quick Links</h3>
                <ul class="footer-links">
                    <li><a href="recipes.php">Recipe Collection</a></li>
                    <li><a href="community.php">Community Cookbook</a></li>
                    <li><a href="resources.php">Culinary Resources</a></li>
                    <li><a href="about.php">About Us</a></li>
                </ul>
            </div>

            <div class="footer-section">
                <h3>Support</h3>
                <ul class="footer-links">
                    <li><a href="contact.php">Contact Us</a></li>
                    <li><a href="privacy.php">Privacy Policy</a></li>
                    <li><a href="cookies.php">Cookie Policy</a></li>
                    <li><a href="#">FAQ</a></li>
                </ul>
            </div>

            <div class="footer-section">
                <h3>Newsletter</h3>
                <p>Subscribe to get the latest recipes and cooking tips delivered to your inbox.</p>
                <div style="margin-top: 1rem;">
                    <?php if (!$user_logged_in): ?>
                        <a href="auth/register.php" class="btn btn-primary">Subscribe Now</a>
                    <?php else: ?>
                        <button class="btn btn-primary" onclick="alert('You are already subscribed to our newsletter!')">Manage Subscription</button>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="footer-bottom">
            <p>&copy; 2024 FoodFusion. All rights reserved. Made with <i class="fas fa-heart" style="color: var(--accent-color);"></i> for food lovers.</p>
        </div>
    </footer>

    <script>
        // Profile dropdown functionality
        function toggleProfileDropdown() {
            document.getElementById('profile-dropdown').classList.toggle('show');
        }

        // Close dropdown when clicking outside
        window.addEventListener('click', function(e) {
            if (!e.target.closest('.profile-dropdown')) {
                document.getElementById('profile-dropdown').classList.remove('show');
            }
        });

        // Scroll animations
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        // Initialize animations
        document.addEventListener('DOMContentLoaded', function() {
            const animateElements = document.querySelectorAll('.team-card, .value-card, .stat-card');
            animateElements.forEach((el, index) => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(30px)';
                el.style.transition = `opacity 0.6s ease ${index * 0.1}s, transform 0.6s ease ${index * 0.1}s`;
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

            // Dynamic year in footer
            const currentYear = new Date().getFullYear();
            const copyrightText = document.querySelector('.footer-bottom p');
            copyrightText.innerHTML = copyrightText.innerHTML.replace('2024', currentYear);
        });

        // Smooth scrolling for internal links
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

        // Navbar background effect on scroll
        window.addEventListener('scroll', function() {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 100) {
                navbar.style.background = 'rgba(255, 255, 255, 0.95)';
                navbar.style.backdropFilter = 'blur(10px)';
            } else {
                navbar.style.background = 'var(--primary-bg)';
                navbar.style.backdropFilter = 'none';
            }
        });
    </script>
</body>
</html>