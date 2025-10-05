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
            --primary: #1C1C1C;
            --secondary: #2d2d2d;
            --light: #f5f6fa;
            --dark: #1a1d29;
            --gray: #6b7280;
            --accent: #6C5CE7;
            --accent-light: #A29BFE;
            --card-radius: 15px;
            --transition: all 0.3s ease;
            --success-color: #55da5cff;
            --error-color: #ff4757;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: var(--light);
            line-height: 1.6;
            overflow-x: hidden;
            padding-top: 80px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .btn {
            padding: 12px 28px;
            border-radius: 50px;
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
            cursor: pointer;
            display: inline-block;
            text-align: center;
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

        /* Hero Section */
        .contact-hero {
            padding: 100px 0 60px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .contact-hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                linear-gradient(rgba(0,0,0,0.7), rgba(0,0,0,0.7)), 
                url('https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?q=80&w=2070&auto=format&fit=crop') no-repeat center center;
            background-size: cover;
            background-attachment: fixed;
            z-index: -1;
        }

        .contact-hero h1 {
            font-family: 'Poppins', sans-serif;
            font-size: 3.2rem;
            font-weight: 700;
            margin-bottom: 1rem;
            text-shadow: 0 2px 8px rgba(0,0,0,0.5);
        }

        .contact-hero p {
            font-size: 1.35rem;
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 1.5rem;
            max-width: 700px;
            margin-left: auto;
            margin-right: auto;
            text-shadow: 0 1px 3px rgba(0,0,0,0.5);
        }

        /* Contact Section */
        .contact-section {
            padding: 80px 0;
        }

        .contact-container {
            display: grid;
            grid-template-columns: 1fr 1.2fr;
            gap: 3rem;
            align-items: start;
        }

        /* Contact Info Cards */
        .contact-info {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .info-card {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: var(--card-radius);
            padding: 2rem;
            transition: var(--transition);
        }

        .info-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.2);
        }

        .info-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .info-icon {
            width: 60px;
            height: 60px;
            background: var(--accent);
            color: white;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .info-title {
            font-family: 'Poppins', sans-serif;
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 0.25rem;
        }

        .info-subtitle {
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.95rem;
        }

        .info-content p {
            color: rgba(255, 255, 255, 0.8);
            line-height: 1.6;
            margin-bottom: 1rem;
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
            background: rgba(255, 255, 255, 0.1);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: var(--transition);
            font-size: 1.1rem;
        }

        .social-link:hover {
            background: var(--accent);
            transform: translateY(-3px);
        }

        /* Contact Form */
        .contact-form-card {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: var(--card-radius);
            padding: 2.5rem;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
        }

        .form-title {
            font-family: 'Poppins', sans-serif;
            font-size: 1.8rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .form-subtitle {
            color: rgba(255, 255, 255, 0.7);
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
            color: var(--light);
        }

        .form-control {
            width: 100%;
            padding: 1rem 1.5rem;
            border: 2px solid rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            font-size: 1rem;
            font-family: inherit;
            transition: var(--transition);
            resize: vertical;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            color: var(--light);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--accent);
            background: rgba(255, 255, 255, 0.15);
        }

        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.5);
        }

        .form-control.error {
            border-color: var(--error-color);
        }

        .form-control.success {
            border-color: var(--success-color);
        }

        textarea.form-control {
            min-height: 150px;
            resize: vertical;
        }

        .char-counter {
            text-align: right;
            font-size: 0.8rem;
            color: rgba(255, 255, 255, 0.6);
            margin-top: 0.25rem;
        }

        .char-counter.warning {
            color: #ffa502;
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
            border-radius: 12px;
            margin-bottom: 2rem;
            font-weight: 500;
            position: relative;
            border-left: 4px solid;
        }

        .alert-success {
            background: rgba(85, 218, 92, 0.15);
            color: var(--success-color);
            border-color: var(--success-color);
        }

        .alert-error {
            background: rgba(255, 71, 87, 0.15);
            color: var(--error-color);
            border-color: var(--error-color);
        }

        .alert-icon {
            margin-right: 0.5rem;
        }

        /* FAQ Section */
        .faq-section {
            padding: 80px 0;
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            margin: 40px 0;
        }

        .faq-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 0 2rem;
        }

        .section-header {
            text-align: center;
            margin-bottom: 3rem;
        }

        .section-header h2 {
            font-family: 'Poppins', sans-serif;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            position: relative;
            display: inline-block;
        }

        .section-header h2::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 4px;
            background: var(--accent);
            border-radius: 2px;
        }

        .section-header p {
            color: rgba(255, 255, 255, 0.7);
            font-size: 1.1rem;
        }

        .faq-item {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: var(--card-radius);
            margin-bottom: 1rem;
            overflow: hidden;
            transition: var(--transition);
        }

        .faq-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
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
            color: var(--light);
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: var(--transition);
        }

        .faq-question:hover {
            background: rgba(255, 255, 255, 0.05);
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
            color: rgba(255, 255, 255, 0.8);
            line-height: 1.6;
        }

        .faq-icon {
            transition: var(--transition);
        }

        .faq-icon.rotate {
            transform: rotate(180deg);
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
            .contact-container {
                grid-template-columns: 1fr;
                gap: 2rem;
            }

            .contact-hero h1 {
                font-size: 2.8rem;
            }

            .contact-hero p {
                font-size: 1.1rem;
            }
        }

        @media (max-width: 768px) {
            .contact-hero {
                padding: 80px 0 40px;
            }

            .contact-hero h1 {
                font-size: 2.4rem;
            }

            .contact-section {
                padding: 60px 0;
            }

            .contact-form-card {
                padding: 2rem;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .info-header {
                flex-direction: column;
                text-align: center;
            }

            .footer-links {
                flex-direction: column;
                gap: 15px;
            }

            .cookie-content {
                flex-direction: column;
                text-align: center;
            }
        }

        @media (max-width: 576px) {
            .contact-hero h1 {
                font-size: 2rem;
            }

            .section-header h2 {
                font-size: 1.8rem;
            }

            .contact-form-card {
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

    <!-- Hero Section -->
    <section class="contact-hero" aria-labelledby="contact-title">
        <div class="container">
            <h1 id="contact-title" class="animate-fade">Contact Us</h1>
            <p class="animate-fade delay-1">We'd love to hear from you! Send us a message and we'll get back to you as soon as possible.</p>
        </div>
    </section>

    <!-- Contact Section -->
    <section class="contact-section">
        <div class="container">
            <div class="contact-container">
                <!-- Contact Information -->
                <div class="contact-info">
                    <div class="info-card animate-fade">
                        <div class="info-header">
                            <div class="info-icon">
                                <i class="fas fa-map-marker-alt"></i>
                            </div>
                            <div>
                                <h3 class="info-title">Visit Us</h3>
                                <p class="info-subtitle">Our headquarters</p>
                            </div>
                        </div>
                        <div class="info-content">
                            <p>123 Culinary Street<br>Food District, Singapore 123456</p>
                        </div>
                    </div>

                    <div class="info-card animate-fade delay-1">
                        <div class="info-header">
                            <div class="info-icon">
                                <i class="fas fa-phone"></i>
                            </div>
                            <div>
                                <h3 class="info-title">Call Us</h3>
                                <p class="info-subtitle">Mon-Fri: 9AM-6PM SGT</p>
                            </div>
                        </div>
                        <div class="info-content">
                            <p>+65 6123 4567<br>+65 6234 5678</p>
                        </div>
                    </div>

                    <div class="info-card animate-fade delay-2">
                        <div class="info-header">
                            <div class="info-icon">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <div>
                                <h3 class="info-title">Email Us</h3>
                                <p class="info-subtitle">Quick responses</p>
                            </div>
                        </div>
                        <div class="info-content">
                            <p>hello@foodfusion.com<br>support@foodfusion.com</p>
                        </div>
                    </div>

                    <div class="info-card animate-fade delay-3">
                        <div class="info-header">
                            <div class="info-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div>
                                <h3 class="info-title">Response Time</h3>
                                <p class="info-subtitle">We're here to help</p>
                            </div>
                        </div>
                        <div class="info-content">
                            <p>We typically respond within 24 hours during business days. For urgent matters, please call us directly.</p>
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
                </div>

                <!-- Contact Form -->
                <div class="contact-form-card animate-fade delay-4">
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

                        <button type="submit" class="btn btn-primary" id="submit-btn" style="width: 100%;">
                            <i class="fas fa-paper-plane"></i> Send Message
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- FAQ Section -->
    <section class="faq-section">
        <div class="container">
            <div class="section-header">
                <h2>Frequently Asked Questions</h2>
                <p>Quick answers to common questions about FoodFusion</p>
            </div>
            
            <div class="faq-container">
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
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container text-center">
            <div class="social-icons">
                <a href="#" class="text-white"><i class="fab fa-instagram"></i></a>
                <a href="#" class="text-white"><i class="fab fa-facebook-f"></i></a>
                <a href="#" class="text-white"><i class="fab fa-twitter"></i></a>
                <a href="#" class="text-white"><i class="fab fa-youtube"></i></a>
                <a href="#" class="text-white"><i class="fab fa-tiktok"></i></a>
            </div>
            <div class="footer-links">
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
        // Cookie Banner Functionality
        document.addEventListener('DOMContentLoaded', function() {
            if (!localStorage.getItem('cookiesAccepted')) {
                document.getElementById('cookie-banner').style.display = 'block';
            }
            
            // Initialize character counters
            initializeCounters();
        });

        function acceptCookies() {
            localStorage.setItem('cookiesAccepted', 'true');
            document.getElementById('cookie-banner').style.display = 'none';
        }

        // FAQ Toggle
        function toggleFAQ(button) {
            const answer = button.nextElementSibling;
            const icon = button.querySelector('.faq-icon');
            answer.classList.toggle('active');
            icon.classList.toggle('rotate');
        }

        // Character Counters
        function initializeCounters() {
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
                const parent = counter.parentElement;
                parent.classList.remove('warning', 'error');
                
                if (length > max * 0.9) {
                    parent.classList.add('warning');
                }
                if (length > max) {
                    parent.classList.add('error');
                }
            }
        }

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

        // Dynamic year in footer
        document.addEventListener('DOMContentLoaded', function() {
            const currentYear = new Date().getFullYear();
            const yearElements = document.querySelectorAll('.copyright');
            yearElements.forEach(el => {
                el.innerHTML = el.innerHTML.replace('2025', currentYear);
            });
        });
    </script>
</body>
</html>