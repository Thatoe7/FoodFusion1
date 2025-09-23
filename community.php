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

// Handle post creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_post']) && $user_logged_in) {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("INSERT INTO Community_Posts (user_id, title, content) VALUES (?, ?, ?)");
        $stmt->execute([
            $user['user_id'],
            trim($_POST['post_title']),
            trim($_POST['post_content'])
        ]);
        
        $_SESSION['success_message'] = "Your post has been shared with the community!";
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Failed to create post. Please try again.";
        error_log("Post creation error: " . $e->getMessage());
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
        $_SESSION['error_message'] = "Failed to add comment. Please try again.";
        error_log("Comment creation error: " . $e->getMessage());
    }
    header("Location: community.php#post-" . $post_id);
    exit();
}

// Fetch community posts with user information
try {
    $pdo = getDB();
    $posts_query = "
        SELECT 
            cp.post_id,
            cp.title,
            cp.content,
            cp.created_at,
            u.first_name,
            u.last_name,
            (SELECT COUNT(*) FROM Comments c WHERE c.post_id = cp.post_id) as comment_count,
            (SELECT COUNT(*) FROM Post_Likes pl WHERE pl.post_id = cp.post_id) as like_count,
            (SELECT COUNT(*) FROM Post_Likes pl WHERE pl.post_id = cp.post_id AND pl.user_id = ?) as user_liked
        FROM Community_Posts cp
        JOIN Users u ON cp.user_id = u.user_id
        ORDER BY cp.created_at DESC
        LIMIT 10
    ";
    
    $posts_stmt = $pdo->prepare($posts_query);
    $posts_stmt->execute([$user ? $user['user_id'] : 0]);
    $community_posts = $posts_stmt->fetchAll();
    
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
                c.comment_text,
                c.created_at,
                u.first_name,
                u.last_name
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Community - FoodFusion</title>
    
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
            --error-color: #e74c3c;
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

        .btn-primary:hover {
            background: var(--hover-color);
            transform: translateY(-2px);
        }

        .btn-outline {
            background: transparent;
            color: var(--primary-text);
            border: 2px solid var(--divider-color);
        }

        .btn-outline:hover {
            border-color: var(--accent-color);
            color: var(--accent-color);
        }

        /* Community Specific Styles */
        .community-header {
            background: linear-gradient(135deg, #fff 0%, #f8f9fa 100%);
            padding: 3rem 0;
            text-align: center;
        }

        .community-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
        }

        .community-header h1 {
            font-family: 'Poppins', sans-serif;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, var(--primary-text) 0%, var(--accent-color) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .community-header p {
            font-size: 1.1rem;
            color: var(--secondary-text);
            max-width: 600px;
            margin: 0 auto;
        }

        /* Main Content Layout */
        .community-main {
            padding: 3rem 0;
        }

        .community-layout {
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 3rem;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
        }

        .posts-section {
            flex: 1;
        }

        .sidebar {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 8px 30px var(--card-shadow);
            height: fit-content;
            position: sticky;
            top: 100px;
        }

        /* Create Post Form */
        .create-post-card {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 8px 30px var(--card-shadow);
            margin-bottom: 2rem;
        }

        .create-post-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .create-post-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--accent-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--primary-text);
        }

        .form-input {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid var(--divider-color);
            border-radius: 8px;
            font-size: 1rem;
            transition: var(--transition);
            font-family: inherit;
        }

        .form-input:focus {
            outline: none;
            border-color: var(--accent-color);
        }

        .form-textarea {
            min-height: 120px;
            resize: vertical;
        }

        /* Post Cards */
        .post-card {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 8px 30px var(--card-shadow);
            margin-bottom: 2rem;
            transition: var(--transition);
        }

        .post-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.1);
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
        }

        .post-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: var(--accent-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 1.1rem;
        }

        .author-details h4 {
            font-weight: 600;
            margin-bottom: 0.2rem;
        }

        .post-time {
            color: var(--secondary-text);
            font-size: 0.9rem;
        }

        .post-title {
            font-family: 'Poppins', sans-serif;
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 1rem;
            color: var(--primary-text);
        }

        .post-content {
            color: var(--secondary-text);
            line-height: 1.7;
            margin-bottom: 1.5rem;
        }

        .post-actions {
            display: flex;
            align-items: center;
            gap: 2rem;
            padding-top: 1rem;
            border-top: 1px solid var(--divider-color);
        }

        .action-btn {
            background: none;
            border: none;
            color: var(--secondary-text);
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
            transition: var(--transition);
            padding: 0.5rem 0;
        }

        .action-btn:hover {
            color: var(--accent-color);
        }

        .action-btn.active {
            color: var(--accent-color);
        }

        /* Comments Section */
        .comments-section {
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--divider-color);
            display: none;
        }

        .comments-section.show {
            display: block;
        }

        .comment-form {
            margin-bottom: 1.5rem;
        }

        .comment-input {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid var(--divider-color);
            border-radius: 8px;
            resize: vertical;
            min-height: 80px;
            margin-bottom: 0.5rem;
        }

        .comment-input:focus {
            outline: none;
            border-color: var(--accent-color);
        }

        .comment-item {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
        }

        .comment-header {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 0.5rem;
        }

        .comment-avatar {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: var(--accent-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 0.8rem;
        }

        .comment-author {
            font-weight: 600;
            font-size: 0.9rem;
        }

        .comment-time {
            color: var(--secondary-text);
            font-size: 0.8rem;
        }

        .comment-text {
            color: var(--primary-text);
            font-size: 0.9rem;
            line-height: 1.5;
        }

        /* Sidebar Styles */
        .sidebar h3 {
            font-family: 'Poppins', sans-serif;
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 1rem;
            color: var(--primary-text);
        }

        .community-stats {
            margin-bottom: 2rem;
        }

        .stat-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 0;
            border-bottom: 1px solid var(--divider-color);
        }

        .stat-item:last-child {
            border-bottom: none;
        }

        .stat-label {
            color: var(--secondary-text);
            font-size: 0.9rem;
        }

        .stat-value {
            font-weight: 600;
            color: var(--accent-color);
        }

        .trending-topics {
            margin-bottom: 2rem;
        }

        .topic-tag {
            display: inline-block;
            background: #f8f9fa;
            color: var(--secondary-text);
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            margin: 0.2rem;
            transition: var(--transition);
            cursor: pointer;
        }

        .topic-tag:hover {
            background: var(--accent-color);
            color: white;
        }

        /* Alert Messages */
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            font-weight: 500;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* Login Prompt */
        .login-prompt {
            background: linear-gradient(135deg, var(--accent-color), var(--hover-color));
            color: white;
            padding: 3rem;
            border-radius: 16px;
            text-align: center;
            margin-bottom: 2rem;
        }

        .login-prompt h2 {
            font-family: 'Poppins', sans-serif;
            font-size: 1.8rem;
            margin-bottom: 1rem;
        }

        .login-prompt p {
            margin-bottom: 1.5rem;
            opacity: 0.9;
        }

        .login-prompt .btn {
            background: white;
            color: var(--accent-color);
            font-weight: 600;
        }

        .login-prompt .btn:hover {
            background: #f8f9fa;
            transform: translateY(-2px);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--secondary-text);
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            color: var(--divider-color);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .nav-menu {
                display: none;
            }

            .community-layout {
                grid-template-columns: 1fr;
                gap: 2rem;
            }

            .sidebar {
                order: -1;
                position: static;
            }

            .community-header h1 {
                font-size: 2rem;
            }

            .post-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }

            .post-actions {
                flex-wrap: wrap;
            }
        }

        /* Loading Animation */
        .loading {
            text-align: center;
            padding: 2rem;
            color: var(--secondary-text);
        }

        .loading i {
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        /* Fade in animation for posts */
        .post-card {
            animation: fadeInUp 0.5s ease-out;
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
    </style>
</head>
<body>
    <?php require_once 'includes/header.php'; ?>


    <!-- Community Header -->
    <section class="community-header">
        <div class="community-container">
            <h1>Community Cookbook</h1>
            <p>Share your culinary adventures, discover new recipes, and connect with fellow food enthusiasts from around the world.</p>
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

                <?php if ($user_logged_in): ?>
                    <!-- Create New Post -->
                    <div class="create-post-card">
                        <div class="create-post-header">
                            <div class="create-post-avatar">
                                <?php echo strtoupper(substr($user['first_name'], 0, 1)); ?>
                            </div>
                            <div>
                                <h3>Share with the Community</h3>
                                <p style="color: var(--secondary-text); font-size: 0.9rem;">What's cooking, <?php echo htmlspecialchars($user['first_name']); ?>?</p>
                            </div>
                        </div>

                        <form method="POST" action="">
                            <div class="form-group">
                                <label for="post_title">Post Title</label>
                                <input type="text" id="post_title" name="post_title" class="form-input" 
                                       placeholder="What's your culinary story about?" required maxlength="150">
                            </div>

                            <div class="form-group">
                                <label for="post_content">Share Your Story</label>
                                <textarea id="post_content" name="post_content" class="form-input form-textarea" 
                                          placeholder="Share your recipe tips, cooking experiences, questions, or culinary discoveries..." required></textarea>
                            </div>

                            <button type="submit" name="create_post" class="btn btn-primary">
                                <i class="fas fa-share"></i> Share with Community
                            </button>
                        </form>
                    </div>
                <?php else: ?>
                    <!-- Login Prompt for Non-Users -->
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
                                            <?php echo strtoupper(substr($post['first_name'], 0, 1)); ?>
                                        </div>
                                        <div class="author-details">
                                            <h4><?php echo htmlspecialchars($post['first_name'] . ' ' . $post['last_name']); ?></h4>
                                            <span class="post-time"><?php echo timeAgo($post['created_at']); ?></span>
                                        </div>
                                    </div>
                                </div>

                                <h2 class="post-title"><?php echo htmlspecialchars($post['title']); ?></h2>
                                <div class="post-content">
                                    <?php echo nl2br(htmlspecialchars($post['content'])); ?>
                                </div>

                                <div class="post-actions">
                                    <button class="action-btn" onclick="toggleComments(<?php echo $post['post_id']; ?>)">
                                        <i class="fas fa-comment"></i>
                                        <span><?php echo $post['comment_count']; ?> Comments</span>
                                    </button>
                                    <button class="action-btn like-btn <?php echo $post['user_liked'] ? 'active' : ''; ?>" data-post-id="<?php echo $post['post_id']; ?>">
                                        <i class="fas fa-heart"></i>
                                        <span class="like-count"><?php echo $post['like_count']; ?></span>
                                        <span class="like-text"><?php echo $post['user_liked'] ? 'Liked' : 'Like'; ?></span>
                                    </button>
                                    <button class="action-btn" onclick="sharePost(<?php echo $post['post_id']; ?>)">
                                        <i class="fas fa-share"></i>
                                        <span>Share</span>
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

                                    <!-- Display Comments -->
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
                        <button class="btn btn-outline" onclick="loadMorePosts()">
                            <i class="fas fa-plus"></i> Load More Posts
                        </button>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Sidebar -->
            <aside class="sidebar">
                <!-- Community Stats -->
                <div class="community-stats">
                    <h3><i class="fas fa-chart-line"></i> Community Stats</h3>
                    <?php
                    try {
                        $pdo = getDB();
                        
                        // Get total posts
                        $total_posts = $pdo->query("SELECT COUNT(*) FROM Community_Posts")->fetchColumn();
                        
                        // Get total members
                        $total_members = $pdo->query("SELECT COUNT(*) FROM Users")->fetchColumn();
                        
                        // Get posts this week
                        $posts_this_week = $pdo->query("
                            SELECT COUNT(*) FROM Community_Posts 
                            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                        ")->fetchColumn();
                        
                        // Get total comments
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

                <!-- Trending Topics -->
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
                        <span class="topic-tag">#FermentationFun</span>
                        <span class="topic-tag">#ComfortFood</span>
                    </div>
                </div>

                <!-- Community Guidelines -->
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

                <!-- Featured Members -->
                <div class="featured-members">
                    <h3><i class="fas fa-star"></i> Active Members</h3>
                    <?php
                    try {
                        $pdo = getDB();
                        $active_members = $pdo->query("
                            SELECT 
                                u.first_name, 
                                u.last_name,
                                COUNT(cp.post_id) as post_count
                            FROM Users u
                            LEFT JOIN Community_Posts cp ON u.user_id = cp.user_id
                            GROUP BY u.user_id
                            ORDER BY post_count DESC
                            LIMIT 5
                        ")->fetchAll();
                        
                        foreach ($active_members as $member):
                    ?>
                        <div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 1rem;">
                            <div style="width: 30px; height: 30px; border-radius: 50%; background: var(--accent-color); color: white; display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 0.8rem;">
                                <?php echo strtoupper(substr($member['first_name'], 0, 1)); ?>
                            </div>
                            <div>
                                <div style="font-weight: 600; font-size: 0.9rem;">
                                    <?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?>
                                </div>
                                <div style="color: var(--secondary-text); font-size: 0.8rem;">
                                    <?php echo $member['post_count']; ?> posts
                                </div>
                            </div>
                        </div>
                    <?php 
                        endforeach;
                    } catch (Exception $e) {
                        echo '<p style="color: var(--secondary-text); font-size: 0.9rem;">Unable to load member stats</p>';
                    }
                    ?>
                </div>
            </aside>
        </div>
    </main>

    <!-- Footer -->
    <footer style="background: var(--primary-text); color: white; padding: 3rem 0 2rem; margin-top: 4rem;">
        <div style="max-width: 1200px; margin: 0 auto; padding: 0 2rem; text-align: center;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 2rem; margin-bottom: 2rem;">
                <div>
                    <h3 style="font-family: 'Poppins', sans-serif; margin-bottom: 1rem;">FoodFusion</h3>
                    <p style="color: #ccc;">Bringing culinary enthusiasts together to share, learn, and celebrate the art of cooking.</p>
                </div>
                <div>
                    <h3 style="font-family: 'Poppins', sans-serif; margin-bottom: 1rem;">Quick Links</h3>
                    <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                        <a href="recipes.php" style="color: #ccc; text-decoration: none;">Recipe Collection</a>
                        <a href="community.php" style="color: #ccc; text-decoration: none;">Community Cookbook</a>
                        <a href="resources.php" style="color: #ccc; text-decoration: none;">Culinary Resources</a>
                    </div>
                </div>
            </div>
            <div style="border-top: 1px solid #333; padding-top: 2rem; color: #ccc;">
                <p>&copy; 2024 FoodFusion. All rights reserved. Made with <i class="fas fa-heart" style="color: var(--accent-color);"></i> for food lovers.</p>
            </div>
        </div>
    </footer>

    <script>
        // Profile dropdown functionality
        function toggleProfileDropdown() {
            document.getElementById('profile-dropdown').classList.toggle('show');
        }

        // Close dropdown when clicking outside
        window.addEventListener('click', function(e) {
            if (!e.target.closest('.profile-dropdown')) {
                document.getElementById('profile-dropdown').classList.remove('show');
            }
        });

        // Toggle comments section
        function toggleComments(postId) {
            const commentsSection = document.getElementById('comments-' + postId);
            const isShowing = commentsSection.classList.contains('show');
            
            // Hide all other comments sections
            document.querySelectorAll('.comments-section').forEach(section => {
                section.classList.remove('show');
            });
            
            // Toggle current section
            if (!isShowing) {
                commentsSection.classList.add('show');
                // Scroll to comments section smoothly
                setTimeout(() => {
                    commentsSection.scrollIntoView({ 
                        behavior: 'smooth', 
                        block: 'nearest' 
                    });
                }, 100);
            }
        }

        // Like post functionality
        function likePost(postId) {
            const button = document.querySelector(`.like-btn[data-post-id="${postId}"]`);
            if (!button) return;

            const formData = new FormData();
            formData.append('post_id', postId);

            fetch('api/like_post.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const likeCount = button.querySelector('.like-count');
                    const likeText = button.querySelector('.like-text');
                    
                    likeCount.textContent = data.like_count;
                    likeText.textContent = data.liked ? 'Liked' : 'Like';
                    button.classList.toggle('active', data.liked);
                } else {
                    alert(data.message || 'An error occurred.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while liking the post.');
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.like-btn').forEach(button => {
                button.addEventListener('click', function() {
                    const postId = this.dataset.postId;
                    likePost(postId);
                });
            });
        });

        // Share post functionality
        function sharePost(postId) {
            if (navigator.share) {
                navigator.share({
                    title: 'Check out this FoodFusion community post!',
                    url: window.location.href + '#post-' + postId
                });
            } else {
                // Fallback - copy to clipboard
                const url = window.location.href + '#post-' + postId;
                navigator.clipboard.writeText(url).then(() => {
                    alert('Post link copied to clipboard!');
                });
            }
        }

        // Auto-expand textarea
        document.addEventListener('DOMContentLoaded', function() {
            const textareas = document.querySelectorAll('textarea');
            textareas.forEach(textarea => {
                textarea.addEventListener('input', function() {
                    this.style.height = 'auto';
                    this.style.height = this.scrollHeight + 'px';
                });
            });
        });

        // Character count for post creation
        document.addEventListener('DOMContentLoaded', function() {
            const postContent = document.getElementById('post_content');
            if (postContent) {
                const maxLength = 1000;
                const counterDiv = document.createElement('div');
                counterDiv.style.cssText = 'text-align: right; font-size: 0.8rem; color: var(--secondary-text); margin-top: 0.5rem;';
                postContent.parentNode.appendChild(counterDiv);
                
                function updateCounter() {
                    const remaining = maxLength - postContent.value.length;
                    counterDiv.textContent = remaining + ' characters remaining';
                    counterDiv.style.color = remaining < 50 ? 'var(--error-color)' : 'var(--secondary-text)';
                }
                
                postContent.addEventListener('input', updateCounter);
                postContent.setAttribute('maxlength', maxLength);
                updateCounter();
            }
        });

        // Search posts functionality
        function searchPosts() {
            const searchTerm = document.getElementById('post-search').value.toLowerCase();
            const posts = document.querySelectorAll('.post-card');
            
            posts.forEach(post => {
                const title = post.querySelector('.post-title').textContent.toLowerCase();
                const content = post.querySelector('.post-content').textContent.toLowerCase();
                
                if (title.includes(searchTerm) || content.includes(searchTerm)) {
                    post.style.display = 'block';
                } else {
                    post.style.display = 'none';
                }
            });
        }

        // Load more posts (AJAX placeholder)
        function loadMorePosts() {
            const button = event.target;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
            button.disabled = true;
            
            // Simulate loading delay
            setTimeout(() => {
                button.innerHTML = '<i class="fas fa-plus"></i> Load More Posts';
                button.disabled = false;
                // In real implementation, this would fetch more posts via AJAX
            }, 1500);
        }

        // Topic tag filtering
        document.addEventListener('DOMContentLoaded', function() {
            const topicTags = document.querySelectorAll('.topic-tag');
            topicTags.forEach(tag => {
                tag.addEventListener('click', function() {
                    const topic = this.textContent.toLowerCase().replace('#', '');
                    const posts = document.querySelectorAll('.post-card');
                    
                    posts.forEach(post => {
                        const content = post.textContent.toLowerCase();
                        if (content.includes(topic)) {
                            post.style.display = 'block';
                            post.style.border = '2px solid var(--accent-color)';
                        } else {
                            post.style.display = 'none';
                        }
                    });
                    
                    // Reset filter after 3 seconds
                    setTimeout(() => {
                        posts.forEach(post => {
                            post.style.display = 'block';
                            post.style.border = 'none';
                        });
                    }, 3000);
                });
            });
        });

        // Smooth navbar background on scroll
        window.addEventListener('scroll', function() {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 100) {
                navbar.style.background = 'rgba(255, 255, 255, 0.95)';
                navbar.style.backdropFilter = 'blur(10px)';
            } else {
                navbar.style.background = 'var(--primary-bg)';
                navbar.style.backdropFilter = 'none';
            }
        });

        // Auto-hide success/error messages
        document.addEventListener('DOMContentLoaded', function() {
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
        });

        // Form validation enhancement
        document.addEventListener('DOMContentLoaded', function() {
            const createPostForm = document.querySelector('form[method="POST"]');
            if (createPostForm) {
                createPostForm.addEventListener('submit', function(e) {
                    const title = document.getElementById('post_title').value.trim();
                    const content = document.getElementById('post_content').value.trim();
                    
                    if (title.length < 5) {
                        e.preventDefault();
                        alert('Post title should be at least 5 characters long.');
                        return;
                    }
                    
                    if (content.length < 10) {
                        e.preventDefault();
                        alert('Post content should be at least 10 characters long.');
                        return;
                    }
                });
            }
        });

        // Real-time typing indicator (visual enhancement)
        document.addEventListener('DOMContentLoaded', function() {
            const textareas = document.querySelectorAll('.comment-input');
            textareas.forEach(textarea => {
                let typingTimer;
                
                textarea.addEventListener('input', function() {
                    this.style.borderColor = 'var(--accent-color)';
                    
                    clearTimeout(typingTimer);
                    typingTimer = setTimeout(() => {
                        this.style.borderColor = 'var(--divider-color)';
                    }, 1000);
                });
            });
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl/Cmd + Enter to submit forms
            if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
                const activeElement = document.activeElement;
                if (activeElement.tagName === 'TEXTAREA') {
                    const form = activeElement.closest('form');
                    if (form) {
                        form.submit();
                    }
                }
            }
        });

        // Initialize page
        document.addEventListener('DOMContentLoaded', function() {
            // Add fade-in animation to posts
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
            
            // Dynamic year in footer
            const currentYear = new Date().getFullYear();
            const copyrightText = document.querySelector('footer p');
            if (copyrightText) {
                copyrightText.innerHTML = copyrightText.innerHTML.replace('2024', currentYear);
            }
        });
    </script>
</body>
</html>