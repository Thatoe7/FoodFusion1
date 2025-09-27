<?php
require_once 'includes/session.php';
require_once 'includes/db_connect.php';

if (!isLoggedIn()) {
    header("Location: auth/login.php?redirect=settings.php");
    exit;
}

$user = getCurrentUser();
$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    
    // Validation
    if (empty($first_name) || empty($last_name) || empty($email)) {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        try {
            $pdo = getDB();
            
            // Check if email is already taken by another user
            $stmt = $pdo->prepare("SELECT user_id FROM Users WHERE email = ? AND user_id != ?");
            $stmt->execute([$email, $user['user_id']]);
            if ($stmt->fetch()) {
                $error = 'This email address is already in use.';
            } else {
                // Update user information
                $stmt = $pdo->prepare("UPDATE Users SET first_name = ?, last_name = ?, email = ? WHERE user_id = ?");
                $stmt->execute([$first_name, $last_name, $email, $user['user_id']]);
                
                // Refresh session
                $user['first_name'] = $first_name;
                $user['last_name'] = $last_name;
                $user['email'] = $email;
                loginUser($user);
                
                $success = "Profile updated successfully.";
            }
        } catch (Exception $e) {
            $error = "An error occurred. Please try again.";
            error_log("Settings update error: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Settings - FoodFusion</title>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/jevelin-theme.css">
    
    <style>
        /* Settings Page Specific Styles */
        .settings-header {
            background: linear-gradient(135deg, var(--accent-color), var(--accent-dark));
            color: var(--white);
            padding: var(--space-20) 0 var(--space-16);
            text-align: center;
        }

        .settings-title {
            font-family: 'Poppins', sans-serif;
            font-size: var(--text-4xl);
            font-weight: 700;
            margin-bottom: var(--space-4);
        }

        .settings-subtitle {
            font-size: var(--text-lg);
            opacity: 0.9;
        }

        .settings-content {
            padding: var(--space-16) 0;
        }

        .settings-container {
            max-width: 800px;
            margin: 0 auto;
        }

        .settings-card {
            background: var(--white);
            border-radius: var(--radius-2xl);
            box-shadow: var(--shadow-medium);
            padding: var(--space-12);
            margin-bottom: var(--space-8);
        }

        .card-title {
            font-family: 'Poppins', sans-serif;
            font-size: var(--text-2xl);
            font-weight: 600;
            margin-bottom: var(--space-6);
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: var(--space-3);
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

        .form-input {
            width: 100%;
            padding: var(--space-4);
            border: 2px solid var(--border-light);
            border-radius: var(--radius-md);
            font-size: var(--text-base);
            font-family: inherit;
            transition: var(--transition-fast);
        }

        .form-input:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(255, 112, 67, 0.1);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: var(--space-6);
        }

        .alert {
            padding: var(--space-4) var(--space-6);
            border-radius: var(--radius-md);
            margin-bottom: var(--space-6);
            font-weight: 500;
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

        .btn-group {
            display: flex;
            gap: var(--space-4);
            justify-content: flex-end;
        }

        @media (max-width: 768px) {
            .settings-title {
                font-size: var(--text-3xl);
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .btn-group {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <?php require_once 'includes/header.php'; ?>

    <!-- Settings Header -->
    <section class="settings-header">
        <div class="container">
            <h1 class="settings-title">Account Settings</h1>
            <p class="settings-subtitle">Manage your account information and preferences</p>
        </div>
    </section>

    <!-- Settings Content -->
    <section class="settings-content">
        <div class="container">
            <div class="settings-container">
                <!-- Profile Information -->
                <div class="settings-card">
                    <h2 class="card-title">
                        <i class="fas fa-user"></i>
                        Profile Information
                    </h2>
                    
                    <?php if (!empty($success)): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($error)): ?>
                        <div class="alert alert-error">
                            <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="post">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="first_name" class="form-label">First Name</label>
                                <input type="text" id="first_name" name="first_name" class="form-input" 
                                       value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="last_name" class="form-label">Last Name</label>
                                <input type="text" id="last_name" name="last_name" class="form-input" 
                                       value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" id="email" name="email" class="form-input" 
                                   value="<?php echo htmlspecialchars($user['email']); ?>" required>
                        </div>
                        
                        <div class="btn-group">
                            <a href="profile.php" class="btn btn-outline">Cancel</a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Changes
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Account Actions -->
                <div class="settings-card">
                    <h2 class="card-title">
                        <i class="fas fa-cog"></i>
                        Account Actions
                    </h2>
                    
                    <div class="form-group">
                        <p style="color: var(--text-secondary); margin-bottom: var(--space-4);">
                            Manage your account security and data.
                        </p>
                        
                        <div style="display: flex; gap: var(--space-4); flex-wrap: wrap;">
                            <a href="auth/logout.php" class="btn btn-outline">
                                <i class="fas fa-sign-out-alt"></i> Logout
                            </a>
                            <button class="btn btn-outline" onclick="alert('Password change feature coming soon!')">
                                <i class="fas fa-key"></i> Change Password
                            </button>
                            <button class="btn btn-outline" onclick="alert('Account deletion feature coming soon!')">
                                <i class="fas fa-trash"></i> Delete Account
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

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
    </script>
</body>
</html>
