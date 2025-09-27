<?php
require_once 'includes/session.php';
require_once 'includes/db_connect.php';
date_default_timezone_set('Asia/Yangon');

// Check database setup status
$db_status = getDatabaseStatus();
$db_setup_complete = isDatabaseSetup();

// If database is not properly set up, show setup message
if (!$db_setup_complete) {
    $show_setup_message = true;
} else {
    $show_setup_message = false;
    $pdo = getDB();
}

$user = getCurrentUser();
$user_logged_in = isLoggedIn();

// One-time welcome
$show_welcome = $_SESSION['show_welcome'] ?? false;
if ($show_welcome) {
    unset($_SESSION['show_welcome']);
}

// Helpers
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function excerpt($text, $len = 160) {
    $t = trim(strip_tags((string)$text));
    return mb_strlen($t) > $len ? mb_substr($t, 0, $len) . '…' : $t;
}
function time_ago($ts) {
    $dt = new DateTime(is_numeric($ts) ? '@'.$ts : $ts);
    $diff = (new DateTime())->getTimestamp() - $dt->getTimestamp();
    if ($diff < 60) return $diff . 's ago';
    if ($diff < 3600) return floor($diff/60) . 'm ago';
    if ($diff < 86400) return floor($diff/3600) . 'h ago';
    if ($diff < 7*86400) return floor($diff/86400) . 'd ago';
    return $dt->format('M j, Y');
}
function total_minutes($prep, $cook) {
    $p = (int)$prep; $c = (int)$cook;
    return max(0, $p + $c);
}

// Fetch dynamic content
if ($db_setup_complete) {
    try {
        // Featured recipes (latest)
        $stmt = $pdo->query("
            SELECT recipe_id, title, description, image_url, cuisine_type, dietary_type, difficulty, servings, prep_time, cook_time, created_at
            FROM Recipes
            ORDER BY created_at DESC
            LIMIT 6
        ");
        $featuredRecipes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Upcoming events
        $stmt = $pdo->prepare("
            SELECT event_id, title, description, event_date, image_url
            FROM Events
            WHERE event_date >= CURDATE()
            ORDER BY event_date ASC
            LIMIT 6
        ");
        $stmt->execute();
        $events = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Community highlights (latest with comments count)
        $stmt = $pdo->query("
            SELECT p.post_id, p.title, p.content, p.created_at,
                   u.first_name, u.last_name,
                   COUNT(c.comment_id) AS comments_count
            FROM Community_Posts p
            JOIN Users u ON u.user_id = p.user_id
            LEFT JOIN Comments c ON c.post_id = p.post_id
            GROUP BY p.post_id
            ORDER BY p.created_at DESC
            LIMIT 6
        ");
        $communityPosts = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Stats for fun counters
        $stats = [];
        foreach (['Users','Recipes','Community_Posts','Comments'] as $tbl) {
            $stats[$tbl] = (int)$pdo->query("SELECT COUNT(*) FROM {$tbl}")->fetchColumn();
        }
    } catch (Exception $e) {
        // In production, log this
        $featuredRecipes = $featuredRecipes ?? [];
        $events = $events ?? [];
        $communityPosts = $communityPosts ?? [];
        $stats = $stats ?? ['Users'=>0,'Recipes'=>0,'Community_Posts'=>0,'Comments'=>0];
    }
} else {
    // Database not set up - use empty data
    $featuredRecipes = [];
    $events = [];
    $communityPosts = [];
    $stats = ['Users'=>0,'Recipes'=>0,'Community_Posts'=>0,'Comments'=>0];
}

// For JS to know login state
$isLoggedInFlag = $user_logged_in ? 'true' : 'false';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FoodFusion - Discover Culinary Excellence</title>
    <meta name="description" content="Join our vibrant community of food enthusiasts, share recipes, and explore culinary traditions from around the world.">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <!-- Jevelin Theme CSS -->
    <link rel="stylesheet" href="assets/css/jevelin-theme.css">
    
    <style>
        /* Page-specific styles */
        .hero {
            background: linear-gradient(135deg, 
                rgba(44, 62, 80, 0.9) 0%, 
                rgba(52, 73, 94, 0.8) 50%,
                rgba(231, 76, 60, 0.1) 100%),
                url('images/carbonara.jpg') center/cover no-repeat;
            min-height: 100vh;
            display: flex;
            align-items: center;
            position: relative;
        }
        
        .hero::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 100px;
            background: linear-gradient(to top, var(--white), transparent);
        }
        
        .hero-content {
            color: var(--white);
            text-align: center;
            position: relative;
            z-index: 2;
        }
        
        .hero-title {
            color: var(--white);
            text-shadow: 0 2px 4px rgba(0,0,0,0.3);
            margin-bottom: var(--space-6);
        }
        
        .hero-subtitle {
            color: rgba(255, 255, 255, 0.9);
            text-shadow: 0 1px 2px rgba(0,0,0,0.3);
        }
        
        .search-container {
            margin-top: var(--space-8);
        }
        
        .search-input {
            background-color: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 2px solid rgba(255, 255, 255, 0.3);
        }
        
        .search-input:focus {
            background-color: var(--white);
            border-color: var(--accent-color);
        }
        
        /* Stats Section */
        .stats-section {
            background: var(--bg-secondary);
            padding: var(--space-16) 0;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: var(--space-8);
        }
        
        .stat-card {
            text-align: center;
            padding: var(--space-6);
            background: var(--white);
            border-radius: var(--radius-xl);
            box-shadow: 0 4px 20px var(--shadow-light);
            transition: var(--transition-normal);
        }
        
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 30px var(--shadow-medium);
        }
        
        .stat-number {
            font-size: var(--text-4xl);
            font-weight: 700;
            color: var(--accent-color);
            margin-bottom: var(--space-2);
        }
        
        .stat-label {
            color: var(--text-secondary);
            font-weight: 500;
        }
        
        /* Featured Recipes Section */
        .recipes-section {
            padding: var(--space-20) 0;
        }
        
        .section-header {
            text-align: center;
            margin-bottom: var(--space-12);
        }
        
        .section-title {
            font-size: var(--text-4xl);
            font-weight: 700;
            margin-bottom: var(--space-4);
            background: linear-gradient(135deg, var(--text-primary) 0%, var(--accent-color) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .section-subtitle {
            font-size: var(--text-lg);
            color: var(--text-secondary);
            max-width: 600px;
            margin: 0 auto;
        }
        
        .recipes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: var(--space-8);
        }
        
        .recipe-card {
            background: var(--white);
            border-radius: var(--radius-2xl);
            overflow: hidden;
            box-shadow: 0 4px 20px var(--shadow-light);
            transition: var(--transition-normal);
            cursor: pointer;
        }
        
        .recipe-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px var(--shadow-medium);
        }
        
        .recipe-image {
            height: 250px;
            background: linear-gradient(45deg, var(--accent-color), var(--secondary-color));
            position: relative;
            overflow: hidden;
        }
        
        .recipe-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: var(--transition-slow);
        }
        
        .recipe-card:hover .recipe-image img {
            transform: scale(1.1);
        }
        
        .recipe-content {
            padding: var(--space-6);
        }
        
        .recipe-title {
            font-size: var(--text-xl);
            font-weight: 600;
            margin-bottom: var(--space-3);
            color: var(--text-primary);
        }
        
        .recipe-description {
            color: var(--text-secondary);
            margin-bottom: var(--space-4);
            line-height: 1.6;
        }
        
        .recipe-meta {
            display: flex;
            flex-wrap: wrap;
            gap: var(--space-2);
            margin-bottom: var(--space-4);
        }
        
        .recipe-tag {
            padding: var(--space-1) var(--space-3);
            background: var(--bg-secondary);
            color: var(--text-secondary);
            border-radius: var(--radius-full);
            font-size: var(--text-xs);
            font-weight: 500;
        }
        
        .recipe-tag.difficulty {
            background: var(--accent-color);
            color: var(--white);
        }
        
        .recipe-tag.difficulty.easy {
            background: #27ae60;
        }
        
        .recipe-tag.difficulty.medium {
            background: #f39c12;
        }
        
        .recipe-tag.difficulty.hard {
            background: #e74c3c;
        }
        
        .recipe-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: var(--space-4);
            border-top: 1px solid var(--border-light);
        }
        
        .recipe-time {
            color: var(--text-light);
            font-size: var(--text-sm);
        }
        
        /* Events Section */
        .events-section {
            background: var(--bg-secondary);
            padding: var(--space-20) 0;
        }
        
        .events-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: var(--space-6);
        }
        
        .event-card {
            background: var(--white);
            border-radius: var(--radius-xl);
            overflow: hidden;
            box-shadow: 0 4px 20px var(--shadow-light);
            transition: var(--transition-normal);
        }
        
        .event-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 30px var(--shadow-medium);
        }
        
        .event-image {
            height: 200px;
            background: linear-gradient(135deg, var(--secondary-color), var(--accent-color));
            position: relative;
            overflow: hidden;
        }
        
        .event-date {
            position: absolute;
            top: var(--space-4);
            left: var(--space-4);
            background: var(--white);
            padding: var(--space-2) var(--space-3);
            border-radius: var(--radius-lg);
            font-weight: 600;
            color: var(--text-primary);
            box-shadow: 0 2px 10px var(--shadow-light);
        }
        
        .event-content {
            padding: var(--space-6);
        }
        
        .event-title {
            font-size: var(--text-lg);
            font-weight: 600;
            margin-bottom: var(--space-3);
            color: var(--text-primary);
        }
        
        .event-description {
            color: var(--text-secondary);
            margin-bottom: var(--space-4);
        }
        
        /* Community Section */
        .community-section {
            padding: var(--space-20) 0;
        }
        
        .community-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: var(--space-6);
        }
        
        .post-card {
            background: var(--white);
            border-radius: var(--radius-xl);
            padding: var(--space-6);
            box-shadow: 0 4px 20px var(--shadow-light);
            transition: var(--transition-normal);
        }
        
        .post-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 30px var(--shadow-medium);
        }
        
        .post-header {
            display: flex;
            align-items: center;
            gap: var(--space-3);
            margin-bottom: var(--space-4);
        }
        
        .post-avatar {
            width: 40px;
            height: 40px;
            border-radius: var(--radius-full);
            background: var(--accent-color);
            color: var(--white);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }
        
        .post-author {
            font-weight: 600;
            color: var(--text-primary);
        }
        
        .post-time {
            color: var(--text-light);
            font-size: var(--text-sm);
        }
        
        .post-title {
            font-size: var(--text-lg);
            font-weight: 600;
            margin-bottom: var(--space-3);
            color: var(--text-primary);
        }
        
        .post-content {
            color: var(--text-secondary);
            line-height: 1.6;
            margin-bottom: var(--space-4);
        }
        
        .post-stats {
            display: flex;
            gap: var(--space-4);
            color: var(--text-light);
            font-size: var(--text-sm);
        }
        
        /* CTA Section */
        .cta-section {
            background: linear-gradient(135deg, var(--accent-color) 0%, var(--accent-dark) 100%);
            color: var(--white);
            padding: var(--space-20) 0;
            text-align: center;
        }
        
        .cta-title {
            color: var(--white);
            margin-bottom: var(--space-4);
        }
        
        .cta-subtitle {
            color: rgba(255, 255, 255, 0.9);
            margin-bottom: var(--space-8);
            font-size: var(--text-lg);
        }
        
        .cta-actions {
            display: flex;
            gap: var(--space-4);
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .btn-white {
            background-color: var(--white);
            color: var(--accent-color);
            border-color: var(--white);
        }
        
        .btn-white:hover {
            background-color: var(--bg-secondary);
            color: var(--accent-dark);
            transform: translateY(-2px);
        }
        
        .btn-outline-white {
            background-color: transparent;
            color: var(--white);
            border-color: var(--white);
        }
        
        .btn-outline-white:hover {
            background-color: var(--white);
            color: var(--accent-color);
        }
        
        /* Welcome Alert */
        .welcome-alert {
            position: fixed;
            top: 100px;
            left: 50%;
            transform: translateX(-50%);
            background: var(--white);
            border: 1px solid var(--border-light);
            border-radius: var(--radius-xl);
            padding: var(--space-4) var(--space-6);
            box-shadow: 0 10px 30px var(--shadow-medium);
            z-index: var(--z-modal);
            max-width: 500px;
            width: 90%;
            animation: slideDown 0.5s ease-out;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateX(-50%) translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(-50%) translateY(0);
            }
        }
        
        .welcome-close {
            position: absolute;
            top: var(--space-2);
            right: var(--space-3);
            background: none;
            border: none;
            font-size: var(--text-lg);
            color: var(--text-light);
            cursor: pointer;
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .hero {
                min-height: 80vh;
                padding: var(--space-16) 0;
            }
            
            .hero-title {
                font-size: var(--text-3xl);
            }
            
            .hero-subtitle {
                font-size: var(--text-base);
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: var(--space-4);
            }
            
            .recipes-grid,
            .events-grid,
            .community-grid {
                grid-template-columns: 1fr;
            }
            
            .cta-actions {
                flex-direction: column;
                align-items: center;
            }
            
            .btn {
                width: 100%;
                max-width: 300px;
            }
        }
        
        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .stat-card {
                padding: var(--space-4);
            }
        }
    </style>
</head>
<body>
    <!-- Welcome Alert -->
    <?php if ($show_welcome && $user_logged_in): ?>
        <div class="welcome-alert" id="welcome-alert">
            <button class="welcome-close" onclick="document.getElementById('welcome-alert').remove()">&times;</button>
            <div class="flex items-center gap-3">
                <i class="fas fa-check-circle" style="color: var(--accent-color); font-size: var(--text-xl);"></i>
                <div>
                    <strong>Welcome to FoodFusion, <?php echo h($user['first_name']); ?>!</strong>
                    <p style="margin: 0; color: var(--text-secondary); font-size: var(--text-sm);">
                        Your account has been created successfully. Start exploring recipes and connecting with fellow food enthusiasts!
                    </p>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Navigation -->
    <?php require_once 'includes/header.php'; ?>

    <?php if ($show_setup_message): ?>
    <!-- Database Setup Message -->
    <div style="background: linear-gradient(135deg, #FF9800, #F57C00); color: white; padding: var(--space-6); text-align: center; margin-bottom: var(--space-8);">
        <div class="container">
            <h2 style="margin-bottom: var(--space-4);">⚠️ Database Setup Required</h2>
            <p style="margin-bottom: var(--space-6); font-size: var(--text-lg);">
                Your FoodFusion database needs to be set up to use all features. Please run the database setup to get started.
            </p>
            <div style="display: flex; gap: var(--space-4); justify-content: center; flex-wrap: wrap;">
                <a href="database_setup_guide.html" class="btn" style="background: white; color: #FF9800; border: 2px solid white;">Setup Guide</a>
                <a href="setup_database.php" class="btn" style="background: transparent; border: 2px solid white; color: white;">Run Setup</a>
                <a href="db_status.php" class="btn" style="background: transparent; border: 2px solid white; color: white;">Check Status</a>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <div class="hero-content">
                <?php if ($user_logged_in): ?>
                    <h1 class="hero-title">Welcome back, <?php echo h($user['first_name']); ?>!</h1>
                    <p class="hero-subtitle">Ready to discover new recipes and share your culinary creations with our community?</p>
                    <div class="hero-actions">
                        <a href="recipes/create.php" class="btn btn-primary btn-lg">
                            <i class="fas fa-plus"></i> Share Recipe
                        </a>
                        <a href="recipes.php" class="btn btn-outline btn-lg" style="background: rgba(255,255,255,0.1); border-color: rgba(255,255,255,0.3); color: white;">
                            <i class="fas fa-utensils"></i> Browse Recipes
                        </a>
                    </div>
                <?php else: ?>
                    <h1 class="hero-title">Discover Culinary Excellence</h1>
                    <p class="hero-subtitle">Join our vibrant community of food enthusiasts, share recipes, and explore culinary traditions from around the world.</p>
                    <div class="hero-actions">
                        <button class="btn btn-primary btn-lg" onclick="openSignupModal()">
                            <i class="fas fa-user-plus"></i> Join Community
                        </button>
                        <a href="recipes.php" class="btn btn-outline btn-lg" style="background: rgba(255,255,255,0.1); border-color: rgba(255,255,255,0.3); color: white;">
                            <i class="fas fa-utensils"></i> Explore Recipes
                        </a>
                    </div>
                <?php endif; ?>

                <!-- Search Bar -->
                <div class="search-container">
                    <div style="position: relative;">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" class="search-input" id="search-bar" placeholder="Search recipes, ingredients, cuisines..." aria-label="Search recipes">
                        <div class="suggestions" id="suggestions" role="listbox" aria-label="Search suggestions"></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats-section">
        <div class="container">
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo number_format($stats['Recipes']); ?></div>
                    <div class="stat-label">Recipes</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo number_format($stats['Users']); ?></div>
                    <div class="stat-label">Foodies</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo number_format($stats['Community_Posts']); ?></div>
                    <div class="stat-label">Community Posts</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo number_format($stats['Comments']); ?></div>
                    <div class="stat-label">Comments</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Recipes Section -->
    <section class="recipes-section">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">Featured Recipes</h2>
                <p class="section-subtitle">Discover our most popular and trending recipes from the community</p>
            </div>
            
            <div class="recipes-grid">
                <?php if (empty($featuredRecipes)): ?>
                    <div class="card" style="grid-column: 1 / -1; text-align: center; padding: var(--space-12);">
                        <i class="fas fa-utensils" style="font-size: var(--text-5xl); color: var(--text-light); margin-bottom: var(--space-4);"></i>
                        <h3 style="margin-bottom: var(--space-4);">No recipes yet</h3>
                        <p style="color: var(--text-secondary); margin-bottom: var(--space-6);">Be the first to share a delicious recipe with our community!</p>
                        <a href="recipes/create.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Share Your First Recipe
                        </a>
                    </div>
                <?php else: ?>
                    <?php foreach ($featuredRecipes as $recipe): 
                        $img = $recipe['image_url'] ?: 'images/placeholder-recipe.jpg';
                        $minutes = total_minutes($recipe['prep_time'], $recipe['cook_time']);
                    ?>
                        <div class="recipe-card" onclick="location.href='recipe-detail.php?id=<?php echo (int)$recipe['recipe_id']; ?>'">
                            <div class="recipe-image">
                                <img src="<?php echo h($img); ?>" alt="<?php echo h($recipe['title']); ?>" loading="lazy">
                            </div>
                            <div class="recipe-content">
                                <h3 class="recipe-title"><?php echo h($recipe['title']); ?></h3>
                                <p class="recipe-description"><?php echo h(excerpt($recipe['description'], 100)); ?></p>
                                
                                <div class="recipe-meta">
                                    <?php if (!empty($recipe['cuisine_type'])): ?>
                                        <span class="recipe-tag"><?php echo h($recipe['cuisine_type']); ?></span>
                                    <?php endif; ?>
                                    <?php if ($minutes): ?>
                                        <span class="recipe-tag"><?php echo $minutes; ?> mins</span>
                                    <?php endif; ?>
                                    <?php if (!empty($recipe['difficulty'])): ?>
                                        <span class="recipe-tag difficulty <?php echo strtolower($recipe['difficulty']); ?>">
                                            <?php echo h($recipe['difficulty']); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="recipe-footer">
                                    <span class="recipe-time">
                                        <i class="fas fa-clock"></i> <?php echo $minutes; ?> minutes
                                    </span>
                                    <span class="recipe-time">
                                        <i class="fas fa-users"></i> <?php echo $recipe['servings']; ?> servings
                                    </span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <div class="text-center" style="margin-top: var(--space-8);">
                <a href="recipes.php" class="btn btn-outline btn-lg">
                    <i class="fas fa-arrow-right"></i> View All Recipes
                </a>
            </div>
        </div>
    </section>

    <!-- Events Section -->
    <?php if (!empty($events)): ?>
    <section class="events-section">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">Upcoming Events</h2>
                <p class="section-subtitle">Join exclusive culinary experiences crafted by master chefs</p>
            </div>
            
            <div class="events-grid">
                <?php foreach ($events as $event): 
                    $dateObj = DateTime::createFromFormat('Y-m-d', $event['event_date']);
                    $formattedDate = $dateObj ? $dateObj->format('M j, Y') : $event['event_date'];
                ?>
                    <div class="event-card" onclick="location.href='event.php?id=<?php echo (int)$event['event_id']; ?>'">
                        <div class="event-image">
                            <?php if (!empty($event['image_url'])): ?>
                                <img src="<?php echo h($event['image_url']); ?>" alt="<?php echo h($event['title']); ?>" style="width: 100%; height: 100%; object-fit: cover;">
                            <?php endif; ?>
                            <div class="event-date"><?php echo h($formattedDate); ?></div>
                        </div>
                        <div class="event-content">
                            <h3 class="event-title"><?php echo h($event['title']); ?></h3>
                            <p class="event-description"><?php echo h(excerpt($event['description'], 120)); ?></p>
                            <a href="event.php?id=<?php echo (int)$event['event_id']; ?>" class="btn btn-primary">
                                <i class="fas fa-calendar-plus"></i> Register Now
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Community Section -->
    <?php if (!empty($communityPosts)): ?>
    <section class="community-section">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">Community Highlights</h2>
                <p class="section-subtitle">See what our community is cooking and sharing</p>
            </div>
            
            <div class="community-grid">
                <?php foreach ($communityPosts as $post): 
                    $initial = strtoupper(substr($post['first_name'], 0, 1));
                ?>
                    <div class="post-card" onclick="location.href='community.php#post-<?php echo $post['post_id']; ?>'">
                        <div class="post-header">
                            <div class="post-avatar"><?php echo h($initial); ?></div>
                            <div>
                                <div class="post-author"><?php echo h($post['first_name'] . ' ' . $post['last_name']); ?></div>
                                <div class="post-time"><?php echo h(time_ago($post['created_at'])); ?></div>
                            </div>
                        </div>
                        <h3 class="post-title"><?php echo h($post['title']); ?></h3>
                        <p class="post-content"><?php echo h(excerpt($post['content'], 150)); ?></p>
                        <div class="post-stats">
                            <span><i class="fas fa-comment"></i> <?php echo (int)$post['comments_count']; ?> comments</span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div class="text-center" style="margin-top: var(--space-8);">
                <a href="community.php" class="btn btn-outline btn-lg">
                    <i class="fas fa-comments"></i> View All Posts
                </a>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- CTA Section -->
    <section class="cta-section">
        <div class="container">
            <h2 class="cta-title">Ready to Start Your Culinary Journey?</h2>
            <p class="cta-subtitle">Join thousands of food enthusiasts sharing their passion for cooking</p>
            <div class="cta-actions">
                <?php if (!$user_logged_in): ?>
                    <a href="auth/register.php" class="btn btn-white btn-lg">
                        <i class="fas fa-user-plus"></i> Join FoodFusion
                    </a>
                    <a href="recipes.php" class="btn btn-outline-white btn-lg">
                        <i class="fas fa-utensils"></i> Explore Recipes
                    </a>
                <?php else: ?>
                    <a href="recipes/create.php" class="btn btn-white btn-lg">
                        <i class="fas fa-plus"></i> Share Recipe
                    </a>
                    <a href="community.php" class="btn btn-outline-white btn-lg">
                        <i class="fas fa-comments"></i> Join Discussion
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer style="background: var(--text-primary); color: var(--white); padding: var(--space-16) 0 var(--space-8);">
        <div class="container">
            <div class="grid grid-cols-4" style="margin-bottom: var(--space-8);">
                <div>
                    <h3 style="font-family: var(--font-heading); margin-bottom: var(--space-4); color: var(--white);">
                        <i class="fas fa-utensils" style="margin-right: var(--space-2); color: var(--accent-color);"></i>
                        FoodFusion
                    </h3>
                    <p style="color: #ccc; margin-bottom: var(--space-4);">
                        Bringing culinary enthusiasts together to share, learn, and celebrate the art of cooking.
                    </p>
                    <div class="flex gap-3">
                        <a href="#" class="btn btn-ghost" style="color: var(--white); border-color: rgba(255,255,255,0.3);">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="#" class="btn btn-ghost" style="color: var(--white); border-color: rgba(255,255,255,0.3);">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="#" class="btn btn-ghost" style="color: var(--white); border-color: rgba(255,255,255,0.3);">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="#" class="btn btn-ghost" style="color: var(--white); border-color: rgba(255,255,255,0.3);">
                            <i class="fab fa-youtube"></i>
                        </a>
                    </div>
                </div>
                <div>
                    <h4 style="margin-bottom: var(--space-4); color: var(--white);">Quick Links</h4>
                    <div style="display: flex; flex-direction: column; gap: var(--space-2);">
                        <a href="recipes.php" style="color: #ccc; text-decoration: none;">Recipe Collection</a>
                        <a href="community.php" style="color: #ccc; text-decoration: none;">Community Cookbook</a>
                        <a href="culinary-resources.php" style="color: #ccc; text-decoration: none;">Culinary Resources</a>
                        <a href="about.php" style="color: #ccc; text-decoration: none;">About Us</a>
                    </div>
                </div>
                <div>
                    <h4 style="margin-bottom: var(--space-4); color: var(--white);">Support</h4>
                    <div style="display: flex; flex-direction: column; gap: var(--space-2);">
                        <a href="contact.php" style="color: #ccc; text-decoration: none;">Contact Us</a>
                        <a href="#" style="color: #ccc; text-decoration: none;">Privacy Policy</a>
                        <a href="#" style="color: #ccc; text-decoration: none;">Cookie Policy</a>
                        <a href="#" style="color: #ccc; text-decoration: none;">FAQ</a>
                    </div>
                </div>
                <div>
                    <h4 style="margin-bottom: var(--space-4); color: var(--white);">Newsletter</h4>
                    <p style="color: #ccc; margin-bottom: var(--space-4);">
                        Subscribe to get the latest recipes and cooking tips delivered to your inbox.
                    </p>
                    <button class="btn btn-primary" onclick="openSignupModal()">
                        <i class="fas fa-envelope"></i> Subscribe Now
                    </button>
                </div>
            </div>
            <div style="border-top: 1px solid #333; padding-top: var(--space-6); text-align: center; color: #ccc;">
                <p>&copy; <?php echo date('Y'); ?> FoodFusion. All rights reserved. Made with <i class="fas fa-heart" style="color: var(--accent-color);"></i> for food lovers.</p>
            </div>
        </div>
    </footer>

    <!-- Signup Modal -->
    <div class="modal" id="signup-modal" role="dialog" aria-modal="true" aria-labelledby="signup-title">
        <div class="modal-content">
            <button class="modal-close" onclick="closeSignupModal()" aria-label="Close">&times;</button>
            <h2 id="signup-title">Join FoodFusion</h2>
            <p>Ready to share your culinary adventures? Join our community of passionate food lovers!</p>
            <div class="flex gap-4 justify-center">
                <a href="auth/register.php" class="btn btn-primary">Sign Up Now</a>
                <button class="btn btn-outline" onclick="closeSignupModal()">Maybe Later</button>
            </div>
        </div>
    </div>

    <script>
        // Login state
        const userLoggedIn = <?php echo $isLoggedInFlag; ?>;

        // Search functionality
        const searchBar = document.getElementById('search-bar');
        const suggestionsBox = document.getElementById('suggestions');
        let activeIndex = -1;
        let items = [];

        function showSuggestions(list) {
            if (!list.length) {
                suggestionsBox.style.display = 'none';
                return;
            }
            items = list;
            suggestionsBox.innerHTML = list.map((s, i) =>
                `<div class="suggestion-item" role="option" data-index="${i}" data-id="${s.id}">${s.title}</div>`
            ).join('');
            suggestionsBox.style.display = 'block';
        }

        function fetchSuggestions(q) {
            if (q.length < 2) { 
                suggestionsBox.style.display = 'none'; 
                return; 
            }
            fetch('api/search_suggestions.php?q=' + encodeURIComponent(q))
                .then(r => r.json())
                .then(data => showSuggestions(data))
                .catch(() => suggestionsBox.style.display = 'none');
        }

        let debounceTimer;
        searchBar.addEventListener('input', (e) => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => fetchSuggestions(e.target.value.trim()), 200);
        });

        searchBar.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') {
                const q = searchBar.value.trim();
                if (q) window.location.href = 'recipes.php?search=' + encodeURIComponent(q);
            }
        });

        suggestionsBox.addEventListener('click', (e) => {
            const item = e.target.closest('.suggestion-item');
            if (!item) return;
            const id = item.getAttribute('data-id');
            if (id) window.location.href = 'recipe-detail.php?id=' + id;
        });

        // Signup modal
        function openSignupModal() { 
            document.getElementById('signup-modal').style.display = 'flex'; 
        }
        function closeSignupModal() { 
            document.getElementById('signup-modal').style.display = 'none'; 
        }

        // Auto show modal for guests after 20s
        setTimeout(() => {
            if (!userLoggedIn && !localStorage.getItem('signupModalShown')) {
                openSignupModal();
                localStorage.setItem('signupModalShown', 'true');
            }
        }, 20000);

        // Close modal when clicking outside
        document.addEventListener('click', (e) => {
            if (e.target.id === 'signup-modal') {
                closeSignupModal();
            }
        });

        // Animate elements on scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('fade-in');
                }
            });
        }, observerOptions);

        // Observe elements for animation
        document.addEventListener('DOMContentLoaded', () => {
            const elementsToAnimate = document.querySelectorAll('.stat-card, .recipe-card, .event-card, .post-card');
            elementsToAnimate.forEach(el => observer.observe(el));
        });

        // Smooth scrolling for anchor links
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
    </script>
</body>
</html>