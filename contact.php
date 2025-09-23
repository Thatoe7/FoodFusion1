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
    <link rel="stylesheet" href="assets/css/header.css">
    
    <style>
        :root {
            --primary-bg: #FFFFFF;
            --primary-text: #212121;
            --secondary-text: #6E6E6E;
            --accent-color: #FF7043;
            --hover-color: #FFA270;
            --divider-color: #E0E0E0;
            --card-shadow: rgba(0, 0, 0, 0.05);
            --transition: all 0.3s ease;
            --success-color: #4CAF50;
            --error-color: #F44336;
            --warning-color: #FF9800;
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
            padding-top: 80px;
        }

        /* Navigation */
        .navbar {
            position: fixed;
            top: 0;
            width: 100%;
            background: var(--primary-bg);
            box-shadow: 0 2px 20px var(--card-shadow);
            z-index: 1000;
            padding: 1rem 0;
        }

        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 2rem;
        }

        .logo {
            font-family: 'Poppins', sans-serif;
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--accent-color);
            text-decoration: none;
        }

        .nav-menu {
            display: flex;
            list-style: none;
            gap: 2rem;
        }

        .nav-link {
            text-decoration: none;
            color: var(--primary-text);
            font-weight: 500;
            transition: var(--transition);
            position: relative;
        }

        .nav-link:hover, .nav-link.active {
            color: var(--accent-color);
        }

        .nav-link.active::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            right: 0;
            height: 2px;
            background: var(--accent-color);
        }

        .auth-buttons {
            display: flex;
            gap: 1rem;
        }

        .profile-dropdown {
            position: relative;
            display: inline-block;
        }

        .profile-button {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: none;
            border: 2px solid var(--divider-color);
            border-radius: 8px;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            color: var(--primary-text);
        }

        .profile-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: var(--accent-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .dropdown-content {
            display: none;
            position: absolute;
            right: 0;
            background-color: white;
            min-width: 200px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            border-radius: 8px;
            z-index: 1001;
            border: 1px solid var(--divider-color);
            padding: 0.5rem 0;
        }

        .dropdown-content.show {
            display: block;
        }

        .dropdown-item {
            display: block;
            padding: 0.75rem 1rem;
            text-decoration: none;
            color: var(--primary-text);
            transition: var(--transition);
            border: none;
            background: none;
            width: 100%;
            text-align: left;
            cursor: pointer;
        }

        .dropdown-item:hover {
            background-color: #f8f9fa;
            color: var(--accent-color);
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

        /* Mobile Menu Toggle */
        .menu-toggle {
            display: none;
            font-size: 1.5rem;
            background: none;
            border: none;
            cursor: pointer;
            color: var(--primary-text);
        }

        /* Page Header */
        .page-header {
            background: linear-gradient(135deg, #f8f9fa 0%, #fff 100%);
            padding: 4rem 0 3rem;
            text-align: center;
        }

        .page-title {
            font-family: 'Poppins', sans-serif;
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, var(--primary-text) 0%, var(--accent-color) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .page-subtitle {
            font-size: 1.2rem;
            color: var(--secondary-text);
            max-width: 600px;
            margin: 0 auto;
        }

        /* Contact Section */
        .contact-section {
            padding: 4rem 0;
        }

        .contact-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
            display: grid;
            grid-template-columns: 1fr 1.2fr;
            gap: 4rem;
            align-items: start;
        }

        /* Contact Info */
        .contact-info {
            background: #f8f9fa;
            padding: 3rem;
            border-radius: 16px;
            height: fit-content;
        }

        .contact-info h3 {
            font-family: 'Poppins', sans-serif;
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
            color: var(--primary-text);
        }

        .info-item {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .info-icon {
            width: 50px;
            height: 50px;
            background: var(--accent-color);
            color: white;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        .info-content h4 {
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--primary-text);
        }

        .info-content p {
            color: var(--secondary-text);
            line-height: 1.5;
        }

        .social-links {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }

        .social-link {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: var(--accent-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: var(--transition);
            font-size: 1.1rem;
        }

        .social-link:hover {
            background: var(--hover-color);
            transform: translateY(-3px);
        }

        /* Contact Form */
        .contact-form {
            background: white;
            padding: 3rem;
            border-radius: 16px;
            box-shadow: 0 8px 30px var(--card-shadow);
        }

        .form-title {
            font-family: 'Poppins', sans-serif;
            font-size: 1.8rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--primary-text);
        }

        .form-subtitle {
            color: var(--secondary-text);
            margin-bottom: 2rem;
            line-height: 1.5;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--primary-text);
        }

        .form-control {
            width: 100%;
            padding: 1rem;
            border: 2px solid var(--divider-color);
            border-radius: 8px;
            font-size: 1rem;
            font-family: inherit;
            transition: var(--transition);
            resize: vertical;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(255, 112, 67, 0.1);
        }

        .form-control.error {
            border-color: var(--error-color);
        }

        .form-control.success {
            border-color: var(--success-color);
        }

        textarea.form-control {
            min-height: 120px;
            resize: vertical;
        }

        .char-counter {
            text-align: right;
            font-size: 0.8rem;
            color: var(--secondary-text);
            margin-top: 0.25rem;
        }

        .char-counter.warning {
            color: var(--warning-color);
        }

        .char-counter.error {
            color: var(--error-color);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .alert {
            padding: 1rem 1.5rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            font-weight: 500;
            position: relative;
            border-left: 4px solid;
        }

        .alert-success {
            background: #E8F5E8;
            color: #2E7D32;
            border-color: var(--success-color);
        }

        .alert-error {
            background: #FFEBEE;
            color: #C62828;
            border-color: var(--error-color);
        }

        .alert-icon {
            margin-right: 0.5rem;
        }

        .faq-section {
            background: #f8f9fa;
            padding: 4rem 0;
        }

        .faq-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 0 2rem;
        }

        .faq-title {
            font-family: 'Poppins', sans-serif;
            font-size: 2rem;
            font-weight: 600;
            text-align: center;
            margin-bottom: 3rem;
            color: var(--primary-text);
        }

        .faq-item {
            background: white;
            border-radius: 12px;
            margin-bottom: 1rem;
            overflow: hidden;
            box-shadow: 0 4px 20px var(--card-shadow);
        }

        .faq-question {
            width: 100%;
            padding: 1.5rem;
            background: none;
            border: none;
            text-align: left;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            color: var(--primary-text);
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: var(--transition);
        }

        .faq-question:hover {
            background: #f8f9fa;
        }

        .faq-answer {
            padding: 0 1.5rem;
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
        }

        .faq-answer.active {
            max-height: 200px;
            padding: 0 1.5rem 1.5rem;
        }

        .faq-answer p {
            color: var(--secondary-text);
            line-height: 1.6;
        }

        .faq-icon {
            transition: var(--transition);
        }

        .faq-icon.rotate {
            transform: rotate(180deg);
        }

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

        .cookie-banner {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: var(--primary-text);
            color: white;
            padding: 1rem 2rem;
            z-index: 1001;
            display: none;
        }

        .cookie-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 2rem;
        }

        .cookie-text {
            flex: 1;
        }

        .cookie-buttons {
            display: flex;
            gap: 1rem;
        }

        @media (max-width: 768px) {
            .menu-toggle {
                display: block;
            }
            .nav-menu {
                display: none;
            }
            .nav-menu.active {
                display: flex;
                flex-direction: column;
                position: absolute;
                top: 100%;
                left: 0;
                right: 0;
                background: var(--primary-bg);
                padding: 1rem;
                box-shadow: 0 4px 10px var(--card-shadow);
            }
            .page-title {
                font-size: 2rem;
            }
            .contact-container {
                grid-template-columns: 1fr;
                gap: 2rem;
            }
            .contact-info, .contact-form {
                padding: 2rem;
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
                padding: 1.5rem;
                margin: 0 1rem;
            }
            .faq-container {
                padding: 0 1rem;
            }
        }
    </style>
</head>
<body>
    <?php require_once 'includes/header.php'; ?>

    <!-- Page Header -->
    <header class="page-header">
        <div style="max-width: 1200px; margin: 0 auto; padding: 0 2rem;">
            <h1 class="page-title">Contact Us</h1>
            <p class="page-subtitle">We'd love to hear from you! Send us a message and we'll get back to you as soon as possible.</p>
        </div>
    </header>

    <!-- Contact Section -->
    <section class="contact-section">
        <div class="contact-container">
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
        <div class="faq-container">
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