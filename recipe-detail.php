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
            --primary-bg: #FFFFFF;
            --primary-text: #212121;
            --secondary-text: #6E6E6E;
            --accent-color: #FF7043;
            --hover-color: #FFA270;
            --divider-color: #E0E0E0;
            --card-shadow: rgba(0, 0, 0, 0.05);
            --transition: all 0.3s ease;
            --success-color: #55da5cff;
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
            background: var(--accent-color);
            color: white;
        }

        .btn-outline {
            background: transparent;
            color: var(--primary-text);
            border: 2px solid var(--divider-color);
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .btn-primary:hover {
            background: var(--hover-color);
        }

        /* Recipe Detail Styles */
        .recipe-header {
            background: linear-gradient(135deg, #f8f9fa 0%, #fff 100%);
            padding: 2rem 0;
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
            color: var(--secondary-text);
            text-decoration: none;
            margin-bottom: 2rem;
            transition: var(--transition);
        }

        .back-button:hover {
            color: var(--accent-color);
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
            background: linear-gradient(45deg, var(--accent-color), var(--hover-color));
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 4rem;
            margin-bottom: 2rem;
        }

        .recipe-title {
            font-family: 'Poppins', sans-serif;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            color: var(--primary-text);
        }

        .recipe-description {
            font-size: 1.1rem;
            color: var(--secondary-text);
            margin-bottom: 2rem;
            line-height: 1.7;
        }

        .recipe-meta-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .meta-card {
            background: white;
            padding: 1rem;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 4px 20px var(--card-shadow);
            border: 1px solid var(--divider-color);
        }

        .meta-icon {
            font-size: 1.5rem;
            color: var(--accent-color);
            margin-bottom: 0.5rem;
        }

        .meta-label {
            font-size: 0.8rem;
            color: var(--secondary-text);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.25rem;
        }

        .meta-value {
            font-weight: 600;
            color: var(--primary-text);
        }

        .recipe-author {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 4px 20px var(--card-shadow);
            text-align: center;
        }

        .author-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: var(--accent-color);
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
        }

        .author-date {
            font-size: 0.9rem;
            color: var(--secondary-text);
        }

        .recipe-content {
            margin-top: 3rem;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3rem;
        }

        .ingredients-section, .instructions-section {
            background: white;
            padding: 2rem;
            border-radius: 16px;
            box-shadow: 0 8px 30px var(--card-shadow);
        }

        .section-title {
            font-family: 'Poppins', sans-serif;
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
            color: var(--primary-text);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .section-icon {
            color: var(--accent-color);
        }

        .ingredients-list {
            list-style: none;
        }

        .ingredient-item {
            display: flex;
            align-items: center;
            padding: 0.75rem 0;
            border-bottom: 1px solid #f0f0f0;
            transition: var(--transition);
        }

        .ingredient-item:last-child {
            border-bottom: none;
        }

        .ingredient-item:hover {
            background: #f8f9fa;
            margin: 0 -1rem;
            padding-left: 1rem;
            padding-right: 1rem;
            border-radius: 8px;
        }

        .ingredient-checkbox {
            width: 20px;
            height: 20px;
            border: 2px solid var(--divider-color);
            border-radius: 4px;
            margin-right: 1rem;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .ingredient-checkbox.checked {
            background: var(--accent-color);
            border-color: var(--accent-color);
            color: white;
        }

        .ingredient-text {
            flex: 1;
            transition: var(--transition);
        }

        .ingredient-text.crossed {
            text-decoration: line-through;
            opacity: 0.6;
        }

        .ingredient-quantity {
            font-weight: 600;
            color: var(--accent-color);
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
        }

        .step-item:hover {
            background: #f8f9fa;
        }

        .step-number {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: var(--accent-color);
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
        }

        .recipe-actions {
            margin-top: 3rem;
            text-align: center;
            padding: 2rem;
            background: #f8f9fa;
            border-radius: 16px;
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

        /* Print styles */
        @media print {
            .navbar, .recipe-actions, .back-button {
                display: none;
            }
            
            body {
                padding-top: 0;
            }
            
            .recipe-hero {
                grid-template-columns: 1fr;
            }
            
            .recipe-content {
                grid-template-columns: 1fr;
            }
        }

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
        }

        @media (max-width: 480px) {
            .recipe-container {
                padding: 0 1rem;
            }

            .ingredients-section, .instructions-section {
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

    <!-- Recipe Header -->
    <header class="recipe-header">
        <div class="recipe-container">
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
                    </div>
                </div>

                <div class="recipe-author">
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
        </div>
    </header>

    <!-- Recipe Content -->
    <main class="recipe-container">
        <div class="recipe-content">
            <!-- Ingredients Section -->
            <div class="ingredients-section">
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
                    <p style="color: var(--secondary-text);">No ingredients listed for this recipe.</p>
                <?php endif; ?>
            </div>

            <!-- Instructions Section -->
            <div class="instructions-section">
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
                    <p style="color: var(--secondary-text);">No instructions available for this recipe.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recipe Actions -->
        <div class="recipe-actions">
            <h3 style="margin-bottom: 1rem;">Share & Save</h3>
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
                <button class="btn btn-primary btn-icon" onclick="saveRecipe()">
                    <i class="fas fa-heart"></i>
                    Save to Favorites
                </button>
                <?php endif; ?>
            </div>
        </div>
    </main>
<script src="assets/js/dropdown.js"></script>
<script>
    const recipeId = <?php echo $recipe_id; ?>;  // From PHP, to key the storage per recipe

    // Helper functions to save/load from storage
    function loadStates(key) {
        const saved = localStorage.getItem(`recipe_${recipeId}_${key}`);
        // For SessionStorage, replace with: sessionStorage.getItem(...)
        return saved ? JSON.parse(saved) : [];
    }

    function saveStates(key, states) {
        localStorage.setItem(`recipe_${recipeId}_${key}`, JSON.stringify(states));
        // For SessionStorage, replace with: sessionStorage.setItem(...)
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
                    toggleIngredient(checkbox);  // Use toggle to apply classes correctly
                }
            });
        }
    }

    // Toggle step completion (updated to save on toggle)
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
                    item.click();  // Simulate click to toggle correctly
                }
            });
        }
    }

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
                });
            } else {
                // Fallback: Copy to clipboard
                navigator.clipboard.writeText(window.location.href).then(() => {
                    alert('Recipe link copied to clipboard!');
                });
            }
        }

        // Save recipe (placeholder)
        function saveRecipe() {
            // This would typically make an AJAX call to save the recipe
            alert('Recipe saved to your favorites!');
        }

    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
        restoreIngredients();
        restoreSteps();
        
        // ... (rest of your existing DOMContentLoaded code for animations, etc.)
    });

    // Optional: Add a reset button in the recipe-actions section for users to clear progress
    // You can add this HTML in the .action-buttons div:
    // <button class="btn btn-outline btn-icon" onclick="resetProgress()"><i class="fas fa-undo"></i> Reset Progress</button>
    function resetProgress() {
        localStorage.removeItem(`recipe_${recipeId}_ingredients`);
        localStorage.removeItem(`recipe_${recipeId}_steps`);
        // For SessionStorage: sessionStorage.removeItem(...)
        location.reload();  // Reload to reset UI
    }
</script>
</body>
</html>