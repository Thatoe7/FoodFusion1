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
$category_filter = $_GET['category'] ?? '';
$difficulty_filter = $_GET['difficulty'] ?? '';
$sort_by = $_GET['sort'] ?? 'created_at';

// Build SQL query with filters from the Recipe_Summary view
$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(title LIKE ? OR description LIKE ? OR cuisine_name LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
}

if (!empty($cuisine_filter)) {
    $where_conditions[] = "cuisine_name = (SELECT cuisine_name FROM Cuisine_Types WHERE cuisine_id = ?)";
    $params[] = $cuisine_filter;
}

if (!empty($dietary_filter)) {
    $where_conditions[] = "dietary_name = (SELECT dietary_name FROM Dietary_Types WHERE dietary_id = ?)";
    $params[] = $dietary_filter;
}

if (!empty($category_filter)) {
    $where_conditions[] = "category_name = (SELECT category_name FROM Recipe_Categories WHERE category_id = ?)";
    $params[] = $category_filter;
}

if (!empty($difficulty_filter)) {
    $where_conditions[] = "difficulty = ?";
    $params[] = $difficulty_filter;
}

// Valid sort options
$valid_sorts = ['created_at', 'title', 'difficulty', 'prep_time', 'total_time', 'average_rating', 'view_count'];
if (!in_array($sort_by, $valid_sorts)) {
    $sort_by = 'created_at';
}

// Build final query
$base_query = "SELECT * FROM Recipe_Summary";

if (!empty($where_conditions)) {
    $base_query .= " WHERE " . implode(" AND ", $where_conditions);
}

$base_query .= " ORDER BY $sort_by DESC";

// Execute query
$stmt = $pdo->prepare($base_query);
$stmt->execute($params);
$recipes = $stmt->fetchAll();

// Get unique values for filter dropdowns
$cuisines = $pdo->query("SELECT * FROM Cuisine_Types ORDER BY cuisine_name")->fetchAll();
$dietary_types = $pdo->query("SELECT * FROM Dietary_Types ORDER BY dietary_name")->fetchAll();
$categories = $pdo->query("SELECT * FROM Recipe_Categories ORDER BY category_name")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recipe Collection - FoodFusion</title>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/header.css">
    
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
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Poppins', sans-serif;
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

        .section-title {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            position: relative;
            display: inline-block;
        }

        .section-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 0;
            width: 60px;
            height: 4px;
            background: var(--accent);
            border-radius: 2px;
        }

        .section-subtitle {
            font-size: 1.1rem;
            color: rgba(255, 255, 255, 0.7);
            font-weight: 400;
            margin-bottom: 2rem;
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

        /* Filters Section */
        .filters-section {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            padding: 2rem;
            border-radius: var(--card-radius);
            margin-bottom: 2rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
            position: sticky;
            top: 100px;
            z-index: 100;
        }

        .filters-row {
            display: flex;
            gap: 1rem;
            align-items: center;
            flex-wrap: wrap;
            margin-bottom: 1rem;
        }

        .search-box {
            flex: 1;
            min-width: 300px;
            position: relative;
        }

        .search-input {
            width: 100%;
            padding: 0.75rem 1rem 0.75rem 2.5rem;
            border: 2px solid rgba(255, 255, 255, 0.2);
            border-radius: 8px;
            font-size: 1rem;
            transition: var(--transition);
            background: rgba(255, 255, 255, 0.1);
            color: var(--light);
        }

        .search-input:focus {
            outline: none;
            border-color: var(--accent);
        }

        .search-input::placeholder {
            color: rgba(255, 255, 255, 0.6);
        }

        .search-icon {
            position: absolute;
            left: 0.75rem;
            top: 50%;
            transform: translateY(-50%);
            color: rgba(255, 255, 255, 0.6);
        }

        .filter-group {
            display: flex;
            gap: 1rem;
            align-items: center;
            flex-wrap: wrap;
        }

        .filter-select {
            padding: 0.75rem 1rem;
            border: 2px solid rgba(255, 255, 255, 0.2);
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.1);
            font-size: 0.9rem;
            cursor: pointer;
            transition: var(--transition);
            color: var(--light);
        }

        .filter-select:focus {
            outline: none;
            border-color: var(--accent);
        }

        .filter-select option {
            background: var(--secondary);
            color: var(--light);
        }

        .results-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 1rem;
            font-size: 0.9rem;
            color: rgba(255, 255, 255, 0.7);
        }

        .clear-filters {
            background: none;
            border: none;
            color: var(--accent);
            cursor: pointer;
            text-decoration: underline;
            font-size: 0.9rem;
        }

        .clear-filters:hover {
            color: var(--accent-light);
        }

        /* Recipe Grid */
        .recipes-section {
            padding: 2rem 0;
        }

        .recipe-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }

        .recipe-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border-radius: var(--card-radius);
            overflow: hidden;
            transition: var(--transition);
            cursor: pointer;
            position: relative;
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 6px 18px rgba(0,0,0,0.12);
        }

        .recipe-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.2);
            border-color: rgba(255, 255, 255, 0.2);
        }

        .recipe-image {
            width: 100%;
            height: 250px;
            overflow: hidden;
            position: relative;
        }

        .recipe-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: var(--transition);
        }

        .recipe-card:hover .recipe-image img {
            transform: scale(1.05);
        }

        .recipe-content {
            padding: 1.5rem;
        }

        .recipe-title {
            font-family: 'Poppins', sans-serif;
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--light);
        }

        .recipe-description {
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.95rem;
            margin-bottom: 1rem;
            line-height: 1.5;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .recipe-meta {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1rem;
            flex-wrap: wrap;
        }

        .meta-item {
            background: rgba(255, 255, 255, 0.1);
            color: var(--light);
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .meta-item.difficulty {
            background: var(--accent);
            color: white;
        }

        .meta-item.difficulty.easy {
            background: #4CAF50;
        }

        .meta-item.difficulty.medium {
            background: #FF9800;
        }

        .meta-item.difficulty.hard {
            background: #F44336;
        }

        .recipe-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding-top: 1rem;
        }

        .recipe-author {
            font-size: 0.85rem;
            color: rgba(255, 255, 255, 0.7);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .recipe-date {
            font-size: 0.8rem;
            color: rgba(255, 255, 255, 0.6);
        }

        /* Buttons */
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            text-decoration: none;
            transition: var(--transition);
            cursor: pointer;
            display: inline-block;
            text-align: center;
        }

        .btn-primary {
            background: var(--accent);
            color: white;
        }

        .btn-primary:hover {
            background: var(--accent-light);
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(108, 92, 231, 0.3);
        }

        .btn-outline {
            background: transparent;
            color: var(--light);
            border: 2px solid var(--light);
        }

        .btn-outline:hover {
            background-color: var(--light);
            color: var(--dark);
        }

        /* No Results */
        .no-results {
            text-align: center;
            padding: 4rem 2rem;
            color: rgba(255, 255, 255, 0.7);
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border-radius: var(--card-radius);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .no-results i {
            font-size: 4rem;
            color: rgba(255, 255, 255, 0.3);
            margin-bottom: 1rem;
        }

        .no-results h3 {
            font-family: 'Poppins', sans-serif;
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
        }

        /* Loading Animation */
        .loading {
            display: none;
            text-align: center;
            padding: 2rem;
        }

        .spinner {
            border: 4px solid rgba(255, 255, 255, 0.3);
            border-top: 4px solid var(--accent);
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto 1rem;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Responsive Design */
        @media (max-width: 1200px) {
            .recipe-grid {
                grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            }
        }

        @media (max-width: 992px) {
            .page-title {
                font-size: 2.5rem;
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
        }

        @media (max-width: 768px) {
            .page-title {
                font-size: 2rem;
            }
            
            .recipe-grid {
                grid-template-columns: 1fr;
            }
            
            .results-info {
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .filters-section {
                position: static;
            }
        }

        @media (max-width: 576px) {
            .main-content {
                padding: 10px;
            }
            
            .page-title {
                font-size: 1.8rem;
            }
            
            .section-title {
                font-size: 2rem;
            }
            
            .filters-container, .recipes-container {
                padding: 0 1rem;
            }
            
            .recipe-card {
                border-radius: 12px;
            }
            
            .filter-group {
                flex-direction: column;
                width: 100%;
            }
            
            .filter-select {
                width: 100%;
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
        .delay-4 { animation-delay: 0.4s; }
        .delay-5 { animation-delay: 0.5s; }
    </style>
</head>
<body>
    <!-- Navigation -->
    <?php require_once 'includes/header.php'; ?>

    <div class="main-content">
        <!-- Page Header -->
        <header class="page-header animate-fade">
            <div>
                <h1 class="page-title">Recipe Collection</h1>
                <p class="page-subtitle">Discover delicious recipes from our global community of food enthusiasts</p>
            </div>
        </header>

        <!-- Filters Section -->
        <section class="filters-section animate-fade delay-1">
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
                                    <option value="<?php echo htmlspecialchars($cuisine['cuisine_id']); ?>" 
                                            <?php echo $cuisine_filter == $cuisine['cuisine_id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cuisine['cuisine_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>

                            <select name="dietary" class="filter-select">
                                <option value="">All Dietary</option>
                                <?php foreach ($dietary_types as $dietary): ?>
                                    <option value="<?php echo htmlspecialchars($dietary['dietary_id']); ?>" 
                                            <?php echo $dietary_filter == $dietary['dietary_id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($dietary['dietary_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>

                            <select name="category" class="filter-select">
                                <option value="">All Categories</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo htmlspecialchars($category['category_id']); ?>" 
                                            <?php echo $category_filter == $category['category_id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($category['category_name']); ?>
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
                                <option value="total_time" <?php echo $sort_by === 'total_time' ? 'selected' : ''; ?>>By Total Time</option>
                                <option value="average_rating" <?php echo $sort_by === 'average_rating' ? 'selected' : ''; ?>>By Rating</option>
                                <option value="view_count" <?php echo $sort_by === 'view_count' ? 'selected' : ''; ?>>By Views</option>
                            </select>
                        </div>
                    </div>

                    <div class="results-info">
                        <span><?php echo count($recipes); ?> recipes found</span>
                        <?php if (!empty($search) || !empty($cuisine_filter) || !empty($dietary_filter) || !empty($difficulty_filter)): ?>
                            <button type="button" class="clear-filters" onclick="clearAllFilters()">Clear All Filters</button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </section>

        <!-- Recipes Section -->
        <section class="recipes-section">
            <div class="recipes-container">
                <?php if ($user_logged_in): ?>
                    <div style="text-align: center; margin-bottom: 2rem;">
                        <a href="recipes/create.php" class="btn btn-primary animate-fade delay-2">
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
                            <div class="recipe-card animate-fade" onclick="viewRecipe('<?php echo $recipe['slug']; ?>')">
                                <div class="recipe-image">
                                    <img src="<?php echo htmlspecialchars($recipe['image_url'] ?? 'images/placeholder-recipe.jpg'); ?>" alt="<?php echo htmlspecialchars($recipe['title']); ?>">
                                </div>
                                <div class="recipe-content">
                                    <h3 class="recipe-title"><?php echo htmlspecialchars($recipe['title']); ?></h3>
                                    <p class="recipe-description"><?php echo htmlspecialchars($recipe['description']); ?></p>
                                    
                                    <div class="recipe-meta">
                                        <span class="meta-item">
                                            <i class="fas fa-globe"></i>
                                            <?php echo htmlspecialchars($recipe['cuisine_name']); ?>
                                        </span>
                                        
                                        <?php if ($recipe['dietary_name']): ?>
                                            <span class="meta-item">
                                                <i class="fas fa-leaf"></i>
                                                <?php echo htmlspecialchars($recipe['dietary_name']); ?>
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
                                            by <?php echo htmlspecialchars($recipe['author_name']); ?>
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
                    <div class="no-results animate-fade">
                        <i class="fas fa-search"></i>
                        <h3>No recipes found</h3>
                        <p>Try adjusting your search criteria or browse all recipes</p>
                        <?php if (!empty($search) || !empty($cuisine_filter) || !empty($dietary_filter) || !empty($difficulty_filter)): ?>
                            <button class="btn btn-primary" onclick="clearAllFilters()" style="margin-top: 1rem;">
                                Clear All Filters
                            </button>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </div>
    <script>
// Combined JavaScript for recipes.php page
// This combines dropdown.js functionality with recipes page specific scripts

(function() {
    'use strict';
    
    // ===== DROPDOWN FUNCTIONALITY =====
    function initDropdown() {
        // Profile dropdown functionality
        window.toggleProfileDropdown = function() {
            const dropdown = document.getElementById('profile-dropdown');
            if (dropdown) {
                dropdown.classList.toggle('show');
            }
        }

        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.profile-dropdown')) {
                const dropdown = document.getElementById('profile-dropdown');
                if (dropdown) {
                    dropdown.classList.remove('show');
                }
            }
        });
    }

    // ===== MOBILE MENU FUNCTIONALITY =====
    function initMobileMenu() {
        const mobileToggle = document.getElementById('mobileMenuToggle');
        const navMenu = document.getElementById('navMenu');
        
        if (mobileToggle && navMenu) {
            mobileToggle.addEventListener('click', function() {
                navMenu.classList.toggle('active');
                const icon = this.querySelector('i');
                if (icon) {
                    icon.classList.toggle('fa-bars');
                    icon.classList.toggle('fa-times');
                }
            });
            
            // Close mobile menu when clicking on a link
            document.querySelectorAll('.nav-link').forEach(link => {
                link.addEventListener('click', function() {
                    navMenu.classList.remove('active');
                    const icon = mobileToggle.querySelector('i');
                    if (icon) {
                        icon.classList.add('fa-bars');
                        icon.classList.remove('fa-times');
                    }
                });
            });
        }
    }

    // ===== NAVBAR SCROLL EFFECT =====
    function initNavbarScroll() {
        window.addEventListener('scroll', function() {
            const navbar = document.querySelector('.navbar');
            if (navbar) {
                if (window.scrollY > 50) {
                    navbar.classList.add('scrolled');
                } else {
                    navbar.classList.remove('scrolled');
                }
            }
        });
    }

    // ===== RECIPES PAGE SPECIFIC FUNCTIONALITY =====
    
    // Auto-submit form when filters change
    function initFilterAutoSubmit() {
        const filterSelects = document.querySelectorAll('.filter-select');
        const filterForm = document.getElementById('filter-form');
        
        if (filterForm) {
            filterSelects.forEach(select => {
                select.addEventListener('change', function() {
                    filterForm.submit();
                });
            });
        }
    }

    // Search functionality
    function initSearchFeatures() {
        const searchInput = document.querySelector('.search-input');
        const filterForm = document.getElementById('filter-form');
        
        if (searchInput && filterForm) {
            // Search on Enter key
            searchInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    filterForm.submit();
                }
            });

            // Real-time search functionality
            let searchTimeout;
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    const searchTerm = this.value.toLowerCase();
                    const recipeCards = document.querySelectorAll('.recipe-card');
                    let visibleCount = 0;
                    
                    recipeCards.forEach(card => {
                        const titleElement = card.querySelector('.recipe-title');
                        const descElement = card.querySelector('.recipe-description');
                        
                        if (titleElement && descElement) {
                            const title = titleElement.textContent.toLowerCase();
                            const description = descElement.textContent.toLowerCase();
                            const isVisible = title.includes(searchTerm) || description.includes(searchTerm);
                            
                            card.style.display = isVisible ? 'block' : 'none';
                            if (isVisible) visibleCount++;
                        }
                    });
                    
                    // Update results count
                    const resultInfo = document.querySelector('.results-info span');
                    if (resultInfo) {
                        resultInfo.textContent = `${visibleCount} recipes found`;
                    }
                }, 300);
            });
        }
    }

    // Recipe card animations
    function initRecipeCardAnimations() {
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

        const recipeCards = document.querySelectorAll('.recipe-card');
        recipeCards.forEach(card => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(30px)';
            card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
            observer.observe(card);
        });
    }

    // Recipe card hover effects
    function initRecipeCardHover() {
        const recipeCards = document.querySelectorAll('.recipe-card');
        recipeCards.forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-10px)';
                this.style.boxShadow = '0 15px 30px rgba(0, 0, 0, 0.2)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
                this.style.boxShadow = '0 6px 18px rgba(0,0,0,0.12)';
            });
        });
    }

    // Loading animation
    function initLoadingAnimation() {
        const filterForm = document.getElementById('filter-form');
        const loading = document.getElementById('loading');
        
        if (filterForm && loading) {
            filterForm.addEventListener('submit', function() {
                loading.style.display = 'block';
            });
        }
    }

    // Keyboard navigation
    function initKeyboardNav() {
        document.addEventListener('keydown', function(e) {
            if (e.key === '/' && !e.ctrlKey && !e.metaKey) {
                const searchInput = document.querySelector('.search-input');
                if (searchInput && document.activeElement !== searchInput) {
                    e.preventDefault();
                    searchInput.focus();
                }
            }
        });
    }

    // Difficulty tooltips
    function initTooltips() {
        document.querySelectorAll('.meta-item.difficulty').forEach(badge => {
            badge.title = `Difficulty Level: ${badge.textContent.trim()}`;
        });
    }

    // ===== GLOBAL FUNCTIONS =====
    
    // Clear all filters
    window.clearAllFilters = function() {
        window.location.href = 'recipes.php';
    }

    // View recipe function
    window.viewRecipe = function(slug) {
        window.location.href = `recipe-detail.php?slug=${slug}`;
    }

    // ===== INITIALIZATION =====
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize dropdown functionality
        initDropdown();
        initMobileMenu();
        initNavbarScroll();
        
        // Initialize recipes page specific functionality
        initFilterAutoSubmit();
        initSearchFeatures();
        initRecipeCardAnimations();
        initRecipeCardHover();
        initLoadingAnimation();
        initKeyboardNav();
        initTooltips();
        
        // Update footer year (from dropdown.js)
        const currentYear = new Date().getFullYear();
        const copyrightText = document.querySelector('.copyright');
        if (copyrightText) {
            copyrightText.innerHTML = copyrightText.innerHTML.replace('2025', currentYear);
        }
    });

    // Smooth scrolling for internal links (from dropdown.js)
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            const href = this.getAttribute('href');
            if (href && href !== '#') {
                e.preventDefault();
                const target = document.querySelector(href);
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            }
        });
    });

})();
    </script>

</body>
</html>