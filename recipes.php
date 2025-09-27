<?php
require_once 'includes/session.php';
require_once 'includes/db_connect.php';

// Get current user data
$user = getCurrentUser();
$user_logged_in = isLoggedIn();

// Get the PDO connection
$pdo = getDB();

// Get search and filter parameters
$search = $_GET['search'] ?? '';
$cuisine_filter = $_GET['cuisine'] ?? '';
$dietary_filter = $_GET['dietary'] ?? '';
$difficulty_filter = $_GET['difficulty'] ?? '';
$sort_by = $_GET['sort'] ?? 'created_at';

// Build SQL query with filters
$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(title LIKE ? OR description LIKE ? OR cuisine_type LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
}

if (!empty($cuisine_filter)) {
    $where_conditions[] = "cuisine_type = ?";
    $params[] = $cuisine_filter;
}

if (!empty($dietary_filter)) {
    $where_conditions[] = "dietary_type = ?";
    $params[] = $dietary_filter;
}

if (!empty($difficulty_filter)) {
    $where_conditions[] = "difficulty = ?";
    $params[] = $difficulty_filter;
}

// Valid sort options
$valid_sorts = ['created_at', 'title', 'difficulty', 'prep_time'];
if (!in_array($sort_by, $valid_sorts)) {
    $sort_by = 'created_at';
}

// Build final query
$base_query = "SELECT r.*, u.first_name, u.last_name 
               FROM Recipes r 
               LEFT JOIN Users u ON r.user_id = u.user_id";

if (!empty($where_conditions)) {
    $base_query .= " WHERE " . implode(" AND ", $where_conditions);
}

$base_query .= " ORDER BY r.$sort_by DESC";

// Execute query
$stmt = $pdo->prepare($base_query);
$stmt->execute($params);
$recipes = $stmt->fetchAll();

// Get unique values for filter dropdowns
$cuisines = $pdo->query("SELECT DISTINCT cuisine_type FROM Recipes WHERE cuisine_type IS NOT NULL ORDER BY cuisine_type")->fetchAll();
$dietary_types = $pdo->query("SELECT DISTINCT dietary_type FROM Recipes WHERE dietary_type IS NOT NULL ORDER BY dietary_type")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recipe Collection - FoodFusion</title>
    <meta name="description" content="Discover delicious recipes from our global community of food enthusiasts. Browse by cuisine, dietary preferences, and difficulty level.">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <!-- Jevelin Theme CSS -->
    <link rel="stylesheet" href="assets/css/jevelin-theme.css">
    
    <style>
        /* Page-specific styles */
        body {
            padding-top: 80px;
        }
        
        /* Page Header */
        .page-header {
            background: linear-gradient(135deg, var(--bg-primary) 0%, var(--bg-secondary) 100%);
            padding: var(--space-16) 0 var(--space-12);
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .page-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="50" cy="50" r="1" fill="%23e9ecef" opacity="0.1"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
            opacity: 0.5;
        }
        
        .page-title {
            font-size: var(--text-5xl);
            font-weight: 700;
            margin-bottom: var(--space-4);
            background: linear-gradient(135deg, var(--text-primary) 0%, var(--accent-color) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            position: relative;
            z-index: 1;
        }
        
        .page-subtitle {
            font-size: var(--text-xl);
            color: var(--text-secondary);
            max-width: 600px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
        }
        
        /* Filters Section */
        .filters-section {
            background: var(--white);
            padding: var(--space-8) 0;
            border-bottom: 1px solid var(--border-light);
            position: sticky;
            top: 80px;
            z-index: var(--z-sticky);
            box-shadow: 0 2px 10px var(--shadow-light);
        }
        
        .filters-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 var(--space-6);
        }
        
        .filters-row {
            display: flex;
            gap: var(--space-4);
            align-items: center;
            flex-wrap: wrap;
            margin-bottom: var(--space-4);
        }
        
        .search-box {
            flex: 1;
            min-width: 300px;
            position: relative;
        }
        
        .search-input {
            width: 100%;
            padding: var(--space-3) var(--space-4) var(--space-3) var(--space-10);
            border: 2px solid var(--border-medium);
            border-radius: var(--radius-lg);
            font-size: var(--text-base);
            transition: var(--transition-normal);
            background: var(--white);
        }
        
        .search-input:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(231, 76, 60, 0.1);
        }
        
        .search-icon {
            position: absolute;
            left: var(--space-3);
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-light);
            font-size: var(--text-lg);
        }
        
        .filter-group {
            display: flex;
            gap: var(--space-3);
            align-items: center;
            flex-wrap: wrap;
        }
        
        .filter-select {
            padding: var(--space-3) var(--space-4);
            border: 2px solid var(--border-medium);
            border-radius: var(--radius-lg);
            background: var(--white);
            font-size: var(--text-sm);
            cursor: pointer;
            transition: var(--transition-fast);
            min-width: 150px;
        }
        
        .filter-select:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(231, 76, 60, 0.1);
        }
        
        .results-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: var(--space-4);
            font-size: var(--text-sm);
            color: var(--text-secondary);
        }
        
        .clear-filters {
            background: none;
            border: none;
            color: var(--accent-color);
            cursor: pointer;
            text-decoration: underline;
            font-size: var(--text-sm);
            transition: var(--transition-fast);
        }
        
        .clear-filters:hover {
            color: var(--accent-dark);
        }
        
        /* Recipe Grid */
        .recipes-section {
            padding: var(--space-16) 0;
        }
        
        .recipes-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 var(--space-6);
        }
        
        .recipe-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: var(--space-8);
            margin-top: var(--space-8);
        }
        
        .recipe-card {
            background: var(--white);
            border-radius: var(--radius-2xl);
            box-shadow: 0 4px 20px var(--shadow-light);
            overflow: hidden;
            transition: var(--transition-normal);
            cursor: pointer;
            position: relative;
        }
        
        .recipe-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px var(--shadow-medium);
        }
        
        .recipe-image {
            width: 100%;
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
            font-size: var(--text-sm);
            margin-bottom: var(--space-4);
            line-height: 1.6;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .recipe-meta {
            display: flex;
            gap: var(--space-2);
            margin-bottom: var(--space-4);
            flex-wrap: wrap;
        }
        
        .meta-item {
            background: var(--bg-secondary);
            color: var(--text-secondary);
            padding: var(--space-1) var(--space-3);
            border-radius: var(--radius-full);
            font-size: var(--text-xs);
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: var(--space-1);
        }
        
        .meta-item.difficulty {
            background: var(--accent-color);
            color: var(--white);
        }
        
        .meta-item.difficulty.easy {
            background: #27ae60;
        }
        
        .meta-item.difficulty.medium {
            background: #f39c12;
        }
        
        .meta-item.difficulty.hard {
            background: #e74c3c;
        }
        
        .recipe-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: var(--space-4);
            border-top: 1px solid var(--border-light);
        }
        
        .recipe-author {
            font-size: var(--text-sm);
            color: var(--text-secondary);
        }
        
        .recipe-date {
            font-size: var(--text-xs);
            color: var(--text-light);
        }
        
        /* No Results */
        .no-results {
            text-align: center;
            padding: var(--space-16) var(--space-8);
            color: var(--text-secondary);
        }
        
        .no-results i {
            font-size: var(--text-5xl);
            color: var(--text-light);
            margin-bottom: var(--space-4);
        }
        
        .no-results h3 {
            font-size: var(--text-2xl);
            margin-bottom: var(--space-2);
        }
        
        /* Loading Animation */
        .loading {
            display: none;
            text-align: center;
            padding: var(--space-8);
        }
        
        .spinner {
            border: 4px solid var(--border-light);
            border-top: 4px solid var(--accent-color);
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto var(--space-4);
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .page-title {
                font-size: var(--text-3xl);
            }
            
            .page-subtitle {
                font-size: var(--text-lg);
            }
            
            .filters-row {
                flex-direction: column;
                align-items: stretch;
            }
            
            .search-box {
                min-width: auto;
            }
            
            .filter-group {
                justify-content: center;
            }
            
            .recipe-grid {
                grid-template-columns: 1fr;
            }
            
            .results-info {
                flex-direction: column;
                gap: var(--space-2);
            }
        }
        
        @media (max-width: 480px) {
            .filters-container {
                padding: 0 var(--space-4);
            }
            
            .recipes-container {
                padding: 0 var(--space-4);
            }
            
            .recipe-card {
                border-radius: var(--radius-xl);
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <?php require_once 'includes/header.php'; ?>


    <!-- Page Header -->
    <header class="page-header">
        <div class="container">
            <h1 class="page-title">Recipe Collection</h1>
            <p class="page-subtitle">Discover delicious recipes from our global community of food enthusiasts</p>
        </div>
    </header>

    <!-- Filters Section -->
    <section class="filters-section">
        <div class="filters-container">
            <form method="GET" action="recipes.php" id="filter-form">
                <div class="filters-row">
                    <div class="search-box">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" name="search" class="search-input" 
                               placeholder="Search recipes, ingredients, or cuisines..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    
                    <div class="filter-group">
                        <select name="cuisine" class="filter-select">
                            <option value="">All Cuisines</option>
                            <?php foreach ($cuisines as $cuisine): ?>
                                <option value="<?php echo htmlspecialchars($cuisine['cuisine_type']); ?>" 
                                        <?php echo $cuisine_filter === $cuisine['cuisine_type'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cuisine['cuisine_type']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <select name="dietary" class="filter-select">
                            <option value="">All Dietary</option>
                            <?php foreach ($dietary_types as $dietary): ?>
                                <option value="<?php echo htmlspecialchars($dietary['dietary_type']); ?>" 
                                        <?php echo $dietary_filter === $dietary['dietary_type'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($dietary['dietary_type']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <select name="difficulty" class="filter-select">
                            <option value="">All Levels</option>
                            <option value="Easy" <?php echo $difficulty_filter === 'Easy' ? 'selected' : ''; ?>>Easy</option>
                            <option value="Medium" <?php echo $difficulty_filter === 'Medium' ? 'selected' : ''; ?>>Medium</option>
                            <option value="Hard" <?php echo $difficulty_filter === 'Hard' ? 'selected' : ''; ?>>Hard</option>
                        </select>

                        <select name="sort" class="filter-select">
                            <option value="created_at" <?php echo $sort_by === 'created_at' ? 'selected' : ''; ?>>Newest First</option>
                            <option value="title" <?php echo $sort_by === 'title' ? 'selected' : ''; ?>>Alphabetical</option>
                            <option value="difficulty" <?php echo $sort_by === 'difficulty' ? 'selected' : ''; ?>>By Difficulty</option>
                            <option value="prep_time" <?php echo $sort_by === 'prep_time' ? 'selected' : ''; ?>>By Prep Time</option>
                        </select>
                    </div>
                </div>

                <div class="results-info">
                    <span><i class="fas fa-list"></i> <?php echo count($recipes); ?> recipes found</span>
                    <?php if (!empty($search) || !empty($cuisine_filter) || !empty($dietary_filter) || !empty($difficulty_filter)): ?>
                        <button type="button" class="clear-filters" onclick="clearAllFilters()">
                            <i class="fas fa-times"></i> Clear All Filters
                        </button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </section>

    <!-- Recipes Section -->
    <section class="recipes-section">
        <div class="recipes-container">
            <?php if ($user_logged_in): ?>
                <div class="text-center mb-6">
                    <a href="recipes/create.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-plus"></i> Share Your Recipe
                    </a>
                </div>
            <?php endif; ?>

            <div class="loading" id="loading">
                <div class="spinner"></div>
                <p>Loading recipes...</p>
            </div>

            <?php if (count($recipes) > 0): ?>
                <div class="recipe-grid" id="recipe-grid">
                    <?php foreach ($recipes as $recipe): ?>
                        <div class="recipe-card" onclick="viewRecipe(<?php echo $recipe['recipe_id']; ?>)">
                            <div class="recipe-image">
                                <img src="<?php echo htmlspecialchars($recipe['image_url'] ?? 'images/placeholder-recipe.jpg'); ?>" alt="<?php echo htmlspecialchars($recipe['title']); ?>" loading="lazy">
                            </div>
                            <div class="recipe-content">
                                <h3 class="recipe-title"><?php echo htmlspecialchars($recipe['title']); ?></h3>
                                <p class="recipe-description"><?php echo htmlspecialchars($recipe['description']); ?></p>
                                
                                <div class="recipe-meta">
                                    <?php if ($recipe['cuisine_type']): ?>
                                        <span class="meta-item">
                                            <i class="fas fa-globe"></i>
                                            <?php echo htmlspecialchars($recipe['cuisine_type']); ?>
                                        </span>
                                    <?php endif; ?>
                                    
                                    <?php if ($recipe['dietary_type']): ?>
                                        <span class="meta-item">
                                            <i class="fas fa-leaf"></i>
                                            <?php echo htmlspecialchars($recipe['dietary_type']); ?>
                                        </span>
                                    <?php endif; ?>
                                    
                                    <?php if ($recipe['prep_time']): ?>
                                        <span class="meta-item">
                                            <i class="fas fa-clock"></i>
                                            <?php echo $recipe['prep_time']; ?> min prep
                                        </span>
                                    <?php endif; ?>
                                    
                                    <?php if ($recipe['difficulty']): ?>
                                        <span class="meta-item difficulty <?php echo strtolower($recipe['difficulty']); ?>">
                                            <i class="fas fa-signal"></i>
                                            <?php echo $recipe['difficulty']; ?>
                                        </span>
                                    <?php endif; ?>
                                    
                                    <?php if ($recipe['servings']): ?>
                                        <span class="meta-item">
                                            <i class="fas fa-users"></i>
                                            <?php echo $recipe['servings']; ?> servings
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <div class="recipe-footer">
                                    <span class="recipe-author">
                                        <i class="fas fa-user-circle"></i>
                                        by <?php echo htmlspecialchars($recipe['first_name'] . ' ' . $recipe['last_name']); ?>
                                    </span>
                                    <span class="recipe-date">
                                        <?php echo date('M j, Y', strtotime($recipe['created_at'])); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="no-results">
                    <i class="fas fa-search"></i>
                    <h3>No recipes found</h3>
                    <p>Try adjusting your search criteria or browse all recipes</p>
                    <?php if (!empty($search) || !empty($cuisine_filter) || !empty($dietary_filter) || !empty($difficulty_filter)): ?>
                        <button class="btn btn-primary mt-4" onclick="clearAllFilters()">
                            <i class="fas fa-times"></i> Clear All Filters
                        </button>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <script>
        // Auto-submit form when filters change
        document.querySelectorAll('.filter-select').forEach(select => {
            select.addEventListener('change', function() {
                document.getElementById('filter-form').submit();
            });
        });

        // Search on Enter key
        document.querySelector('.search-input').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                document.getElementById('filter-form').submit();
            }
        });

        // Clear all filters
        function clearAllFilters() {
            window.location.href = 'recipes.php';
        }

        // View recipe function
        function viewRecipe(recipeId) {
            window.location.href = `recipe-detail.php?id=${recipeId}`;
        }

        // Loading animation for form submissions
        document.getElementById('filter-form').addEventListener('submit', function() {
            document.getElementById('loading').style.display = 'block';
        });

        // Animate recipe cards on scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('fade-in');
                }
            });
        }, observerOptions);

        // Initialize animations
        document.addEventListener('DOMContentLoaded', function() {
            const recipeCards = document.querySelectorAll('.recipe-card');
            recipeCards.forEach(card => {
                observer.observe(card);
            });
        });

        // Real-time search functionality
        let searchTimeout;
        document.querySelector('.search-input').addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                const searchTerm = this.value.toLowerCase();
                const recipeCards = document.querySelectorAll('.recipe-card');
                
                recipeCards.forEach(card => {
                    const title = card.querySelector('.recipe-title').textContent.toLowerCase();
                    const description = card.querySelector('.recipe-description').textContent.toLowerCase();
                    const isVisible = title.includes(searchTerm) || description.includes(searchTerm);
                    
                    card.style.display = isVisible ? 'block' : 'none';
                });
                
                // Update results count
                const visibleCards = document.querySelectorAll('.recipe-card[style*="display: block"], .recipe-card:not([style*="display: none"])');
                const resultInfo = document.querySelector('.results-info span');
                if (resultInfo) {
                    resultInfo.innerHTML = `<i class="fas fa-list"></i> ${visibleCards.length} recipes found`;
                }
            }, 300);
        });

        // Keyboard navigation for accessibility
        document.addEventListener('keydown', function(e) {
            if (e.key === '/') {
                e.preventDefault();
                document.querySelector('.search-input').focus();
            }
        });

        // Show tooltip on difficulty badges
        document.querySelectorAll('.meta-item.difficulty').forEach(badge => {
            badge.title = `Difficulty Level: ${badge.textContent.trim()}`;
        });

        // Enhanced filter interactions
        document.querySelectorAll('.filter-select').forEach(select => {
            select.addEventListener('focus', function() {
                this.style.borderColor = 'var(--accent-color)';
                this.style.boxShadow = '0 0 0 3px rgba(231, 76, 60, 0.1)';
            });
            
            select.addEventListener('blur', function() {
                this.style.borderColor = 'var(--border-medium)';
                this.style.boxShadow = 'none';
            });
        });

        // Smooth scroll to top when filters change
        function scrollToTop() {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        }

        // Add scroll to top functionality to filter form
        document.getElementById('filter-form').addEventListener('submit', function() {
            setTimeout(scrollToTop, 100);
        });
    </script>
</body>
</html>