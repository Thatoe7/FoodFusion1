<?php
require_once 'includes/session.php';
require_once 'includes/db_connect.php';
$user_logged_in = isLoggedIn();

if (!isLoggedIn()) {
    header("Location: auth/login.php?redirect=profile.php");
    exit;
}

// Get current user data
$user = null;
try {
    $pdo = getDB();
    $user_id = $_SESSION['user_id'] ?? null;
    
    if ($user_id) {
        $stmt = $pdo->prepare("SELECT user_id, username, first_name, last_name, email FROM Users WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    error_log("Error getting user data: " . $e->getMessage());
    $user = ['first_name' => 'User', 'email' => 'Not available'];
}

// Get user stats with error handling
$pdo = getDB();
$recipes_count = 0;
$favorites_count = 0;

try {
    // Get recipes count
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM Recipes WHERE user_id = ?");
    $stmt->execute([$user['user_id']]);
    $result = $stmt->fetch();
    $recipes_count = $result ? $result['count'] : 0;
    
    // Get favorites count - FIXED TABLE NAME
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM Recipe_Favorites WHERE user_id = ?");
    $stmt->execute([$user['user_id']]);
    $result = $stmt->fetch();
    $favorites_count = $result ? $result['count'] : 0;
} catch (PDOException $e) {
    // If tables don't exist yet, set counts to 0
    error_log("Database error in profile.php: " . $e->getMessage());
    $recipes_count = 0;
    $favorites_count = 0;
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
    <link rel="stylesheet" href="assets/css/header.css">
    
    <style>
        /* Your existing CSS styles remain the same */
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
            font-family: 'Inter', sans-serif;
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

        .page-header {
            padding: 2rem 0;
            text-align: center;
            margin-bottom: 2rem;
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

        .profile-container {
            display: grid;
            grid-template-columns: 350px 1fr;
            gap: 2rem;
            max-width: 1000px;
            margin: 0 auto;
        }

        .profile-sidebar {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border-radius: var(--card-radius);
            padding: 2.5rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
            height: fit-content;
        }

        .avatar-large {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: var(--accent);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 3rem;
            margin: 0 auto 1.5rem;
            border: 4px solid rgba(255, 255, 255, 0.1);
        }

        .profile-info h1 {
            font-family: 'Poppins', sans-serif;
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
            color: var(--light);
        }

        .profile-info p {
            color: rgba(255, 255, 255, 0.7);
            margin-bottom: 2rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin: 2rem 0;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 10px;
            padding: 1.5rem;
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--accent);
            margin-bottom: 0.25rem;
        }

        .stat-label {
            font-size: 0.9rem;
            color: rgba(255, 255, 255, 0.7);
        }

        .quick-links {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            margin-top: 2rem;
        }

        .btn {
            padding: 1rem 1.5rem;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 0.75rem;
            justify-content: center;
            text-align: center;
            border: none;
            cursor: pointer;
            font-family: inherit;
            font-size: 1rem;
        }

        .btn-primary {
            background: var(--accent);
            color: white;
            border: 2px solid var(--accent);
        }

        .btn-primary:hover {
            background: var(--accent-light);
            border-color: var(--accent-light);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(108, 92, 231, 0.3);
        }

        .btn-outline {
            background: transparent;
            color: var(--light);
            border: 2px solid rgba(255, 255, 255, 0.2);
        }

        .btn-outline:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: var(--accent);
            transform: translateY(-2px);
        }

        .profile-content {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border-radius: var(--card-radius);
            padding: 2.5rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .section-title {
            font-family: 'Poppins', sans-serif;
            font-size: 1.8rem;
            margin-bottom: 1.5rem;
            color: var(--light);
            position: relative;
            display: inline-block;
        }

        .section-title::after {
            content: '';
            position: absolute;
            bottom: -8px;
            left: 0;
            width: 50px;
            height: 3px;
            background: var(--accent);
            border-radius: 2px;
        }

        .activity-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
        }

        .activity-card {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            padding: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: var(--transition);
        }

        .activity-card:hover {
            transform: translateY(-5px);
            border-color: rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }

        .activity-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            background: rgba(108, 92, 231, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
            color: var(--accent);
            font-size: 1.5rem;
        }

        .activity-title {
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--light);
        }

        .activity-description {
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.9rem;
            line-height: 1.5;
        }

        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .animate-fade {
            animation: fadeIn 0.6s ease forwards;
        }

        /* Responsive Design */
        @media (max-width: 968px) {
            .profile-container {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }
            
            .profile-sidebar {
                order: 1;
            }
            
            .profile-content {
                order: 2;
            }
            
            .page-title {
                font-size: 2.5rem;
            }
        }

        @media (max-width: 576px) {
            .main-content {
                padding: 10px;
            }
            
            .page-title {
                font-size: 2rem;
            }
            
            .profile-sidebar,
            .profile-content {
                padding: 1.5rem;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .activity-grid {
                grid-template-columns: 1fr;
            }
            
            .avatar-large {
                width: 100px;
                height: 100px;
                font-size: 2.5rem;
            }
        }
    </style>
</head>
<body>
    <?php require_once 'includes/header.php'; ?>
    
    <div class="main-content">
        <!-- Page Header -->
        <header class="page-header animate-fade">
            <div>
                <h1 class="page-title">My Profile</h1>
                <p class="page-subtitle">Welcome back to your culinary journey</p>
            </div>
        </header>

        <div class="profile-container">
            <!-- Profile Sidebar -->
            <div class="profile-sidebar animate-fade">
                <div class="avatar-large">
                    <?php 
                    $first_char = 'U';
                    if (!empty($user['first_name'])) {
                        $first_char = strtoupper(substr($user['first_name'], 0, 1));
                    } elseif (!empty($user['email'])) {
                        $first_char = strtoupper(substr($user['email'], 0, 1));
                    }
                    echo htmlspecialchars($first_char); 
                    ?>
                </div>
                <div class="profile-info">
                    <h1>
                        <?php 
                        $display_name = 'User';
                        if (!empty($user['first_name']) || !empty($user['last_name'])) {
                            $display_name = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
                        } elseif (!empty($user['email'])) {
                            $display_name = $user['email'];
                        }
                        echo htmlspecialchars($display_name); 
                        ?>
                    </h1>
                    <p><?php echo !empty($user['email']) ? htmlspecialchars($user['email']) : 'No email provided'; ?></p>
                </div>

                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number" id="recipes-count"><?php echo $recipes_count; ?></div>
                        <div class="stat-label">Recipes</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number" id="favorites-count"><?php echo $favorites_count; ?></div>
                        <div class="stat-label">Favorites</div>
                    </div>
                </div>

                <div class="quick-links">
                    <a class="btn btn-primary" href="my-recipes.php">
                        <i class="fas fa-utensils"></i> My Recipes
                    </a>
                    <a class="btn btn-outline" href="favorites.php">
                        <i class="fas fa-heart"></i> Favorites
                    </a>
                    <a class="btn btn-outline" href="settings.php">
                        <i class="fas fa-cog"></i> Settings
                    </a>
                </div>
            </div>

            <!-- Profile Content -->
            <div class="profile-content animate-fade" style="animation-delay: 0.1s;">
                <h2 class="section-title">Recent Activity</h2>
                
                <div class="activity-grid">
                    <div class="activity-card">
                        <div class="activity-icon">
                            <i class="fas fa-utensils"></i>
                        </div>
                        <h3 class="activity-title">Your Recipes</h3>
                        <p class="activity-description">
                            Manage and view all your created recipes. Share your culinary creations with the community.
                        </p>
                    </div>

                    <div class="activity-card">
                        <div class="activity-icon">
                            <i class="fas fa-heart"></i>
                        </div>
                        <h3 class="activity-title">Favorite Recipes</h3>
                        <p class="activity-description">
                            Explore your saved recipes and discover new favorites from our community.
                        </p>
                    </div>

                    <div class="activity-card">
                        <div class="activity-icon">
                            <i class="fas fa-star"></i>
                        </div>
                        <h3 class="activity-title">Your Reviews</h3>
                        <p class="activity-description">
                            See and manage all your recipe reviews and ratings. Help others discover great recipes.
                        </p>
                    </div>

                    <div class="activity-card">
                        <div class="activity-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <h3 class="activity-title">Community</h3>
                        <p class="activity-description">
                            Connect with other food enthusiasts and share your cooking experiences.
                        </p>
                    </div>
                </div>

                <div style="margin-top: 3rem;">
                    <h2 class="section-title">Get Started</h2>
                    <p style="color: rgba(255, 255, 255, 0.7); margin-bottom: 1.5rem;">
                        Ready to explore more delicious recipes and enhance your cooking skills?
                    </p>
                    <a href="recipes.php" class="btn btn-primary">
                        <i class="fas fa-compass"></i> Explore Recipes
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/js/dropdown.js"></script>
    <script>
        // Add interactive animations
        document.addEventListener('DOMContentLoaded', function() {
            const activityCards = document.querySelectorAll('.activity-card');
            
            activityCards.forEach((card, index) => {
                card.style.animationDelay = `${(index + 1) * 0.1}s`;
                card.classList.add('animate-fade');
            });

            // Stats counter animation only if counts are > 0
            const recipesCount = document.getElementById('recipes-count');
            const favoritesCount = document.getElementById('favorites-count');
            
            function animateCounter(element, target) {
                if (target > 0) {
                    let current = 0;
                    const increment = target / 30;
                    const timer = setInterval(() => {
                        current += increment;
                        if (current >= target) {
                            current = target;
                            clearInterval(timer);
                        }
                        element.textContent = Math.round(current);
                    }, 50);
                }
            }

            animateCounter(recipesCount, <?php echo $recipes_count; ?>);
            animateCounter(favoritesCount, <?php echo $favorites_count; ?>);
        });
    </script>
</body>
</html>