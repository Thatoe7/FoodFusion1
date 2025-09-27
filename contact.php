<?php
require_once 'includes/session.php';
require_once 'includes/db_connect.php';

// Get database connection
$pdo = getDB();

// Get current user data
$user = getCurrentUser();
$user_logged_in = isLoggedIn();

// Initialize variables
$success_message = '';
$error_message = '';
$form_data = [
    'name' => '',
    'email' => '',
    'subject' => '',
    'message' => ''
];

// Pre-fill form for logged-in users
if ($user_logged_in) {
    $form_data['name'] = $user['first_name'] . ' ' . $user['last_name'];
    $form_data['email'] = $user['email'];
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF protection
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error_message = 'Invalid form submission. Please try again.';
    } else {
        // Get and sanitize form data
        $form_data['name'] = trim($_POST['name'] ?? '');
        $form_data['email'] = trim($_POST['email'] ?? '');
        $form_data['subject'] = trim($_POST['subject'] ?? '');
        $form_data['message'] = trim($_POST['message'] ?? '');

        // Server-side validation
        $errors = [];

        if (empty($form_data['name'])) {
            $errors[] = 'Name is required.';
        } elseif (strlen($form_data['name']) < 2) {
            $errors[] = 'Name must be at least 2 characters long.';
        } elseif (strlen($form_data['name']) > 100) {
            $errors[] = 'Name cannot exceed 100 characters.';
        }

        if (empty($form_data['email'])) {
            $errors[] = 'Email is required.';
        } elseif (!filter_var($form_data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        } elseif (strlen($form_data['email']) > 100) {
            $errors[] = 'Email cannot exceed 100 characters.';
        }

        if (empty($form_data['subject'])) {
            $errors[] = 'Subject is required.';
        } elseif (strlen($form_data['subject']) < 5) {
            $errors[] = 'Subject must be at least 5 characters long.';
        } elseif (strlen($form_data['subject']) > 150) {
            $errors[] = 'Subject cannot exceed 150 characters.';
        }

        if (empty($form_data['message'])) {
            $errors[] = 'Message is required.';
        } elseif (strlen($form_data['message']) < 10) {
            $errors[] = 'Message must be at least 10 characters long.';
        } elseif (strlen($form_data['message']) > 2000) {
            $errors[] = 'Message cannot exceed 2000 characters.';
        }

        // If validation passes, insert into database
        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO Contacts (name, email, subject, message, submitted_at) VALUES (?, ?, ?, ?, NOW())");
                $success = $stmt->execute([
                    $form_data['name'],
                    $form_data['email'],
                    $form_data['subject'],
                    $form_data['message']
                ]);

                if ($success) {
                    $success_message = 'Thank you for your message! We will get back to you within 24 hours.';
                    $form_data = ['name' => '', 'email' => '', 'subject' => '', 'message' => ''];
                } else {
                    $error_message = 'Sorry, there was an error sending your message. Please try again.';
                }
            } catch (PDOException $e) {
                error_log("Contact form error: " . $e->getMessage());
                $error_message = 'Sorry, there was an error processing your request. Please try again later.';
            }
        } else {
            $error_message = implode('<br>', $errors);
        }
    }
}

// Generate CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - FoodFusion</title>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/jevelin-theme.css">
    
    <style>
        /* Contact Page Specific Styles */
        body {
            padding-top: 80px;
        }

        /* Contact Page Specific Styles */

        /* Page Header */
        .page-header {
            background: linear-gradient(135deg, var(--bg-secondary) 0%, var(--white) 100%);
            padding: var(--space-16) 0 var(--space-12);
            text-align: center;
        }

        .page-title {
            font-family: 'Poppins', sans-serif;
            font-size: var(--text-5xl);
            font-weight: 700;
            margin-bottom: var(--space-4);
            background: linear-gradient(135deg, var(--text-primary) 0%, var(--accent-color) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .page-subtitle {
            font-size: var(--text-xl);
            color: var(--text-secondary);
            max-width: 600px;
            margin: 0 auto;
        }

        /* Contact Section */
        .contact-section {
            padding: var(--space-16) 0;
        }

        .contact-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 var(--space-8);
            display: grid;
            grid-template-columns: 1fr 1.2fr;
            gap: var(--space-16);
            align-items: start;
        }

        /* Contact Info */
        .contact-info {
            background: var(--bg-secondary);
            padding: var(--space-12);
            border-radius: var(--radius-2xl);
            height: fit-content;
        }

        .contact-info h3 {
            font-family: 'Poppins', sans-serif;
            font-size: var(--text-2xl);
            font-weight: 600;
            margin-bottom: var(--space-6);
            color: var(--text-primary);
        }

        .info-item {
            display: flex;
            align-items: flex-start;
            gap: var(--space-4);
            margin-bottom: var(--space-8);
        }

        .info-icon {
            width: 50px;
            height: 50px;
            background: var(--accent-color);
            color: var(--white);
            border-radius: var(--radius-lg);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: var(--text-xl);
            flex-shrink: 0;
        }

        .info-content h4 {
            font-weight: 600;
            margin-bottom: var(--space-2);
            color: var(--text-primary);
        }

        .info-content p {
            color: var(--text-secondary);
            line-height: 1.5;
        }

        .social-links {
            display: flex;
            gap: var(--space-4);
            margin-top: var(--space-8);
        }

        .social-link {
            width: 45px;
            height: 45px;
            border-radius: var(--radius-full);
            background: var(--accent-color);
            color: var(--white);
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: var(--transition-fast);
            font-size: var(--text-lg);
        }

        .social-link:hover {
            background: var(--accent-dark);
            transform: translateY(-3px);
        }

        /* Contact Form */
        .contact-form {
            background: var(--white);
            padding: var(--space-12);
            border-radius: var(--radius-2xl);
            box-shadow: var(--shadow-medium);
        }

        .form-title {
            font-family: 'Poppins', sans-serif;
            font-size: var(--text-3xl);
            font-weight: 600;
            margin-bottom: var(--space-2);
            color: var(--text-primary);
        }

        .form-subtitle {
            color: var(--text-secondary);
            margin-bottom: var(--space-8);
            line-height: 1.5;
        }

        .form-group {
            margin-bottom: var(--space-6);
        }

        .form-label {
            display: block;
            margin-bottom: var(--space-2);
            font-weight: 500;
            color: var(--text-primary);
        }

        .form-control {
            width: 100%;
            padding: var(--space-4);
            border: 2px solid var(--border-light);
            border-radius: var(--radius-md);
            font-size: var(--text-base);
            font-family: inherit;
            transition: var(--transition-fast);
            resize: vertical;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(255, 112, 67, 0.1);
        }

        .form-control.error {
            border-color: #F44336;
        }

        .form-control.success {
            border-color: #4CAF50;
        }

        textarea.form-control {
            min-height: 120px;
            resize: vertical;
        }

        .char-counter {
            text-align: right;
            font-size: var(--text-xs);
            color: var(--text-secondary);
            margin-top: var(--space-1);
        }

        .char-counter.warning {
            color: #FF9800;
        }

        .char-counter.error {
            color: #F44336;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: var(--space-4);
        }

        .alert {
            padding: var(--space-4) var(--space-6);
            border-radius: var(--radius-md);
            margin-bottom: var(--space-8);
            font-weight: 500;
            position: relative;
            border-left: 4px solid;
        }

        .alert-success {
            background: #E8F5E8;
            color: #2E7D32;
            border-color: #4CAF50;
        }

        .alert-error {
            background: #FFEBEE;
            color: #C62828;
            border-color: #F44336;
        }

        .alert-icon {
            margin-right: var(--space-2);
        }

        .faq-section {
            background: var(--bg-secondary);
            padding: var(--space-16) 0;
        }

        .faq-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 0 var(--space-8);
        }

        .faq-title {
            font-family: 'Poppins', sans-serif;
            font-size: var(--text-4xl);
            font-weight: 600;
            text-align: center;
            margin-bottom: var(--space-12);
            color: var(--text-primary);
        }

        .faq-item {
            background: var(--white);
            border-radius: var(--radius-lg);
            margin-bottom: var(--space-4);
            overflow: hidden;
            box-shadow: var(--shadow-medium);
        }

        .faq-question {
            width: 100%;
            padding: var(--space-6);
            background: none;
            border: none;
            text-align: left;
            cursor: pointer;
            font-size: var(--text-base);
            font-weight: 600;
            color: var(--text-primary);
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: var(--transition-fast);
        }

        .faq-question:hover {
            background: var(--bg-secondary);
        }

        .faq-answer {
            padding: 0 var(--space-6);
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
        }

        .faq-answer.active {
            max-height: 200px;
            padding: 0 var(--space-6) var(--space-6);
        }

        .faq-answer p {
            color: var(--text-secondary);
            line-height: 1.6;
        }

        .faq-icon {
            transition: var(--transition-fast);
        }

        .faq-icon.rotate {
            transform: rotate(180deg);
        }

        .footer {
            background: var(--text-primary);
            color: var(--white);
            padding: var(--space-12) 0 var(--space-8);
        }

        .footer-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 var(--space-8);
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: var(--space-8);
        }

        .footer-section h3 {
            font-family: 'Poppins', sans-serif;
            font-size: var(--text-xl);
            font-weight: 600;
            margin-bottom: var(--space-4);
        }

        .footer-links {
            list-style: none;
        }

        .footer-links li {
            margin-bottom: var(--space-2);
        }

        .footer-links a {
            color: #ccc;
            text-decoration: none;
            transition: var(--transition-fast);
        }

        .footer-links a:hover {
            color: var(--accent-color);
        }

        .social-links {
            display: flex;
            gap: var(--space-4);
            margin-top: var(--space-4);
        }

        .social-link {
            width: 40px;
            height: 40px;
            border-radius: var(--radius-full);
            background: var(--accent-color);
            color: var(--white);
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: var(--transition-fast);
        }

        .social-link:hover {
            background: var(--accent-dark);
            transform: translateY(-2px);
        }

        .footer-bottom {
            border-top: 1px solid #333;
            margin-top: var(--space-8);
            padding-top: var(--space-8);
            text-align: center;
            color: #ccc;
        }

        .cookie-banner {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: var(--text-primary);
            color: var(--white);
            padding: var(--space-4) var(--space-8);
            z-index: 1001;
            display: none;
        }

        .cookie-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: var(--space-8);
        }

        .cookie-text {
            flex: 1;
        }

        .cookie-buttons {
            display: flex;
            gap: var(--space-4);
        }

        @media (max-width: 768px) {
            .page-title {
                font-size: var(--text-4xl);
            }
            .contact-container {
                grid-template-columns: 1fr;
                gap: var(--space-8);
            }
            .contact-info, .contact-form {
                padding: var(--space-8);
            }
            .form-row {
                grid-template-columns: 1fr;
            }
            .info-item {
                flex-direction: column;
                text-align: center;
            }
        }

        @media (max-width: 480px) {
            .contact-info, .contact-form {
                padding: var(--space-6);
                margin: 0 var(--space-4);
            }
            .faq-container {
                padding: 0 var(--space-4);
            }
        }
    </style>
</head>
<body>
    <?php require_once 'includes/header.php'; ?>

    <!-- Page Header -->
    <header class="page-header">
        <div class="container">
            <h1 class="page-title">Contact Us</h1>
            <p class="page-subtitle">We'd love to hear from you! Send us a message and we'll get back to you as soon as possible.</p>
        </div>
    </header>

    <!-- Contact Section -->
    <section class="contact-section">
        <div class="container">
            <!-- Contact Information -->
            <div class="contact-info">
                <h3>Get in Touch</h3>
                
                <div class="info-item">
                    <div class="info-icon">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <div class="info-content">
                        <h4>Visit Us</h4>
                        <p>123 Culinary Street<br>Food District, Singapore 123456</p>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-icon">
                        <i class="fas fa-phone"></i>
                    </div>
                    <div class="info-content">
                        <h4>Call Us</h4>
                        <p>+65 6123 4567<br>Mon-Fri: 9AM-6PM SGT</p>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div class="info-content">
                        <h4>Email Us</h4>
                        <p>hello@foodfusion.com<br>support@foodfusion.com</p>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="info-content">
                        <h4>Response Time</h4>
                        <p>We typically respond within 24 hours during business days</p>
                    </div>
                </div>

                <div class="social-links">
                    <a href="#" class="social-link" title="Facebook">
                        <i class="fab fa-facebook-f"></i>
                    </a>
                    <a href="#" class="social-link" title="Instagram">
                        <i class="fab fa-instagram"></i>
                    </a>
                    <a href="#" class="social-link" title="Twitter">
                        <i class="fab fa-twitter"></i>
                    </a>
                    <a href="#" class="social-link" title="YouTube">
                        <i class="fab fa-youtube"></i>
                    </a>
                </div>
            </div>

            <!-- Contact Form -->
            <div class="contact-form">
                <h3 class="form-title">Send us a Message</h3>
                <p class="form-subtitle">Have a question, suggestion, or just want to say hello? We're here to help!</p>

                <?php if (!empty($success_message)): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle alert-icon"></i>
                        <?php echo $success_message; ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($error_message)): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle alert-icon"></i>
                        <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="contact.php" id="contact-form" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="name" class="form-label">Full Name *</label>
                            <input type="text" id="name" name="name" class="form-control" 
                                   value="<?php echo htmlspecialchars($form_data['name']); ?>" 
                                   required maxlength="100" placeholder="Enter your full name">
                            <div class="error-message" id="name-error"></div>
                        </div>

                        <div class="form-group">
                            <label for="email" class="form-label">Email Address *</label>
                            <input type="email" id="email" name="email" class="form-control" 
                                   value="<?php echo htmlspecialchars($form_data['email']); ?>" 
                                   required maxlength="100" placeholder="your@email.com">
                            <div class="error-message" id="email-error"></div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="subject" class="form-label">Subject *</label>
                        <input type="text" id="subject" name="subject" class="form-control" 
                               value="<?php echo htmlspecialchars($form_data['subject']); ?>" 
                               required maxlength="150" placeholder="What is this regarding?">
                        <div class="char-counter">
                            <span id="subject-counter">0</span>/150 characters
                        </div>
                        <div class="error-message" id="subject-error"></div>
                    </div>

                    <div class="form-group">
                        <label for="message" class="form-label">Message *</label>
                        <textarea id="message" name="message" class="form-control" 
                                  required maxlength="2000" rows="6" 
                                  placeholder="Tell us how we can help you..."><?php echo htmlspecialchars($form_data['message']); ?></textarea>
                        <div class="char-counter">
                            <span id="message-counter">0</span>/2000 characters
                        </div>
                        <div class="error-message" id="message-error"></div>
                    </div>

                    <button type="submit" class="btn btn-primary" id="submit-btn">
                        <i class="fas fa-paper-plane"></i> Send Message
                    </button>
                </form>
            </div>
        </div>
    </section>

    <!-- FAQ Section -->
    <section class="faq-section">
        <div class="container">
            <h2 class="faq-title">Frequently Asked Questions</h2>
            
            <div class="faq-item">
                <button class="faq-question" onclick="toggleFAQ(this)">
                    How can I submit my own recipes?
                    <i class="fas fa-chevron-down faq-icon"></i>
                </button>
                <div class="faq-answer">
                    <p>Simply create a free account and navigate to the Community Cookbook section. Click "Share Recipe" to submit your culinary creations with our community.</p>
                </div>
            </div>

            <div class="faq-item">
                <button class="faq-question" onclick="toggleFAQ(this)">
                    Are cooking classes available for beginners?
                    <i class="fas fa-chevron-down faq-icon"></i>
                </button>
                <div class="faq-answer">
                    <p>Absolutely! We offer cooking classes for all skill levels. Check our Events section for upcoming beginner-friendly workshops and masterclasses.</p>
                </div>
            </div>

            <div class="faq-item">
                <button class="faq-question" onclick="toggleFAQ(this)">
                    Can I request specific recipes or cooking tips?
                    <i class="fas fa-chevron-down faq-icon"></i>
                </button>
                <div class="faq-answer">
                    <p>Yes! Use the contact form above to request specific recipes or cooking techniques. Our community of chefs and food enthusiasts love sharing their knowledge.</p>
                </div>
            </div>

            <div class="faq-item">
                <button class="faq-question" onclick="toggleFAQ(this)">
                    How do I report technical issues with the website?
                    <i class="fas fa-chevron-down faq-icon"></i>
                </button>
                <div class="faq-answer">
                    <p>Please use the contact form with "Technical Issue" in the subject line. Include details about what browser you're using and what specific problem you encountered.</p>
                </div>
            </div>

            <div class="faq-item">
                <button class="faq-question" onclick="toggleFAQ(this)">
                    Do you offer private cooking sessions?
                    <i class="fas fa-chevron-down faq-icon"></i>
                </button>
                <div class="faq-answer">
                    <p>Yes, we offer private cooking sessions for groups and individuals. Please contact us with your requirements, and we'll customize a session for you.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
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
                    <button class="btn btn-primary" onclick="showSignupModal()">Subscribe Now</button>
                </div>
            </div>
        </div>

        <div class="footer-bottom">
            <p>&copy; <span id="current-year">2024</span> FoodFusion. All rights reserved. Made with <i class="fas fa-heart" style="color: var(--accent-color);"></i> for food lovers.</p>
        </div>
    </footer>

    <!-- Cookie Banner -->
    <div class="cookie-banner" id="cookie-banner">
        <div class="cookie-content">
            <div class="cookie-text">
                <p>We use cookies to enhance your browsing experience and provide personalized content. By continuing to use our site, you consent to our use of cookies.</p>
            </div>
            <div class="cookie-buttons">
                <a href="cookies.php" class="btn btn-outline">Learn More</a>
                <button class="btn btn-primary" onclick="acceptCookies()">Accept All</button>
            </div>
        </div>
    </div>

    <script>
        // Cookie Banner Functionality
        document.addEventListener('DOMContentLoaded', function() {
            if (!localStorage.getItem('cookiesAccepted')) {
                document.getElementById('cookie-banner').style.display = 'block';
            }
        });

        function acceptCookies() {
            localStorage.setItem('cookiesAccepted', 'true');
            document.getElementById('cookie-banner').style.display = 'none';
        }

        // Profile Dropdown
        function toggleProfileDropdown() {
            document.getElementById('profile-dropdown').classList.toggle('show');
        }

        // Close dropdown when clicking outside
        window.addEventListener('click', function(e) {
            if (!e.target.closest('.profile-dropdown')) {
                const dropdown = document.getElementById('profile-dropdown');
                if (dropdown) {
                    dropdown.classList.remove('show');
                }
            }
        });

        // Mobile Menu Toggle
        function toggleMobileMenu() {
            const navMenu = document.querySelector('.nav-menu');
            navMenu.classList.toggle('active');
        }

        // FAQ Toggle
        function toggleFAQ(button) {
            const answer = button.nextElementSibling;
            const icon = button.querySelector('.faq-icon');
            answer.classList.toggle('active');
            icon.classList.toggle('rotate');
        }

        // Character Counters
        document.addEventListener('DOMContentLoaded', function() {
            const subjectInput = document.getElementById('subject');
            const messageInput = document.getElementById('message');

            if (subjectInput) {
                subjectInput.addEventListener('input', function() {
                    const counter = document.getElementById('subject-counter');
                    counter.textContent = this.value.length;
                    updateCounterColor(counter, this.value.length, 150);
                });
                // Initialize counter
                subjectInput.dispatchEvent(new Event('input'));
            }

            if (messageInput) {
                messageInput.addEventListener('input', function() {
                    const counter = document.getElementById('message-counter');
                    counter.textContent = this.value.length;
                    updateCounterColor(counter, this.value.length, 2000);
                });
                // Initialize counter
                messageInput.dispatchEvent(new Event('input'));
            }

            function updateCounterColor(counter, length, max) {
                if (length > max * 0.9) {
                    counter.parentElement.classList.add('warning');
                } else {
                    counter.parentElement.classList.remove('warning');
                }
                if (length > max) {
                    counter.parentElement.classList.add('error');
                } else {
                    counter.parentElement.classList.remove('error');
                }
            }
        });

        // Client-side Form Validation
        const form = document.getElementById('contact-form');
        if (form) {
            form.addEventListener('submit', function(e) {
                let isValid = true;

                // Name validation
                const name = document.getElementById('name');
                if (name.value.trim() === '') {
                    showError('name', 'Name is required');
                    isValid = false;
                } else if (name.value.length < 2) {
                    showError('name', 'Name must be at least 2 characters');
                    isValid = false;
                } else {
                    clearError('name');
                }

                // Email validation
                const email = document.getElementById('email');
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (email.value.trim() === '') {
                    showError('email', 'Email is required');
                    isValid = false;
                } else if (!emailRegex.test(email.value)) {
                    showError('email', 'Invalid email format');
                    isValid = false;
                } else {
                    clearError('email');
                }

                // Subject validation
                const subject = document.getElementById('subject');
                if (subject.value.trim() === '') {
                    showError('subject', 'Subject is required');
                    isValid = false;
                } else if (subject.value.length < 5) {
                    showError('subject', 'Subject must be at least 5 characters');
                    isValid = false;
                } else {
                    clearError('subject');
                }

                // Message validation
                const message = document.getElementById('message');
                if (message.value.trim() === '') {
                    showError('message', 'Message is required');
                    isValid = false;
                } else if (message.value.length < 10) {
                    showError('message', 'Message must be at least 10 characters');
                    isValid = false;
                } else {
                    clearError('message');
                }

                if (!isValid) {
                    e.preventDefault();
                } else {
                    const submitBtn = document.getElementById('submit-btn');
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
                }
            });
        }

        function showError(fieldId, message) {
            const field = document.getElementById(fieldId);
            const errorDiv = document.getElementById(fieldId + '-error');
            field.classList.add('error');
            errorDiv.textContent = message;
            errorDiv.style.color = 'var(--error-color)';
            errorDiv.style.fontSize = '0.85rem';
            errorDiv.style.marginTop = '0.25rem';
        }

        function clearError(fieldId) {
            const field = document.getElementById(fieldId);
            const errorDiv = document.getElementById(fieldId + '-error');
            field.classList.remove('error');
            errorDiv.textContent = '';
        }

        // Add scroll effect to navbar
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

        // Dynamic year in footer
        document.addEventListener('DOMContentLoaded', function() {
            const currentYear = new Date().getFullYear();
            const yearSpan = document.getElementById('current-year');
            if (yearSpan) {
                yearSpan.textContent = currentYear;
            }
        });
    </script>
</body>
</html>