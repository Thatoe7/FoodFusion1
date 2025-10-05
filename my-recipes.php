<?php
require_once 'includes/session.php';
require_once 'includes/db_connect.php';

$user_logged_in = isLoggedIn();
// Redirect to login if not logged in
if (!isLoggedIn()) {
    header("Location: auth/login.php?redirect=my-recipes.php");
    exit;
}

// Helpers
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function excerpt($text, $len = 160) {
    $t = trim(strip_tags((string)$text));
    return mb_strlen($t) > $len ? mb_substr($t, 0, $len) . '…' : $t;
}
function total_minutes($prep, $cook) {
    return (int)$prep + (int)$cook;
}

// Get user data and database connection
$user = getCurrentUser();
$user_id = $user['user_id'];
$pdo = getDB();

// Fetch recipes created by the current user WITH JOINS to get cuisine and dietary names
$stmt = $pdo->prepare(
    "SELECT 
        r.*,
        ct.cuisine_name,
        dt.dietary_name,
        rc.category_name,
        AVG(rt.rating) as average_rating,
        COUNT(DISTINCT rt.rating_id) as rating_count,
        COUNT(DISTINCT rf.favorite_id) as favorite_count
    FROM Recipes r
    LEFT JOIN Cuisine_Types ct ON r.cuisine_id = ct.cuisine_id
    LEFT JOIN Dietary_Types dt ON r.dietary_id = dt.dietary_id
    LEFT JOIN Recipe_Categories rc ON r.category_id = rc.category_id
    LEFT JOIN Recipe_Ratings rt ON r.recipe_id = rt.recipe_id
    LEFT JOIN Recipe_Favorites rf ON r.recipe_id = rf.recipe_id
    WHERE r.user_id = ?
    GROUP BY r.recipe_id, r.title, r.slug, r.description, r.image_url,
             ct.cuisine_name, dt.dietary_name, rc.category_name,
             r.difficulty, r.servings, r.prep_time, r.cook_time,
             r.total_time, r.view_count, r.is_featured, r.user_id,
             r.is_published, r.created_at, r.updated_at
    ORDER BY r.created_at DESC
");
$stmt->execute([$user_id]);
$recipes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Recipes - FoodFusion</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/header.css">
    <link rel="stylesheet" href="assets/css/dropdown.css">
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
            --success-color: #55da5c;
            --error-color: #f44336;
            --rating-color: #FFB800;
            --favorite-color: #e74c3c;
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
            max-width: 1400px;
            margin: 0 auto;
        }

        /* Page Header */
        .page-header {
            padding: 3rem 0 2rem;
            text-align: center;
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border-radius: var(--card-radius);
            margin-bottom: 2rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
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

        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            justify-content: center;
            margin-top: 1rem;
            font-size: 0.9rem;
            color: rgba(255, 255, 255, 0.7);
        }

        .breadcrumb a {
            color: var(--accent);
            text-decoration: none;
            transition: var(--transition);
        }

        .breadcrumb a:hover {
            color: var(--accent-light);
        }

        /* Stats Summary */
        .stats-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            padding: 1.5rem;
            border-radius: var(--card-radius);
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: var(--transition);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            border-color: rgba(255, 255, 255, 0.2);
        }

        .stat-card i {
            font-size: 2rem;
            color: var(--accent);
            margin-bottom: 0.5rem;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--light);
            font-family: 'Poppins', sans-serif;
        }

        .stat-label {
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.9rem;
        }

        /* CTA Button */
        .cta-button {
            background: var(--accent);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-family: 'Poppins', sans-serif;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            border: none;
            cursor: pointer;
        }

        .cta-button:hover {
            background: var(--accent-light);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(108, 92, 231, 0.3);
        }

        /* Recipe Grid */
        .recipe-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 2rem;
        }

        .recipe-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border-radius: var(--card-radius);
            overflow: hidden;
            transition: var(--transition);
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 6px 18px rgba(0,0,0,0.12);
            display: flex;
            flex-direction: column;
            position: relative;
        }

        .recipe-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.2);
            border-color: rgba(255, 255, 255, 0.2);
        }

        .recipe-link {
            text-decoration: none;
            color: inherit;
            display: flex;
            flex-direction: column;
            flex-grow: 1;
        }

        .recipe-image {
            width: 100%;
            height: 220px;
            object-fit: cover;
            display: block;
            transition: var(--transition);
        }

        .recipe-card:hover .recipe-image {
            transform: scale(1.05);
        }

        .recipe-image-placeholder {
            width: 100%;
            height: 220px;
            background: linear-gradient(45deg, var(--accent), var(--accent-light));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2.5rem;
        }

        .recipe-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: rgba(0, 0, 0, 0.8);
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.3rem;
            z-index: 1;
            backdrop-filter: blur(10px);
        }

        .recipe-badge.published {
            color: var(--success-color);
        }

        .recipe-badge.draft {
            color: var(--gray);
        }

        .recipe-content {
            padding: 1.5rem;
            flex-grow: 1;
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
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.95rem;
            margin-bottom: 1rem;
            line-height: 1.6;
        }

        .recipe-stats {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
            padding: 0.75rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            flex-wrap: wrap;
        }

        .stat-item {
            display: flex;
            align-items: center;
            gap: 0.3rem;
            font-size: 0.85rem;
            color: rgba(255, 255, 255, 0.7);
        }

        .stat-item i {
            color: var(--accent);
        }

        .stat-item.rating {
            color: var(--rating-color);
            font-weight: 600;
        }

        .stat-item.rating i {
            color: var(--rating-color);
        }

        .recipe-meta {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .meta-tag {
            background: rgba(255, 255, 255, 0.1);
            color: rgba(255, 255, 255, 0.9);
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.3rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .meta-tag.difficulty {
            background: var(--accent);
            color: white;
            border-color: var(--accent);
        }

        .meta-tag.difficulty.easy {
            background: #4CAF50;
            border-color: #4CAF50;
        }

        .meta-tag.difficulty.medium {
            background: #FF9800;
            border-color: #FF9800;
        }

        .meta-tag.difficulty.hard {
            background: #F44336;
            border-color: #F44336;
        }

        .recipe-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            padding: 1rem 1.5rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(255, 255, 255, 0.05);
        }

        .action-group {
            display: flex;
            gap: 0.5rem;
        }

        .action-btn {
            background: rgba(255, 255, 255, 0.1);
            border: 2px solid rgba(255, 255, 255, 0.2);
            cursor: pointer;
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.9rem;
            transition: var(--transition);
            padding: 0.5rem 1rem;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            text-decoration: none;
            font-weight: 500;
        }

        .action-btn:hover {
            border-color: var(--accent);
            color: var(--accent);
            transform: translateY(-1px);
            background: rgba(255, 255, 255, 0.15);
        }

        .action-btn.delete {
            color: var(--error-color);
            border-color: var(--error-color);
        }

        .action-btn.delete:hover {
            background: var(--error-color);
            color: white;
            border-color: var(--error-color);
        }

        .recipe-date {
            font-size: 0.8rem;
            color: rgba(255, 255, 255, 0.6);
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .empty-state {
            text-align: center;
            padding: 3rem 1.5rem;
            color: rgba(255, 255, 255, 0.7);
            font-size: 1.2rem;
            max-width: 500px;
            margin: 2rem auto;
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border-radius: var(--card-radius);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .empty-state i {
            font-size: 3.5rem;
            margin-bottom: 1rem;
            color: var(--accent);
        }

        .empty-state .cta-button {
            margin-top: 1.5rem;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .page-title {
                font-size: 2.2rem;
            }

            .main-content {
                padding: 10px;
            }

            .recipe-grid {
                grid-template-columns: 1fr;
            }

            .stats-summary {
                grid-template-columns: repeat(2, 1fr);
            }

            .recipe-actions {
                flex-direction: column;
                align-items: stretch;
            }

            .action-group {
                justify-content: center;
            }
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
    </style>
</head>
<body>
    <!-- Navigation -->
    <?php require_once 'includes/header.php'; ?>

    <div class="main-content">
        <!-- Page Header -->
        <header class="page-header animate-fade">
            <h1 class="page-title">My Recipes</h1>
            <p class="page-subtitle">Manage your culinary masterpieces with ease</p>
            <div class="breadcrumb">
                <a href="index.php">Home</a> &gt; <a href="recipes.php">Recipes</a> &gt; My Recipes
            </div>
        </header>

        <?php if (!empty($recipes)): 
            // Calculate statistics
            $total_recipes = count($recipes);
            $total_views = array_sum(array_column($recipes, 'view_count'));
            $total_ratings = array_sum(array_column($recipes, 'rating_count'));
            $avg_rating = $total_ratings > 0 ? array_sum(array_map(function($r) {
                return ($r['average_rating'] ?? 0) * ($r['rating_count'] ?? 0);
            }, $recipes)) / $total_ratings : 0;
        ?>
            <div class="stats-summary animate-fade delay-1">
                <div class="stat-card">
                    <i class="fas fa-utensils"></i>
                    <div class="stat-value"><?php echo $total_recipes; ?></div>
                    <div class="stat-label">Total Recipes</div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-eye"></i>
                    <div class="stat-value"><?php echo number_format($total_views); ?></div>
                    <div class="stat-label">Total Views</div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-star"></i>
                    <div class="stat-value"><?php echo number_format($avg_rating, 1); ?></div>
                    <div class="stat-label">Average Rating</div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-comments"></i>
                    <div class="stat-value"><?php echo $total_ratings; ?></div>
                    <div class="stat-label">Total Ratings</div>
                </div>
            </div>
        <?php endif; ?>

        <div style="text-align: center; margin-bottom: 2rem;" class="animate-fade delay-2">
            <a href="recipes/create.php" class="cta-button">
                <i class="fas fa-plus"></i> Create New Recipe
            </a>
        </div>

        <?php if (empty($recipes)): ?>
            <div class="empty-state animate-fade">
                <i class="fas fa-utensils"></i>
                <p>You haven't created any recipes yet.</p>
                <p>Let's get cooking! Start by adding your first recipe.</p>
                <a href="recipes/create.php" class="cta-button">
                    <i class="fas fa-plus"></i> Create Your First Recipe
                </a>
            </div>
        <?php else: ?>
            <div class="recipe-grid" id="recipe-grid">
                <?php foreach ($recipes as $r): ?>
                <article class="recipe-card animate-fade">
                    <?php if (!$r['is_published']): ?>
                        <div class="recipe-badge draft">
                            <i class="fas fa-file-alt"></i> Draft
                        </div>
                    <?php elseif ($r['is_featured']): ?>
                        <div class="recipe-badge published">
                            <i class="fas fa-star"></i> Featured
                        </div>
                    <?php endif; ?>
                    
                    <a href="recipe-detail.php?slug=<?php echo h($r['slug']); ?>" class="recipe-link" aria-label="View <?php echo h($r['title']); ?>">
                        <?php if ($r['image_url']): ?>
                            <img src="<?php echo h($r['image_url']); ?>" alt="<?php echo h($r['title']); ?>" class="recipe-image">
                        <?php else: ?>
                            <div class="recipe-image-placeholder">
                                <i class="fas fa-utensils"></i>
                            </div>
                        <?php endif; ?>
                        
                        <div class="recipe-content">
                            <h3 class="recipe-title"><?php echo h($r['title']); ?></h3>
                            <p class="recipe-description"><?php echo h(excerpt($r['description'])); ?></p>
                            
                            <?php if ($r['average_rating'] || $r['view_count'] || $r['favorite_count']): ?>
                            <div class="recipe-stats">
                                <?php if ($r['average_rating']): ?>
                                    <div class="stat-item rating">
                                        <i class="fas fa-star"></i>
                                        <span><?php echo number_format($r['average_rating'], 1); ?></span>
                                        <span style="color: rgba(255, 255, 255, 0.5);">(<?php echo $r['rating_count']; ?>)</span>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($r['view_count'] > 0): ?>
                                    <div class="stat-item">
                                        <i class="fas fa-eye"></i>
                                        <span><?php echo number_format($r['view_count']); ?></span>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($r['favorite_count'] > 0): ?>
                                    <div class="stat-item">
                                        <i class="fas fa-heart"></i>
                                        <span><?php echo $r['favorite_count']; ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                            
                            <div class="recipe-meta">
                                <?php if ($r['cuisine_name']): ?>
                                    <span class="meta-tag">
                                        <i class="fas fa-globe"></i> <?php echo h($r['cuisine_name']); ?>
                                    </span>
                                <?php endif; ?>
                                
                                <span class="meta-tag">
                                    <i class="fas fa-clock"></i> <?php echo total_minutes($r['prep_time'], $r['cook_time']); ?> min
                                </span>
                                
                                <span class="meta-tag">
                                    <i class="fas fa-users"></i> <?php echo (int)$r['servings']; ?> servings
                                </span>
                                
                                <?php if ($r['dietary_name']): ?>
                                    <span class="meta-tag">
                                        <i class="fas fa-leaf"></i> <?php echo h($r['dietary_name']); ?>
                                    </span>
                                <?php endif; ?>
                                
                                <?php if ($r['difficulty']): ?>
                                    <span class="meta-tag difficulty <?php echo strtolower($r['difficulty']); ?>">
                                        <i class="fas fa-signal"></i> <?php echo h($r['difficulty']); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </a>
                    
                    <div class="recipe-actions">
                        <div class="recipe-date">
                            <i class="fas fa-calendar"></i>
                            <?php echo date('M j, Y', strtotime($r['created_at'])); ?>
                        </div>
                        <div class="action-group">
                            <a href="recipes/edit.php?id=<?php echo (int)$r['recipe_id']; ?>" class="action-btn" title="Edit Recipe">
                                <i class="fas fa-pencil-alt"></i> Edit
                            </a>
                            <form action="recipes/delete.php" method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this recipe? This action cannot be undone.');">
                                <input type="hidden" name="recipe_id" value="<?php echo (int)$r['recipe_id']; ?>">
                                <button type="submit" class="action-btn delete" title="Delete Recipe">
                                    <i class="fas fa-trash-alt"></i> Delete
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    <script src="assets/js/dropdown.js"></script>

    <script>
        // Animate recipe cards on scroll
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

            // Enhanced recipe card interactions
            document.querySelectorAll('.recipe-card').forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-10px)';
                });
                
                card.addEventListener('mouseleave', function() {
                    if (this.style.opacity === '1') {
                        this.style.transform = 'translateY(0)';
                    }
                });
            });
        });
    </script>
</body>
</html>