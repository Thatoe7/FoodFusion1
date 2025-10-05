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

// Get post ID
$post_id = isset($_POST['post_id']) ? (int)$_POST['post_id'] : 0;

if (!$post_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid post ID']);
    exit();
}

try {
    $pdo = getDB();
    
    // Check if post exists
    $stmt = $pdo->prepare("SELECT post_id FROM Community_Posts WHERE post_id = ? AND is_published = TRUE");
    $stmt->execute([$post_id]);
    
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Post not found']);
        exit();
    }
    
    // Increment view count
    $stmt = $pdo->prepare("
        UPDATE Community_Posts 
        SET view_count = view_count + 1 
        WHERE post_id = ?
    ");
    $stmt->execute([$post_id]);
    
    // Get updated view count
    $stmt = $pdo->prepare("SELECT view_count FROM Community_Posts WHERE post_id = ?");
    $stmt->execute([$post_id]);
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