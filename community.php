<?php
require_once 'includes/session.php';
require_once 'includes/db_connect.php';
date_default_timezone_set('Asia/Yangon');

// Check for session-based messages
if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}
if (isset($_SESSION['error_message'])) {
    $error_message = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}

// Get current user data
$user = getCurrentUser();
$user_logged_in = isLoggedIn();

// Handle image upload
function handleImageUpload($file) {
    $upload_dir = 'uploads/community/';
    
    // Create directory if it doesn't exist
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Validate file
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $max_size = 5 * 1024 * 1024; // 5MB
    
    if (!in_array($file['type'], $allowed_types)) {
        throw new Exception("Invalid file type. Only JPG, PNG, GIF, and WebP are allowed.");
    }
    
    if ($file['size'] > $max_size) {
        throw new Exception("File too large. Maximum size is 5MB.");
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('post_', true) . '.' . $extension;
    $filepath = $upload_dir . $filename;
    
    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        throw new Exception("Failed to upload image.");
    }
    
    return $filepath;
}

// Handle post creation with image
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user_logged_in && isset($_POST['post_title']) && isset($_POST['post_content'])) {
    try {
        $pdo = getDB();
        
        // Validate input
        $post_title = trim($_POST['post_title'] ?? '');
        $post_content = trim($_POST['post_content'] ?? '');
        if (mb_strlen($post_title) < 5) {
            throw new Exception('Post title must be at least 5 characters.');
        }
        if (mb_strlen($post_content) < 10) {
            throw new Exception('Post content must be at least 10 characters.');
        }
        
        // Ensure session user exists in DB (handles cases after DB reset)
        $verifyUserStmt = $pdo->prepare("SELECT user_id FROM Users WHERE user_id = ?");
        $verifyUserStmt->execute([$user['user_id']]);
        if (!$verifyUserStmt->fetchColumn()) {
            throw new Exception('Your account could not be found. Please log out and log in again.');
        }
        
        $image_url = null;
        // Handle image upload if present
        if (isset($_FILES['post_image']) && $_FILES['post_image']['error'] === UPLOAD_ERR_OK) {
            $image_url = handleImageUpload($_FILES['post_image']);
        }
        
        // Check if linking to a recipe
        $recipe_id = null;
        if (isset($_POST['linked_recipe']) && $_POST['linked_recipe'] !== '') {
            $candidate_recipe_id = (int)$_POST['linked_recipe'];
            $recipe_id = $candidate_recipe_id > 0 ? $candidate_recipe_id : null;
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO Community_Posts (user_id, title, content, image_url, recipe_id, is_published) 
            VALUES (?, ?, ?, ?, ?, TRUE)
        ");
        $stmt->execute([
            $user['user_id'],
            $post_title,
            $post_content,
            $image_url,
            $recipe_id
        ]);
        
        $_SESSION['success_message'] = "Your post has been shared with the community!";
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Failed to create post: " . $e->getMessage();
        error_log("Post creation error: " . $e->getMessage());
    }
    header("Location: community.php");
    exit();
}

// Handle post deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_post']) && $user_logged_in) {
    try {
        $pdo = getDB();
        $post_id = $_POST['post_id'];
        
        // Verify ownership or admin
        $stmt = $pdo->prepare("SELECT user_id, image_url FROM Community_Posts WHERE post_id = ?");
        $stmt->execute([$post_id]);
        $post = $stmt->fetch();
        
        if ($post && ($post['user_id'] == $user['user_id'] || $user['role'] === 'admin')) {
            // Delete image file if exists
            if ($post['image_url'] && file_exists($post['image_url'])) {
                unlink($post['image_url']);
            }
            
            // Delete post
            $stmt = $pdo->prepare("DELETE FROM Community_Posts WHERE post_id = ?");
            $stmt->execute([$post_id]);
            
            $_SESSION['success_message'] = "Post deleted successfully!";
        }
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Failed to delete post.";
        error_log("Post deletion error: " . $e->getMessage());
    }
    header("Location: community.php");
    exit();
}

// Handle post editing
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_post']) && $user_logged_in) {
    try {
        $pdo = getDB();
        $post_id = $_POST['post_id'];
        
        // Verify ownership
        $stmt = $pdo->prepare("SELECT user_id, image_url FROM Community_Posts WHERE post_id = ?");
        $stmt->execute([$post_id]);
        $post = $stmt->fetch();
        
        if ($post && $post['user_id'] == $user['user_id']) {
            $image_url = $post['image_url'];
            
            // Handle new image upload
            if (isset($_FILES['post_image']) && $_FILES['post_image']['error'] === UPLOAD_ERR_OK) {
                // Delete old image
                if ($image_url && file_exists($image_url)) {
                    unlink($image_url);
                }
                $image_url = handleImageUpload($_FILES['post_image']);
            }
            
            $stmt = $pdo->prepare("
                UPDATE Community_Posts 
                SET title = ?, content = ?, image_url = ?, updated_at = CURRENT_TIMESTAMP 
                WHERE post_id = ?
            ");
            $stmt->execute([
                trim($_POST['post_title']),
                trim($_POST['post_content']),
                $image_url,
                $post_id
            ]);
            
            $_SESSION['success_message'] = "Post updated successfully!";
        }
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Failed to update post.";
        error_log("Post update error: " . $e->getMessage());
    }
    header("Location: community.php");
    exit();
}

// Handle comment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_comment']) && $user_logged_in) {
    $post_id = $_POST['post_id'];
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("INSERT INTO Comments (post_id, user_id, comment_text) VALUES (?, ?, ?)");
        $stmt->execute([
            $post_id,
            $user['user_id'],
            trim($_POST['comment_text'])
        ]);
        
        $_SESSION['success_message'] = "Comment added successfully!";
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Failed to add comment.";
        error_log("Comment creation error: " . $e->getMessage());
    }
    header("Location: community.php#post-" . $post_id);
    exit();
}

// Handle post likes
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_like']) && $user_logged_in) {
    try {
        $pdo = getDB();
        $post_id = $_POST['post_id'];
        
        // Check if already liked
        $stmt = $pdo->prepare("SELECT like_id FROM post_likes WHERE user_id = ? AND post_id = ?");
        $stmt->execute([$user['user_id'], $post_id]);
        
        if ($stmt->fetch()) {
            // Unlike
            $stmt = $pdo->prepare("DELETE FROM post_likes WHERE user_id = ? AND post_id = ?");
            $stmt->execute([$user['user_id'], $post_id]);
        } else {
            // Like
            $stmt = $pdo->prepare("INSERT INTO post_likes (user_id, post_id) VALUES (?, ?)");
            $stmt->execute([$user['user_id'], $post_id]);
        }
        
        // Return like count as JSON for AJAX
        $stmt = $pdo->prepare("SELECT COUNT(*) as like_count FROM post_likes WHERE post_id = ?");
        $stmt->execute([$post_id]);
        $result = $stmt->fetch();
        
        echo json_encode(['success' => true, 'like_count' => $result['like_count']]);
        exit();
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit();
    }
}

// Fetch community posts with enhanced data
try {
    $pdo = getDB();
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = 10;
    $offset = ($page - 1) * $limit;
    $q = trim($_GET['q'] ?? '');
    $sort = $_GET['sort'] ?? 'newest';

    $whereSql = "WHERE cp.is_published = TRUE";
    $params = [];
    if ($q !== '') {
        $whereSql .= " AND (cp.title LIKE ? OR cp.content LIKE ?)";
        $like = "%$q%";
        $params[] = $like;
        $params[] = $like;
    }

    if ($sort === 'most_commented') {
        $orderSql = "ORDER BY comment_count DESC, cp.created_at DESC";
    } elseif ($sort === 'most_liked') {
        $orderSql = "ORDER BY like_count DESC, cp.created_at DESC";
    } else {
        $orderSql = "ORDER BY cp.created_at DESC";
    }
 
    $posts_query = "
        SELECT 
            cp.post_id,
            cp.title,
            cp.content,
            cp.created_at,
            cp.updated_at,
            cp.image_url,
            cp.recipe_id,
            u.user_id,
            u.first_name,
            u.last_name,
            u.profile_image,
            r.title as recipe_title,
            r.slug as recipe_slug,
            cp.view_count,
            (SELECT COUNT(*) FROM Comments c WHERE c.post_id = cp.post_id) as comment_count,
            (SELECT COUNT(*) FROM post_likes pl WHERE pl.post_id = cp.post_id) as like_count
        FROM Community_Posts cp
        JOIN Users u ON cp.user_id = u.user_id
        LEFT JOIN Recipes r ON cp.recipe_id = r.recipe_id
        $whereSql
        $orderSql
        LIMIT $limit OFFSET $offset
    ";
    $posts_stmt = $pdo->prepare($posts_query);
    $posts_stmt->execute($params);
    $community_posts = $posts_stmt->fetchAll();
    
    // Check if user has liked posts
    if ($user_logged_in) {
        foreach ($community_posts as &$post) {
            $stmt = $pdo->prepare("SELECT like_id FROM post_likes WHERE user_id = ? AND post_id = ?");
            $stmt->execute([$user['user_id'], $post['post_id']]);
            $post['user_liked'] = $stmt->fetch() ? true : false;
        }
    }
    
} catch (Exception $e) {
    error_log("Failed to fetch community posts: " . $e->getMessage());
    $community_posts = [];
}

// Function to get time ago format
function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'Just now';
    if ($time < 3600) return floor($time/60) . ' minutes ago';
    if ($time < 86400) return floor($time/3600) . ' hours ago';
    if ($time < 2592000) return floor($time/86400) . ' days ago';
    return date('M j, Y', strtotime($datetime));
}

// Function to get comments for a post
function getPostComments($post_id) {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("
            SELECT 
                c.comment_id,
                c.comment_text,
                c.created_at,
                u.user_id,
                u.first_name,
                u.last_name,
                u.profile_image
            FROM Comments c
            JOIN Users u ON c.user_id = u.user_id
            WHERE c.post_id = ?
            ORDER BY c.created_at ASC
        ");
        $stmt->execute([$post_id]);
        return $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Failed to fetch comments: " . $e->getMessage());
        return [];
    }
}

// Get user's recipes for linking
$user_recipes = [];
if ($user_logged_in) {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT recipe_id, title FROM Recipes WHERE is_published = TRUE ORDER BY title");
        $stmt->execute();
        $user_recipes = $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Failed to fetch user recipes: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Community - FoodFusion</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/header.css">
    
    <style>
/* ========== COMMUNITY PAGE DARK THEME STYLES ========== */

        /* Reset body flex and set proper background */
        body {
            display: block !important;
            background: linear-gradient(135deg, #1C1C1C 0%, #2d2d2d 100%) !important;
            background-attachment: fixed !important;
            padding-top: 80px;
            margin: 0;
            font-family: 'Poppins', sans-serif;
            color: #f5f6fa;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        /* Community Header with gradient overlay */
        .community-header {
            background: linear-gradient(135deg, rgba(28, 28, 28, 0.95) 0%, rgba(45, 45, 45, 0.95) 100%);
            padding: 4rem 0 3rem;
            text-align: center;
            position: relative;
            overflow: hidden;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .community-header::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%236C5CE7' fill-opacity='0.03'%3E%3Ccircle cx='30' cy='30' r='2'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E") repeat;
            z-index: 0;
        }

        .community-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
            position: relative;
            z-index: 1;
        }

        .community-header h1 {
            font-family: 'Poppins', sans-serif;
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, #6C5CE7 0%, #A29BFE 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-shadow: none;
        }

        .community-header p {
            font-size: 1.2rem;
            color: rgba(245, 246, 250, 0.8);
            max-width: 600px;
            margin: 0 auto 2rem;
            line-height: 1.6;
        }

        /* Search and Filter Form */
        .community-header form {
            margin-top: 1.5rem;
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
            align-items: center;
        }

        .community-header .form-input {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            color: #f5f6fa;
            padding: 0.75rem 1.25rem;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s ease;
            max-width: 400px;
            width: 100%;
        }

        .community-header .form-input:focus {
            outline: none;
            background: rgba(255, 255, 255, 0.12);
            border-color: #6C5CE7;
            box-shadow: 0 0 0 3px rgba(108, 92, 231, 0.2);
        }

        .community-header .form-input::placeholder {
            color: rgba(245, 246, 250, 0.5);
        }

        .community-header select.form-input {
            max-width: 200px;
            cursor: pointer;
        }

        /* Main Layout Container */
        .community-main {
            padding: 3rem 0;
            width: 100%;
            max-width: 100%;
        }

        .community-layout {
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 2.5rem;
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 2rem;
            width: 100%;
        }

        /* Posts Section */
        .posts-section {
            width: 100%;
            min-width: 0;
        }

        /* Alerts */
        .alert {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 12px;
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            animation: slideDown 0.4s ease;
        }

        .alert-success {
            border-left: 4px solid #34C759;
            background: rgba(52, 199, 89, 0.1);
        }

        .alert-error {
            border-left: 4px solid #FF3B30;
            background: rgba(255, 59, 48, 0.1);
        }

        @keyframes slideDown {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        /* Create Post Card */
        .create-post-card {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
        }

        .create-post-card:hover {
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.3);
            border-color: rgba(108, 92, 231, 0.3);
        }

        .create-post-header {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .create-post-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #6C5CE7 0%, #A29BFE 100%);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 1.2rem;
            box-shadow: 0 4px 15px rgba(108, 92, 231, 0.4);
        }

        .create-post-header h3 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 600;
            color: #f5f6fa;
        }

        .create-post-header p {
            margin: 0;
            color: rgba(245, 246, 250, 0.7);
            font-size: 0.9rem;
        }
        /* Additional styles for the improved upload UI */
        .create-post-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #6C5CE7 0%, #A29BFE 100%);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 1.2rem;
            box-shadow: 0 4px 15px rgba(108, 92, 231, 0.4);
            flex-shrink: 0;
        }

        /* Better file name display */
        #fileNameDisplay {
            color: rgba(245, 246, 250, 0.9);
            font-weight: 500;
            transition: color 0.3s ease;
        }

        /* Improved image preview */
        .image-preview-wrapper {
            position: relative;
            display: none;
            margin-top: 1rem;
            border-radius: 12px;
            overflow: hidden;
            background: rgba(255, 255, 255, 0.05);
        }

        .image-preview-wrapper.show {
            display: block;
            animation: fadeIn 0.3s ease;
        }

        .image-preview {
            max-width: 100%;
            max-height: 400px;
            width: auto;
            height: auto;
            display: block;
            margin: 0 auto;
        }

        .remove-image-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(255, 59, 48, 0.9);
            color: white;
            border: none;
            border-radius: 50%;
            width: 35px;
            height: 35px;
            cursor: pointer;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            z-index: 10;
        }

        .remove-image-btn:hover {
            background: #FF3B30;
            transform: scale(1.1);
        }

        /* Modal improvements */
        .modal-content {
            max-height: 90vh;
            overflow-y: auto;
        }

        /* Scrollbar styling for modal */
        .modal-content::-webkit-scrollbar {
            width: 8px;
        }

        .modal-content::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 4px;
        }

        .modal-content::-webkit-scrollbar-thumb {
            background: rgba(108, 92, 231, 0.5);
            border-radius: 4px;
        }

        .modal-content::-webkit-scrollbar-thumb:hover {
            background: rgba(108, 92, 231, 0.7);
        }

        /* Form Styling */
        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: rgba(245, 246, 250, 0.9);
            font-weight: 500;
            font-size: 0.95rem;
        }

        .form-input {
            width: 100%;
            padding: 0.875rem 1.25rem;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            color: #f5f6fa;
            font-size: 1rem;
            transition: all 0.3s ease;
            font-family: 'Poppins', sans-serif;
        }

        .form-input:focus {
            outline: none;
            background: rgba(255, 255, 255, 0.08);
            border-color: #6C5CE7;
            box-shadow: 0 0 0 3px rgba(108, 92, 231, 0.15);
        }

        .form-textarea {
            min-height: 150px;
            resize: vertical;
        }

        /* Post Cards */
        .post-card {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            transition: all 0.3s ease;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
            animation: fadeInUp 0.5s ease-out;
        }

        .post-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.3);
            border-color: rgba(108, 92, 231, 0.3);
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .post-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.5rem;
        }

        .post-author-info {
            display: flex;
            align-items: center;
            gap: 1rem;
            flex: 1;
            min-width: 0;
        }

        .post-avatar {
            min-width: 50px;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #6C5CE7 0%, #A29BFE 100%);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 1.1rem;
            box-shadow: 0 4px 15px rgba(108, 92, 231, 0.4);
            object-fit: cover;
        }

        .author-details {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
            min-width: 0;
            flex: 1;
        }

        .author-main-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.5rem;
        }

        .author-details h4 {
            font-weight: 600;
            margin: 0;
            color: #f5f6fa;
            font-size: 1rem;
        }

        .shared-experience {
            color: rgba(245, 246, 250, 0.7);
            font-weight: 400;
            font-size: 0.9rem;
        }

        .shared-experience a {
            color: #6C5CE7;
            font-weight: 600;
            border-radius: 8px;
            padding: 0 0.25em;
            transition: all 0.2s ease;
            text-decoration: none;
        }

        .shared-experience a:hover {
            background: rgba(108, 92, 231, 0.15);
            color: #A29BFE;
            transform: scale(1.05);
        }

        .post-time {
            color: rgba(245, 246, 250, 0.5);
            font-size: 0.85rem;
        }

        .post-title {
            font-family: 'Poppins', sans-serif;
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 1rem;
            color: #f5f6fa;
            line-height: 1.4;
        }

        .post-content {
            color: rgba(245, 246, 250, 0.9); /* Better contrast */
            line-height: 1.7;
            margin-bottom: 1.5rem;
            max-height: 120px; /* Approximately 4 lines */
            overflow: hidden;
            position: relative;
            transition: max-height 0.3s ease;
        }

        .post-content.expanded {
            max-height: 2000px;
        }

        /* Improved gradient that doesn't block text */
        .post-content:not(.expanded)::after {
            content: '';
            display: block;
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            height: 2.5em;
            background: linear-gradient(to bottom, 
                rgba(28, 28, 28, 0) 0%, 
                rgba(28, 28, 28, 0.4) 40%, 
                rgba(28, 28, 28, 0.8) 100%);
            pointer-events: none;
            transition: opacity 0.3s;
            border-radius: 0 0 8px 8px;
        }

        .post-content.expanded::after {
            opacity: 0;
        }

        .see-more {
            display: none;
            color: #6C5CE7;
            background: none;
            border: none;
            cursor: pointer;
            font-weight: 600;
            margin-top: 0.5rem;
            margin-bottom: 1rem;
            font-size: 0.95rem;
            padding: 0;
            transition: color 0.2s ease;
        }

        .see-more:hover {
            color: #A29BFE;
        }

        /* Post Image */
        .post-image {
            width: 100%;
            border-radius: 16px;
            margin: 1rem 0;
            cursor: pointer;
            transition: all 0.3s ease;
            max-height: 480px;
            object-fit: cover;
            display: block;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        }

        .post-image:hover {
            transform: scale(1.02);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.4);
        }

        /* Post Actions */
        .post-actions {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        .action-btn {
            background: none;
            border: none;
            color: rgba(245, 246, 250, 0.7);
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.95rem;
            transition: all 0.2s ease;
            padding: 0.5rem 1rem;
            border-radius: 10px;
        }

        .action-btn:hover {
            color: #6C5CE7;
            background: rgba(108, 92, 231, 0.1);
        }

        .action-btn.liked {
            color: #FF3B30;
        }

        .action-btn.liked i {
            animation: heartbeat 0.3s ease;
        }

        @keyframes heartbeat {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.3); }
        }

        /* Post Menu Dropdown */
        .post-menu {
            position: relative;
        }

        .menu-btn {
            background: none;
            border: none;
            color: rgba(245, 246, 250, 0.6);
            font-size: 1.2rem;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 50%;
            transition: all 0.2s ease;
        }

        .menu-btn:hover {
            background: rgba(255, 255, 255, 0.1);
            color: #6C5CE7;
        }

        .menu-dropdown {
            display: none;
            position: absolute;
            right: 0;
            top: 120%;
            min-width: 140px;
            background: rgba(45, 45, 45, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 12px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            z-index: 10;
            padding: 0.5rem;
            animation: fadeIn 0.2s ease;
        }

        .menu-dropdown.show {
            display: block;
        }

        .menu-dropdown button {
            width: 100%;
            background: none;
            border: none;
            color: #f5f6fa;
            padding: 0.75rem 1rem;
            text-align: left;
            font-size: 0.95rem;
            cursor: pointer;
            border-radius: 8px;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .menu-dropdown button:hover {
            background: rgba(255, 255, 255, 0.1);
            color: #6C5CE7;
        }

        .menu-dropdown .delete {
            color: #FF3B30;
        }

        .menu-dropdown .delete:hover {
            background: rgba(255, 59, 48, 0.1);
        }

        /* Comments Section */
        .comments-section {
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            display: none;
        }

        .comments-section.show {
            display: block;
            animation: fadeIn 0.3s ease;
        }

        .comment-form {
            margin-bottom: 1.5rem;
        }

        .comment-input {
            width: 100%;
            padding: 1rem;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            resize: vertical;
            min-height: 100px;
            margin-bottom: 1rem;
            color: #f5f6fa;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s ease;
        }

        .comment-input:focus {
            outline: none;
            background: rgba(255, 255, 255, 0.08);
            border-color: #6C5CE7;
            box-shadow: 0 0 0 3px rgba(108, 92, 231, 0.15);
        }

        .comment-item {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 1rem;
        }

        .comment-header {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 0.75rem;
        }

        .comment-avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: linear-gradient(135deg, #6C5CE7 0%, #A29BFE 100%);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .comment-author {
            font-weight: 600;
            font-size: 0.95rem;
            color: #f5f6fa;
        }

        .comment-time {
            color: rgba(245, 246, 250, 0.5);
            font-size: 0.85rem;
        }

        .comment-text {
            color: rgba(245, 246, 250, 0.8);
            font-size: 0.95rem;
            line-height: 1.6;
        }

        /* Sidebar */
        .sidebar {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
            height: fit-content;
            position: sticky;
            top: 100px;
        }

        .sidebar h3 {
            font-family: 'Poppins', sans-serif;
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
            color: #f5f6fa;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .sidebar h3 i {
            color: #6C5CE7;
        }

        .community-stats {
            margin-bottom: 2rem;
        }

        .stat-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .stat-item:last-child {
            border-bottom: none;
        }

        .stat-label {
            color: rgba(245, 246, 250, 0.7);
            font-size: 0.95rem;
        }

        .stat-value {
            font-weight: 600;
            color: #6C5CE7;
            font-size: 1.1rem;
        }

        .trending-topics {
            margin-bottom: 2rem;
        }

        .topics-container {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .topic-tag {
            display: inline-block;
            background: rgba(108, 92, 231, 0.1);
            color: #A29BFE;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            transition: all 0.3s ease;
            cursor: pointer;
            border: 1px solid rgba(108, 92, 231, 0.2);
        }

        .topic-tag:hover {
            background: rgba(108, 92, 231, 0.2);
            border-color: #6C5CE7;
            transform: translateY(-2px);
        }

        .community-guidelines ul {
            list-style: none;
            padding: 0;
        }

        .community-guidelines li {
            color: rgba(245, 246, 250, 0.7);
            font-size: 0.9rem;
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .community-guidelines li i {
            color: #34C759;
        }

        /* Login Prompt */
        .login-prompt {
            background: linear-gradient(135deg, rgba(108, 92, 231, 0.2) 0%, rgba(162, 155, 254, 0.2) 100%);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(108, 92, 231, 0.3);
            color: #f5f6fa;
            padding: 3rem;
            border-radius: 20px;
            text-align: center;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
        }

        .login-prompt h2 {
            font-family: 'Poppins', sans-serif;
            font-size: 2rem;
            margin-bottom: 1rem;
            color: #f5f6fa;
        }

        .login-prompt p {
            margin-bottom: 2rem;
            color: rgba(245, 246, 250, 0.8);
            font-size: 1.1rem;
        }

        .login-prompt .btn {
            background: rgba(255, 255, 255, 0.1);
            border: 2px solid #6C5CE7;
            color: #f5f6fa;
            padding: 0.875rem 2rem;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .login-prompt .btn:hover {
            background: #6C5CE7;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(108, 92, 231, 0.4);
        }

        /* Buttons */
        .btn {
            padding: 0.875rem 1.75rem;
            border-radius: 12px;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s ease;
            cursor: pointer;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, #6C5CE7 0%, #A29BFE 100%);
            color: #fff;
            box-shadow: 0 4px 15px rgba(108, 92, 231, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(108, 92, 231, 0.4);
        }

        .btn-outline {
            background: transparent;
            border: 2px solid #6C5CE7;
            color: #6C5CE7;
            transition: all 0.3s ease;
        }

        .btn-outline:hover {
            background: #6C5CE7;
            color: white;
            transform: translateY(-1px);
        }

        /* Image Upload Area */
        .upload-area {
            border: 2px dashed rgba(255, 255, 255, 0.2);
            border-radius: 16px;
            padding: 2rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.03);
        }

        .upload-area:hover {
            border-color: #6C5CE7;
            background: rgba(108, 92, 231, 0.05);
        }

        .upload-area i {
            font-size: 3rem;
            color: #6C5CE7;
            margin-bottom: 1rem;
        }

        .upload-area p {
            color: rgba(245, 246, 250, 0.7);
            margin-bottom: 0.5rem;
        }

        .upload-area .file-types {
            font-size: 0.85rem;
            color: rgba(245, 246, 250, 0.5);
        }

        .image-preview-wrapper {
            position: relative;
            display: none;
            margin-top: 1rem;
        }

        .image-preview-wrapper.show {
            display: block;
        }

        .image-preview {
            max-width: 100%;
            max-height: 400px;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        }

        .remove-image-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(255, 59, 48, 0.9);
            color: white;
            border: none;
            border-radius: 50%;
            width: 35px;
            height: 35px;
            cursor: pointer;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            z-index: 10;
        }

        .remove-image-btn:hover {
            background: #FF3B30;
            transform: scale(1.1);
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 9999;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.9);
            backdrop-filter: blur(5px);
        }

        .modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
            animation: fadeIn 0.3s ease;
        }

        .modal-content {
            background: rgba(45, 45, 45, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            padding: 2rem;
            border-radius: 20px;
            max-width: 600px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            animation: slideUp 0.3s ease;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
        }

        @keyframes slideUp {
            from {
                transform: translateY(50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .modal-header h3 {
            margin: 0;
            font-family: 'Poppins', sans-serif;
            color: #f5f6fa;
        }

        .close-modal {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: rgba(245, 246, 250, 0.7);
            transition: all 0.3s ease;
        }

        .close-modal:hover {
            color: #f5f6fa;
            transform: rotate(90deg);
        }

        /* Lightbox */
        .lightbox {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.95);
        }

        .lightbox.show {
            display: flex;
            align-items: center;
            justify-content: center;
            animation: fadeIn 0.3s ease;
        }

        .lightbox img {
            max-width: 90%;
            max-height: 90%;
            box-shadow: 0 0 50px rgba(108, 92, 231, 0.3);
            border-radius: 8px;
        }

        .lightbox-close {
            position: absolute;
            top: 20px;
            right: 30px;
            color: white;
            font-size: 40px;
            cursor: pointer;
            z-index: 2001;
            transition: all 0.3s ease;
        }

        .lightbox-close:hover {
            color: #6C5CE7;
            transform: scale(1.1);
        }

        /* Toast Notification */
        .toast {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: rgba(45, 45, 45, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            padding: 1rem 1.5rem;
            border-radius: 12px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            display: none;
            align-items: center;
            gap: 1rem;
            z-index: 3000;
            animation: slideInRight 0.3s ease;
            color: #f5f6fa;
        }

        .toast.show {
            display: flex;
        }

        @keyframes slideInRight {
            from {
                transform: translateX(400px);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        .toast.success {
            border-left: 4px solid #34C759;
        }

        .toast.error {
            border-left: 4px solid #FF3B30;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: rgba(245, 246, 250, 0.6);
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1.5rem;
            color: rgba(108, 92, 231, 0.3);
        }

        .empty-state h3 {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
            color: rgba(245, 246, 250, 0.8);
        }

        /* Loading Spinner */
        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 0.8s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Responsive Design */
        @media (max-width: 1200px) {
            .community-layout {
                grid-template-columns: 1fr 300px;
                gap: 2rem;
            }
        }

        @media (max-width: 992px) {
            .community-header h1 {
                font-size: 2.5rem;
            }
            
            .community-layout {
                grid-template-columns: 1fr;
                gap: 2rem;
            }
            
            .sidebar {
                order: -1;
                position: static;
            }
            
            .post-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
        }

        @media (max-width: 768px) {
            body {
                padding-top: 70px;
            }
            
            .community-header {
                padding: 3rem 0 2rem;
            }
            
            .community-header h1 {
                font-size: 2rem;
            }
            
            .community-header p {
                font-size: 1rem;
            }
            
            .community-header form {
                flex-direction: column;
                width: 100%;
            }
            
            .community-header .form-input {
                max-width: 100%;
            }
            
            .community-header select.form-input {
                max-width: 100%;
            }
            
            .community-layout {
                padding: 0 1rem;
            }
            
            .create-post-card,
            .post-card {
                padding: 1.5rem;
            }
            
            .post-title {
                font-size: 1.3rem;
            }
            
            .post-actions {
                flex-wrap: wrap;
                gap: 1rem;
            }
            
            .sidebar {
                padding: 1.5rem;
            }
        }

        @media (max-width: 576px) {
            .community-header h1 {
                font-size: 1.75rem;
            }
            
            .create-post-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .create-post-avatar {
                width: 40px;
                height: 40px;
                font-size: 1rem;
            }
            
            .post-avatar {
                min-width: 40px;
                width: 40px;
                height: 40px;
                font-size: 1rem;
            }
            
            .post-title {
                font-size: 1.2rem;
            }
            
            .modal-content {
                padding: 1.5rem;
                width: 95%;
            }
            
            .btn {
                padding: 0.75rem 1.5rem;
                font-size: 0.95rem;
            }
        }

        /* Smooth scrollbar for webkit browsers */
        ::-webkit-scrollbar {
            width: 10px;
        }

        ::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.05);
        }

        ::-webkit-scrollbar-thumb {
            background: rgba(108, 92, 231, 0.5);
            border-radius: 5px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: rgba(108, 92, 231, 0.7);
        }

        /* Additional utility classes */
        .text-center {
            text-align: center;
        }

        .mt-2 {
            margin-top: 2rem;
        }

        .mb-2 {
            margin-bottom: 2rem;
        }

        /* Fade animation */
        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        /* Ensure select dropdowns are styled */
        select.form-input {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23f5f6fa' d='M6 9L1 4h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 1rem center;
            padding-right: 2.5rem;
        }

        /* Placeholder styling */
        ::placeholder {
            color: rgba(245, 246, 250, 0.4);
            opacity: 1;
        }

        :-ms-input-placeholder {
            color: rgba(245, 246, 250, 0.4);
        }

        ::-ms-input-placeholder {
            color: rgba(245, 246, 250, 0.4);
        }

        /* Focus visible for accessibility */
        *:focus-visible {
            outline: 2px solid #6C5CE7;
            outline-offset: 2px;
        }

        /* Ensure images load smoothly */
        img {
            image-rendering: -webkit-optimize-contrast;
        }

        /* Improve text rendering */
        body {
            text-rendering: optimizeLegibility;
            font-feature-settings: "kern" 1;
            font-kerning: normal;
        }
    </style>
</head>
<body>
    <?php require_once 'includes/header.php'; ?>

    <!-- Community Header -->
    <section class="community-header">
        <div class="community-container">
            <h1>Community Cookbook</h1>
            <p>Share your culinary adventures, discover new recipes, and connect with fellow food enthusiasts from around the world.</p>
            <form method="get" action="community.php" style="margin-top: 1rem; display: flex; gap: 0.75rem; justify-content: center; flex-wrap: wrap;">
                <input type="text" name="q" value="<?php echo htmlspecialchars($q ?? ''); ?>" class="form-input" placeholder="Search posts..." style="max-width: 400px;">
                <select name="sort" class="form-input" style="max-width: 200px;">
                    <option value="newest" <?php echo (($sort ?? 'newest') === 'newest') ? 'selected' : ''; ?>>Newest</option>
                    <option value="most_commented" <?php echo (($sort ?? '') === 'most_commented') ? 'selected' : ''; ?>>Most Commented</option>
                    <option value="most_liked" <?php echo (($sort ?? '') === 'most_liked') ? 'selected' : ''; ?>>Most Liked</option>
                </select>
                <button class="btn btn-primary" type="submit">Apply</button>
            </form>
        </div>
    </section>

    <!-- Main Community Content -->
    <main class="community-main">
        <div class="community-layout">
            <!-- Posts Section -->
            <div class="posts-section">
                <?php if (isset($success_message)): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($error_message)): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>

                <?php
                // Add this section right after the posts-section opening div and alerts

                // Replace the existing create post card section with this:
                ?>

                <?php if ($user_logged_in): ?>
                    <!-- Create Post Button -->
                    <div style="margin-bottom: 2rem; text-align: center;">
                        <button onclick="openCreatePostModal()" id = "createPostBtn" class="btn btn-primary" style="font-size: 1.1rem; padding: 1rem 2.5rem; display: inline-flex; align-items: center; gap: 0.75rem;">
                            <i class="fas fa-plus-circle"></i> Create New Post
                        </button>
                    </div>

                    <!-- Create Post Modal -->
                    <div id="createPostModal" class="modal">
                        <div class="modal-content" style="max-width: 700px;">
                            <div class="modal-header">
                                <div style="display: flex; align-items: center; gap: 1rem;">
                                    <div class="create-post-avatar">
                                        <?php echo strtoupper(substr($user['first_name'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <h3 style="margin: 0;">Share with the Community</h3>
                                        <p style="color: rgba(245, 246, 250, 0.7); font-size: 0.9rem; margin: 0;">What's cooking, <?php echo htmlspecialchars($user['first_name']); ?>?</p>
                                    </div>
                                </div>
                                <button class="close-modal" onclick="closeCreatePostModal()">&times;</button>
                            </div>

                            <form method="POST" action="" enctype="multipart/form-data" id="createPostForm">
                                <div class="form-group">
                                    <label for="post_title">Post Title *</label>
                                    <input type="text" id="post_title" name="post_title" class="form-input" 
                                        placeholder="What's your culinary story about?" required maxlength="150">
                                </div>

                                <div class="form-group">
                                    <label for="post_content">Share Your Story *</label>
                                    <textarea id="post_content" name="post_content" class="form-input form-textarea" 
                                            placeholder="Share your recipe tips, cooking experiences, questions, or culinary discoveries..." 
                                            required style="min-height: 150px;"></textarea>
                                </div>

                                <?php if (!empty($user_recipes)): ?>
                                <div class="form-group">
                                    <label for="linked_recipe">Link a Recipe (Optional)</label>
                                    <select id="linked_recipe" name="linked_recipe" class="form-input">
                                        <option value="">-- No recipe link --</option>
                                        <?php foreach ($user_recipes as $recipe): ?>
                                            <option value="<?php echo $recipe['recipe_id']; ?>">
                                                <?php echo htmlspecialchars($recipe['title']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <?php endif; ?>

                                <div class="form-group">
                                    <label>Add Image (Optional)</label>
                                    <div style="display: flex; gap: 1rem; align-items: center;">
                                        <button type="button" onclick="document.getElementById('post_image').click()" class="btn btn-outline" style="padding: 0.75rem 1.5rem;">
                                            <i class="fas fa-image"></i> Choose Image
                                        </button>
                                        <span id="fileNameDisplay" style="color: rgba(245, 246, 250, 0.7); font-size: 0.9rem;">No file chosen</span>
                                    </div>
                                    <input type="file" id="post_image" name="post_image" accept="image/*" style="display: none;">
                                    <p style="color: rgba(245, 246, 250, 0.5); font-size: 0.85rem; margin-top: 0.5rem; margin-bottom: 0;">
                JPG, PNG, GIF, WebP (Max 5MB)
                                    </p>
                                    
                                    <div class="image-preview-wrapper" id="imagePreview" style="margin-top: 1rem;">
                                        <button type="button" class="remove-image-btn" onclick="removeImage()">
                                            <i class="fas fa-times"></i>
                                        </button>
                                        <img src="" alt="Preview" class="image-preview" id="previewImg">
                                    </div>
                                </div>

                                <div style="display: flex; gap: 1rem; justify-content: flex-end; margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid rgba(255, 255, 255, 0.1);">
                                    <button type="button" onclick="closeCreatePostModal()" class="btn btn-outline">
                                        <i class="fas fa-times"></i> Cancel
                                    </button>
                                    <button type="submit" name="create_post" class="btn btn-primary">
                                        <i class="fas fa-share"></i> Share Post
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Login Prompt -->
                    <div class="login-prompt">
                        <h2>Join the Conversation!</h2>
                        <p>Sign up to share your recipes, ask questions, and connect with our amazing community of food lovers.</p>
                        <div style="display: flex; gap: 1rem; justify-content: center;">
                            <a href="auth/register.php" class="btn">Join Community</a>
                            <a href="auth/login.php" class="btn" style="background: transparent; border: 2px solid white; color: white;">Login</a>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Community Posts -->
                <div class="posts-container">
                    <?php if (empty($community_posts)): ?>
                        <div class="empty-state">
                            <i class="fas fa-comments"></i>
                            <h3>No posts yet</h3>
                            <p>Be the first to share something with the community!</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($community_posts as $post): ?>
                            <div class="post-card" id="post-<?php echo $post['post_id']; ?>" data-post-id="<?php echo $post['post_id']; ?>">
                                <div class="post-header">
                                    <div class="post-author-info">
                                        <div class="post-avatar">
                                            <?php if (!empty($post['profile_image'])): ?>
                                                <img src="<?php echo htmlspecialchars($post['profile_image']); ?>"
                                                     alt="<?php echo strtoupper(substr($post['first_name'], 0, 1)); ?>"
                                                     style="width:100%;height:100%;border-radius:50%;object-fit:cover;display:block;"
                                                     onerror="this.style.display='none';this.parentNode.innerHTML='<?php echo strtoupper(substr($post['first_name'], 0, 1)); ?>';">
                                            <?php else: ?>
                                                <?php echo strtoupper(substr($post['first_name'], 0, 1)); ?>
                                            <?php endif; ?>
                                        </div>
                                        <div class="author-details">
                                            <div class="author-main-row">
                                                <span style="font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:120px;display:inline-block;">
                                                    <?php echo htmlspecialchars($post['first_name'] . ' ' . $post['last_name']); ?>
                                                </span>
                                                <?php if (!empty($post['recipe_id']) && !empty($post['recipe_title'])): ?>
                                                    <span class="shared-experience">
                                                        shared experience with
                                                        <a href="recipe-detail.php?slug=<?php echo htmlspecialchars($post['recipe_slug']); ?>" style="color: var(--accent-color); text-decoration: none; font-weight:600;">
                                                            <?php echo htmlspecialchars($post['recipe_title']); ?>
                                                        </a>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            <span class="post-time"><?php echo timeAgo($post['created_at']); ?></span>
                                            <?php if ($post['created_at'] != $post['updated_at']): ?>
                                                <span class="post-time"> (edited)</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php if ($user_logged_in && $post['user_id'] == $user['user_id']): ?>
                                        <div class="post-menu">
                                            <button class="menu-btn" onclick="toggleMenuDropdown(event, <?php echo $post['post_id']; ?>)" aria-label="Post menu"><i class="fas fa-ellipsis-v"></i></button>
                                            <div class="menu-dropdown" id="menu-dropdown-<?php echo $post['post_id']; ?>">
                                                <button onclick="editPost(<?php echo $post['post_id']; ?>)"><i class="fas fa-edit"></i> Edit</button>
                                                <button class="delete" onclick="deletePost(<?php echo $post['post_id']; ?>)"><i class="fas fa-trash"></i> Delete</button>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <h2 class="post-title"><?php echo htmlspecialchars($post['title']); ?></h2>
                                <div class="post-content" id="post-content-<?php echo $post['post_id']; ?>">
                                    <?php echo nl2br(htmlspecialchars($post['content'])); ?>
                                </div>
                                <button class="see-more" id="see-more-<?php echo $post['post_id']; ?>" style="display:none;" onclick="toggleSeeMore(<?php echo $post['post_id']; ?>)">See more...</button>

                                <?php if ($post['image_url']): ?>
                                    <img src="<?php echo htmlspecialchars($post['image_url']); ?>" 
                                         alt="Post image" 
                                         class="post-image" 
                                         onclick="openLightbox('<?php echo htmlspecialchars($post['image_url']); ?>')">
                                <?php endif; ?>

                                <?php /* recipe badge moved inline with author name */ ?>

                                <div class="post-actions">
                                    <button class="action-btn <?php echo ($user_logged_in && isset($post['user_liked']) && $post['user_liked']) ? 'liked' : ''; ?>" 
                                            onclick="toggleLike(<?php echo $post['post_id']; ?>)" 
                                            id="like-btn-<?php echo $post['post_id']; ?>"
                                            <?php echo !$user_logged_in ? 'disabled' : ''; ?>>
                                        <i class="fas fa-heart"></i>
                                        <span id="like-count-<?php echo $post['post_id']; ?>"><?php echo $post['like_count']; ?></span>
                                    </button>
                                    <button class="action-btn" onclick="toggleComments(<?php echo $post['post_id']; ?>)">
                                        <i class="fas fa-comment"></i>
                                        <span><?php echo $post['comment_count']; ?> Comments</span>
                                    </button>
                                    <button class="action-btn" onclick="sharePost(<?php echo $post['post_id']; ?>)">
                                        <i class="fas fa-share"></i>
                                        <span>Share</span>
                                    </button>
                                    <button class="action-btn">
                                        <i class="fas fa-eye"></i>
                                        <span id="view-count-<?php echo $post['post_id']; ?>"><?php echo number_format($post['view_count']); ?></span>
                                    </button>
                                </div>

                                <!-- Comments Section -->
                                <div class="comments-section" id="comments-<?php echo $post['post_id']; ?>">
                                    <?php if ($user_logged_in): ?>
                                        <form method="POST" action="" class="comment-form">
                                            <input type="hidden" name="post_id" value="<?php echo $post['post_id']; ?>">
                                            <textarea name="comment_text" class="comment-input" 
                                                    placeholder="Share your thoughts on this post..." required></textarea>
                                            <button type="submit" name="add_comment" class="btn btn-primary" style="font-size: 0.9rem; padding: 0.5rem 1rem;">
                                                <i class="fas fa-paper-plane"></i> Add Comment
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <div class="comments-list" id="comments-list-<?php echo $post['post_id']; ?>">
                                        <?php 
                                        $comments = getPostComments($post['post_id']);
                                        if (empty($comments)): 
                                        ?>
                                            <p style="color: var(--secondary-text); text-align: center; padding: 1rem;">
                                                No comments yet. Be the first to share your thoughts!
                                            </p>
                                        <?php else: ?>
                                            <?php foreach ($comments as $comment): ?>
                                                <div class="comment-item">
                                                    <div class="comment-header">
                                                        <div class="comment-avatar">
                                                            <?php echo strtoupper(substr($comment['first_name'], 0, 1)); ?>
                                                        </div>
                                                        <span class="comment-author">
                                                            <?php echo htmlspecialchars($comment['first_name'] . ' ' . $comment['last_name']); ?>
                                                        </span>
                                                        <span class="comment-time">
                                                            <?php echo timeAgo($comment['created_at']); ?>
                                                        </span>
                                                    </div>
                                                    <div class="comment-text">
                                                        <?php echo nl2br(htmlspecialchars($comment['comment_text'])); ?>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Load More Button -->
                <?php if (count($community_posts) >= 10): ?>
                    <div style="text-align: center; margin-top: 2rem;">
                        <a class="btn btn-outline" href="community.php?page=<?php echo $page + 1; ?>&q=<?php echo urlencode($q ?? ''); ?>&sort=<?php echo urlencode($sort ?? 'newest'); ?>">
                            <i class="fas fa-plus"></i> Load More Posts
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Sidebar -->
            <aside class="sidebar">
                <div class="community-stats">
                    <h3><i class="fas fa-chart-line"></i> Community Stats</h3>
                    <?php
                    try {
                        $pdo = getDB();
                        $total_posts = $pdo->query("SELECT COUNT(*) FROM Community_Posts")->fetchColumn();
                        $total_members = $pdo->query("SELECT COUNT(*) FROM Users")->fetchColumn();
                        $posts_this_week = $pdo->query("SELECT COUNT(*) FROM Community_Posts WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn();
                        $total_comments = $pdo->query("SELECT COUNT(*) FROM Comments")->fetchColumn();
                    } catch (Exception $e) {
                        $total_posts = $total_members = $posts_this_week = $total_comments = 0;
                    }
                    ?>
                    
                    <div class="stat-item">
                        <span class="stat-label">Total Members</span>
                        <span class="stat-value"><?php echo number_format($total_members); ?></span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-label">Community Posts</span>
                        <span class="stat-value"><?php echo number_format($total_posts); ?></span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-label">This Week</span>
                        <span class="stat-value"><?php echo number_format($posts_this_week); ?></span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-label">Total Comments</span>
                        <span class="stat-value"><?php echo number_format($total_comments); ?></span>
                    </div>
                </div>

                <div class="trending-topics">
                    <h3><i class="fas fa-fire"></i> Trending Topics</h3>
                    <div class="topics-container">
                        <span class="topic-tag">#ItalianCuisine</span>
                        <span class="topic-tag">#VeganRecipes</span>
                        <span class="topic-tag">#BakingTips</span>
                        <span class="topic-tag">#MealPrep</span>
                        <span class="topic-tag">#AsianFusion</span>
                        <span class="topic-tag">#KitchenHacks</span>
                        <span class="topic-tag">#HealthyEating</span>
                        <span class="topic-tag">#SeasonalCooking</span>
                    </div>
                </div>

                <div class="community-guidelines">
                    <h3><i class="fas fa-heart"></i> Community Guidelines</h3>
                    <ul style="list-style: none; color: var(--secondary-text); font-size: 0.9rem; line-height: 1.6;">
                        <li style="margin-bottom: 0.5rem;"><i class="fas fa-check" style="color: var(--success-color); margin-right: 0.5rem;"></i>Be respectful and kind</li>
                        <li style="margin-bottom: 0.5rem;"><i class="fas fa-check" style="color: var(--success-color); margin-right: 0.5rem;"></i>Share authentic experiences</li>
                        <li style="margin-bottom: 0.5rem;"><i class="fas fa-check" style="color: var(--success-color); margin-right: 0.5rem;"></i>Credit recipe sources</li>
                        <li style="margin-bottom: 0.5rem;"><i class="fas fa-check" style="color: var(--success-color); margin-right: 0.5rem;"></i>Ask questions freely</li>
                        <li style="margin-bottom: 0.5rem;"><i class="fas fa-check" style="color: var(--success-color); margin-right: 0.5rem;"></i>Help fellow cooks</li>
                    </ul>
                </div>
            </aside>
        </div>
    </main>

    <!-- Edit Post Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit Post</h3>
                <button class="close-modal" onclick="closeEditModal()">&times;</button>
            </div>
            <form method="POST" action="" enctmenu-dropdownype="multipart/form-data" id="editPostForm">
                <input type="hidden" name="post_id" id="edit_post_id">
                <div class="form-group">
                    <label for="edit_post_title">Title</label>
                    <input type="text" id="edit_post_title" name="post_title" class="form-input" required maxlength="150">
                </div>
                <div class="form-group">
                    <label for="edit_post_content">Content</label>
                    <textarea id="edit_post_content" name="post_content" class="form-input form-textarea" required></textarea>
                </div>
                <div class="form-group">
                    <label>Change Image (Optional)</label>
                    <input type="file" name="post_image" accept="image/*" class="form-input">
                </div>
                <button type="submit" name="edit_post" class="btn btn-primary">
                    <i class="fas fa-save"></i> Save Changes
                </button>
            </form>
        </div>
    </div>

    <!-- Image Lightbox -->
    <div id="imageLightbox" class="lightbox">
        <span class="lightbox-close" onclick="closeLightbox()">&times;</span>
        <img src="" alt="Full size" id="lightboxImg">
    </div>

    <!-- Toast Notification -->
    <div id="toast" class="toast">
        <i class="fas fa-check-circle"></i>
        <span id="toastMessage"></span>
    </div>


<script>
// Main CommunityApp module to avoid conflicts
class CommunityApp {
    constructor() {
        this.init();
    }

    init() {
        this.setupEventListeners();
        this.setupModals();
        this.setupAutoFeatures();
    }

    setupEventListeners() {
        // Create Post Button - FIXED: Proper event listener
        const createPostBtn = document.getElementById('createPostBtn');
        if (createPostBtn) {
            createPostBtn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                this.openCreatePostModal();
            });
        }

        // Close modal buttons
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('close-modal') || 
                e.target.classList.contains('modal')) {
                this.closeAllModals();
            }
        });

        // Escape key to close modals
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                this.closeAllModals();
            }
        });

        // Prevent form double submission
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', (e) => {
                const submitBtn = form.querySelector('button[type="submit"]');
                if (submitBtn && !submitBtn.disabled) {
                    submitBtn.disabled = true;
                    setTimeout(() => {
                        submitBtn.disabled = false;
                    }, 3000);
                }
            });
        });
    }

    setupModals() {
        // Create Post Modal
        this.createPostModal = document.getElementById('createPostModal');
        this.editModal = document.getElementById('editModal');
        
        // Initialize create post modal components
        this.initCreatePostModal();
    }

    initCreatePostModal() {
        const fileInput = document.getElementById('post_image');
        const imagePreview = document.getElementById('imagePreview');
        const previewImg = document.getElementById('previewImg');
        const fileNameDisplay = document.getElementById('fileNameDisplay');

        // File input change - FIXED: Proper file input handling
        if (fileInput) {
            fileInput.addEventListener('change', (e) => {
                if (e.target.files.length > 0) {
                    const file = e.target.files[0];
                    this.handleFileSelect(file, fileInput, previewImg, imagePreview, fileNameDisplay);
                }
            });
        }

        // Character counter for post content
        const postContent = document.getElementById('post_content');
        if (postContent) {
            this.setupCharacterCounter(postContent, 2000);
        }

        // Create post form validation
        const createPostForm = document.getElementById('createPostForm');
        if (createPostForm) {
            createPostForm.addEventListener('submit', (e) => {
                if (!this.validatePostForm(createPostForm)) {
                    e.preventDefault();
                }
            });
        }
    }

    handleFileSelect(file, fileInput, previewImg, imagePreview, fileNameDisplay) {
        // File validation
        if (!this.validateFile(file)) {
            fileInput.value = '';
            if (fileNameDisplay) fileNameDisplay.textContent = 'No file chosen';
            return;
        }

        // Update file name - FIXED: Ensure this always updates
        if (fileNameDisplay) {
            fileNameDisplay.textContent = file.name;
            fileNameDisplay.style.color = 'rgba(245, 246, 250, 0.9)'; // Make it visible
        }

        // Show preview - FIXED: Ensure preview shows correctly
        if (file && file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = (e) => {
                previewImg.src = e.target.result;
                imagePreview.classList.add('show');
                // Hide any upload area if it exists
                const uploadArea = document.getElementById('uploadArea');
                if (uploadArea) {
                    uploadArea.style.display = 'none';
                }
            };
            reader.readAsDataURL(file);
        }
    }

    validateFile(file) {
        const maxSize = 5 * 1024 * 1024; // 5MB
        const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

        if (file.size > maxSize) {
            this.showToast('File size must be less than 5MB', 'error');
            return false;
        }

        if (!allowedTypes.includes(file.type)) {
            this.showToast('Only JPG, PNG, GIF, and WebP images are allowed', 'error');
            return false;
        }

        return true;
    }

    validatePostForm(form) {
        const title = form.querySelector('#post_title')?.value.trim();
        const content = form.querySelector('#post_content')?.value.trim();

        if (!title || title.length < 5) {
            this.showToast('Post title should be at least 5 characters long.', 'error');
            return false;
        }

        if (!content || content.length < 10) {
            this.showToast('Post content should be at least 10 characters long.', 'error');
            return false;
        }

        return true;
    }

    setupCharacterCounter(textarea, maxLength) {
        const counterDiv = document.createElement('div');
        counterDiv.style.cssText = 'text-align: right; font-size: 0.8rem; color: rgba(245, 246, 250, 0.6); margin-top: 0.5rem;';
        textarea.parentNode.appendChild(counterDiv);
        
        const updateCounter = () => {
            const remaining = maxLength - textarea.value.length;
            counterDiv.textContent = `${remaining} characters remaining`;
            counterDiv.style.color = remaining < 50 ? '#FF3B30' : 'rgba(245, 246, 250, 0.6)';
        };
        
        textarea.addEventListener('input', updateCounter);
        textarea.setAttribute('maxlength', maxLength);
        updateCounter();
    }

    // Modal Management
    openCreatePostModal() {
        this.closeAllModals();
        if (this.createPostModal) {
            this.createPostModal.classList.add('show');
            document.body.style.overflow = 'hidden';
        }
    }

    closeCreatePostModal() {
        if (this.createPostModal) {
            this.createPostModal.classList.remove('show');
            this.resetCreatePostForm();
        }
        this.restoreBodyScroll();
    }

    closeAllModals() {
        this.closeCreatePostModal();
        this.closeEditModal();
        this.closeLightbox();
    }

    restoreBodyScroll() {
        document.body.style.overflow = 'auto';
    }

    resetCreatePostForm() {
        const form = document.getElementById('createPostForm');
        if (form) {
            form.reset();
            this.removeImage();
            
            // Reset character counter if exists
            const postContent = document.getElementById('post_content');
            if (postContent) {
                postContent.dispatchEvent(new Event('input'));
            }
        }
    }

    removeImage() {
        const fileInput = document.getElementById('post_image');
        const imagePreview = document.getElementById('imagePreview');
        const previewImg = document.getElementById('previewImg');
        const fileNameDisplay = document.getElementById('fileNameDisplay');

        if (fileInput) fileInput.value = '';
        if (imagePreview) imagePreview.classList.remove('show');
        if (previewImg) previewImg.src = '';
        if (fileNameDisplay) {
            fileNameDisplay.textContent = 'No file chosen';
            fileNameDisplay.style.color = 'rgba(245, 246, 250, 0.7)';
        }
    }

    // ... rest of your existing methods remain the same ...
    // Post Interactions
    toggleLike(postId) {
        const likeBtn = document.getElementById('like-btn-' + postId);
        const likeCount = document.getElementById('like-count-' + postId);
        
        fetch('community.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'toggle_like=1&post_id=' + postId
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                likeBtn.classList.toggle('liked');
                likeCount.textContent = data.like_count;
            }
        })
        .catch(error => console.error('Error:', error));
    }

    toggleComments(postId) {
        const commentsSection = document.getElementById('comments-' + postId);
        const isShowing = commentsSection.classList.contains('show');
        
        // Close all other comment sections
        document.querySelectorAll('.comments-section').forEach(section => {
            section.classList.remove('show');
        });
        
        if (!isShowing) {
            commentsSection.classList.add('show');
            setTimeout(() => {
                commentsSection.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }, 100);
        }
    }

    sharePost(postId) {
        const url = window.location.origin + window.location.pathname + '#post-' + postId;
        if (navigator.share) {
            navigator.share({
                title: 'Check out this post on FoodFusion',
                url: url
            });
        } else {
            navigator.clipboard.writeText(url);
            this.showToast('Link copied to clipboard!', 'success');
        }
    }

    // Edit Post Functions
    editPost(postId) {
        const postCard = document.getElementById('post-' + postId);
        const title = postCard.querySelector('.post-title').textContent;
        const content = postCard.querySelector('.post-content').textContent.trim();
        
        document.getElementById('edit_post_id').value = postId;
        document.getElementById('edit_post_title').value = title;
        document.getElementById('edit_post_content').value = content;
        
        this.closeAllModals();
        if (this.editModal) {
            this.editModal.classList.add('show');
            document.body.style.overflow = 'hidden';
        }
    }

    closeEditModal() {
        if (this.editModal) {
            this.editModal.classList.remove('show');
        }
        this.restoreBodyScroll();
    }

    deletePost(postId) {
        if (confirm('Are you sure you want to delete this post? This action cannot be undone.')) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '';
            
            const postIdInput = document.createElement('input');
            postIdInput.type = 'hidden';
            postIdInput.name = 'post_id';
            postIdInput.value = postId;
            
            const deleteInput = document.createElement('input');
            deleteInput.type = 'hidden';
            deleteInput.name = 'delete_post';
            deleteInput.value = '1';
            
            form.appendChild(postIdInput);
            form.appendChild(deleteInput);
            document.body.appendChild(form);
            form.submit();
        }
    }

    // Image Lightbox
    openLightbox(imageSrc) {
        this.closeAllModals();
        const lightbox = document.getElementById('imageLightbox');
        const lightboxImg = document.getElementById('lightboxImg');
        if (lightbox && lightboxImg) {
            lightboxImg.src = imageSrc;
            lightbox.classList.add('show');
            document.body.style.overflow = 'hidden';
        }
    }

    closeLightbox() {
        const lightbox = document.getElementById('imageLightbox');
        if (lightbox) {
            lightbox.classList.remove('show');
        }
        this.restoreBodyScroll();
    }

    // See More/Less for post content - FIXED: Better gradient handling
    setupSeeMore() {
        document.querySelectorAll('.post-content').forEach(contentDiv => {
            // Check if content is long enough to need truncation
            const lineHeight = parseInt(getComputedStyle(contentDiv).lineHeight);
            const maxLines = 4; // Show 4 lines max
            const maxHeight = lineHeight * maxLines;
            
            if (contentDiv.scrollHeight > maxHeight) {
                const postId = contentDiv.id.replace('post-content-', '');
                const btn = document.getElementById('see-more-' + postId);
                if (btn) {
                    btn.style.display = 'block';
                    // Ensure gradient is visible initially
                    contentDiv.classList.remove('expanded');
                }
            } else {
                // Remove gradient if not needed
                const postId = contentDiv.id.replace('post-content-', '');
                const btn = document.getElementById('see-more-' + postId);
                if (btn) {
                    btn.style.display = 'none';
                }
                contentDiv.style.maxHeight = 'none';
            }
        });
    }

    toggleSeeMore(postId) {
        const contentDiv = document.getElementById('post-content-' + postId);
        const btn = document.getElementById('see-more-' + postId);
        if (contentDiv && btn) {
            if (contentDiv.classList.contains('expanded')) {
                contentDiv.classList.remove('expanded');
                btn.textContent = 'See more...';
                // Scroll back to a reasonable position
                contentDiv.scrollTop = 0;
            } else {
                contentDiv.classList.add('expanded');
                btn.textContent = 'See less';
            }
        }
    }

    // Menu dropdown
    toggleMenuDropdown(event, postId) {
        event.stopPropagation();
        document.querySelectorAll('.menu-dropdown').forEach(menu => {
            menu.classList.remove('show');
        });
        const menu = document.getElementById('menu-dropdown-' + postId);
        if (menu) menu.classList.toggle('show');
    }

    // Auto-features
    setupAutoFeatures() {
        this.setupSeeMore();
        this.setupAutoHideAlerts();
        this.setupAutoExpandTextareas();
        this.setupSmoothScroll();
        this.setupFadeInAnimation();
        this.setupLazyLoading();
        this.setupNavbarScroll();
        this.updateCopyrightYear();

        // Close dropdowns when clicking outside
        document.addEventListener('click', () => {
            document.querySelectorAll('.menu-dropdown').forEach(menu => {
                menu.classList.remove('show');
            });
        });

        // Initialize modals
        this.setupModalCloseHandlers();
    }

    setupModalCloseHandlers() {
        // Close create post modal on outside click
        if (this.createPostModal) {
            this.createPostModal.addEventListener('click', (e) => {
                if (e.target === this.createPostModal) {
                    this.closeCreatePostModal();
                }
            });
        }

        // Close edit modal on outside click
        if (this.editModal) {
            this.editModal.addEventListener('click', (e) => {
                if (e.target === this.editModal) {
                    this.closeEditModal();
                }
            });
        }

        // Close lightbox on outside click
        const lightbox = document.getElementById('imageLightbox');
        if (lightbox) {
            lightbox.addEventListener('click', (e) => {
                if (e.target === lightbox) {
                    this.closeLightbox();
                }
            });
        }
    }

    setupAutoHideAlerts() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            setTimeout(() => {
                alert.style.opacity = '0';
                alert.style.transform = 'translateY(-20px)';
                setTimeout(() => {
                    alert.style.display = 'none';
                }, 300);
            }, 5000);
        });
    }

    setupAutoExpandTextareas() {
        const textareas = document.querySelectorAll('textarea');
        textareas.forEach(textarea => {
            // Set initial height
            textarea.style.height = 'auto';
            textarea.style.height = textarea.scrollHeight + 'px';
            
            textarea.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = this.scrollHeight + 'px';
            });
        });
    }

    setupSmoothScroll() {
        if (window.location.hash) {
            setTimeout(() => {
                const element = document.querySelector(window.location.hash);
                if (element) {
                    element.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    element.style.border = '2px solid #6C5CE7';
                    setTimeout(() => {
                        element.style.border = '1px solid rgba(255, 255, 255, 0.15)';
                    }, 2000);
                }
            }, 500);
        }
    }

    setupFadeInAnimation() {
        const posts = document.querySelectorAll('.post-card');
        posts.forEach((post, index) => {
            post.style.opacity = '0';
            post.style.transform = 'translateY(20px)';
            
            setTimeout(() => {
                post.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                post.style.opacity = '1';
                post.style.transform = 'translateY(0)';
            }, index * 100);
        });
    }

    setupLazyLoading() {
        const images = document.querySelectorAll('.post-image');
        if ('IntersectionObserver' in window) {
            const imageObserver = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const img = entry.target;
                        img.style.opacity = '0';
                        img.style.transition = 'opacity 0.3s ease';
                        setTimeout(() => {
                            img.style.opacity = '1';
                        }, 100);
                        imageObserver.unobserve(img);
                    }
                });
            });

            images.forEach(img => imageObserver.observe(img));
        }
    }

    setupNavbarScroll() {
        window.addEventListener('scroll', () => {
            const navbar = document.querySelector('.navbar');
            if (navbar) {
                if (window.scrollY > 100) {
                    navbar.style.background = 'rgba(28, 28, 28, 0.95)';
                    navbar.style.backdropFilter = 'blur(10px)';
                } else {
                    navbar.style.background = '#1C1C1C';
                    navbar.style.backdropFilter = 'none';
                }
            }
        });
    }

    updateCopyrightYear() {
        const currentYear = new Date().getFullYear();
        const copyrightText = document.querySelector('footer p');
        if (copyrightText) {
            copyrightText.innerHTML = copyrightText.innerHTML.replace('2024', currentYear);
        }
    }

    // Toast notification
    showToast(message, type = 'success') {
        const toast = document.getElementById('toast');
        const toastMessage = document.getElementById('toastMessage');
        
        if (toast && toastMessage) {
            toast.className = 'toast ' + type;
            toastMessage.textContent = message;
            toast.classList.add('show');
            
            setTimeout(() => {
                toast.classList.remove('show');
            }, 3000);
        }
    }
}

// Initialize the app when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    window.communityApp = new CommunityApp();
});

// Global functions that need to be accessible from HTML onclick attributes
function toggleLike(postId) {
    if (window.communityApp) {
        window.communityApp.toggleLike(postId);
    }
}

function toggleComments(postId) {
    if (window.communityApp) {
        window.communityApp.toggleComments(postId);
    }
}

function sharePost(postId) {
    if (window.communityApp) {
        window.communityApp.sharePost(postId);
    }
}

function editPost(postId) {
    if (window.communityApp) {
        window.communityApp.editPost(postId);
    }
}

function deletePost(postId) {
    if (window.communityApp) {
        window.communityApp.deletePost(postId);
    }
}

function openLightbox(imageSrc) {
    if (window.communityApp) {
        window.communityApp.openLightbox(imageSrc);
    }
}

function closeLightbox() {
    if (window.communityApp) {
        window.communityApp.closeLightbox();
    }
}

function toggleSeeMore(postId) {
    if (window.communityApp) {
        window.communityApp.toggleSeeMore(postId);
    }
}

function toggleMenuDropdown(event, postId) {
    if (window.communityApp) {
        window.communityApp.toggleMenuDropdown(event, postId);
    }
}

function removeImage() {
    if (window.communityApp) {
        window.communityApp.removeImage();
    }
}

function closeEditModal() {
    if (window.communityApp) {
        window.communityApp.closeEditModal();
    }
}

function closeCreatePostModal() {
    if (window.communityApp) {
        window.communityApp.closeCreatePostModal();
    }
}

// Direct function for create post button (backup)
function openCreatePostModal() {
    if (window.communityApp) {
        window.communityApp.openCreatePostModal();
    } else {
        // Fallback if app not initialized
        const modal = document.getElementById('createPostModal');
        if (modal) {
            modal.classList.add('show');
            document.body.style.overflow = 'hidden';
        }
    }
}
</script>
    <script src= "assets/js/dropdown.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const viewedPosts = new Set();

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const postId = entry.target.dataset.postId;
                if (!viewedPosts.has(postId)) {
                    viewedPosts.add(postId);
                    updateViewCount(postId);
                    observer.unobserve(entry.target);
                }
            }
        });
    }, { threshold: 0.5 });

    document.querySelectorAll('.post-card').forEach(post => {
        observer.observe(post);
    });

    async function updateViewCount(postId) {
        try {
            const formData = new FormData();
            formData.append('post_id', postId);

            const response = await fetch('auth/update_views.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                const viewCountElement = document.getElementById(`view-count-${postId}`);
                if (viewCountElement) {
                    viewCountElement.textContent = data.formatted_count;
                }
            }
        } catch (error) {
            console.error('Error updating view count:', error);
        }
    }
});
</script>
</body>
</html>