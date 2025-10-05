<?php
require_once '../includes/session.php';
require_once '../includes/db_connect.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please log in to rate recipes']);
    exit;
}

// Validate request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Get and validate inputs
$recipe_id = filter_input(INPUT_POST, 'recipe_id', FILTER_VALIDATE_INT);
$rating = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT);
$review_text = trim($_POST['review_text'] ?? '');

if (!$recipe_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid recipe ID']);
    exit;
}

if (!$rating || $rating < 1 || $rating > 5) {
    echo json_encode(['success' => false, 'message' => 'Rating must be between 1 and 5']);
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

    // Check if user already rated this recipe
    $check_stmt = $pdo->prepare(
        "SELECT rating_id, rating FROM Recipe_Ratings WHERE user_id = ? AND recipe_id = ?"
    );
    $check_stmt->execute([$user_id, $recipe_id]);
    $existing = $check_stmt->fetch();

    if ($existing) {
        // Update existing rating
        $update_stmt = $pdo->prepare(
            "UPDATE Recipe_Ratings SET rating = ?, review_text = ?, updated_at = CURRENT_TIMESTAMP 
             WHERE rating_id = ?"
        );
        $update_stmt->execute([$rating, $review_text, $existing['rating_id']]);
        
        $message = 'Rating updated successfully';
    } else {
        // Insert new rating
        $insert_stmt = $pdo->prepare(
            "INSERT INTO Recipe_Ratings (user_id, recipe_id, rating, review_text) VALUES (?, ?, ?, ?)"
        );
        $insert_stmt->execute([$user_id, $recipe_id, $rating, $review_text]);
        
        $message = 'Rating added successfully';
    }

    // Get updated average rating and count
    $stats_stmt = $pdo->prepare(
        "SELECT AVG(rating) as avg_rating, COUNT(*) as rating_count 
         FROM Recipe_Ratings WHERE recipe_id = ?"
    );
    $stats_stmt->execute([$recipe_id]);
    $stats = $stats_stmt->fetch();

    echo json_encode([
        'success' => true,
        'message' => $message,
        'user_rating' => $rating,
        'average_rating' => round($stats['avg_rating'], 1),
        'rating_count' => (int)$stats['rating_count']
    ]);

} catch (PDOException $e) {
    error_log("Rating error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred'
    ]);
}