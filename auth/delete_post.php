<?php
require_once '../includes/session.php';
require_once '../includes/db_connect.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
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
    $user = getCurrentUser();
    
    // Check if post exists and get post details
    $stmt = $pdo->prepare("
        SELECT user_id, image_url 
        FROM Community_Posts 
        WHERE post_id = ?
    ");
    $stmt->execute([$post_id]);
    $post = $stmt->fetch();
    
    if (!$post) {
        echo json_encode(['success' => false, 'message' => 'Post not found']);
        exit();
    }
    
    // Check if user has permission to delete (owner or admin)
    if ($post['user_id'] != $user['user_id'] && $user['role'] !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Insufficient permissions to delete this post']);
        exit();
    }
    
    $pdo->beginTransaction();
    
    // Delete the post (comments will be deleted automatically due to CASCADE)
    $stmt = $pdo->prepare("DELETE FROM Community_Posts WHERE post_id = ?");
    $stmt->execute([$post_id]);
    
    // If post had an image, delete the image file
    if ($post['image_url'] && file_exists($post['image_url'])) {
        unlink($post['image_url']);
    }
    
    $pdo->commit();
    
    echo json_encode(['success' => true, 'message' => 'Post deleted successfully']);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollback();
    }
    
    error_log("Post deletion error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to delete post. Please try again.']);
}
?>