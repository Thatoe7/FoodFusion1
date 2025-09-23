<?php
require_once '../includes/session.php';
require_once '../includes/db_connect.php';

header('Content-Type: application/json');

// Get current user data
$user = getCurrentUser();
$user_logged_in = isLoggedIn();

if (!$user_logged_in) {
    echo json_encode(['success' => false, 'message' => 'You must be logged in to like a post.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['post_id'])) {
    $post_id = $_POST['post_id'];
    $user_id = $user['user_id'];

    try {
        $pdo = getDB();

        // Check if the user has already liked the post
        $stmt = $pdo->prepare("SELECT * FROM Post_Likes WHERE post_id = ? AND user_id = ?");
        $stmt->execute([$post_id, $user_id]);
        $existing_like = $stmt->fetch();

        if ($existing_like) {
            // Unlike the post
            $stmt = $pdo->prepare("DELETE FROM Post_Likes WHERE post_id = ? AND user_id = ?");
            $stmt->execute([$post_id, $user_id]);
            $liked = false;
        } else {
            // Like the post
            $stmt = $pdo->prepare("INSERT INTO Post_Likes (post_id, user_id) VALUES (?, ?)");
            $stmt->execute([$post_id, $user_id]);
            $liked = true;
        }

        // Get the updated like count
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM Post_Likes WHERE post_id = ?");
        $stmt->execute([$post_id]);
        $like_count = $stmt->fetchColumn();

        echo json_encode(['success' => true, 'like_count' => $like_count, 'liked' => $liked]);

    } catch (Exception $e) {
        error_log("Like handling error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'An error occurred. Please try again.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
}
?>