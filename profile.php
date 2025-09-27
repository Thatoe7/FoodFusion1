<?php
require_once 'includes/session.php';
require_once 'includes/db_connect.php';

if (!isLoggedIn()) {
    header("Location: auth/login.php?redirect=profile.php");
    exit;
}

$user = getCurrentUser(); // contains user_id, first_name, last_name, email, etc.

// Get user's recipes count
try {
    $pdo = getDB();
    $recipes_count = $pdo->prepare("SELECT COUNT(*) FROM Recipes WHERE user_id = ?");
    $recipes_count->execute([$user['user_id']]);
    $user_recipes_count = $recipes_count->fetchColumn();
    
    // Get user's community posts count
    $posts_count = $pdo->prepare("SELECT COUNT(*) FROM Community_Posts WHERE user_id = ?");
    $posts_count->execute([$user['user_id']]);
    $user_posts_count = $posts_count->fetchColumn();
    
    // Get user's favorites count
    $favorites_count = $pdo->prepare("SELECT COUNT(*) FROM Recipe_Favorites WHERE user_id = ?");
    $favorites_count->execute([$user['user_id']]);
    $user_favorites_count = $favorites_count->fetchColumn();
} catch (Exception $e) {
    $user_recipes_count = $user_posts_count = $user_favorites_count = 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - FoodFusion</title>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/jevelin-theme.css">
    
    <style>
        /* Profile Page Specific Styles */
        .profile-header {
            background: linear-gradient(135deg, var(--accent-color), var(--accent-dark));
            color: var(--white);
            padding: var(--space-20) 0 var(--space-16);
            text-align: center;
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: var(--radius-full);
            background: var(--white);
            color: var(--accent-color);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: var(--text-5xl);
            font-weight: 700;
            margin: 0 auto var(--space-6);
            border: 4px solid var(--white);
            box-shadow: var(--shadow-medium);
        }

        .profile-name {
            font-family: 'Poppins', sans-serif;
            font-size: var(--text-4xl);
            font-weight: 700;
            margin-bottom: var(--space-2);
        }

        .profile-email {
            font-size: var(--text-lg);
            opacity: 0.9;
            margin-bottom: var(--space-8);
        }

        .profile-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: var(--space-8);
            max-width: 600px;
            margin: 0 auto;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.1);
            padding: var(--space-6);
            border-radius: var(--radius-lg);
            text-align: center;
            backdrop-filter: blur(10px);
        }

        .stat-number {
            font-size: var(--text-3xl);
            font-weight: 700;
            margin-bottom: var(--space-2);
        }

        .stat-label {
            font-size: var(--text-sm);
            opacity: 0.9;
        }

        .profile-content {
            padding: var(--space-16) 0;
        }

        .profile-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: var(--space-6);
            margin-bottom: var(--space-16);
        }

        .action-card {
            background: var(--white);
            padding: var(--space-8);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-medium);
            text-align: center;
            transition: var(--transition-normal);
        }

        .action-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-dark);
        }

        .action-icon {
            width: 60px;
            height: 60px;
            border-radius: var(--radius-full);
            background: var(--accent-color);
            color: var(--white);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: var(--text-2xl);
            margin: 0 auto var(--space-4);
        }

        .action-title {
            font-family: 'Poppins', sans-serif;
            font-size: var(--text-xl);
            font-weight: 600;
            margin-bottom: var(--space-2);
            color: var(--text-primary);
        }

        .action-description {
            color: var(--text-secondary);
            margin-bottom: var(--space-6);
            line-height: 1.6;
        }

        .user-info {
            background: var(--white);
            padding: var(--space-8);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-medium);
            margin-bottom: var(--space-8);
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: var(--space-6);
        }

        .info-item {
            padding: var(--space-4);
            border-left: 4px solid var(--accent-color);
            background: var(--bg-secondary);
            border-radius: var(--radius-md);
        }

        .info-label {
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: var(--space-1);
        }

        .info-value {
            color: var(--text-secondary);
        }

        @media (max-width: 768px) {
            .profile-name {
                font-size: var(--text-3xl);
            }
            
            .profile-stats {
                grid-template-columns: repeat(2, 1fr);
                gap: var(--space-4);
            }
            
            .profile-actions {
                grid-template-columns: 1fr;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php require_once 'includes/header.php'; ?>

    <!-- Profile Header -->
    <section class="profile-header">
        <div class="container">
            <div class="profile-avatar">
                <?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?>
            </div>
            <h1 class="profile-name"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h1>
            <p class="profile-email"><?php echo htmlspecialchars($user['email']); ?></p>
            
            <div class="profile-stats">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $user_recipes_count; ?></div>
                    <div class="stat-label">Recipes Shared</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $user_posts_count; ?></div>
                    <div class="stat-label">Community Posts</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $user_favorites_count; ?></div>
                    <div class="stat-label">Favorites</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Profile Content -->
    <section class="profile-content">
        <div class="container">
            <!-- User Information -->
            <div class="user-info">
                <h2 style="margin-bottom: var(--space-6); color: var(--text-primary);">Account Information</h2>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Full Name</div>
                        <div class="info-value"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Email Address</div>
                        <div class="info-value"><?php echo htmlspecialchars($user['email']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Account Role</div>
                        <div class="info-value"><?php echo htmlspecialchars(ucfirst($user['role'])); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Member Since</div>
                        <div class="info-value"><?php echo date('F Y', strtotime($user['created_at'] ?? 'now')); ?></div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <h2 style="margin-bottom: var(--space-6); color: var(--text-primary);">Quick Actions</h2>
            <div class="profile-actions">
                <div class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-plus"></i>
                    </div>
                    <h3 class="action-title">Share Recipe</h3>
                    <p class="action-description">Create and share your favorite recipes with the community</p>
                    <a href="recipes/create.php" class="btn btn-primary">Create Recipe</a>
                </div>

                <div class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-book"></i>
                    </div>
                    <h3 class="action-title">My Recipes</h3>
                    <p class="action-description">View and manage all your shared recipes</p>
                    <a href="my-recipes.php" class="btn btn-outline">View Recipes</a>
                </div>

                <div class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-heart"></i>
                    </div>
                    <h3 class="action-title">Favorites</h3>
                    <p class="action-description">Browse your saved favorite recipes</p>
                    <a href="favorites.php" class="btn btn-outline">View Favorites</a>
                </div>

                <div class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-cog"></i>
                    </div>
                    <h3 class="action-title">Settings</h3>
                    <p class="action-description">Update your account settings and preferences</p>
                    <a href="settings.php" class="btn btn-outline">Edit Settings</a>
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
