<?php
require_once '../includes/session.php';
require_once '../includes/db_connect.php';

// Check if user is logged in and the request is a POST
if (!isLoggedIn() || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../my-recipes.php');
    exit();
}

// Get user data and database connection
$user = getCurrentUser();
$user_id = $user['user_id'];
$pdo = getDB();

$recipe_id = filter_input(INPUT_POST, 'recipe_id', FILTER_VALIDATE_INT);

if ($recipe_id) {
    // First, get the recipe to find the image URL
    $stmt = $pdo->prepare("SELECT image_url FROM Recipes WHERE recipe_id = ? AND user_id = ?");
    $stmt->execute([$recipe_id, $user_id]);
    $recipe = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($recipe) {
        // Delete the image file from the server
        $image_path = '../' . $recipe['image_url'];
        if (file_exists($image_path) && $recipe['image_url'] !== 'images/placeholder-recipe.jpg') {
            unlink($image_path);
        }

        // Now, delete the recipe from the database
        $stmt = $pdo->prepare("DELETE FROM Recipes WHERE recipe_id = ? AND user_id = ?");
        $stmt->execute([$recipe_id, $user_id]);
    }
}

// Redirect back to the user's recipe list
header('Location: ../my-recipes.php?success=deleted');
exit();
?>
