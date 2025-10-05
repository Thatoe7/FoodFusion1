
<?php
require_once '../includes/db_connect.php';
require_once '../includes/session.php';
require_once 'password_utils.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: ../index.php');
    exit();
}

$error = '';
$loginIdentifier = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!checkCSRFToken()) {
        $error = 'Security token mismatch. Please try again.';
    } else {
        $loginIdentifier = trim($_POST['login'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (empty($loginIdentifier) || empty($password)) {
            $error = 'Please fill in all fields.';
        } else {
            try {
                $pdo = getDB();
                
                // Get user data by email or username (fallback if username column is absent)
                $user = null;
                if (strpos($loginIdentifier, '@') !== false) {
                    // Looks like an email
                    $stmt = $pdo->prepare("SELECT u.*, r.role_name FROM Users u LEFT JOIN roles r ON u.role_id = r.role_id WHERE u.email = :identifier");
                    $stmt->execute([':identifier' => $loginIdentifier]);
                    $user = $stmt->fetch();
                } else {
                    // Username preferred, fallback to email if username column missing
                    try {
                        $stmt = $pdo->prepare("SELECT u.*, r.role_name FROM Users u LEFT JOIN roles r ON u.role_id = r.role_id WHERE u.username = :identifier");
                        $stmt->execute([':identifier' => $loginIdentifier]);
                        $user = $stmt->fetch();
                        if (!$user) {
                            // Attempt email with same identifier as a last resort
                            $stmt = $pdo->prepare("SELECT u.*, r.role_name FROM Users u LEFT JOIN roles r ON u.role_id = r.role_id WHERE u.email = :identifier");
                            $stmt->execute([':identifier' => $loginIdentifier]);
                            $user = $stmt->fetch();
                        }
                    } catch (PDOException $colErr) {
                        if ($colErr->getCode() === '42S22' || stripos($colErr->getMessage(), 'Unknown column') !== false) {
                            error_log('Username column missing, falling back to email-only login');
                            $stmt = $pdo->prepare("SELECT u.*, r.role_name FROM Users u LEFT JOIN roles r ON u.role_id = r.role_id WHERE u.email = :identifier");
                            $stmt->execute([':identifier' => $loginIdentifier]);
                            $user = $stmt->fetch();
                        } else {
                            throw $colErr;
                        }
                    }
                }
                
                if ($user) {
                    // Check if account is locked
                    if (isset($user['account_locked_until']) && $user['account_locked_until'] && strtotime($user['account_locked_until']) > time()) {
                        $lockoutTime = strtotime($user['account_locked_until']);
                        $remainingSeconds = $lockoutTime - time();
                        $error = 'Your account is temporarily locked. Please try again in <span id="countdown">' . $remainingSeconds . '</span> seconds.';
                    } elseif (isset($user['is_active']) && !$user['is_active']) {
                        $error = 'Your account is not active. Please contact support.';
                    } elseif (PasswordUtils::verifyPassword($password, $user['password_hash'])) {
                        // Login successful
                        
                        // Reset failed login attempts
                        $stmt = $pdo->prepare("UPDATE Users SET failed_login_attempts = 0, account_locked_until = NULL WHERE user_id = ?");
                        $stmt->execute([$user['user_id']]);

                        // Log successful login attempt (non-fatal)
                        try {
                            $stmt = $pdo->prepare("INSERT INTO User_Login_Attempts (user_id, ip_address, success, user_agent) VALUES (?, ?, ?, ?)");
                            $stmt->execute([$user['user_id'], $_SERVER['REMOTE_ADDR'] ?? '', 1, $_SERVER['HTTP_USER_AGENT'] ?? '']);
                        } catch (Throwable $logErr) {
                            error_log('Login attempt log failed: ' . $logErr->getMessage());
                        }

                        // Ensure username exists for session
                        if (empty($user['username'])) {
                            $user['username'] = !empty($user['email']) ? explode('@', $user['email'])[0] : ('user' . $user['user_id']);
                        }

                        loginUser($user);
                        
                        // Redirect to intended page or dashboard
                        $redirect = $_GET['redirect'] ?? '../index.php';
                        header("Location: $redirect");
                        exit();
                    } else {
                        // Invalid password
                        $error = 'Invalid username/email or password.';
                        
                        // Update failed login attempts
                        $newAttemptCount = $user['failed_login_attempts'] + 1;
                        $lockUntil = null;
                        if ($newAttemptCount >= 3) { // Lock after 3 failed attempts
                            $lockUntil = date('Y-m-d H:i:s', strtotime('+3 minutes'));
                        }
                        
                        $stmt = $pdo->prepare("UPDATE Users SET failed_login_attempts = ?, account_locked_until = ? WHERE user_id = ?");
                        $stmt->execute([$newAttemptCount, $lockUntil, $user['user_id']]);

                        // Log failed login attempt (non-fatal)
                        try {
                            $stmt = $pdo->prepare("INSERT INTO User_Login_Attempts (user_id, ip_address, success, user_agent) VALUES (?, ?, ?, ?)");
                            $stmt->execute([$user['user_id'], $_SERVER['REMOTE_ADDR'] ?? '', 0, $_SERVER['HTTP_USER_AGENT'] ?? '']);
                        } catch (Throwable $logErr) {
                            error_log('Login attempt log failed: ' . $logErr->getMessage());
                        }
                    }
                } else {
                    $error = 'Invalid username/email or password.';
                    error_log("Failed login attempt for identifier: $loginIdentifier");
                }
                
            } catch (PDOException $e) {
                error_log("Login error: " . $e->getMessage());
                $error = 'A system error occurred. Please try again.';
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
    <title>Login - FoodFusion</title>
    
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
            max-width: 900px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            min-height: 600px;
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
        }

        .logo-link {
            display: inline-block;
            margin-bottom: 2rem;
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
            margin-bottom: 2rem;
        }

        .error-message {
            background: rgba(229, 62, 62, 0.1);
            color: var(--error-color);
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            border: 1px solid rgba(229, 62, 62, 0.3);
            backdrop-filter: blur(5px);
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
            background: rgba(255, 255, 255, 0.15);
        }

        .form-input.error {
            border-color: var(--error-color);
            box-shadow: 0 0 0 3px rgba(229, 62, 62, 0.2);
        }

        /* Fix for autofill background color */
        .form-input:-webkit-autofill,
        .form-input:-webkit-autofill:hover,
        .form-input:-webkit-autofill:focus,
        .form-input:-webkit-autofill:active {
            -webkit-box-shadow: 0 0 0 30px rgba(40, 40, 40, 0.8) inset !important;
            -webkit-text-fill-color: var(--light) !important;
            border: 2px solid rgba(255, 255, 255, 0.2);
            background: rgba(40, 40, 40, 0.8) !important;
        }

        /* For modern browsers that support the autofill property */
        .form-input:autofill {
            background: rgba(40, 40, 40, 0.8) !important;
            color: var(--light) !important;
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
            z-index: 2;
        }

        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .checkbox {
            width: 18px;
            height: 18px;
            accent-color: var(--accent);
        }

        .checkbox-label {
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.9rem;
        }

        .forgot-link {
            color: var(--accent);
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .forgot-link:hover {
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

        .signup-link {
            text-align: center;
            color: rgba(255, 255, 255, 0.7);
        }

        .signup-link a {
            color: var(--accent);
            text-decoration: none;
            font-weight: 600;
        }

        .signup-link a:hover {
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
                max-width: 400px;
            }

            .auth-visual {
                min-height: 200px;
            }

            .visual-title {
                font-size: 1.5rem;
            }

            .auth-form {
                padding: 2rem;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 1rem;
            }

            .auth-form {
                padding: 1.5rem;
            }

            .form-title {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <!-- Visual Side -->
        <div class="auth-visual">
            <div class="visual-content">
                <div class="visual-icon">
                    <i class="fas fa-utensils"></i>
                </div>
                <h2 class="visual-title">Welcome Back!</h2>
                <p class="visual-subtitle">Continue your culinary journey with FoodFusion</p>
            </div>
        </div>

        <!-- Form Side -->
        <div class="auth-form">
            <a href="../index.php" class="logo-link">
                <div class="logo">FoodFusion</div>
            </a>

            <h1 class="form-title">Sign In</h1>
            <p class="form-subtitle">Enter your credentials to access your account</p>

            <?php if ($error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST" id="loginForm" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                
                <div class="form-group">
                    <label for="login" class="form-label">Username or Email</label>
                    <input 
                        type="text" 
                        id="login" 
                        name="login" 
                        class="form-input"
                        value="<?php echo htmlspecialchars($loginIdentifier); ?>"
                        required
                        autocomplete="username"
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
                            autocomplete="current-password"
                        >
                        <button type="button" class="password-toggle" onclick="togglePassword('password')">
                            <i class="fas fa-eye" id="password-icon"></i>
                        </button>
                    </div>
                </div>

                <div class="form-options">
                    <div class="checkbox-group">
                        <input type="checkbox" id="remember" name="remember" class="checkbox">
                        <label for="remember" class="checkbox-label">Remember me</label>
                    </div>
                    <a href="#" class="forgot-link">Forgot Password?</a>
                </div>

                <button type="submit" class="btn btn-primary" id="submitBtn">
                    Sign In
                    <div class="loading" id="loading"></div>
                </button>
            </form>

            <div class="divider">
                <span>or</span>
            </div>

            <p class="signup-link">
                Don't have an account? <a href="register.php">Sign up here</a>
            </p>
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

        // Form submission handling
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const submitBtn = document.getElementById('submitBtn');
            const loading = document.getElementById('loading');
            
            // Show loading state
            submitBtn.disabled = true;
            loading.classList.add('active');
            
            // Basic client-side validation
            const identifier = document.getElementById('login').value.trim();
            const password = document.getElementById('password').value;
            
            if (!identifier || !password) {
                e.preventDefault();
                submitBtn.disabled = false;
                loading.classList.remove('active');
                showError('Please fill in all fields.');
                return;
            }
            
            // If the identifier looks like an email, validate format; otherwise allow username
            if (identifier.includes('@') && !isValidEmail(identifier)) {
                e.preventDefault();
                submitBtn.disabled = false;
                loading.classList.remove('active');
                showError('Please enter a valid email address.');
                return;
            }
        });

        // Email validation
        function isValidEmail(email) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(email);
        }

        // Show error message
        function showError(message) {
            // Remove existing error messages
            const existingError = document.querySelector('.error-message');
            if (existingError) {
                existingError.remove();
            }
            
            // Create new error message
            const errorDiv = document.createElement('div');
            errorDiv.className = 'error-message';
            errorDiv.innerHTML = `<i class="fas fa-exclamation-triangle"></i> ${message}`;
            
            // Insert before form
            const form = document.getElementById('loginForm');
            form.parentNode.insertBefore(errorDiv, form);
        }

        // Auto-hide error messages after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const errorMessage = document.querySelector('.error-message');
            if (errorMessage) {
                setTimeout(() => {
                    errorMessage.style.opacity = '0';
                    setTimeout(() => {
                        if (errorMessage.parentNode) {
                            errorMessage.remove();
                        }
                    }, 300);
                }, 5000);
            }
        });

        // Add input validation styling
        document.getElementById('login').addEventListener('blur', function() {
            if (this.value && this.value.includes('@') && !isValidEmail(this.value)) {
                this.classList.add('error');
            } else {
                this.classList.remove('error');
            }
        });

        document.getElementById('password').addEventListener('input', function() {
            if (this.value) {
                this.classList.remove('error');
            }
        });

        // Handle remember me functionality
        document.addEventListener('DOMContentLoaded', function() {
            const rememberCheckbox = document.getElementById('remember');
            const emailField = document.getElementById('login');
            
            // Load saved email if exists
            const savedEmail = localStorage.getItem('rememberedEmail');
            if (savedEmail) {
                emailField.value = savedEmail;
                rememberCheckbox.checked = true;
            }
            
            // Save/remove email based on checkbox
            document.getElementById('loginForm').addEventListener('submit', function() {
                if (rememberCheckbox.checked) {
                    localStorage.setItem('rememberedEmail', emailField.value);
                } else {
                    localStorage.removeItem('rememberedEmail');
                }
            });
        });

        // Countdown timer for locked accounts
        document.addEventListener('DOMContentLoaded', function() {
            const countdownElement = document.getElementById('countdown');
            if (countdownElement) {
                let remainingSeconds = parseInt(countdownElement.textContent);
                const submitBtn = document.getElementById('submitBtn');
                const errorContainer = countdownElement.parentElement;
                
                // Disable form while locked
                submitBtn.disabled = true;

                function formatTime(seconds) {
                    const minutes = Math.floor(seconds / 60);
                    const remainingSecs = seconds % 60;
                    return `${minutes}m ${remainingSecs}s`;
                }

                // Format time immediately on load
                countdownElement.textContent = formatTime(remainingSeconds);
                
                const interval = setInterval(() => {
                    remainingSeconds--;
                    
                    if (remainingSeconds <= 0) {
                        clearInterval(interval);
                        errorContainer.innerHTML = '<i class="fas fa-check-circle"></i> Account unlocked. Please refresh and try again.';
                        errorContainer.style.background = 'rgba(56, 161, 105, 0.1)';
                        errorContainer.style.color = '#38A169';
                        errorContainer.style.borderColor = 'rgba(56, 161, 105, 0.3)';
                        submitBtn.disabled = false;
                    } else {
                        countdownElement.textContent = formatTime(remainingSeconds);
                    }
                }, 1000);
            }
        });

        // Fix for autofill styling
        document.addEventListener('DOMContentLoaded', function() {
            // Force re-trigger of autofill styles
            setTimeout(() => {
                const inputs = document.querySelectorAll('.form-input');
                inputs.forEach(input => {
                    // Trigger a fake focus/blur to apply styles
                    input.dispatchEvent(new Event('focus'));
                    input.dispatchEvent(new Event('blur'));
                });
            }, 100);
        });
    </script>
    <script src="../assets/js/smart-back.js"></script>
    
</body>
</html>
