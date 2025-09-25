
<?php
require_once 'includes/session.php';
require_once 'includes/db_connect.php';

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

// Fetch recipes created by the current user
$stmt = $pdo->prepare("SELECT r.*, ct.cuisine_name, dt.dietary_name
                       FROM Recipes r
                       LEFT JOIN Cuisine_Types ct ON ct.cuisine_id = r.cuisine_id
                       LEFT JOIN Dietary_Types dt ON dt.dietary_id = r.dietary_id
                       WHERE r.user_id = ?
                       ORDER BY r.created_at DESC");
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
            --success-color: #55da5c;
            --error-color: #f44336;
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
            background: linear-gradient(135deg, #f8f9fa 0%, #fff 100%);
            min-height: 100vh;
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

        /* Page Header */
        .page-header {
            background: linear-gradient(135deg, var(--accent-color) 0%, var(--hover-color) 100%);
            padding: 3rem 0 2rem;
            text-align: center;
            color: white;
            margin-bottom: 3rem;
        }

        .page-title {
            font-family: 'Poppins', sans-serif;
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }

        .page-subtitle {
            font-size: 1.2rem;
            opacity: 0.9;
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
        }

        .breadcrumb a {
            color: white;
            text-decoration: none;
            opacity: 0.8;
        }

        .breadcrumb a:hover {
            opacity: 1;
        }

        /* Container */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem 4rem;
        }

        /* CTA Button */
        .cta-button {
            background: var(--accent-color);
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
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }

        .cta-button:hover {
            background: var(--hover-color);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.25);
        }

        /* Recipe Grid */
        .recipe-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 2rem;
        }

        .recipe-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 8px 30px var(--card-shadow);
            overflow: hidden;
            transition: var(--transition);
            display: flex;
            flex-direction: column;
            position: relative;
        }

        .recipe-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.1);
        }

        .recipe-card a {
            text-decoration: none;
            color: inherit;
        }

        .recipe-image {
            width: 100%;
            height: 220px;
            object-fit: cover;
            display: block;
            border-bottom: 2px solid var(--divider-color);
        }

        .recipe-image-placeholder {
            width: 100%;
            height: 220px;
            background: linear-gradient(45deg, var(--accent-color), var(--hover-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2.5rem;
        }

        .recipe-content {
            padding: 1.5rem;
            flex-grow: 1;
        }

        .recipe-title {
            font-family: 'Poppins', sans-serif;
            font-size: 1.6rem;
            font-weight: 600;
            color: var(--primary-text);
            margin-bottom: 0.75rem;
        }

        .recipe-description {
            color: var(--secondary-text);
            font-size: 1rem;
            margin-bottom: 1.25rem;
            line-height: 1.6;
        }

        .recipe-meta {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(100px, 1fr));
            gap: 1rem;
            font-size: 0.95rem;
            color: var(--secondary-text);
            margin-bottom: 1.25rem;
        }

        .recipe-meta span {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: #f8f9fa;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            border: 1px solid var(--divider-color);
        }

        .recipe-actions {
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
            padding: 1rem 1.5rem;
            border-top: 1px solid var(--divider-color);
            background: #f8f9fa;
        }

        .action-btn {
            background: none;
            border: none;
            cursor: pointer;
            color: var(--secondary-text);
            font-size: 1.1rem;
            transition: var(--transition);
            padding: 0.5rem;
        }

        .action-btn:hover {
            color: var(--accent-color);
            transform: scale(1.15);
        }

        .action-btn.delete {
            color: var(--error-color);
        }

        .action-btn.delete:hover {
            color: #d32f2f;
        }

        .empty-state {
            text-align: center;
            padding: 3rem 1.5rem;
            color: var(--secondary-text);
            font-size: 1.2rem;
            max-width: 500px;
            margin: 2rem auto;
            background: white;
            border-radius: 16px;
            box-shadow: 0 8px 30px var(--card-shadow);
        }

        .empty-state i {
            font-size: 3.5rem;
            margin-bottom: 1rem;
            color: var(--accent-color);
        }

        .empty-state .cta-button {
            margin-top: 1.5rem;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .nav-menu {
                display: none;
            }

            .page-title {
                font-size: 2.2rem;
            }

            .container {
                padding: 0 1rem 3rem;
            }

            .recipe-grid {
                grid-template-columns: 1fr;
            }

            .recipe-card {
                max-width: 400px;
                margin-left: auto;
                margin-right: auto;
            }

            .recipe-meta {
                grid-template-columns: 1fr 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="nav-container">
            <a href="index.php" class="logo">FoodFusion</a>
            <ul class="nav-menu">
                <li><a href="index.php" class="nav-link">Home</a></li>
                <li><a href="about.php" class="nav-link">About Us</a></li>
                <li><a href="recipes.php" class="nav-link active">Recipes</a></li>
                <li><a href="community.php" class="nav-link">Community</a></li>
                <li><a href="contact.php" class="nav-link">Contact</a></li>
                <li><a href="resources.php" class="nav-link">Resources</a></li>
            </ul>
            <div class="profile-dropdown">
                <a href="#" class="profile-button">
                    <div class="profile-avatar"><?php echo strtoupper(substr($user['first_name'], 0, 1)); ?></div>
                    <?php echo h($user['first_name']); ?>
                </a>
            </div>
        </div>
    </nav>

    <!-- Page Header -->
    <header class="page-header">
        <h1 class="page-title">My Recipes</h1>
        <p class="page-subtitle">Manage your culinary masterpieces with ease</p>
        <div class="breadcrumb">
            <a href="index.php">Home</a> &gt; <a href="recipes.php">Recipes</a> &gt; My Recipes
        </div>
    </header>

    <!-- Container -->
    <div class="container">
        <div style="text-align: center; margin-bottom: 2rem;">
            <a href="recipes/create.php" class="cta-button">
                <i class="fas fa-plus"></i> Create New Recipe
            </a>
        </div>

        <?php if (empty($recipes)): ?>
            <div class="empty-state">
                <i class="fas fa-utensils"></i>
                <p>You haven't created any recipes yet.</p>
                <p>Let's get cooking! Start by adding your first recipe.</p>
                <a href="recipes/create.php" class="cta-button">
                    <i class="fas fa-plus"></i> Create Your First Recipe
                </a>
            </div>
        <?php else: ?>
            <div class="recipe-grid" id="recipe-grid">
                <?php foreach ($recipes as $r):
                    $img = $r['image_url'] ?: 'images/placeholder-recipe.jpg';
                ?>
                <article class="recipe-card" data-cuisine="<?php echo h($r['cuisine_name']); ?>" data-dietary="<?php echo h($r['dietary_name'] ?: 'None'); ?>">
                    <a href="recipe-detail.php?id=<?php echo (int)$r['recipe_id']; ?>" aria-label="View <?php echo h($r['title']); ?>">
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
                            <div class="recipe-meta">
                                <span><i class="fas fa-utensils"></i> <?php echo h($r['cuisine_name']); ?></span>
                                <span><i class="fas fa-clock"></i> <?php echo total_minutes($r['prep_time'], $r['cook_time']); ?> min</span>
                                <span><i class="fas fa-users"></i> <?php echo (int)$r['servings']; ?> servings</span>
                                <?php if ($r['dietary_name']): ?>
                                    <span><i class="fas fa-leaf"></i> <?php echo h($r['dietary_name']); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </a>
                    <div class="recipe-actions">
                        <a href="recipes/edit.php?id=<?php echo (int)$r['recipe_id']; ?>" class="action-btn" title="Edit Recipe" aria-label="Edit <?php echo h($r['title']); ?>">
                            <i class="fas fa-pencil-alt"></i>
                        </a>
                        <form action="recipes/delete.php" method="POST" onsubmit="return confirm('Are you sure you want to delete this recipe?');">
                            <input type="hidden" name="recipe_id" value="<?php echo (int)$r['recipe_id']; ?>">
                            <button type="submit" class="action-btn delete" title="Delete Recipe" aria-label="Delete <?php echo h($r['title']); ?>">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </form>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <script src="assets/js/dropdown.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const recipeCards = document.querySelectorAll('.recipe-card');

            // Initial animation for recipe cards
            recipeCards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                setTimeout(() => {
                    card.style.transition = 'all 0.3s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });

            console.log('My Recipes page loaded successfully!');
        });
    </script>
</body>
</html>
