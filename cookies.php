<?php
require_once 'includes/session.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cookie Policy - FoodFusion</title>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/header.css">
    
    <style>
        :root {
            --primary: #1C1C1C;
            --secondary: #2d2d2d;
            --light: #f5f6fa;
            --dark: #1a1d29;
            --gray: #6b7280;
            --accent: #6C5CE7;
            --accent-light: #8a7eec;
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
            padding-top: 80px;
            min-height: 100vh;
        }

        .main-content {
            width: 100%;
            padding: 20px;
            max-width: 1200px;
            margin: 0 auto;
        }

        /* Page Header */
        .page-header {
            padding: 3rem 0 2rem;
            text-align: center;
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border-radius: var(--card-radius);
            margin-bottom: 2rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .page-title {
            font-family: 'Poppins', sans-serif;
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, var(--light) 0%, var(--accent) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .page-subtitle {
            font-size: 1.2rem;
            color: var(--light);
            opacity: 0.8;
            max-width: 600px;
            margin: 0 auto;
        }

        /* Policy Container */
        .policy-container {
            max-width: 1000px;
            margin: 2rem auto;
            padding: 0 1rem;
        }

        .policy-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border-radius: var(--card-radius);
            padding: 3rem;
            margin-bottom: 2rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            transition: var(--transition);
        }

        .policy-card:hover {
            border-color: rgba(255, 255, 255, 0.2);
            transform: translateY(-5px);
        }

        .last-updated {
            background: rgba(108, 92, 231, 0.1);
            padding: 1.5rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            font-style: italic;
            border-left: 4px solid var(--accent);
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .last-updated i {
            color: var(--accent);
            font-size: 1.5rem;
        }

        .policy-section {
            margin-bottom: 3rem;
            opacity: 0;
            transform: translateY(20px);
            animation: fadeInUp 0.6s ease forwards;
        }

        .policy-section h2 {
            color: var(--light);
            border-bottom: 2px solid rgba(108, 92, 231, 0.3);
            padding-bottom: 0.75rem;
            margin-bottom: 1.5rem;
            font-size: 1.8rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .policy-section h2 i {
            color: var(--accent);
        }

        .policy-section h3 {
            color: var(--accent-light);
            margin: 1.5rem 0 1rem 0;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .policy-section p {
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 1rem;
            line-height: 1.7;
        }

        .policy-section ul {
            list-style: none;
            padding-left: 0;
        }

        .policy-section li {
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 0.75rem;
            padding-left: 1.5rem;
            position: relative;
            line-height: 1.6;
        }

        .policy-section li:before {
            content: '•';
            color: var(--accent);
            font-weight: bold;
            position: absolute;
            left: 0;
        }

        .contact-info {
            background: rgba(255, 255, 255, 0.05);
            padding: 2rem;
            border-radius: 12px;
            margin-top: 2rem;
        }

        .contact-info li {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .contact-info i {
            color: var(--accent);
            width: 20px;
        }

        /* Cookie Table */
        .cookie-table {
            width: 100%;
            border-collapse: collapse;
            margin: 2rem 0;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }

        .cookie-table th, .cookie-table td {
            padding: 1.2rem;
            text-align: left;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .cookie-table th {
            background: rgba(108, 92, 231, 0.2);
            color: var(--light);
            font-weight: 600;
            font-size: 1rem;
        }

        .cookie-table tr:last-child td {
            border-bottom: none;
        }

        .cookie-table tr:hover {
            background: rgba(255, 255, 255, 0.05);
        }

        .cookie-type {
            font-weight: 600;
            color: var(--accent-light);
        }

        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .delay-1 { animation-delay: 0.1s; }
        .delay-2 { animation-delay: 0.2s; }
        .delay-3 { animation-delay: 0.3s; }
        .delay-4 { animation-delay: 0.4s; }
        .delay-5 { animation-delay: 0.5s; }

        /* Responsive Design */
        @media (max-width: 768px) {
            .page-title {
                font-size: 2.5rem;
            }
            
            .policy-card {
                padding: 2rem;
            }
            
            .policy-section h2 {
                font-size: 1.5rem;
            }
            
            .cookie-table {
                display: block;
                overflow-x: auto;
            }
        }

        @media (max-width: 576px) {
            .page-title {
                font-size: 2rem;
            }
            
            .policy-card {
                padding: 1.5rem;
            }
            
            .last-updated {
                flex-direction: column;
                text-align: center;
                gap: 0.5rem;
            }
            
            .cookie-table th, .cookie-table td {
                padding: 0.8rem;
                font-size: 0.9rem;
            }
        }

        /* Back to Top Button */
        .back-to-top {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            background: var(--accent);
            color: white;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: var(--transition);
            opacity: 0;
            visibility: hidden;
            box-shadow: 0 4px 20px rgba(108, 92, 231, 0.3);
        }

        .back-to-top.visible {
            opacity: 1;
            visibility: visible;
        }

        .back-to-top:hover {
            background: var(--accent-light);
            transform: translateY(-3px);
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <?php require_once 'includes/header.php'; ?>

    <div class="main-content">
        <!-- Page Header -->
        <header class="page-header">
            <div>
                <h1 class="page-title">Cookie Policy</h1>
                <p class="page-subtitle">Learn how we use cookies to enhance your browsing experience</p>
            </div>
        </header>

        <div class="policy-container">
            <div class="policy-card">
                <div class="last-updated">
                    <i class="fas fa-clock"></i>
                    <div>
                        <strong>Last Updated:</strong> December 2024
                    </div>
                </div>

                <div class="policy-section animate-fade">
                    <h2><i class="fas fa-cookie"></i>1. What Are Cookies?</h2>
                    <p>Cookies are small text files that are placed on your computer or mobile device when you visit our website. They are widely used to make websites work more efficiently and provide information to the website owners.</p>
                </div>

                <div class="policy-section animate-fade delay-1">
                    <h2><i class="fas fa-cookie-bite"></i>2. How We Use Cookies</h2>
                    <p>FoodFusion uses cookies for several purposes:</p>
                    <ul>
                        <li><strong>Essential Cookies:</strong> Required for the website to function properly</li>
                        <li><strong>Preference Cookies:</strong> Remember your settings and preferences</li>
                        <li><strong>Analytics Cookies:</strong> Help us understand how visitors interact with our website</li>
                        <li><strong>Security Cookies:</strong> Support security features and detect malicious activity</li>
                    </ul>
                </div>

                <div class="policy-section animate-fade delay-2">
                    <h2><i class="fas fa-list-alt"></i>3. Types of Cookies We Use</h2>
                    
                    <table class="cookie-table">
                        <thead>
                            <tr>
                                <th>Cookie Type</th>
                                <th>Purpose</th>
                                <th>Duration</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="cookie-type">Session Cookies</td>
                                <td>Maintain your login session and website functionality</td>
                                <td>Session duration</td>
                            </tr>
                            <tr>
                                <td class="cookie-type">Preference Cookies</td>
                                <td>Remember your language and display preferences</td>
                                <td>1 year</td>
                            </tr>
                            <tr>
                                <td class="cookie-type">Security Cookies</td>
                                <td>Protect against cross-site request forgery attacks</td>
                                <td>Session duration</td>
                            </tr>
                            <tr>
                                <td class="cookie-type">Analytics Cookies</td>
                                <td>Help us improve our website by tracking usage patterns</td>
                                <td>2 years</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="policy-section animate-fade delay-3">
                    <h2><i class="fas fa-sliders-h"></i>4. Managing Cookies</h2>
                    <p>You can control and manage cookies in various ways:</p>
                    
                    <h3><i class="fas fa-browser"></i>Browser Controls</h3>
                    <p>Most web browsers allow you to control cookies through their settings preferences. However, limiting cookies may affect the functionality of our website.</p>
                    
                    <h3><i class="fas fa-bell"></i>Cookie Consent Banner</h3>
                    <p>When you first visit our website, you'll see a cookie consent banner where you can choose which types of cookies to accept.</p>
                    
                    <h3><i class="fas fa-ban"></i>Opting Out</h3>
                    <p>To opt-out of analytics cookies, you can use the following methods:</p>
                    <ul>
                        <li>Use our cookie preference center</li>
                        <li>Adjust your browser settings</li>
                        <li>Use privacy-focused browser extensions</li>
                    </ul>
                </div>

                <div class="policy-section animate-fade delay-4">
                    <h2><i class="fas fa-sync"></i>5. Changes to This Cookie Policy</h2>
                    <p>We may update this Cookie Policy from time to time. We will notify you of any changes by posting the new Cookie Policy on this page and updating the "Last Updated" date.</p>
                </div>

                <div class="policy-section animate-fade delay-5">
                    <h2><i class="fas fa-envelope"></i>6. Contact Information</h2>
                    <p>If you have any questions about our use of cookies, please contact us:</p>
                    <div class="contact-info">
                        <ul>
                            <li>
                                <i class="fas fa-envelope"></i>
                                <span>Email: cookies@foodfusion.com</span>
                            </li>
                            <li>
                                <i class="fas fa-phone"></i>
                                <span>Phone: +44 20 1234 5678</span>
                            </li>
                            <li>
                                <i class="fas fa-map-marker-alt"></i>
                                <span>Address: 123 Culinary Street, London, UK</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <a href="#" class="back-to-top" id="backToTop">
            <i class="fas fa-chevron-up"></i>
        </a>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script>
        // Back to top functionality
        const backToTop = document.getElementById('backToTop');
        
        window.addEventListener('scroll', () => {
            if (window.pageYOffset > 300) {
                backToTop.classList.add('visible');
            } else {
                backToTop.classList.remove('visible');
            }
        });

        backToTop.addEventListener('click', (e) => {
            e.preventDefault();
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });

        // Add animation delays to policy sections
        document.addEventListener('DOMContentLoaded', function() {
            const sections = document.querySelectorAll('.policy-section');
            sections.forEach((section, index) => {
                section.style.animationDelay = `${(index + 1) * 0.1}s`;
            });
        });

        // Intersection Observer for animations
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
        document.querySelectorAll('.policy-section').forEach(section => {
            section.style.opacity = '0';
            section.style.transform = 'translateY(20px)';
            section.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
            observer.observe(section);
        });

        // Table row hover effects
        document.querySelectorAll('.cookie-table tr').forEach(row => {
            row.addEventListener('mouseenter', function() {
                this.style.backgroundColor = 'rgba(108, 92, 231, 0.1)';
            });
            
            row.addEventListener('mouseleave', function() {
                this.style.backgroundColor = '';
            });
        });
    </script>
</body>
</html>