<?php
require_once '../includes/session.php';
require_once '../includes/db_connect.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please log in to favorite recipes']);
    exit;
}

// Validate request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Get and validate recipe_id
$recipe_id = filter_input(INPUT_POST, 'recipe_id', FILTER_VALIDATE_INT);
if (!$recipe_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid recipe ID']);
    exit;
}

$user_id = $_SESSION['user_id'];
$pdo = getDB();

try {
    // Check if recipe exists
    $check_recipe = $pdo->prepare("SELECT recipe_id FROM Recipes WHERE recipe_id = ? AND is_published = TRUE");
    $check_recipe->execute([$recipe_id]);
    if (!$check_recipe->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Recipe not found']);
        exit;
    }

    // Check if already favorited
    $check_stmt = $pdo->prepare(
        "SELECT favorite_id FROM Recipe_Favorites WHERE user_id = ? AND recipe_id = ?"
    );
    $check_stmt->execute([$user_id, $recipe_id]);
    $existing = $check_stmt->fetch();

    if ($existing) {
        // Remove from favorites
        $delete_stmt = $pdo->prepare(
            "DELETE FROM Recipe_Favorites WHERE user_id = ? AND recipe_id = ?"
        );
        $delete_stmt->execute([$user_id, $recipe_id]);
        
        echo json_encode([
            'success' => true,
            'favorited' => false,
            'message' => 'Removed from favorites'
        ]);
    } else {
        // Add to favorites
        $insert_stmt = $pdo->prepare(
            "INSERT INTO Recipe_Favorites (user_id, recipe_id) VALUES (?, ?)"
        );
        $insert_stmt->execute([$user_id, $recipe_id]);
        
        echo json_encode([
            'success' => true,
            'favorited' => true,
            'message' => 'Added to favorites'
        ]);
    }

} catch (PDOException $e) {
    error_log("Favorite toggle error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred'
    ]);
}