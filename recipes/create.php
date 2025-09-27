<?php
require_once '../includes/session.php';
require_once '../includes/db_connect.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: ../auth/login.php');
    exit();
}

// Get current user data
$user = getCurrentUser();
$pdo = getDB();

// Fetch lookup data for dropdowns
$cuisines = $pdo->query("SELECT * FROM Cuisine_Types ORDER BY cuisine_name")->fetchAll();
$dietary_types = $pdo->query("SELECT * FROM Dietary_Types ORDER BY dietary_name")->fetchAll();
$categories = $pdo->query("SELECT * FROM Recipe_Categories ORDER BY category_name")->fetchAll();

// Handle form submission
$success_message = '';
$error_message = '';

// Function to create a URL-friendly slug
function createSlug($string) {
    $string = strtolower($string);
    $string = preg_replace('/[^a-z0-9_\s-]/', '', $string);
    $string = preg_replace('/[\s-]+/', '-', $string);
    $string = trim($string, '-');
    return $string;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle image upload
    $image_url = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $image_name = uniqid() . '_' . basename($_FILES['image']['name']);
        $target_path = $upload_dir . $image_name;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $target_path)) {
            $image_url = 'uploads/' . $image_name;
        }
    }

    // Validate and sanitize input
    $title = trim($_POST['title'] ?? '');
    $slug = createSlug($title);
    $description = trim($_POST['description'] ?? '');
    $cuisine_id = intval($_POST['cuisine_id'] ?? 0);
    $dietary_id = intval($_POST['dietary_id'] ?? 0);
    $category_id = intval($_POST['category_id'] ?? 0);
    $difficulty = $_POST['difficulty'] ?? '';
    $servings = intval($_POST['servings'] ?? 0);
    $prep_time = intval($_POST['prep_time'] ?? 0);
    $cook_time = intval($_POST['cook_time'] ?? 0);
    $ingredients = $_POST['ingredients'] ?? [];
    $quantities = $_POST['quantities'] ?? [];
    $units = $_POST['units'] ?? [];
    $instructions = $_POST['instructions'] ?? [];
    
    // Basic validation
    $errors = [];
    
    if (empty($title)) $errors[] = 'Recipe title is required.';
    if (empty($description)) $errors[] = 'Recipe description is required.';
    if (empty($cuisine_id)) $errors[] = 'Cuisine type is required.';
    if (empty($category_id)) $errors[] = 'Recipe category is required.';
    if (empty($difficulty) || !in_array($difficulty, ['Easy', 'Medium', 'Hard'])) $errors[] = 'Please select a valid difficulty level.';
    if ($servings <= 0) $errors[] = 'Number of servings must be greater than 0.';
    if (count(array_filter($ingredients)) < 1) $errors[] = 'Please add at least 1 ingredient.';
    if (count(array_filter($instructions)) < 1) $errors[] = 'Please add at least 1 cooking step.';
    
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            // Insert recipe
            $stmt = $pdo->prepare("
                INSERT INTO Recipes (title, slug, description, cuisine_id, dietary_id, category_id, difficulty, 
                                   servings, prep_time, cook_time, user_id, image_url, is_published, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, TRUE, NOW())
            ");
            
            $stmt->execute([
                $title, $slug, $description, $cuisine_id, 
                $dietary_id ?: null, $category_id, $difficulty, 
                $servings, $prep_time, $cook_time, $user['user_id'], $image_url
            ]);
            
            $recipe_id = $pdo->lastInsertId();
            
            // Insert ingredients
            $ingredient_stmt = $pdo->prepare("INSERT INTO Ingredients (ingredient_name) VALUES (?) ON DUPLICATE KEY UPDATE ingredient_id=LAST_INSERT_ID(ingredient_id)");
            $recipe_ingredient_stmt = $pdo->prepare("INSERT INTO Recipe_Ingredients (recipe_id, ingredient_id, quantity, unit) VALUES (?, ?, ?, ?)");

            foreach ($ingredients as $index => $ingredient_name) {
                $ingredient_name = trim($ingredient_name);
                if (!empty($ingredient_name)) {
                    // Get or create ingredient_id
                    $ingredient_stmt->execute([$ingredient_name]);
                    $ingredient_id = $pdo->lastInsertId();
                    
                    $quantity = floatval($quantities[$index] ?? 0);
                    $unit = trim($units[$index] ?? '');
                    
                    $recipe_ingredient_stmt->execute([$recipe_id, $ingredient_id, $quantity, $unit]);
                }
            }
            
            // Insert instructions
            $instruction_stmt = $pdo->prepare("INSERT INTO Recipe_Steps (recipe_id, step_number, instruction) VALUES (?, ?, ?)");
            
            $step_number = 1;
            foreach ($instructions as $instruction) {
                $instruction = trim($instruction);
                if (!empty($instruction)) {
                    $instruction_stmt->execute([$recipe_id, $step_number, $instruction]);
                    $step_number++;
                }
            }
            
            $pdo->commit();
            
            // Redirect after successful creation
            header("Location: ../recipe-detail.php?slug=" . $slug);
            exit();
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error_message = 'Error creating recipe. Please try again.';
            error_log('Recipe creation error: ' . $e->getMessage());
        }
    } else {
        $error_message = implode('<br>', $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create New Recipe - FoodFusion</title>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/header.css">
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
            --error-color: #f44336;
            --warning-color: #ff9800;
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

        /* Navigation (same as recipes.php) */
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

        /* Form Container */
        .form-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 0 2rem 4rem;
        }

        .recipe-form {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.08);
            padding: 3rem;
            position: relative;
            overflow: hidden;
        }

        .recipe-form::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--accent-color), var(--hover-color));
        }

        /* Form Sections */
        .form-section {
            margin-bottom: 3rem;
            position: relative;
        }

        .section-title {
            font-family: 'Poppins', sans-serif;
            font-size: 1.4rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
            color: var(--primary-text);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .section-title i {
            color: var(--accent-color);
            font-size: 1.2rem;
        }

        /* Form Controls */
        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .form-row.three-col {
            grid-template-columns: 1fr 1fr 1fr;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--primary-text);
            font-size: 0.95rem;
        }

        .form-label.required::after {
            content: ' *';
            color: var(--error-color);
        }

        .form-input {
            width: 100%;
            padding: 0.875rem 1rem;
            border: 2px solid var(--divider-color);
            border-radius: 8px;
            font-size: 1rem;
            transition: var(--transition);
            background: white;
        }

        .form-input:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(255, 112, 67, 0.1);
        }

        .form-textarea {
            min-height: 120px;
            resize: vertical;
            font-family: inherit;
        }

        .form-select {
            appearance: none;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3e%3c/svg%3e");
            background-position: right 0.5rem center;
            background-repeat: no-repeat;
            background-size: 1.5em 1.5em;
            padding-right: 2.5rem;
        }

        /* Dynamic Lists */
        .dynamic-list {
            border: 2px dashed var(--divider-color);
            border-radius: 12px;
            padding: 1.5rem;
            background: #f8f9fa;
        }

        .list-item {
            display: flex;
            gap: 0.75rem;
            align-items: flex-start;
            margin-bottom: 1rem;
            padding: 1rem;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .list-item:last-child {
            margin-bottom: 0;
        }

        .item-number {
            background: var(--accent-color);
            color: white;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 0.85rem;
            flex-shrink: 0;
            margin-top: 0.5rem;
        }

        .item-content {
            flex: 1;
        }

        .ingredient-inputs {
            display: grid;
            grid-template-columns: 1.5fr 0.6fr 0.9fr;
            gap: 0.5rem;
        }

        .remove-btn {
            background: var(--error-color);
            color: white;
            border: none;
            border-radius: 6px;
            padding: 0.5rem;
            cursor: pointer;
            transition: var(--transition);
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-top: 0.5rem;
        }

        .remove-btn:hover {
            background: #d32f2f;
            transform: scale(1.05);
        }

        .add-btn {
            background: var(--accent-color);
            color: white;
            border: none;
            border-radius: 8px;
            padding: 0.75rem 1.5rem;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 1rem;
        }

        .add-btn:hover {
            background: var(--hover-color);
            transform: translateY(-2px);
        }
        .image-upload-box {
            width: 100%;
            height: 250px;
            border: 2px dashed var(--divider-color);
            border-radius: 16px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
            overflow: hidden;
            position: relative;
            color: var(--secondary-text);
        }
        .image-upload-box:hover {
            border-color: var(--accent-color);
            background-color: #f8f9fa;
        }
        .upload-placeholder i {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            color: var(--accent-color);
        }
        .upload-placeholder p {
            font-size: 1rem;
            font-weight: 500;
        }
        #image-preview {
            width: 100%;
            height: 100%;
            object-fit: cover;
            position: absolute;
            top: 0;
            left: 0;
        }
        /* Messages */
        .message {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .success-message {
            background: rgba(85, 218, 92, 0.1);
            color: var(--success-color);
            border: 1px solid rgba(85, 218, 92, 0.3);
        }

        .error-message {
            background: rgba(244, 67, 54, 0.1);
            color: var(--error-color);
            border: 1px solid rgba(244, 67, 54, 0.3);
        }

        /* Submit Section */
        .submit-section {
            text-align: center;
            padding-top: 2rem;
            border-top: 1px solid var(--divider-color);
        }

        .btn {
            padding: 1rem 2rem;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 1rem;
        }

        .btn-primary {
            background: var(--accent-color);
            color: white;
        }

        .btn-primary:hover {
            background: var(--hover-color);
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(255, 112, 67, 0.3);
        }

        .btn-secondary {
            background: transparent;
            color: var(--secondary-text);
            border: 2px solid var(--divider-color);
            margin-right: 1rem;
        }

        .btn-secondary:hover {
            border-color: var(--accent-color);
            color: var(--accent-color);
        }

        /* Loading State */
        .btn.loading {
            opacity: 0.7;
            cursor: not-allowed;
            pointer-events: none;
        }

        .spinner {
            width: 16px;
            height: 16px;
            border: 2px solid transparent;
            border-top: 2px solid currentColor;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .nav-menu {
                display: none;
            }

            .page-title {
                font-size: 2rem;
            }

            .form-container {
                padding: 0 1rem 4rem;
            }

            .recipe-form {
                padding: 2rem;
            }

            .form-row,
            .form-row.three-col {
                grid-template-columns: 1fr;
            }

            .ingredient-inputs {
                grid-template-columns: 1fr;
            }

            .list-item {
                flex-direction: column;
            }

            .item-number {
                align-self: flex-start;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="nav-container">
            <a href="../index.php" class="logo">FoodFusion</a>
            <ul class="nav-menu">
                <li><a href="../index.php" class="nav-link">Home</a></li>
                <li><a href="../about.php" class="nav-link">About Us</a></li>
                <li><a href="../recipes.php" class="nav-link active">Recipes</a></li>
                <li><a href="../community.php" class="nav-link">Community</a></li>
                <li><a href="../contact.php" class="nav-link">Contact</a></li>
                <li><a href="../resources.php" class="nav-link">Resources</a></li>
            </ul>
            
            <!-- Logged in user - Profile dropdown -->
            <div class="profile-dropdown">
                <button class="profile-button" onclick="toggleProfileDropdown()">
                    <div class="profile-avatar">
                        <?php echo strtoupper(substr($user['first_name'], 0, 1)); ?>
                    </div>
                    <span><?php echo htmlspecialchars($user['first_name']); ?></span>
                    <i class="fas fa-chevron-down"></i>
                </button>
                <div class="dropdown-content" id="profile-dropdown">
                    <a href="../profile.php" class="dropdown-item">
                        <i class="fas fa-user"></i>My Profile
                    </a>
                    <a href="../my-recipes.php" class="dropdown-item">
                        <i class="fas fa-utensils"></i>My Recipes
                    </a>
                    <a href="../favorites.php" class="dropdown-item">
                        <i class="fas fa-heart"></i>Favorites
                    </a>
                    <a href="../settings.php" class="dropdown-item">
                        <i class="fas fa-cog"></i>Settings
                    </a>
                    <div class="dropdown-divider"></div>
                    <form method="POST" action="auth/logout.php" style="margin: 0;">
                        <button type="submit" class="dropdown-item">
                            <i class="fas fa-sign-out-alt"></i>Logout
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </nav>

    <!-- Page Header -->
    <header class="page-header">
        <div style="max-width: 1200px; margin: 0 auto; padding: 0 2rem;">
            <h1 class="page-title">Create New Recipe</h1>
            <p class="page-subtitle">Share your culinary creativity with the FoodFusion community</p>
            <div class="breadcrumb">
                <a href="../recipes.php"><i class="fas fa-utensils"></i> Recipes</a>
                <i class="fas fa-chevron-right"></i>
                <span>Create Recipe</span>
            </div>
        </div>
    </header>

    <!-- Form Container -->
    <div class="form-container">
        <?php if ($success_message): ?>
            <div class="message success-message">
                <i class="fas fa-check-circle"></i>
                <?php echo $success_message; ?>
            </div>
        <?php endif; ?>

        <?php if ($error_message): ?>
            <div class="message error-message">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error_message; ?>
            </div>
        <?php endif; ?>

        <form class="recipe-form" method="POST" id="recipe-form" enctype="multipart/form-data">
            <!-- Basic Information -->
            <div class="form-section">
                <h2 class="section-title">
                    <i class="fas fa-info-circle"></i>
                    Basic Information
                </h2>
                
                <div class="form-group">
                    <label class="form-label required">Recipe Title</label>
                    <input type="text" name="title" class="form-input" 
                           placeholder="e.g. Grandma's Famous Chocolate Chip Cookies" 
                           value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label required">Description</label>
                    <textarea name="description" class="form-input form-textarea" 
                              placeholder="Tell us about your recipe. What makes it special? What's the story behind it?"
                              required><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                </div>

                <div class="form-group" style="margin-bottom: 2rem;">
                    <label for="image" class="form-label">Recipe Image</label>
                    <input type="file" name="image" id="image" style="display:none;" accept="image/*">
                    <div class="image-upload-box" id="image-upload-box">
                        <div class="upload-placeholder">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <p>Click to upload your recipe's image</p>
                        </div>
                        <img id="image-preview" src="" alt="Image Preview" style="display:none;">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label required">Cuisine Type</label>
                        <select name="cuisine_id" class="form-input form-select" required>
                            <option value="">Select Cuisine</option>
                            <?php foreach ($cuisines as $cuisine): ?>
                                <option value="<?php echo (int)$cuisine['cuisine_id']; ?>" <?php echo ((int)($cuisine_id ?? 0) === (int)$cuisine['cuisine_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cuisine['cuisine_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Dietary Type</label>
                        <select name="dietary_id" class="form-input form-select">
                            <option value="">No Restrictions</option>
                            <?php foreach ($dietary_types as $dietary): ?>
                                <option value="<?php echo (int)$dietary['dietary_id']; ?>" <?php echo ((int)($dietary_id ?? 0) === (int)$dietary['dietary_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($dietary['dietary_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label required">Recipe Category</label>
                        <select name="category_id" class="form-input form-select" required>
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo (int)$category['category_id']; ?>" <?php echo ((int)($category_id ?? 0) === (int)$category['category_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['category_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row three-col">
                    <div class="form-group">
                        <label class="form-label required">Difficulty</label>
                        <select name="difficulty" class="form-input form-select" required>
                            <option value="">Select Difficulty</option>
                            <option value="Easy" <?php echo ($_POST['difficulty'] ?? '') === 'Easy' ? 'selected' : ''; ?>>Easy</option>
                            <option value="Medium" <?php echo ($_POST['difficulty'] ?? '') === 'Medium' ? 'selected' : ''; ?>>Medium</option>
                            <option value="Hard" <?php echo ($_POST['difficulty'] ?? '') === 'Hard' ? 'selected' : ''; ?>>Hard</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label required">Servings</label>
                        <input type="number" name="servings" class="form-input" min="1" max="50" 
                               placeholder="4" value="<?php echo htmlspecialchars($_POST['servings'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Prep Time (min)</label>
                        <input type="number" name="prep_time" class="form-input" min="0" max="999" 
                               placeholder="30" value="<?php echo htmlspecialchars($_POST['prep_time'] ?? ''); ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Cook Time (min)</label>
                    <input type="number" name="cook_time" class="form-input" min="0" max="999" 
                           placeholder="45" value="<?php echo htmlspecialchars($_POST['cook_time'] ?? ''); ?>" style="max-width: 200px;">
                </div>
            </div>

            <!-- Ingredients -->
            <div class="form-section">
                <h2 class="section-title">
                    <i class="fas fa-list"></i>
                    Ingredients
                </h2>
                
                <div class="dynamic-list" id="ingredients-list">
                    <?php 
                    $ingredients = $_POST['ingredients'] ?? ['', ''];
                    $quantities = $_POST['quantities'] ?? ['', ''];
                    $units = $_POST['units'] ?? ['', ''];
                    
                    for ($i = 0; $i < max(2, count($ingredients)); $i++): 
                    ?>
                        <div class="list-item ingredient-item">
                            <div class="item-number"><?php echo $i + 1; ?></div>
                            <div class="item-content">
                                <div class="ingredient-inputs">
                                    <input type="text" name="ingredients[]" class="form-input" 
                                           placeholder="e.g. All-purpose flour" 
                                           value="<?php echo htmlspecialchars($ingredients[$i] ?? ''); ?>">
                                    <input type="number" step="0.01" name="quantities[]" class="form-input" 
                                           placeholder="e.g. 2" 
                                           value="<?php echo htmlspecialchars($quantities[$i] ?? ''); ?>">
                                    <input type="text" name="units[]" class="form-input" 
                                           placeholder="e.g. cups, g, ml" 
                                           value="<?php echo htmlspecialchars(($units[$i] ?? '') ?: ''); ?>">
                                </div>
                            </div>
                            <?php if ($i >= 2): ?>
                                <button type="button" class="remove-btn" onclick="removeIngredient(this)">
                                    <i class="fas fa-times"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                    <?php endfor; ?>
                </div>
                
                <button type="button" class="add-btn" onclick="addIngredient()">
                    <i class="fas fa-plus"></i>
                    Add Ingredient
                </button>
            </div>

            <!-- Instructions -->
            <div class="form-section">
                <h2 class="section-title">
                    <i class="fas fa-clipboard-list"></i>
                    Cooking Instructions
                </h2>
                
                <div class="dynamic-list" id="instructions-list">
                    <?php 
                    $instructions = $_POST['instructions'] ?? ['', ''];
                    
                    for ($i = 0; $i < max(2, count($instructions)); $i++): 
                    ?>
                        <div class="list-item instruction-item">
                            <div class="item-number"><?php echo $i + 1; ?></div>
                            <div class="item-content">
                                <textarea name="instructions[]" class="form-input form-textarea" 
                                          placeholder="Describe this cooking step in detail..."
                                          rows="3"><?php echo htmlspecialchars($instructions[$i] ?? ''); ?></textarea>
                            </div>
                            <?php if ($i >= 2): ?>
                                <button type="button" class="remove-btn" onclick="removeInstruction(this)">
                                    <i class="fas fa-times"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                    <?php endfor; ?>
                </div>
                
                <button type="button" class="add-btn" onclick="addInstruction()">
                    <i class="fas fa-plus"></i>
                    Add Step
                </button>
            </div>

            <!-- Submit Section -->
            <div class="submit-section">
                <button type="button" class="btn btn-secondary" onclick="window.location.href='../recipes.php'">
                    <i class="fas fa-times"></i>
                    Cancel
                </button>
                <button type="submit" class="btn btn-primary" id="submit-btn">
                    <i class="fas fa-save"></i>
                    Create Recipe
                </button>
            </div>
        </form>
    </div>
    <script src="../assets/js/dropdown.js"></script>
    <script>
        function previewImage(event) {
            var reader = new FileReader();
            reader.onload = function(){
                var output = document.getElementById('image-preview');
                output.src = reader.result;
                output.style.display = 'block';
            };
            reader.readAsDataURL(event.target.files[0]);
        }

        let ingredientCount = document.querySelectorAll('.ingredient-item').length;
        let instructionCount = document.querySelectorAll('.instruction-item').length;

        // Add ingredient function
        function addIngredient() {
            ingredientCount++;
            const ingredientsList = document.getElementById('ingredients-list');
            const newItem = document.createElement('div');
            newItem.className = 'list-item ingredient-item';
            newItem.innerHTML = `
                <div class="item-number">${ingredientCount}</div>
                <div class="item-content">
                    <div class="ingredient-inputs">
                        <input type="text" name="ingredients[]" class="form-input" placeholder="e.g. All-purpose flour">
                        <input type="number" step="0.01" name="quantities[]" class="form-input" placeholder="e.g. 2">
                        <input type="text" name="units[]" class="form-input" placeholder="e.g. cups, g, ml">
                    </div>
                </div>
                <button type="button" class="remove-btn" onclick="removeIngredient(this)">
                    <i class="fas fa-times"></i>
                </button>
            `;
            ingredientsList.appendChild(newItem);
            
            // Add animation
            newItem.style.opacity = '0';
            newItem.style.transform = 'translateY(20px)';
            setTimeout(() => {
                newItem.style.transition = 'all 0.3s ease';
                newItem.style.opacity = '1';
                newItem.style.transform = 'translateY(0)';
            }, 10);
        }

        // Remove ingredient function
        function removeIngredient(button) {
            const item = button.closest('.ingredient-item');
            item.style.transform = 'translateX(100%)';
            item.style.opacity = '0';
            
            setTimeout(() => {
                item.remove();
                updateIngredientNumbers();
                ingredientCount--;
            }, 300);
        }

        // Update ingredient numbers
        function updateIngredientNumbers() {
            const items = document.querySelectorAll('.ingredient-item');
            items.forEach((item, index) => {
                const numberElement = item.querySelector('.item-number');
                numberElement.textContent = index + 1;
            });
        }

        // Add instruction function
        function addInstruction() {
            instructionCount++;
            const instructionsList = document.getElementById('instructions-list');
            const newItem = document.createElement('div');
            newItem.className = 'list-item instruction-item';
            newItem.innerHTML = `
                <div class="item-number">${instructionCount}</div>
                <div class="item-content">
                    <textarea name="instructions[]" class="form-input form-textarea" 
                              placeholder="Describe this cooking step in detail..." rows="3"></textarea>
                </div>
                <button type="button" class="remove-btn" onclick="removeInstruction(this)">
                    <i class="fas fa-times"></i>
                </button>
            `;
            instructionsList.appendChild(newItem);
            
            // Add animation
            newItem.style.opacity = '0';
            newItem.style.transform = 'translateY(20px)';
            setTimeout(() => {
                newItem.style.transition = 'all 0.3s ease';
                newItem.style.opacity = '1';
                newItem.style.transform = 'translateY(0)';
            }, 10);
        }

        // Remove instruction function
        function removeInstruction(button) {
            const item = button.closest('.instruction-item');
            item.style.transform = 'translateX(100%)';
            item.style.opacity = '0';
            
            setTimeout(() => {
                item.remove();
                updateInstructionNumbers();
                instructionCount--;
            }, 300);
        }

        // Update instruction numbers
        function updateInstructionNumbers() {
            const items = document.querySelectorAll('.instruction-item');
            items.forEach((item, index) => {
                const numberElement = item.querySelector('.item-number');
                numberElement.textContent = index + 1;
            });
        }



        // Form submission handling
        document.getElementById('recipe-form').addEventListener('submit', function(e) {
            const submitBtn = document.getElementById('submit-btn');
            
            // Add loading state
            submitBtn.classList.add('loading');
            submitBtn.innerHTML = '<div class="spinner"></div> Creating Recipe...';
            
            // Validate ingredients and instructions
            const ingredients = Array.from(document.querySelectorAll('input[name="ingredients[]"]'))
                .map(input => input.value.trim())
                .filter(value => value !== '');
            
            const instructions = Array.from(document.querySelectorAll('textarea[name="instructions[]"]'))
                .map(textarea => textarea.value.trim())
                .filter(value => value !== '');
            
            if (ingredients.length < 2) {
                e.preventDefault();
                alert('Please add at least 2 ingredients.');
                resetSubmitButton();
                return;
            }
            
            if (instructions.length < 2) {
                e.preventDefault();
                alert('Please add at least 2 cooking steps.');
                resetSubmitButton();
                return;
            }
        });

        function resetSubmitButton() {
            const submitBtn = document.getElementById('submit-btn');
            submitBtn.classList.remove('loading');
            submitBtn.innerHTML = '<i class="fas fa-save"></i> Create Recipe';
        }

        // Auto-save functionality (optional enhancement)
        function saveProgress() {
            const formData = new FormData(document.getElementById('recipe-form'));
            const data = {};
            
            for (let [key, value] of formData.entries()) {
                if (data[key]) {
                    if (Array.isArray(data[key])) {
                        data[key].push(value);
                    } else {
                        data[key] = [data[key], value];
                    }
                } else {
                    data[key] = value;
                }
            }
            
            localStorage.setItem('recipe_draft', JSON.stringify(data));
        }

        // Auto-save every 30 seconds
        setInterval(saveProgress, 30000);

        // Load draft on page load
        window.addEventListener('load', function() {
            const draft = localStorage.getItem('recipe_draft');
            if (draft && confirm('Would you like to restore your previous draft?')) {
                const data = JSON.parse(draft);
                
                // Restore form fields
                Object.keys(data).forEach(key => {
                    const elements = document.querySelectorAll(`[name="${key}"]`);
                    if (elements.length > 0) {
                        if (Array.isArray(data[key])) {
                            elements.forEach((element, index) => {
                                if (data[key][index]) {
                                    element.value = data[key][index];
                                }
                            });
                        } else {
                            elements[0].value = data[key];
                        }
                    }
                });
            }
        });

        // Clear draft on successful submission
        window.addEventListener('beforeunload', function() {
            if (document.getElementById('recipe-form').querySelector('.success-message')) {
                localStorage.removeItem('recipe_draft');
            }
        });

        // Enhanced form validation
        function validateForm() {
            let isValid = true;
            const requiredFields = document.querySelectorAll('[required]');
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    field.style.borderColor = 'var(--error-color)';
                    isValid = false;
                } else {
                    field.style.borderColor = 'var(--divider-color)';
                }
            });
            
            return isValid;
        }

        // Real-time validation
        document.querySelectorAll('.form-input').forEach(input => {
            input.addEventListener('blur', function() {
                if (this.hasAttribute('required') && !this.value.trim()) {
                    this.style.borderColor = 'var(--error-color)';
                } else {
                    this.style.borderColor = 'var(--divider-color)';
                }
            });
            
            input.addEventListener('input', function() {
                if (this.style.borderColor === 'rgb(244, 67, 54)') {
                    this.style.borderColor = 'var(--divider-color)';
                }
            });
        });

        // Smooth scroll to error messages
        function scrollToError() {
            const errorMessage = document.querySelector('.error-message');
            if (errorMessage) {
                errorMessage.scrollIntoView({ 
                    behavior: 'smooth', 
                    block: 'center' 
                });
            }
        }

        // Character counter for description
        const descriptionField = document.querySelector('textarea[name="description"]');
        if (descriptionField) {
            const counter = document.createElement('div');
            counter.style.cssText = 'text-align: right; font-size: 0.8rem; color: var(--secondary-text); margin-top: 0.5rem;';
            descriptionField.parentNode.appendChild(counter);
            
            function updateCounter() {
                const length = descriptionField.value.length;
                counter.textContent = `${length}/500 characters`;
                
                if (length > 500) {
                    counter.style.color = 'var(--error-color)';
                } else if (length > 400) {
                    counter.style.color = 'var(--warning-color)';
                } else {
                    counter.style.color = 'var(--secondary-text)';
                }
            }
            
            descriptionField.addEventListener('input', updateCounter);
            updateCounter();
        }

        // Ingredient suggestions (could be enhanced with API)
        const ingredientInputs = document.querySelectorAll('input[name="ingredients[]"]');
        const commonIngredients = [
            'All-purpose flour', 'Sugar', 'Salt', 'Black pepper', 'Olive oil',
            'Butter', 'Eggs', 'Milk', 'Garlic', 'Onion', 'Tomatoes',
            'Chicken breast', 'Ground beef', 'Rice', 'Pasta'
        ];

        function addIngredientSuggestions(input) {
            input.addEventListener('input', function() {
                const value = this.value.toLowerCase();
                if (value.length > 2) {
                    const suggestions = commonIngredients.filter(ingredient => 
                        ingredient.toLowerCase().includes(value)
                    );
                    
                    // Simple suggestion implementation
                    if (suggestions.length > 0 && !suggestions.includes(this.value)) {
                        this.setAttribute('placeholder', suggestions[0]);
                    }
                }
            });
        }

        // Apply suggestions to existing inputs
        ingredientInputs.forEach(addIngredientSuggestions);

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey || e.metaKey) {
                switch(e.key) {
                    case 's':
                        e.preventDefault();
                        saveProgress();
                        break;
                    case 'Enter':
                        if (e.shiftKey) {
                            e.preventDefault();
                            document.getElementById('recipe-form').dispatchEvent(new Event('submit'));
                        }
                        break;
                }
            }
        });

        console.log('Recipe creation form loaded successfully!');
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const imageUploadBox = document.getElementById('image-upload-box');
            const fileInput = document.getElementById('image');
            const imagePreview = document.getElementById('image-preview');
            const uploadPlaceholder = imageUploadBox.querySelector('.upload-placeholder');

            // Trigger file input when the custom box is clicked
            imageUploadBox.addEventListener('click', () => {
                fileInput.click();
            });

            // Handle image selection and display preview
            fileInput.addEventListener('change', function() {
                const file = this.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        imagePreview.src = e.target.result;
                        imagePreview.style.display = 'block';
                        uploadPlaceholder.style.display = 'none'; // Hide the placeholder text
                    };
                    reader.readAsDataURL(file);
                } else {
                    imagePreview.style.display = 'none';
                    uploadPlaceholder.style.display = 'flex'; // Show the placeholder again if no file is selected
                }
            });
        });
        
    </script>
</body>
</html>