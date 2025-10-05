<?php
require_once '../includes/session.php';
require_once '../includes/db_connect.php';

header('Content-Type: application/json');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

// Get recipe ID
$recipe_id = isset($_POST['recipe_id']) ? (int)$_POST['recipe_id'] : 0;

if (!$recipe_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid recipe ID']);
    exit();
}

try {
    $pdo = getDB();
    
    // Check if recipe exists
    $stmt = $pdo->prepare("SELECT recipe_id FROM Recipes WHERE recipe_id = ? AND is_published = TRUE");
    $stmt->execute([$recipe_id]);
    
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Recipe not found']);
        exit();
    }
    
    // Increment view count
    $stmt = $pdo->prepare("
        UPDATE Recipes 
        SET view_count = view_count + 1 
        WHERE recipe_id = ?
    ");
    $stmt->execute([$recipe_id]);
    
    // Get updated view count
    $stmt = $pdo->prepare("SELECT view_count FROM Recipes WHERE recipe_id = ?");
    $stmt->execute([$recipe_id]);
    $view_count = $stmt->fetchColumn();
    
    echo json_encode([
        'success' => true, 
        'view_count' => $view_count,
        'formatted_count' => number_format($view_count)
    ]);
    
} catch (Exception $e) {
    error_log("View count update error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to update view count']);
}
?>