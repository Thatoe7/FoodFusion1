<?php
require_once '../includes/db_connect.php';
require_once '../includes/session.php';
require_once 'password_utils.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: ../index.php');
    exit();
}

$errors = [];
$success = '';
$firstName = '';
$lastName = '';
$username = '';
$email = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!checkCSRFToken()) {
        $errors[] = 'Security token mismatch. Please try again.';
    } else {
        // Sanitize and validate input
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $agreeTerms = isset($_POST['agree_terms']);
        
        // Validation
        if (empty($firstName)) {
            $errors[] = 'First name is required.';
        } elseif (strlen($firstName) > 50) {
            $errors[] = 'First name cannot exceed 50 characters.';
        }
        
        if (empty($lastName)) {
            $errors[] = 'Last name is required.';
        } elseif (strlen($lastName) > 50) {
            $errors[] = 'Last name cannot exceed 50 characters.';
        }
        
        if (empty($username)) {
            $errors[] = 'Username is required.';
        } elseif (strlen($username) > 50) {
            $errors[] = 'Username cannot exceed 50 characters.';
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            $errors[] = 'Username can only contain letters, numbers, and underscores.';
        }

        if (empty($email)) {
            $errors[] = 'Email address is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        } elseif (strlen($email) > 100) {
            $errors[] = 'Email address cannot exceed 100 characters.';
        }
        
        if (empty($password)) {
            $errors[] = 'Password is required.';
        } else {
            $passwordErrors = PasswordUtils::validatePassword($password);
            $errors = array_merge($errors, $passwordErrors);
        }
        
        if ($password !== $confirmPassword) {
            $errors[] = 'Passwords do not match.';
        }
        
        if (!$agreeTerms) {
            $errors[] = 'You must agree to the Terms of Service and Privacy Policy.';
        }
        
        // Check if email or username already exists
        if (empty($errors)) {
            try {
                $pdo = getDB();
                $stmt = $pdo->prepare("SELECT user_id FROM Users WHERE email = ? OR username = ?");
                $stmt->execute([$email, $username]);
                if ($stmt->fetch()) {
                    $errors[] = 'An account with this email or username already exists.';
                }
            } catch (PDOException $e) {
                error_log("Database error during email/username check: " . $e->getMessage());
                $errors[] = 'A system error occurred. Please try again.';
            }
        }
        
        // Create account if no errors
        if (empty($errors)) {
            try {
                $pdo = getDB();
                $hashedPassword = PasswordUtils::hashPassword($password);
                
                $stmt = $pdo->prepare("
                    INSERT INTO Users (first_name, last_name, username, email, password_hash, role_id) 
                    VALUES (?, ?, ?, ?, ?, 1) -- Default role_id for 'user' is 1
                ");
                
                if ($stmt->execute([$firstName, $lastName, $username, $email, $hashedPassword])) {
                    $userId = $pdo->lastInsertId();
                    
                    // Auto-login the user
                    $userData = [
                        'user_id' => $userId,
                        'first_name' => $firstName,
                        'last_name' => $lastName,
                        'username' => $username,
                        'email' => $email,
                        'role_name' => 'user'
                    ];
                    
                    loginUser($userData);
                    
                    // Set session variable to show welcome message
                    $_SESSION['show_welcome'] = true;

                    // Redirect to welcome page or dashboard
                    header('Location: ../index.php');
                    exit();
                } else {
                    $errors[] = 'Registration failed. Please try again.';
                }
                
            } catch (PDOException $e) {
                error_log("Registration error: " . $e->getMessage());
                $errors[] = 'A system error occurred. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - FoodFusion</title>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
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
            --error-color: #E53E3E;
            --success-color: #38A169;
            --warning-color: #DD6B20;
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
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
        }

        .auth-container {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border-radius: var(--card-radius);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            width: 100%;
            max-width: 1000px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            min-height: 700px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .auth-visual {
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-light) 100%);
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-align: center;
            padding: 2rem;
        }

        .auth-visual::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="white" opacity="0.1"/><circle cx="75" cy="75" r="1" fill="white" opacity="0.1"/><circle cx="50" cy="10" r="0.5" fill="white" opacity="0.15"/><circle cx="10" cy="60" r="0.5" fill="white" opacity="0.15"/><circle cx="90" cy="40" r="0.5" fill="white" opacity="0.15"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>') repeat;
        }

        .visual-content {
            position: relative;
            z-index: 1;
        }

        .visual-icon {
            font-size: 4rem;
            margin-bottom: 1.5rem;
        }

        .visual-title {
            font-family: 'Poppins', sans-serif;
            font-size: 2rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .visual-subtitle {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        .auth-form {
            padding: 3rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
            max-height: 700px;
            overflow-y: auto;
        }

        .logo-link {
            display: inline-block;
            margin-bottom: 1.5rem;
            text-decoration: none;
        }

        .logo {
            font-family: 'Poppins', sans-serif;
            font-size: 1.8rem;
            font-weight: 700;
            background: linear-gradient(135deg, var(--light) 0%, var(--accent) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .form-title {
            font-family: 'Poppins', sans-serif;
            font-size: 2rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--light);
        }

        .form-subtitle {
            color: rgba(255, 255, 255, 0.7);
            margin-bottom: 1.5rem;
        }

        .error-list {
            background: rgba(229, 62, 62, 0.1);
            color: var(--error-color);
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            border: 1px solid rgba(229, 62, 62, 0.3);
            backdrop-filter: blur(5px);
        }

        .error-list ul {
            margin: 0;
            padding-left: 1.2rem;
        }

        .error-list li {
            margin-bottom: 0.3rem;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--light);
            font-weight: 500;
        }

        .form-input {
            width: 100%;
            padding: 1rem;
            border: 2px solid rgba(255, 255, 255, 0.2);
            border-radius: 10px;
            font-size: 1rem;
            transition: var(--transition);
            font-family: 'Inter', sans-serif;
            background: rgba(255, 255, 255, 0.1);
            color: var(--light);
        }

        .form-input:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(108, 92, 231, 0.2);
        }

        .form-input.error {
            border-color: var(--error-color);
        }

        .form-input.success {
            border-color: var(--success-color);
        }

        .password-group {
            position: relative;
        }

        .password-toggle {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: rgba(255, 255, 255, 0.7);
            cursor: pointer;
            font-size: 1.1rem;
        }

        .password-strength {
            margin-top: 0.5rem;
            display: none;
        }

        .password-strength.show {
            display: block;
        }

        .strength-bar {
            width: 100%;
            height: 6px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 3px;
            overflow: hidden;
            margin-bottom: 0.5rem;
        }

        .strength-fill {
            height: 100%;
            transition: all 0.3s ease;
            border-radius: 3px;
        }

        .strength-fill.very-weak {
            width: 20%;
            background: #E53E3E;
        }

        .strength-fill.weak {
            width: 40%;
            background: #DD6B20;
        }

        .strength-fill.good {
            width: 60%;
            background: #D69E2E;
        }

        .strength-fill.strong {
            width: 80%;
            background: #38A169;
        }

        .strength-fill.very-strong {
            width: 100%;
            background: #2F855A;
        }

        .strength-text {
            font-size: 0.85rem;
            color: rgba(255, 255, 255, 0.7);
        }

        .password-requirements {
            margin-top: 0.5rem;
            font-size: 0.85rem;
        }

        .requirement {
            display: flex;
            align-items: center;
            margin-bottom: 0.2rem;
            color: rgba(255, 255, 255, 0.7);
        }

        .requirement.met {
            color: var(--success-color);
        }

        .requirement i {
            margin-right: 0.5rem;
            font-size: 0.8rem;
        }

        .checkbox-group {
            display: flex;
            align-items: flex-start;
            gap: 0.7rem;
            margin-bottom: 2rem;
        }

        .checkbox {
            width: 18px;
            height: 18px;
            accent-color: var(--accent);
            margin-top: 0.2rem;
        }

        .checkbox-label {
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.9rem;
            line-height: 1.4;
        }

        .checkbox-label a {
            color: var(--accent);
            text-decoration: none;
        }

        .checkbox-label a:hover {
            text-decoration: underline;
        }

        .btn {
            padding: 1rem 2rem;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
            cursor: pointer;
            display: inline-block;
            text-align: center;
            font-size: 1rem;
            font-family: 'Inter', sans-serif;
        }

        .btn-primary {
            background: var(--accent);
            color: white;
            width: 100%;
            margin-bottom: 1.5rem;
        }

        .btn-primary:hover {
            background: var(--accent-light);
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(108, 92, 231, 0.3);
        }

        .btn-primary:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .divider {
            text-align: center;
            margin: 1.5rem 0;
            position: relative;
            color: rgba(255, 255, 255, 0.5);
        }

        .divider::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: rgba(255, 255, 255, 0.2);
        }

        .divider span {
            background: rgba(255, 255, 255, 0.05);
            padding: 0 1rem;
            backdrop-filter: blur(5px);
        }

        .signin-link {
            text-align: center;
            color: rgba(255, 255, 255, 0.7);
        }

        .signin-link a {
            color: var(--accent);
            text-decoration: none;
            font-weight: 600;
        }

        .signin-link a:hover {
            text-decoration: underline;
        }

        .loading {
            display: none;
        }

        .loading.active {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 2px solid transparent;
            border-top: 2px solid white;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-left: 0.5rem;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Mobile Responsiveness */
        @media (max-width: 768px) {
            .auth-container {
                grid-template-columns: 1fr;
                max-width: 500px;
            }

            .auth-visual {
                min-height: 200px;
                order: 2;
            }

            .auth-form {
                order: 1;
                max-height: none;
                overflow-y: visible;
            }

            .visual-title {
                font-size: 1.5rem;
            }

            .form-row {
                grid-template-columns: 1fr;
                gap: 0;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 1rem;
            }

            .auth-form {
                padding: 2rem 1.5rem;
            }

            .form-title {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <!-- Form Side -->
        <div class="auth-form">
            <a href="../index.php" class="logo-link">
                <div class="logo">FoodFusion</div>
            </a>

            <h1 class="form-title">Create Account</h1>
            <p class="form-subtitle">Join our culinary community and start sharing your recipes</p>

            <?php if (!empty($errors)): ?>
                <div class="error-list">
                    <i class="fas fa-exclamation-triangle"></i>
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" id="registerForm" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="first_name" class="form-label">First Name</label>
                        <input 
                            type="text" 
                            id="first_name" 
                            name="first_name" 
                            class="form-input"
                            value="<?php echo htmlspecialchars($firstName); ?>"
                            required
                            autocomplete="given-name"
                            maxlength="50"
                        >
                    </div>

                    <div class="form-group">
                        <label for="last_name" class="form-label">Last Name</label>
                        <input 
                            type="text" 
                            id="last_name" 
                            name="last_name" 
                            class="form-input"
                            value="<?php echo htmlspecialchars($lastName); ?>"
                            required
                            autocomplete="family-name"
                            maxlength="50"
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label for="username" class="form-label">Username</label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        class="form-input"
                        value="<?php echo htmlspecialchars($username); ?>"
                        required
                        autocomplete="username"
                        maxlength="50"
                    >
                </div>

                <div class="form-group">
                    <label for="email" class="form-label">Email Address</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        class="form-input"
                        value="<?php echo htmlspecialchars($email); ?>"
                        required
                        autocomplete="email"
                        maxlength="100"
                    >
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Password</label>
                    <div class="password-group">
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            class="form-input"
                            required
                            autocomplete="new-password"
                            maxlength="128"
                        >
                        <button type="button" class="password-toggle" onclick="togglePassword('password')">
                            <i class="fas fa-eye" id="password-icon"></i>
                        </button>
                    </div>
                    
                    <div class="password-strength" id="password-strength">
                        <div class="strength-bar">
                            <div class="strength-fill" id="strength-fill"></div>
                        </div>
                        <div class="strength-text" id="strength-text"></div>
                    </div>
                    
                    <div class="password-requirements" id="password-requirements" style="display: none;">
                        <div class="requirement" id="req-length">
                            <i class="fas fa-times"></i>
                            <span>At least 8 characters</span>
                        </div>
                        <div class="requirement" id="req-uppercase">
                            <i class="fas fa-times"></i>
                            <span>One uppercase letter</span>
                        </div>
                        <div class="requirement" id="req-lowercase">
                            <i class="fas fa-times"></i>
                            <span>One lowercase letter</span>
                        </div>
                        <div class="requirement" id="req-number">
                            <i class="fas fa-times"></i>
                            <span>One number</span>
                        </div>
                        <div class="requirement" id="req-special">
                            <i class="fas fa-times"></i>
                            <span>One special character</span>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirm_password" class="form-label">Confirm Password</label>
                    <div class="password-group">
                        <input 
                            type="password" 
                            id="confirm_password" 
                            name="confirm_password" 
                            class="form-input"
                            required
                            autocomplete="new-password"
                        >
                        <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')">
                            <i class="fas fa-eye" id="confirm_password-icon"></i>
                        </button>
                    </div>
                </div>

                <div class="checkbox-group">
                    <input type="checkbox" id="agree_terms" name="agree_terms" class="checkbox" required>
                    <label for="agree_terms" class="checkbox-label">
                        I agree to the <a href="../privacy.php" target="_blank">Terms of Service</a> and <a href="../privacy.php" target="_blank">Privacy Policy</a>
                    </label>
                </div>

                <button type="submit" class="btn btn-primary" id="submitBtn">
                    Create Account
                    <div class="loading" id="loading"></div>
                </button>
            </form>

            <div class="divider">
                <span>or</span>
            </div>

            <p class="signin-link">
                Already have an account? <a href="login.php">Sign in here</a>
            </p>
        </div>

        <!-- Visual Side -->
        <div class="auth-visual">
            <div class="visual-content">
                <div class="visual-icon">
                    <i class="fas fa-users"></i>
                </div>
                <h2 class="visual-title">Join Our Community</h2>
                <p class="visual-subtitle">Connect with fellow food enthusiasts and share your culinary creations</p>
            </div>
        </div>
    </div>
<script>
        // Password toggle functionality
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const icon = document.getElementById(fieldId + '-icon');
            
            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                field.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        // Password strength checker
        function checkPasswordStrength(password) {
            let score = 0;
            const checks = {
                length: password.length >= 8,
                uppercase: /[A-Z]/.test(password),
                lowercase: /[a-z]/.test(password),
                number: /[0-9]/.test(password),
                special: /[^a-zA-Z0-9]/.test(password)
            };
            
            Object.values(checks).forEach(check => {
                if (check) score += 20;
            });
            
            // Bonus for length
            if (password.length >= 12) score += 10;
            if (password.length >= 16) score += 10;
            
            return { score, checks };
        }

        // Update password strength display
        function updatePasswordStrength(password) {
            const { score, checks } = checkPasswordStrength(password);
            const strengthFill = document.getElementById('strength-fill');
            const strengthText = document.getElementById('strength-text');
            const strengthContainer = document.getElementById('password-strength');
            const requirements = document.getElementById('password-requirements');
            
            if (password.length === 0) {
                strengthContainer.classList.remove('show');
                requirements.style.display = 'none';
                return;
            }
            
            strengthContainer.classList.add('show');
            requirements.style.display = 'block';
            
            // Update strength bar
            let strengthClass, strengthTextValue;
            if (score < 30) {
                strengthClass = 'very-weak';
                strengthTextValue = 'Very Weak';
            } else if (score < 50) {
                strengthClass = 'weak';
                strengthTextValue = 'Weak';
            } else if (score < 70) {
                strengthClass = 'good';
                strengthTextValue = 'Good';
            } else if (score < 85) {
                strengthClass = 'strong';
                strengthTextValue = 'Strong';
            } else {
                strengthClass = 'very-strong';
                strengthTextValue = 'Very Strong';
            }
            
            strengthFill.className = `strength-fill ${strengthClass}`;
            strengthText.textContent = strengthTextValue;
            
            // Update requirements
            updateRequirement('req-length', checks.length);
            updateRequirement('req-uppercase', checks.uppercase);
            updateRequirement('req-lowercase', checks.lowercase);
            updateRequirement('req-number', checks.number);
            updateRequirement('req-special', checks.special);
        }

        function updateRequirement(id, met) {
            const req = document.getElementById(id);
            const icon = req.querySelector('i');
            
            if (met) {
                req.classList.add('met');
                icon.classList.remove('fa-times');
                icon.classList.add('fa-check');
            } else {
                req.classList.remove('met');
                icon.classList.remove('fa-check');
                icon.classList.add('fa-times');
            }
        }

        // Confirm password validation
        function validatePasswordMatch() {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const confirmField = document.getElementById('confirm_password');
            
            if (confirmPassword.length === 0) {
                confirmField.classList.remove('error', 'success');
                return;
            }
            
            if (password === confirmPassword) {
                confirmField.classList.remove('error');
                confirmField.classList.add('success');
            } else {
                confirmField.classList.remove('success');
                confirmField.classList.add('error');
            }
        }

        // Password input event listener
        document.getElementById('password').addEventListener('input', function() {
            updatePasswordStrength(this.value);
            validatePasswordMatch();
        });

        // Confirm password event listener
        document.getElementById('confirm_password').addEventListener('input', validatePasswordMatch);

        // Form validation functions
        function isValidEmail(email) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(email);
        }

        function validateName(name) {
            return name.trim().length > 0 && name.trim().length <= 50;
        }

        function validateEmail(email) {
            return email.trim().length > 0 && 
                   email.trim().length <= 100 && 
                   isValidEmail(email.trim());
        }

        // Real-time field validation
        document.getElementById('first_name').addEventListener('blur', function() {
            if (!validateName(this.value)) {
                this.classList.add('error');
                this.classList.remove('success');
            } else {
                this.classList.remove('error');
                this.classList.add('success');
            }
        });

        document.getElementById('last_name').addEventListener('blur', function() {
            if (!validateName(this.value)) {
                this.classList.add('error');
                this.classList.remove('success');
            } else {
                this.classList.remove('error');
                this.classList.add('success');
            }
        });

        document.getElementById('email').addEventListener('blur', function() {
            if (!validateEmail(this.value)) {
                this.classList.add('error');
                this.classList.remove('success');
            } else {
                this.classList.remove('error');
                this.classList.add('success');
            }
        });

        // Form submission handling
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const submitBtn = document.getElementById('submitBtn');
            const loading = document.getElementById('loading');
            
            // Get form values
            const firstName = document.getElementById('first_name').value.trim();
            const lastName = document.getElementById('last_name').value.trim();
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const agreeTerms = document.getElementById('agree_terms').checked;
            
            let isValid = true;
            const errors = [];
            
            // Validate all fields
            if (!validateName(firstName)) {
                errors.push('First name is required and must be 50 characters or less.');
                document.getElementById('first_name').classList.add('error');
                isValid = false;
            }
            
            if (!validateName(lastName)) {
                errors.push('Last name is required and must be 50 characters or less.');
                document.getElementById('last_name').classList.add('error');
                isValid = false;
            }
            
            if (!validateEmail(email)) {
                errors.push('Please enter a valid email address (100 characters or less).');
                document.getElementById('email').classList.add('error');
                isValid = false;
            }
            
            if (password.length === 0) {
                errors.push('Password is required.');
                document.getElementById('password').classList.add('error');
                isValid = false;
            } else {
                const { score, checks } = checkPasswordStrength(password);
                if (score < 50) {
                    errors.push('Password is too weak. Please create a stronger password.');
                    document.getElementById('password').classList.add('error');
                    isValid = false;
                }
                
                if (!checks.length) {
                    errors.push('Password must be at least 8 characters long.');
                    isValid = false;
                }
                if (!checks.uppercase) {
                    errors.push('Password must contain at least one uppercase letter.');
                    isValid = false;
                }
                if (!checks.lowercase) {
                    errors.push('Password must contain at least one lowercase letter.');
                    isValid = false;
                }
                if (!checks.number) {
                    errors.push('Password must contain at least one number.');
                    isValid = false;
                }
                if (!checks.special) {
                    errors.push('Password must contain at least one special character.');
                    isValid = false;
                }
            }
            
            if (password !== confirmPassword) {
                errors.push('Passwords do not match.');
                document.getElementById('confirm_password').classList.add('error');
                isValid = false;
            }
            
            if (!agreeTerms) {
                errors.push('You must agree to the Terms of Service and Privacy Policy.');
                isValid = false;
            }
            
            if (!isValid) {
                e.preventDefault();
                showErrors(errors);
                return;
            }
            
            // Show loading state
            submitBtn.disabled = true;
            loading.classList.add('active');
            submitBtn.textContent = 'Creating Account';
        });

        // Show error messages
        function showErrors(errors) {
            const existingError = document.querySelector('.error-list');
            if (existingError) {
                existingError.remove();
            }
            
            const errorDiv = document.createElement('div');
            errorDiv.className = 'error-list';
            errorDiv.innerHTML = `
                <i class="fas fa-exclamation-triangle"></i>
                <ul>
                    ${errors.map(error => `<li>${error}</li>`).join('')}
                </ul>
            `;
            
            const form = document.getElementById('registerForm');
            form.parentNode.insertBefore(errorDiv, form);
            
            errorDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
            
            setTimeout(() => {
                if (errorDiv.parentNode) {
                    errorDiv.style.opacity = '0';
                    setTimeout(() => {
                        if (errorDiv.parentNode) {
                            errorDiv.remove();
                        }
                    }, 300);
                }
            }, 10000);
        }

        // Auto-hide server errors
        document.addEventListener('DOMContentLoaded', function() {
            const errorMessage = document.querySelector('.error-list');
            if (errorMessage) {
                setTimeout(() => {
                    errorMessage.style.opacity = '0';
                    setTimeout(() => {
                        if (errorMessage.parentNode) {
                            errorMessage.remove();
                        }
                    }, 300);
                }, 8000);
            }
        });

        // Clear errors on input
        document.querySelectorAll('.form-input').forEach(input => {
            input.addEventListener('input', function() {
                this.classList.remove('error');
                
                const errorInputs = document.querySelectorAll('.form-input.error');
                if (errorInputs.length === 0) {
                    const errorMessage = document.querySelector('.error-list');
                    if (errorMessage) {
                        errorMessage.style.opacity = '0';
                        setTimeout(() => {
                            if (errorMessage.parentNode) {
                                errorMessage.remove();
                            }
                        }, 300);
                    }
                }
            });
        });

        // Character counters
        function addCharacterCounter(fieldId, maxLength) {
            const field = document.getElementById(fieldId);
            const counter = document.createElement('div');
            counter.style.fontSize = '0.8rem';
            counter.style.color = 'rgba(255, 255, 255, 0.7)';
            counter.style.textAlign = 'right';
            counter.style.marginTop = '0.3rem';
            
            field.parentNode.appendChild(counter);
            
            function updateCounter() {
                const remaining = maxLength - field.value.length;
                counter.textContent = `${field.value.length}/${maxLength} characters`;
                
                if (remaining < 10) {
                    counter.style.color = 'var(--warning-color)';
                } else if (remaining < 0) {
                    counter.style.color = 'var(--error-color)';
                } else {
                    counter.style.color = 'rgba(255, 255, 255, 0.7)';
                }
            }
            
            field.addEventListener('input', updateCounter);
            updateCounter();
        }

        // Initialize character counters
        document.addEventListener('DOMContentLoaded', function() {
            addCharacterCounter('first_name', 50);
            addCharacterCounter('last_name', 50);
            addCharacterCounter('email', 100);
        });

        console.log('Registration form JavaScript loaded successfully');
    </script>
<script src="../assets/js/smart-back.js"></script>
</body>
</html>