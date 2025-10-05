<?php
require_once 'includes/session.php';
require_once 'includes/db_connect.php';

$user_logged_in = isLoggedIn();

if (!isLoggedIn()) {
    header("Location: auth/login.php?redirect=favorites.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$pdo = getDB();

// Fetch user data for header profile
$user_stmt = $pdo->prepare("SELECT first_name, last_name, username, email, profile_image FROM Users WHERE user_id = ?");
$user_stmt->execute([$user_id]);
$user = $user_stmt->fetch(PDO::FETCH_ASSOC);

// Fetch favorite recipes for the user with additional details
$stmt = $pdo->prepare(
    "SELECT 
        r.recipe_id, 
        r.title, 
        r.description, 
        r.slug, 
        r.image_url,
        r.prep_time,
        r.cook_time,
        r.difficulty,
        r.servings,
        ct.cuisine_name,
        dt.dietary_name,
        rf.created_at as favorited_at,
        AVG(rt.rating) as average_rating,
        COUNT(rt.rating_id) as rating_count
     FROM Recipes r
     JOIN Recipe_Favorites rf ON r.recipe_id = rf.recipe_id
     LEFT JOIN Cuisine_Types ct ON r.cuisine_id = ct.cuisine_id
     LEFT JOIN Dietary_Types dt ON r.dietary_id = dt.dietary_id
     LEFT JOIN Recipe_Ratings rt ON r.recipe_id = rt.recipe_id
     WHERE rf.user_id = ? AND r.is_published = TRUE
     GROUP BY r.recipe_id
     ORDER BY rf.created_at DESC"
);
$stmt->execute([$user_id]);
$recipes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Favorites - FoodFusion</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/header.css">
    <style>
        :root {
            --primary: #0f0f0f;
            --secondary: #1a1a1a;
            --tertiary: #252525;
            --light: #ffffff;
            --gray-light: #a0a0a0;
            --gray: #6b7280;
            --accent: #6C5CE7;
            --accent-light: #8a7eec;
            --accent-dark: #5649c4;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --favorite: #ec4899;
            --card-radius: 16px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            color: var(--light);
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            background-attachment: fixed;
            line-height: 1.6;
            padding-top: 80px;
            min-height: 100vh;
        }

        .main-content {
            width: 100%;
            padding: 2rem;
            max-width: 1400px;
            margin: 0 auto;
        }

        /* Page Header */
        .page-header {
            text-align: center;
            padding: 3rem 0;
            margin-bottom: 3rem;
        }

        .page-title {
            font-family: 'Poppins', sans-serif;
            font-size: 3.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, var(--light) 0%, var(--favorite) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .page-subtitle {
            font-size: 1.25rem;
            color: var(--gray-light);
            margin-bottom: 2rem;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }

        .stats-container {
            display: flex;
            justify-content: center;
            gap: 2rem;
            margin-top: 2rem;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            padding: 1.5rem 2rem;
            border-radius: var(--card-radius);
            border: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
            transition: var(--transition);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            border-color: var(--accent);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--light);
            display: block;
        }

        .stat-label {
            color: var(--gray-light);
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Recipe Grid */
        .recipe-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .recipe-card {
            background: var(--tertiary);
            border-radius: var(--card-radius);
            overflow: hidden;
            transition: var(--transition);
            border: 1px solid rgba(255, 255, 255, 0.08);
            box-shadow: var(--shadow);
            position: relative;
        }

        .recipe-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-lg);
            border-color: rgba(255, 255, 255, 0.15);
        }

        .recipe-link {
            text-decoration: none;
            color: inherit;
            display: flex;
            flex-direction: column;
            height: 100%;
        }

        .recipe-image-wrapper {
            position: relative;
            width: 100%;
            height: 240px;
            overflow: hidden;
        }

        .recipe-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: var(--transition);
        }

        .recipe-card:hover .recipe-image {
            transform: scale(1.08);
        }

        .recipe-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(to bottom, transparent 0%, rgba(0,0,0,0.8) 100%);
            opacity: 0;
            transition: var(--transition);
        }

        .recipe-card:hover .recipe-overlay {
            opacity: 1;
        }

        .recipe-actions {
            position: absolute;
            top: 1rem;
            right: 1rem;
            display: flex;
            gap: 0.5rem;
            opacity: 0;
            transform: translateY(-10px);
            transition: var(--transition);
        }

        .recipe-card:hover .recipe-actions {
            opacity: 1;
            transform: translateY(0);
        }

        .action-btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: none;
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(10px);
            color: var(--light);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: var(--transition);
            font-size: 1rem;
        }

        .action-btn:hover {
            transform: scale(1.1);
        }

        .unfavorite-btn {
            background: rgba(236, 72, 153, 0.9);
        }

        .unfavorite-btn:hover {
            background: var(--favorite);
        }

        .recipe-content {
            padding: 1.75rem;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }

        .recipe-title {
            font-family: 'Poppins', sans-serif;
            font-size: 1.4rem;
            font-weight: 600;
            color: var(--light);
            margin-bottom: 0.75rem;
            line-height: 1.3;
        }

        .recipe-description {
            color: var(--gray-light);
            font-size: 0.95rem;
            margin-bottom: 1.25rem;
            line-height: 1.5;
            flex: 1;
        }

        .recipe-meta {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1.25rem;
            flex-wrap: wrap;
        }

        .meta-tag {
            background: rgba(255, 255, 255, 0.08);
            color: var(--light);
            padding: 0.4rem 0.9rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.4rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: var(--transition);
        }

        .meta-tag:hover {
            background: rgba(255, 255, 255, 0.12);
        }

        .meta-tag.difficulty.easy {
            background: rgba(16, 185, 129, 0.2);
            color: #10b981;
            border-color: rgba(16, 185, 129, 0.3);
        }

        .meta-tag.difficulty.medium {
            background: rgba(245, 158, 11, 0.2);
            color: #f59e0b;
            border-color: rgba(245, 158, 11, 0.3);
        }

        .meta-tag.difficulty.hard {
            background: rgba(239, 68, 68, 0.2);
            color: #ef4444;
            border-color: rgba(239, 68, 68, 0.3);
        }

        .recipe-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 1.25rem;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            font-size: 0.85rem;
        }

        .recipe-rating {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--gray-light);
        }

        .stars {
            display: flex;
            gap: 0.1rem;
        }

        .stars i {
            color: #fbbf24;
        }

        .rating-count {
            font-size: 0.8rem;
        }

        .favorited-date {
            color: var(--gray-light);
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 5rem 2rem;
            background: rgba(255, 255, 255, 0.03);
            backdrop-filter: blur(10px);
            border: 2px dashed rgba(255, 255, 255, 0.1);
            border-radius: var(--card-radius);
            margin: 2rem auto;
            max-width: 500px;
        }

        .empty-state i {
            font-size: 5rem;
            color: var(--accent);
            margin-bottom: 1.5rem;
            opacity: 0.8;
        }

        .empty-state h2 {
            font-family: 'Poppins', sans-serif;
            font-size: 2rem;
            margin-bottom: 1rem;
            color: var(--light);
        }

        .empty-state p {
            color: var(--gray-light);
            margin-bottom: 2rem;
            font-size: 1.1rem;
            line-height: 1.6;
        }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.875rem 2rem;
            border-radius: 12px;
            border: 2px solid var(--accent);
            background: var(--accent);
            text-decoration: none;
            color: white;
            font-weight: 600;
            transition: var(--transition);
            font-family: 'Poppins', sans-serif;
            cursor: pointer;
            font-size: 1rem;
        }

        .btn:hover {
            background: var(--accent-light);
            border-color: var(--accent-light);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(108, 92, 231, 0.3);
        }

        .btn-outline {
            background: transparent;
            color: var(--accent);
        }

        .btn-outline:hover {
            background: var(--accent);
            color: white;
        }

        /* Toast notification */
        .toast {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            background: var(--tertiary);
            backdrop-filter: blur(10px);
            padding: 1rem 1.5rem;
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            display: none;
            align-items: center;
            gap: 0.75rem;
            z-index: 1000;
            animation: slideIn 0.3s ease;
            color: var(--light);
            box-shadow: var(--shadow-lg);
            max-width: 350px;
        }

        .toast.show {
            display: flex;
        }

        .toast.success {
            border-left: 4px solid var(--success);
        }

        .toast.error {
            border-left: 4px solid var(--danger);
        }

        @keyframes slideIn {
            from {
                transform: translateX(400px);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        /* Animations */
        @keyframes fadeInUp {
            from { 
                opacity: 0; 
                transform: translateY(30px); 
            }
            to { 
                opacity: 1; 
                transform: translateY(0); 
            }
        }

        .animate-fade {
            animation: fadeInUp 0.6s ease forwards;
        }
        
        .delay-1 { animation-delay: 0.1s; }
        .delay-2 { animation-delay: 0.2s; }
        .delay-3 { animation-delay: 0.3s; }

        /* Loading states */
        .loading {
            opacity: 0.7;
            pointer-events: none;
        }

        /* Responsive Design */
        @media (max-width: 1200px) {
            .recipe-grid {
                grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 1rem;
            }
            
            .page-title {
                font-size: 2.5rem;
            }
            
            .recipe-grid {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }
            
            .stats-container {
                flex-direction: column;
                gap: 1rem;
            }
            
            .stat-card {
                padding: 1.25rem 1.5rem;
            }
        }

        @media (max-width: 480px) {
            .page-title {
                font-size: 2rem;
            }
            
            .page-subtitle {
                font-size: 1.1rem;
            }
            
            .recipe-content {
                padding: 1.25rem;
            }
        }
    </style>
</head>
<body>
    <?php require_once 'includes/header.php'; ?>
    
    <!-- Toast Notification -->
    <div id="toast" class="toast">
        <i class="fas fa-check-circle"></i>
        <span id="toast-message"></span>
    </div>
    
    <div class="main-content">
        <!-- Page Header -->
        <header class="page-header animate-fade">
            <h1 class="page-title"><i class="fas fa-heart"></i> My Favorites</h1>
            <p class="page-subtitle">Your personal collection of saved recipes, always at your fingertips</p>
            
            <div class="stats-container animate-fade delay-1">
                <div class="stat-card">
                    <span class="stat-number"><?php echo count($recipes); ?></span>
                    <span class="stat-label">Saved Recipes</span>
                </div>
                <div class="stat-card">
                    <span class="stat-number">
                        <?php 
                        $cuisine_count = count(array_unique(array_column($recipes, 'cuisine_name')));
                        echo $cuisine_count > 0 ? $cuisine_count : '0';
                        ?>
                    </span>
                    <span class="stat-label">Different Cuisines</span>
                </div>
                <div class="stat-card">
                    <span class="stat-number">
                        <?php
                        $total_time = 0;
                        foreach ($recipes as $recipe) {
                            $total_time += ($recipe['prep_time'] + $recipe['cook_time']);
                        }
                        echo $total_time > 0 ? round($total_time / 60, 1) . 'h' : '0';
                        ?>
                    </span>
                    <span class="stat-label">Total Cooking Time</span>
                </div>
            </div>
        </header>
        
        <?php if (empty($recipes)): ?>
            <div class="empty-state animate-fade">
                <i class="fas fa-heart-broken"></i>
                <h2>No Favorites Yet</h2>
                <p>Start building your personal recipe collection by saving recipes that inspire you. Your favorites will appear here for easy access.</p>
                <a class="btn" href="recipes.php">
                    <i class="fas fa-search"></i> Discover Recipes
                </a>
            </div>
        <?php else: ?>
            <div class="recipe-grid">
                <?php foreach ($recipes as $index => $r): ?>
                    <div class="recipe-card animate-fade delay-<?php echo ($index % 3) + 1; ?>">
                        <div class="recipe-image-wrapper">
                            <a href="recipe-detail.php?slug=<?= urlencode($r['slug']) ?>" class="recipe-link">
                                <img class="recipe-image" 
                                     src="<?= htmlspecialchars($r['image_url'] ?: 'images/placeholder-recipe.jpg') ?>" 
                                     alt="<?= htmlspecialchars($r['title']) ?>"
                                     loading="lazy">
                                <div class="recipe-overlay"></div>
                            </a>
                            <div class="recipe-actions">
                                <button class="action-btn unfavorite-btn" 
                                        onclick="removeFavorite(event, <?= $r['recipe_id'] ?>, this)"
                                        title="Remove from favorites">
                                    <i class="fas fa-heart"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="recipe-content">
                            <h3 class="recipe-title"><?= htmlspecialchars($r['title']) ?></h3>
                            <p class="recipe-description"><?= htmlspecialchars(mb_strimwidth(strip_tags($r['description']), 0, 120, '…')) ?></p>
                            
                            <div class="recipe-meta">
                                <?php if ($r['cuisine_name']): ?>
                                    <span class="meta-tag">
                                        <i class="fas fa-globe"></i> <?= htmlspecialchars($r['cuisine_name']) ?>
                                    </span>
                                <?php endif; ?>
                                
                                <?php if ($r['dietary_name']): ?>
                                    <span class="meta-tag">
                                        <i class="fas fa-leaf"></i> <?= htmlspecialchars($r['dietary_name']) ?>
                                    </span>
                                <?php endif; ?>
                                
                                <?php if ($r['difficulty']): ?>
                                    <span class="meta-tag difficulty <?= strtolower($r['difficulty']) ?>">
                                        <i class="fas fa-signal"></i> <?= htmlspecialchars($r['difficulty']) ?>
                                    </span>
                                <?php endif; ?>
                                
                                <?php if ($r['prep_time'] || $r['cook_time']): ?>
                                    <span class="meta-tag">
                                        <i class="fas fa-clock"></i> <?= ($r['prep_time'] + $r['cook_time']) ?> min
                                    </span>
                                <?php endif; ?>
                                
                                <?php if ($r['servings']): ?>
                                    <span class="meta-tag">
                                        <i class="fas fa-users"></i> <?= (int)$r['servings'] ?> servings
                                    </span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="recipe-footer">
                                <div class="recipe-rating">
                                    <?php if ($r['rating_count'] > 0): ?>
                                        <div class="stars">
                                            <?php
                                            $rating = round($r['average_rating']);
                                            for ($i = 1; $i <= 5; $i++): 
                                                if ($i <= $rating): ?>
                                                    <i class="fas fa-star"></i>
                                                <?php else: ?>
                                                    <i class="far fa-star"></i>
                                                <?php endif;
                                            endfor; ?>
                                        </div>
                                        <span class="rating-count"><?= number_format($r['average_rating'], 1) ?> (<?= $r['rating_count'] ?>)</span>
                                    <?php else: ?>
                                        <span>No ratings yet</span>
                                    <?php endif; ?>
                                </div>
                                <div class="favorited-date" title="Added to favorites on <?= date('F j, Y', strtotime($r['favorited_at'])) ?>">
                                    <i class="fas fa-calendar-plus"></i>
                                    <?= date('M j, Y', strtotime($r['favorited_at'])) ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <script src="assets/js/dropdown.js"></script>
    <script>
        // Enhanced animations for recipe cards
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

        document.addEventListener('DOMContentLoaded', function() {
            const recipeCards = document.querySelectorAll('.recipe-card');
            recipeCards.forEach(card => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(30px)';
                card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
                observer.observe(card);
            });

            // Enhanced recipe card hover effects
            document.querySelectorAll('.recipe-card').forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-8px)';
                });
                
                card.addEventListener('mouseleave', function() {
                    if (this.style.opacity === '1') {
                        this.style.transform = 'translateY(0)';
                    }
                });
            });
        });

        function showToast(message, type = 'success') {
            const toast = document.getElementById('toast');
            const toastMessage = document.getElementById('toast-message');
            const toastIcon = toast.querySelector('i');
            
            toastMessage.textContent = message;
            toast.className = 'toast'; // Reset classes
            toast.classList.add(type);
            
            // Update icon based on type
            if (type === 'success') {
                toastIcon.className = 'fas fa-check-circle';
            } else if (type === 'error') {
                toastIcon.className = 'fas fa-exclamation-circle';
            }
            
            toast.classList.add('show');
            
            setTimeout(() => {
                toast.classList.remove('show');
            }, 4000);
        }
        
        async function removeFavorite(event, recipeId, button) {
            event.preventDefault();
            event.stopPropagation();
            
            // Get the card element
            const card = button.closest('.recipe-card');
            
            // Add loading state
            card.classList.add('loading');
            button.disabled = true;
            
            try {
                const formData = new FormData();
                formData.append('recipe_id', recipeId);
                
                const response = await fetch('api/toggle_favorite.php', { 
                    method: 'POST', 
                    body: formData 
                });
                
                const data = await response.json();
                
                if (data.success) {
                    // Animate card removal
                    card.style.opacity = '0';
                    card.style.transform = 'scale(0.8) translateY(20px)';
                    
                    setTimeout(() => {
                        card.remove();
                        
                        // Update stats if they exist
                        updateStatsAfterRemoval();
                        
                        showToast('Recipe removed from favorites', 'success');
                    }, 300);
                } else {
                    showToast(data.message || 'Failed to remove favorite', 'error');
                    card.classList.remove('loading');
                    button.disabled = false;
                }
                
            } catch (error) {
                console.error('Network error:', error);
                showToast('Network error. Please try again.', 'error');
                card.classList.remove('loading');
                button.disabled = false;
            }
        }

        function updateStatsAfterRemoval() {
            const remainingCards = document.querySelectorAll('.recipe-card');
            const countElement = document.querySelector('.stat-number:first-child');
            
            if (countElement && remainingCards.length >= 0) {
                countElement.textContent = remainingCards.length;
                
                // Update cuisine count
                const cuisines = new Set();
                remainingCards.forEach(card => {
                    const cuisineElement = card.querySelector('.meta-tag:first-child');
                    if (cuisineElement) {
                        cuisines.add(cuisineElement.textContent.trim());
                    }
                });
                
                const cuisineCountElement = document.querySelectorAll('.stat-number')[1];
                if (cuisineCountElement) {
                    cuisineCountElement.textContent = cuisines.size;
                }
                
                // Update total time
                let totalTime = 0;
                remainingCards.forEach(card => {
                    const timeElement = card.querySelector('.meta-tag:nth-child(4)'); // Adjust selector as needed
                    if (timeElement) {
                        const timeText = timeElement.textContent;
                        const minutes = parseInt(timeText) || 0;
                        totalTime += minutes;
                    }
                });
                
                const timeElement = document.querySelectorAll('.stat-number')[2];
                if (timeElement) {
                    timeElement.textContent = totalTime > 0 ? Math.round(totalTime / 60) + 'h' : '0';
                }
                
                // Show empty state if no recipes left
                if (remainingCards.length === 0) {
                    setTimeout(() => {
                        location.reload();
                    }, 1000);
                }
            }
        }
    </script>
</body>
</html>