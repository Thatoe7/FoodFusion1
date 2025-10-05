<?php
require_once 'includes/session.php';
require_once 'includes/db_connect.php';

// Get current user data
$user = getCurrentUser();
$user_logged_in = isLoggedIn();

// Get recipe slug from URL
$recipe_slug = $_GET['slug'] ?? '';

if (empty($recipe_slug)) {
    header('Location: recipes.php');
    exit();
}

// Get the PDO connection
$pdo = getDB();

try {
    // Get recipe details from the summary view
    $recipe_query = "SELECT * FROM Recipe_Summary WHERE slug = ?";
    $stmt = $pdo->prepare($recipe_query);
    $stmt->execute([$recipe_slug]);
    $recipe = $stmt->fetch();

    if (!$recipe) {
        header('Location: recipes.php');
        exit();
    }
    
    $recipe_id = $recipe['recipe_id'];

    // Check if current user has favorited this recipe
    $is_favorited = false;
    $user_rating = null;
    $user_review = '';
    
    if ($user_logged_in) {
        $fav_stmt = $pdo->prepare(
            "SELECT favorite_id FROM Recipe_Favorites WHERE user_id = ? AND recipe_id = ?"
        );
        $fav_stmt->execute([$_SESSION['user_id'], $recipe_id]);
        $is_favorited = (bool)$fav_stmt->fetch();
        
        // Get user's rating if exists
        $rating_stmt = $pdo->prepare(
            "SELECT rating, review_text FROM Recipe_Ratings WHERE user_id = ? AND recipe_id = ?"
        );
        $rating_stmt->execute([$_SESSION['user_id'], $recipe_id]);
        $user_rating_data = $rating_stmt->fetch();
        if ($user_rating_data) {
            $user_rating = $user_rating_data['rating'];
            $user_review = $user_rating_data['review_text'];
        }
    }

    // Fallback: ensure author name is available
    if (empty($recipe['author_name'])) {
        $authorStmt = $pdo->prepare("SELECT CONCAT(u.first_name, ' ', u.last_name) AS author_name FROM Recipes r JOIN Users u ON r.user_id = u.user_id WHERE r.recipe_id = ?");
        $authorStmt->execute([$recipe_id]);
        $author = $authorStmt->fetchColumn();
        if ($author) {
            $recipe['author_name'] = $author;
        }
    }

    // Get recipe ingredients with names from the Ingredients table
    $ingredients_query = "SELECT ri.*, i.ingredient_name 
                          FROM Recipe_Ingredients ri
                          JOIN Ingredients i ON ri.ingredient_id = i.ingredient_id
                          WHERE ri.recipe_id = ? 
                          ORDER BY ri.ingredient_order";
    $stmt = $pdo->prepare($ingredients_query);
    $stmt->execute([$recipe_id]);
    $ingredients = $stmt->fetchAll();

    // Get recipe steps
    $steps_query = "SELECT * FROM Recipe_Steps WHERE recipe_id = ? ORDER BY step_number";
    $stmt = $pdo->prepare($steps_query);
    $stmt->execute([$recipe_id]);
    $steps = $stmt->fetchAll();
    
    // Get recent ratings/reviews
    $reviews_query = "SELECT rr.*, CONCAT(u.first_name, ' ', u.last_name) as reviewer_name, u.username
                      FROM Recipe_Ratings rr
                      JOIN Users u ON rr.user_id = u.user_id
                      WHERE rr.recipe_id = ?
                      ORDER BY rr.created_at DESC
                      LIMIT 5";
    $stmt = $pdo->prepare($reviews_query);
    $stmt->execute([$recipe_id]);
    $recent_reviews = $stmt->fetchAll();

} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    header('Location: recipes.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($recipe['title']); ?> - FoodFusion</title>
    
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
            --success-color: #55da5cff;
            --favorite-color: #e74c3c;
            --star-color: #FFD700;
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

        .btn-outline {
            background: transparent;
            color: var(--light);
            border: 2px solid rgba(255, 255, 255, 0.2);
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .btn-primary:hover {
            background: var(--accent-light);
            box-shadow: 0 6px 20px rgba(108, 92, 231, 0.3);
        }

        .btn-outline:hover {
            background-color: rgba(255, 255, 255, 0.1);
            border-color: rgba(255, 255, 255, 0.3);
        }

        .btn.favorited {
            background: var(--favorite-color);
            color: white;
        }

        .btn.favorited:hover {
            background: #c0392b;
            box-shadow: 0 6px 20px rgba(231, 76, 60, 0.3);
        }

        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        /* Recipe Detail Styles */
        .recipe-header {
            padding: 2rem 1rem;
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border-radius: var(--card-radius);
            margin: 2rem auto;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .recipe-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
        }

        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: rgba(255, 255, 255, 0.7);
            text-decoration: none;
            margin-bottom: 2rem;
            transition: var(--transition);
            padding: 0.5rem 1rem;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .back-button:hover {
            color: var(--light);
            background: rgba(255, 255, 255, 0.1);
            border-color: rgba(255, 255, 255, 0.2);
        }

        .recipe-hero {
            display: grid;
            grid-template-columns: 1fr 300px;
            gap: 3rem;
            align-items: start;
        }

        .recipe-image-large {
            width: 100%;
            height: 400px;
            background: linear-gradient(45deg, var(--accent), var(--accent-light));
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 4rem;
            margin-bottom: 2rem;
            overflow: hidden;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.2);
        }

        .recipe-title {
            font-family: 'Poppins', sans-serif;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            color: var(--light);
            background: linear-gradient(135deg, var(--light) 0%, var(--accent) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .recipe-description {
            font-size: 1.1rem;
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 2rem;
            line-height: 1.7;
        }

        /* Rating Display */
        .recipe-rating-summary {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 2rem;
            padding: 1rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .rating-stars-display {
            display: flex;
            gap: 0.25rem;
        }

        .rating-stars-display i {
            color: var(--star-color);
            font-size: 1.25rem;
        }

        .rating-stars-display i.empty {
            color: rgba(255, 255, 255, 0.3);
        }

        .rating-text {
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.95rem;
        }

        .recipe-meta-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .meta-card {
            background: rgba(255, 255, 255, 0.05);
            padding: 1rem;
            border-radius: 12px;
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: var(--transition);
        }

        .meta-card:hover {
            transform: translateY(-5px);
            border-color: rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }

        .meta-icon {
            font-size: 1.5rem;
            color: var(--accent);
            margin-bottom: 0.5rem;
        }

        .meta-label {
            font-size: 0.8rem;
            color: rgba(255, 255, 255, 0.7);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.25rem;
        }

        .meta-value {
            font-weight: 600;
            color: var(--light);
        }

        .recipe-author {
            background: rgba(255, 255, 255, 0.05);
            padding: 1.5rem;
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
            transition: var(--transition);
        }

        .recipe-author:hover {
            transform: translateY(-5px);
            border-color: rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }

        .author-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: var(--accent);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 1.5rem;
            margin: 0 auto 1rem;
        }

        .author-name {
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--light);
        }

        .author-date {
            font-size: 0.9rem;
            color: rgba(255, 255, 255, 0.7);
        }

        .recipe-content {
            margin-top: 3rem;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3rem;
        }

        .ingredients-section, .instructions-section {
            background: rgba(255, 255, 255, 0.05);
            padding: 2rem;
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            transition: var(--transition);
        }

        .ingredients-section:hover, .instructions-section:hover {
            border-color: rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.15);
        }

        .section-title {
            font-family: 'Poppins', sans-serif;
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
            color: var(--light);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .section-icon {
            color: var(--accent);
        }

        .ingredients-list {
            list-style: none;
        }

        .ingredient-item {
            display: flex;
            align-items: center;
            padding: 0.75rem 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            transition: var(--transition);
        }

        .ingredient-item:last-child {
            border-bottom: none;
        }

        .ingredient-item:hover {
            background: rgba(255, 255, 255, 0.05);
            margin: 0 -1rem;
            padding-left: 1rem;
            padding-right: 1rem;
            border-radius: 8px;
        }

        .ingredient-checkbox {
            width: 20px;
            height: 20px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 4px;
            margin-right: 1rem;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .ingredient-checkbox.checked {
            background: var(--accent);
            border-color: var(--accent);
            color: white;
        }

        .ingredient-text {
            flex: 1;
            transition: var(--transition);
            color: rgba(255, 255, 255, 0.9);
        }

        .ingredient-text.crossed {
            text-decoration: line-through;
            opacity: 0.6;
        }

        .ingredient-quantity {
            font-weight: 600;
            color: var(--accent);
        }

        .steps-list {
            list-style: none;
            counter-reset: step-counter;
        }

        .step-item {
            counter-increment: step-counter;
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
            padding: 1rem;
            border-radius: 8px;
            transition: var(--transition);
            cursor: pointer;
            border: 1px solid transparent;
        }

        .step-item:hover {
            background: rgba(255, 255, 255, 0.05);
            border-color: rgba(255, 255, 255, 0.1);
        }

        .step-number {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: var(--accent);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            flex-shrink: 0;
        }

        .step-number::before {
            content: counter(step-counter);
        }

        .step-text {
            flex: 1;
            line-height: 1.6;
            color: rgba(255, 255, 255, 0.9);
        }

        /* Rating Section */
        .rating-section {
            background: rgba(255, 255, 255, 0.05);
            padding: 2rem;
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            margin-top: 3rem;
            backdrop-filter: blur(10px);
        }

        .rating-input-container {
            background: rgba(255, 255, 255, 0.05);
            padding: 2rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .rating-stars-input {
            display: flex;
            gap: 0.5rem;
            justify-content: center;
            margin-bottom: 1.5rem;
        }

        .rating-stars-input i {
            font-size: 2rem;
            color: rgba(255, 255, 255, 0.3);
            cursor: pointer;
            transition: var(--transition);
        }

        .rating-stars-input i:hover,
        .rating-stars-input i.active {
            color: var(--star-color);
            transform: scale(1.1);
        }

        .review-input {
            width: 100%;
            padding: 1rem;
            border: 2px solid rgba(255, 255, 255, 0.2);
            border-radius: 8px;
            font-family: 'Inter', sans-serif;
            font-size: 0.95rem;
            resize: vertical;
            min-height: 100px;
            margin-bottom: 1rem;
            background: rgba(255, 255, 255, 0.05);
            color: var(--light);
        }

        .review-input:focus {
            outline: none;
            border-color: var(--accent);
        }

        .review-input::placeholder {
            color: rgba(255, 255, 255, 0.5);
        }

        .reviews-list {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .review-item {
            padding: 1.5rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            border-left: 4px solid var(--accent);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .review-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.75rem;
        }

        .reviewer-name {
            font-weight: 600;
            color: var(--light);
        }

        .review-date {
            font-size: 0.85rem;
            color: rgba(255, 255, 255, 0.7);
        }

        .review-stars {
            display: flex;
            gap: 0.25rem;
            margin-bottom: 0.75rem;
        }

        .review-stars i {
            color: var(--star-color);
            font-size: 0.9rem;
        }

        .review-stars i.empty {
            color: rgba(255, 255, 255, 0.3);
        }

        .review-text {
            color: rgba(255, 255, 255, 0.9);
            line-height: 1.6;
        }

        .recipe-actions {
            margin-top: 3rem;
            text-align: center;
            padding: 2rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn-icon {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        /* Toast notification */
        .toast {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            background: rgba(40, 40, 40, 0.95);
            padding: 1rem 1.5rem;
            border-radius: 8px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.3);
            display: none;
            align-items: center;
            gap: 0.75rem;
            z-index: 1000;
            animation: slideIn 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
        }

        .toast.show {
            display: flex;
        }

        .toast.success {
            border-left: 4px solid var(--success-color);
        }

        .toast.error {
            border-left: 4px solid var(--favorite-color);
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

        /* Print styles */
        @media print {
            .navbar, .recipe-actions, .back-button, .rating-section {
                display: none;
            }
            
            body {
                padding-top: 0;
                background: white;
                color: black;
            }
            
            .recipe-hero {
                grid-template-columns: 1fr;
            }
            
            .recipe-content {
                grid-template-columns: 1fr;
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

        /* Responsive Design */
        @media (max-width: 768px) {
            .nav-menu {
                display: none;
            }

            .recipe-hero {
                grid-template-columns: 1fr;
                gap: 2rem;
            }

            .recipe-content {
                grid-template-columns: 1fr;
                gap: 2rem;
            }

            .recipe-title {
                font-size: 2rem;
            }

            .recipe-meta-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .action-buttons {
                flex-direction: column;
                align-items: stretch;
            }

            .rating-stars-input i {
                font-size: 1.5rem;
            }
        }

        @media (max-width: 480px) {
            .recipe-container {
                padding: 0 1rem;
            }

            .ingredients-section, .instructions-section, .rating-section {
                padding: 1.5rem;
            }

            .recipe-meta-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <?php require_once 'includes/header.php'; ?>

    <!-- Toast Notification -->
    <div id="toast" class="toast">
        <i class="fas fa-check-circle"></i>
        <span id="toast-message"></span>
    </div>

    <!-- Recipe Header -->
    <div class="recipe-container">
        <header class="recipe-header animate-fade">
            <a href="recipes.php" class="back-button">
                <i class="fas fa-arrow-left"></i>
                Back to Recipes
            </a>
            

            <div class="recipe-hero">
                <div>
                    <div class="recipe-image-large">
                        <img src="<?php echo htmlspecialchars($recipe['image_url'] ?? 'images/placeholder-recipe.jpg'); ?>" alt="<?php echo htmlspecialchars($recipe['title']); ?>" style="width:100%;height:100%;object-fit:cover;border-radius:16px;">
                    </div>
                    <h1 class="recipe-title"><?php echo htmlspecialchars($recipe['title']); ?></h1>
                    <p class="recipe-description"><?php echo htmlspecialchars($recipe['description']); ?></p>

                    <!-- Rating Summary -->
                    <?php if ($recipe['rating_count'] > 0): ?>
                    <div class="recipe-rating-summary">
                        <div class="rating-stars-display">
                            <?php 
                            $avg_rating = round($recipe['average_rating']);
                            for ($i = 1; $i <= 5; $i++): 
                            ?>
                                <i class="fas fa-star <?php echo $i > $avg_rating ? 'empty' : ''; ?>"></i>
                            <?php endfor; ?>
                        </div>
                        <span class="rating-text">
                            <strong><?php echo number_format($recipe['average_rating'], 1); ?></strong> 
                            (<?php echo $recipe['rating_count']; ?> <?php echo $recipe['rating_count'] == 1 ? 'rating' : 'ratings'; ?>)
                        </span>
                    </div>
                    <?php endif; ?>

                    <div class="recipe-meta-grid">
                        <?php if ($recipe['cuisine_name']): ?>
                        <div class="meta-card">
                            <div class="meta-icon"><i class="fas fa-globe"></i></div>
                            <div class="meta-label">Cuisine</div>
                            <div class="meta-value"><?php echo htmlspecialchars($recipe['cuisine_name']); ?></div>
                        </div>
                        <?php endif; ?>

                        <?php if ($recipe['difficulty']): ?>
                        <div class="meta-card">
                            <div class="meta-icon"><i class="fas fa-signal"></i></div>
                            <div class="meta-label">Difficulty</div>
                            <div class="meta-value"><?php echo htmlspecialchars($recipe['difficulty']); ?></div>
                        </div>
                        <?php endif; ?>

                        <?php if ($recipe['prep_time']): ?>
                        <div class="meta-card">
                            <div class="meta-icon"><i class="fas fa-clock"></i></div>
                            <div class="meta-label">Prep Time</div>
                            <div class="meta-value"><?php echo $recipe['prep_time']; ?> min</div>
                        </div>
                        <?php endif; ?>

                        <?php if ($recipe['cook_time']): ?>
                        <div class="meta-card">
                            <div class="meta-icon"><i class="fas fa-fire"></i></div>
                            <div class="meta-label">Cook Time</div>
                            <div class="meta-value"><?php echo $recipe['cook_time']; ?> min</div>
                        </div>
                        <?php endif; ?>

                        <?php if ($recipe['servings']): ?>
                        <div class="meta-card">
                            <div class="meta-icon"><i class="fas fa-users"></i></div>
                            <div class="meta-label">Servings</div>
                            <div class="meta-value"><?php echo $recipe['servings']; ?></div>
                        </div>
                        <?php endif; ?>

                        <?php if ($recipe['dietary_name']): ?>
                        <div class="meta-card">
                            <div class="meta-icon"><i class="fas fa-leaf"></i></div>
                            <div class="meta-label">Dietary</div>
                            <div class="meta-value"><?php echo htmlspecialchars($recipe['dietary_name']); ?></div>
                        </div>
                        <?php endif; ?>
                        <div class="meta-card">
                            <div class="meta-icon"><i class="fas fa-eye"></i></div>
                            <div class="meta-label">Views</div>
                            <div class="meta-value" id="view-count"><?php echo number_format($recipe['view_count']); ?></div>
                        </div>
                    </div>
                </div>
                <div class="recipe-author animate-fade delay-2">
                    <div class="author-avatar">
                        <?php echo strtoupper(substr($recipe['author_name'], 0, 1)); ?>
                    </div>
                    <div class="author-name">
                        <?php echo htmlspecialchars($recipe['author_name']); ?>
                    </div>
                    <div class="author-date">
                        Created on <?php echo date('F j, Y', strtotime($recipe['created_at'])); ?>
                    </div>
                </div>
            </div>
        </header>

        <!-- Recipe Content -->
        <main>
            <div class="recipe-content">
                <!-- Ingredients Section -->
                <div class="ingredients-section animate-fade delay-3">
                    <h2 class="section-title">
                        <i class="fas fa-shopping-cart section-icon"></i>
                        Ingredients
                    </h2>
                    
                    <?php if (count($ingredients) > 0): ?>
                        <ul class="ingredients-list">
                            <?php foreach ($ingredients as $ingredient): ?>
                                <li class="ingredient-item">
                                    <div class="ingredient-checkbox" onclick="toggleIngredient(this)">
                                        <i class="fas fa-check" style="display: none;"></i>
                                    </div>
                                    <div class="ingredient-text">
                                        <span class="ingredient-quantity"><?php echo htmlspecialchars($ingredient['quantity'] . ' ' . $ingredient['unit']); ?></span>
                                        <?php echo htmlspecialchars($ingredient['ingredient_name']); ?>
                                        <?php if (!empty($ingredient['preparation_notes'])): ?>
                                            <em>(<?php echo htmlspecialchars($ingredient['preparation_notes']); ?>)</em>
                                        <?php endif; ?>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p style="color: rgba(255, 255, 255, 0.7);">No ingredients listed for this recipe.</p>
                    <?php endif; ?>
                </div>

                <!-- Instructions Section -->
                <div class="instructions-section animate-fade delay-4">
                    <h2 class="section-title">
                        <i class="fas fa-list-ol section-icon"></i>
                        Instructions
                    </h2>
                    
                    <?php if (count($steps) > 0): ?>
                        <ol class="steps-list">
                            <?php foreach ($steps as $step): ?>
                                <li class="step-item">
                                    <div class="step-number"></div>
                                    <div class="step-text"><?php echo htmlspecialchars($step['instruction']); ?></div>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    <?php else: ?>
                        <p style="color: rgba(255, 255, 255, 0.7);">No instructions available for this recipe.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Rating Section -->
            <div class="rating-section animate-fade delay-5">
                <h2 class="section-title">
                    <i class="fas fa-star section-icon"></i>
                    Rate This Recipe
                </h2>

                <?php if ($user_logged_in): ?>
                    <div class="rating-input-container">
                        <h3 style="text-align: center; margin-bottom: 1rem; color: var(--light);">
                            <?php echo $user_rating ? 'Update Your Rating' : 'Share Your Experience'; ?>
                        </h3>
                        
                        <div class="rating-stars-input" id="ratingStars">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star <?php echo ($user_rating && $i <= $user_rating) ? 'active' : ''; ?>" 
                                   data-rating="<?php echo $i; ?>" 
                                   onclick="setRating(<?php echo $i; ?>)"></i>
                            <?php endfor; ?>
                        </div>

                        <textarea 
                            id="reviewText" 
                            class="review-input" 
                            placeholder="Share your thoughts about this recipe (optional)..."
                        ><?php echo htmlspecialchars($user_review); ?></textarea>

                        <button class="btn btn-primary" style="width: 100%;" onclick="submitRating()">
                            <i class="fas fa-paper-plane"></i>
                            <?php echo $user_rating ? 'Update Rating' : 'Submit Rating'; ?>
                        </button>
                    </div>
                <?php else: ?>
                    <div class="rating-input-container" style="text-align: center;">
                        <p style="margin-bottom: 1rem; color: rgba(255, 255, 255, 0.7);">
                            Please log in to rate this recipe
                        </p>
                        <a href="auth/login.php?redirect=recipe-detail.php?slug=<?php echo urlencode($recipe_slug); ?>" 
                           class="btn btn-primary">
                            <i class="fas fa-sign-in-alt"></i>
                            Login to Rate
                        </a>
                    </div>
                <?php endif; ?>

                <!-- Recent Reviews -->
                <?php if (count($recent_reviews) > 0): ?>
                    <h3 style="margin-top: 2rem; margin-bottom: 1rem; color: var(--light);">Recent Reviews</h3>
                    <div class="reviews-list">
                        <?php foreach ($recent_reviews as $review): ?>
                            <div class="review-item">
                                <div class="review-header">
                                    <span class="reviewer-name"><?php echo htmlspecialchars($review['reviewer_name']); ?></span>
                                    <span class="review-date"><?php echo date('M j, Y', strtotime($review['created_at'])); ?></span>
                                </div>
                                <div class="review-stars">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="fas fa-star <?php echo $i > $review['rating'] ? 'empty' : ''; ?>"></i>
                                    <?php endfor; ?>
                                </div>
                                <?php if (!empty($review['review_text'])): ?>
                                    <p class="review-text"><?php echo htmlspecialchars($review['review_text']); ?></p>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Recipe Actions -->
            <div class="recipe-actions animate-fade">
                <h3 style="margin-bottom: 1rem; color: var(--light);">Share & Save</h3>
                <div class="action-buttons">
                    <button class="btn btn-outline btn-icon" onclick="printRecipe()">
                        <i class="fas fa-print"></i>
                        Print Recipe
                    </button>
                    <button class="btn btn-outline btn-icon" onclick="shareRecipe()">
                        <i class="fas fa-share"></i>
                        Share Recipe
                    </button>
                    <?php if ($user_logged_in): ?>
                    <button id="favoriteBtn" class="btn btn-primary btn-icon <?php echo $is_favorited ? 'favorited' : ''; ?>" onclick="toggleFavorite()">
                        <i class="fas fa-heart"></i>
                        <?php echo $is_favorited ? 'Favorited' : 'Save to Favorites'; ?>
                    </button>
                    <?php else: ?>
                    <a href="auth/login.php?redirect=recipe-detail.php?slug=<?php echo urlencode($recipe_slug); ?>" class="btn btn-primary btn-icon">
                        <i class="fas fa-heart"></i>
                        Login to Favorite
                    </a>
                    <?php endif; ?>
                    <button class="btn btn-outline btn-icon" onclick="resetProgress()">
                        <i class="fas fa-undo"></i>
                        Reset Progress
                    </button>
                </div>
            </div>
        </main>
    </div>
    
<script src="assets/js/dropdown.js"></script>
<script>
    const recipeId = <?php echo $recipe_id; ?>;
    let selectedRating = <?php echo $user_rating ? $user_rating : 0; ?>;

    // Toast notification function
    function showToast(message, type = 'success') {
        const toast = document.getElementById('toast');
        const toastMessage = document.getElementById('toast-message');
        const icon = toast.querySelector('i');
        
        toastMessage.textContent = message;
        toast.className = `toast ${type} show`;
        
        if (type === 'success') {
            icon.className = 'fas fa-check-circle';
        } else {
            icon.className = 'fas fa-exclamation-circle';
        }
        
        setTimeout(() => {
            toast.classList.remove('show');
        }, 3000);
    }

    // Helper functions for localStorage (for ingredient/step progress)
    function loadStates(key) {
        const saved = localStorage.getItem(`recipe_${recipeId}_${key}`);
        return saved ? JSON.parse(saved) : [];
    }

    function saveStates(key, states) {
        localStorage.setItem(`recipe_${recipeId}_${key}`, JSON.stringify(states));
    }

    // Toggle ingredient checkbox
    function toggleIngredient(checkbox) {
        const checkIcon = checkbox.querySelector('.fa-check');
        const ingredientText = checkbox.nextElementSibling;
        const isChecked = !checkbox.classList.contains('checked');
        
        if (isChecked) {
            checkbox.classList.add('checked');
            checkIcon.style.display = 'block';
            ingredientText.classList.add('crossed');
        } else {
            checkbox.classList.remove('checked');
            checkIcon.style.display = 'none';
            ingredientText.classList.remove('crossed');
        }

        // Save all ingredient states
        const ingredientItems = document.querySelectorAll('.ingredient-item');
        const ingredientStates = Array.from(ingredientItems).map(item => 
            item.querySelector('.ingredient-checkbox').classList.contains('checked')
        );
        saveStates('ingredients', ingredientStates);
    }

    // Restore ingredient states on load
    function restoreIngredients() {
        const ingredientItems = document.querySelectorAll('.ingredient-item');
        const savedStates = loadStates('ingredients');
        
        if (savedStates.length === ingredientItems.length) {
            ingredientItems.forEach((item, index) => {
                const checkbox = item.querySelector('.ingredient-checkbox');
                if (savedStates[index]) {
                    toggleIngredient(checkbox);
                }
            });
        }
    }

    // Toggle step completion
    document.querySelectorAll('.step-item').forEach((step, index) => {
        step.addEventListener('click', function() {
            const isCompleted = !this.classList.contains('completed');
            
            if (isCompleted) {
                this.classList.add('completed');
                this.style.opacity = '0.7';
                this.querySelector('.step-number').style.background = 'var(--success-color)';
            } else {
                this.classList.remove('completed');
                this.style.opacity = '1';
                this.querySelector('.step-number').style.background = 'var(--accent-color)';
            }

            // Save all step states
            const stepItems = document.querySelectorAll('.step-item');
            const stepStates = Array.from(stepItems).map(item => 
                item.classList.contains('completed')
            );
            saveStates('steps', stepStates);
        });
    });

    // Restore step states on load
    function restoreSteps() {
        const stepItems = document.querySelectorAll('.step-item');
        const savedStates = loadStates('steps');
        
        if (savedStates.length === stepItems.length) {
            stepItems.forEach((item, index) => {
                if (savedStates[index]) {
                    item.click();
                }
            });
        }
    }

    // Rating System Functions
    function setRating(rating) {
        selectedRating = rating;
        updateRatingStars();
    }

    function updateRatingStars() {
        const stars = document.querySelectorAll('#ratingStars i');
        stars.forEach((star, index) => {
            if (index < selectedRating) {
                star.classList.add('active');
            } else {
                star.classList.remove('active');
            }
        });
    }

    // Submit rating via AJAX
    async function submitRating() {
        if (selectedRating === 0) {
            showToast('Please select a rating', 'error');
            return;
        }

        const reviewText = document.getElementById('reviewText').value.trim();
        const submitButton = event.target;
        const originalHTML = submitButton.innerHTML;
        
        // Disable button during request
        submitButton.disabled = true;
        submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
        
        try {
            const formData = new FormData();
            formData.append('recipe_id', recipeId);
            formData.append('rating', selectedRating);
            formData.append('review_text', reviewText);
            
            const response = await fetch('api/toggle_rating.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (!data.success) {
                showToast(data.message || 'Failed to submit rating', 'error');
                submitButton.innerHTML = originalHTML;
                submitButton.disabled = false;
                return;
            }
            
            showToast(data.message);
            
            // Update the rating summary display
            updateRatingSummary(data.average_rating, data.rating_count);
            
            // Update button text
            submitButton.innerHTML = '<i class="fas fa-check"></i> Rating Updated';
            
            // Reload page after 1.5 seconds to show updated reviews
            setTimeout(() => {
                location.reload();
            }, 1500);
            
        } catch (error) {
            console.error('Network error:', error);
            showToast('Network error. Please try again.', 'error');
            submitButton.innerHTML = originalHTML;
            submitButton.disabled = false;
        }
    }

    function updateRatingSummary(avgRating, ratingCount) {
        const summaryDiv = document.querySelector('.recipe-rating-summary');
        if (summaryDiv) {
            const starsHtml = Array.from({length: 5}, (_, i) => {
                const starClass = i < Math.round(avgRating) ? 'fas fa-star' : 'fas fa-star empty';
                return `<i class="${starClass}"></i>`;
            }).join('');
            
            summaryDiv.innerHTML = `
                <div class="rating-stars-display">
                    ${starsHtml}
                </div>
                <span class="rating-text">
                    <strong>${avgRating}</strong> (${ratingCount} ${ratingCount === 1 ? 'rating' : 'ratings'})
                </span>
            `;
        } else {
            // Create new summary if it doesn't exist
            const descriptionElement = document.querySelector('.recipe-description');
            if (descriptionElement) {
                const newSummary = document.createElement('div');
                newSummary.className = 'recipe-rating-summary';
                
                const starsHtml = Array.from({length: 5}, (_, i) => {
                    const starClass = i < Math.round(avgRating) ? 'fas fa-star' : 'fas fa-star empty';
                    return `<i class="${starClass}"></i>`;
                }).join('');
                
                newSummary.innerHTML = `
                    <div class="rating-stars-display">
                        ${starsHtml}
                    </div>
                    <span class="rating-text">
                        <strong>${avgRating}</strong> (${ratingCount} ${ratingCount === 1 ? 'rating' : 'ratings'})
                    </span>
                `;
                
                descriptionElement.after(newSummary);
            }
        }
    }

    // Print recipe
    function printRecipe() {
        window.print();
    }

    // Share recipe
    function shareRecipe() {
        if (navigator.share) {
            navigator.share({
                title: '<?php echo addslashes($recipe['title']); ?>',
                text: '<?php echo addslashes($recipe['description']); ?>',
                url: window.location.href,
            }).catch(() => {
                // User cancelled or error occurred
            });
        } else {
            // Fallback: Copy to clipboard
            navigator.clipboard.writeText(window.location.href).then(() => {
                showToast('Recipe link copied to clipboard!');
            }).catch(() => {
                showToast('Failed to copy link', 'error');
            });
        }
    }

    // Toggle favorite - now with proper path
    async function toggleFavorite() {
        const btn = document.getElementById('favoriteBtn');
        const originalHTML = btn.innerHTML;
        
        // Disable button during request
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
        
        try {
            const formData = new FormData();
            formData.append('recipe_id', recipeId);
            
            const response = await fetch('api/toggle_favorite.php', { 
                method: 'POST', 
                body: formData 
            });
            
            const data = await response.json();
            
            if (!data.success) {
                showToast(data.message || 'Failed to update favorite', 'error');
                btn.innerHTML = originalHTML;
                btn.disabled = false;
                return;
            }
            
            // Update button state
            if (data.favorited) {
                btn.classList.add('favorited');
                btn.innerHTML = '<i class="fas fa-heart"></i> Favorited';
                showToast('Added to your favorites!');
            } else {
                btn.classList.remove('favorited');
                btn.innerHTML = '<i class="fas fa-heart"></i> Save to Favorites';
                showToast('Removed from favorites');
            }
            
            btn.disabled = false;
            
        } catch (error) {
            console.error('Network error:', error);
            showToast('Network error. Please try again.', 'error');
            btn.innerHTML = originalHTML;
            btn.disabled = false;
        }
    }

    // Reset progress (localStorage only)
    function resetProgress() {
        if (confirm('Are you sure you want to reset your cooking progress for this recipe?')) {
            localStorage.removeItem(`recipe_${recipeId}_ingredients`);
            localStorage.removeItem(`recipe_${recipeId}_steps`);
            location.reload();
        }
    }

    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
        restoreIngredients();
        restoreSteps();
        
        // Add scroll animations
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

        // Observe all animated elements
        document.querySelectorAll('.animate-fade').forEach(element => {
            element.style.opacity = '0';
            element.style.transform = 'translateY(30px)';
            element.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
            observer.observe(element);
        });
    });
</script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // ... existing code ...

    // Function to update view count
    async function updateViewCount() {
        try {
            const formData = new FormData();
            formData.append('recipe_id', recipeId);

            const response = await fetch('auth/update_recipe_views.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                const viewCountElement = document.getElementById('view-count');
                if (viewCountElement) {
                    viewCountElement.textContent = data.formatted_count;
                }
            }
        } catch (error) {
            console.error('Error updating view count:', error);
        }
    }

    // Call the function to update the view count
    updateViewCount();
});
</script>
</body>
</html>