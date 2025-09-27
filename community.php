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
        $stmt = $pdo->prepare("INSERT INTO Community_Posts (user_id, title, content, is_published) VALUES (?, ?, ?, TRUE)");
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
    // Pagination and search/sort
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = 10;
    $offset = ($page - 1) * $limit;
    $q = trim($_GET['q'] ?? '');
    $sort = $_GET['sort'] ?? 'newest'; // newest | most_commented

    $whereSql = "WHERE cp.is_published = TRUE";
    $params = [];
    if ($q !== '') {
        $whereSql .= " AND (cp.title LIKE ? OR cp.content LIKE ?)";
        $like = "%$q%";
        $params[] = $like;
        $params[] = $like;
    }

    // Sorting
    if ($sort === 'most_commented') {
        $orderSql = "ORDER BY (SELECT COUNT(*) FROM Comments c WHERE c.post_id = cp.post_id) DESC, cp.created_at DESC";
    } else {
        $orderSql = "ORDER BY cp.created_at DESC";
    }
 
    $posts_query = "
        SELECT 
            cp.post_id,
            cp.title,
            cp.content,
            cp.created_at,
            cp.image_url,
            u.first_name,
            u.last_name,
            (SELECT COUNT(*) FROM Comments c WHERE c.post_id = cp.post_id) as comment_count
        FROM Community_Posts cp
        JOIN Users u ON cp.user_id = u.user_id
        $whereSql
        $orderSql
        LIMIT $limit OFFSET $offset
    ";
    $posts_stmt = $pdo->prepare($posts_query);
    $posts_stmt->execute($params);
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
    <link rel="stylesheet" href="assets/css/jevelin-theme.css">
    <link rel="stylesheet" href="assets/css/header.css">
    <style>
        /* Additional Community-specific styles */
        body {
            padding-top: 80px;
        }

        /* Community Header */
        .community-header {
            background: var(--gradient-soft);
            padding: var(--spacing-3xl) 0;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .community-header::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url("data:image/svg+xml,%3Csvg width="60" height="60" viewBox="0 0 60 60" xmlns="http://www.w3.org/2000/svg"%3E%3Cg fill="none" fill-rule="evenodd"%3E%3Cg fill="%236C5CE7" fill-opacity="0.03"%3E%3Ccircle cx="30" cy="30" r="2"/%3E%3C/g%3E%3C/g%3E%3C/svg%3E") repeat;
            z-index: 0;
        }

        .community-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 var(--spacing-xl);
            position: relative;
            z-index: 1;
        }

        .community-header h1 {
            font-family: var(--font-heading);
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: var(--spacing-lg);
            background: var(--gradient-accent);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .community-header p {
            font-size: 1.2rem;
            color: var(--secondary-text);
            max-width: 600px;
            margin: 0 auto var(--spacing-xl);
        }

        /* Search and Filter Bar */
        .search-filter-bar {
            display: flex;
            gap: var(--spacing-md);
            justify-content: center;
            flex-wrap: wrap;
            margin-top: var(--spacing-xl);
        }

        .search-input {
            min-width: 300px;
            padding: var(--spacing-md) var(--spacing-lg);
            border: 2px solid var(--divider-color);
            border-radius: var(--border-radius-lg);
            font-size: 1rem;
            background: var(--white);
            transition: var(--transition);
        }

        .search-input:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(108, 92, 231, 0.1);
        }

        .filter-select {
            padding: var(--spacing-md) var(--spacing-lg);
            border: 2px solid var(--divider-color);
            border-radius: var(--border-radius-lg);
            background: var(--white);
            font-size: 1rem;
            cursor: pointer;
            transition: var(--transition);
        }

        .filter-select:focus {
            outline: none;
            border-color: var(--accent-color);
        }

        /* Main Layout */
        .community-main {
            padding: var(--spacing-3xl) 0;
        }

        .community-layout {
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: var(--spacing-3xl);
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 var(--spacing-xl);
        }

        .posts-section {
            flex: 1;
        }

        .sidebar {
            background: var(--white);
            border-radius: var(--border-radius-xl);
            padding: var(--spacing-xl);
            box-shadow: var(--card-shadow);
            height: fit-content;
            position: sticky;
            top: 100px;
            border: 1px solid var(--divider-color);
        }

        /* Create Post Card */
        .create-post-card {
            background: var(--white);
            border-radius: var(--border-radius-xl);
            padding: var(--spacing-xl);
            box-shadow: var(--card-shadow);
            margin-bottom: var(--spacing-xl);
            border: 1px solid var(--divider-color);
            transition: var(--transition);
        }

        .create-post-card:hover {
            box-shadow: var(--card-shadow-hover);
        }

        .create-post-header {
            display: flex;
            align-items: center;
            gap: var(--spacing-lg);
            margin-bottom: var(--spacing-xl);
        }

        .create-post-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: var(--gradient-accent);
            color: var(--white);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 1.2rem;
            box-shadow: 0 4px 15px rgba(108, 92, 231, 0.3);
        }

        /* Post Cards */
        .post-card {
            background: var(--white);
            border-radius: var(--border-radius-xl);
            padding: var(--spacing-xl);
            box-shadow: var(--card-shadow);
            margin-bottom: var(--spacing-xl);
            transition: var(--transition);
            border: 1px solid var(--divider-color);
            animation: fadeInUp 0.6s ease-out;
        }

        .post-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--card-shadow-hover);
        }

        .post-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: var(--spacing-lg);
        }

        .post-author-info {
            display: flex;
            align-items: center;
            gap: var(--spacing-lg);
        }

        .post-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: var(--gradient-accent);
            color: var(--white);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 1.1rem;
            box-shadow: 0 4px 15px rgba(108, 92, 231, 0.3);
        }

        .author-details h4 {
            font-weight: 600;
            margin-bottom: var(--spacing-xs);
            color: var(--primary-text);
        }

        .post-time {
            color: var(--secondary-text);
            font-size: 0.9rem;
        }

        .post-title {
            font-family: var(--font-heading);
            font-size: 1.4rem;
            font-weight: 600;
            margin-bottom: var(--spacing-lg);
            color: var(--primary-text);
            line-height: 1.3;
        }

        .post-content {
            color: var(--secondary-text);
            line-height: 1.7;
            margin-bottom: var(--spacing-xl);
        }

        .post-actions {
            display: flex;
            align-items: center;
            gap: var(--spacing-xl);
            padding-top: var(--spacing-lg);
            border-top: 1px solid var(--divider-color);
        }

        .action-btn {
            background: none;
            border: none;
            color: var(--secondary-text);
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: var(--spacing-sm);
            font-size: 0.9rem;
            transition: var(--transition);
            padding: var(--spacing-sm) 0;
            border-radius: var(--border-radius);
        }

        .action-btn:hover {
            color: var(--accent-color);
            background: var(--hover-bg);
        }

        .action-btn.active {
            color: var(--accent-color);
        }

        /* Comments Section */
        .comments-section {
            margin-top: var(--spacing-xl);
            padding-top: var(--spacing-xl);
            border-top: 1px solid var(--divider-color);
            display: none;
        }

        .comments-section.show {
            display: block;
            animation: fadeIn 0.4s ease-out;
        }

        .comment-form {
            margin-bottom: var(--spacing-xl);
        }

        .comment-input {
            width: 100%;
            padding: var(--spacing-md);
            border: 2px solid var(--divider-color);
            border-radius: var(--border-radius-lg);
            resize: vertical;
            min-height: 100px;
            margin-bottom: var(--spacing-md);
            font-family: var(--font-primary);
            transition: var(--transition);
        }

        .comment-input:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(108, 92, 231, 0.1);
        }

        .comment-item {
            background: var(--light-gray);
            border-radius: var(--border-radius-lg);
            padding: var(--spacing-lg);
            margin-bottom: var(--spacing-lg);
            border: 1px solid var(--divider-color);
        }

        .comment-header {
            display: flex;
            align-items: center;
            gap: var(--spacing-md);
            margin-bottom: var(--spacing-sm);
        }

        .comment-avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: var(--gradient-accent);
            color: var(--white);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .comment-author {
            font-weight: 600;
            font-size: 0.95rem;
            color: var(--primary-text);
        }

        .comment-time {
            color: var(--secondary-text);
            font-size: 0.85rem;
        }

        .comment-text {
            color: var(--primary-text);
            font-size: 0.95rem;
            line-height: 1.6;
        }

        /* Sidebar Styles */
        .sidebar h3 {
            font-family: var(--font-heading);
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: var(--spacing-lg);
            color: var(--primary-text);
            display: flex;
            align-items: center;
            gap: var(--spacing-sm);
        }

        .community-stats {
            margin-bottom: var(--spacing-xl);
        }

        .stat-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: var(--spacing-md) 0;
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
            font-size: 1.1rem;
        }

        .trending-topics {
            margin-bottom: var(--spacing-xl);
        }

        .topic-tag {
            display: inline-block;
            background: var(--light-gray);
            color: var(--secondary-text);
            padding: var(--spacing-sm) var(--spacing-md);
            border-radius: var(--border-radius-xl);
            font-size: 0.8rem;
            margin: var(--spacing-xs);
            transition: var(--transition);
            cursor: pointer;
            border: 1px solid var(--divider-color);
        }

        .topic-tag:hover {
            background: var(--accent-color);
            color: var(--white);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(108, 92, 231, 0.3);
        }

        /* Login Prompt */
        .login-prompt {
            background: var(--gradient-accent);
            color: var(--white);
            padding: var(--spacing-3xl);
            border-radius: var(--border-radius-xl);
            text-align: center;
            margin-bottom: var(--spacing-xl);
            position: relative;
            overflow: hidden;
        }

        .login-prompt::before {
            content: "";
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: pulse 4s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 0.5; }
            50% { transform: scale(1.1); opacity: 0.8; }
        }

        .login-prompt h2 {
            font-family: var(--font-heading);
            font-size: 2rem;
            margin-bottom: var(--spacing-lg);
            position: relative;
            z-index: 1;
        }

        .login-prompt p {
            margin-bottom: var(--spacing-xl);
            opacity: 0.9;
            position: relative;
            z-index: 1;
        }

        .login-prompt .btn {
            background: var(--white);
            color: var(--accent-color);
            font-weight: 600;
            position: relative;
            z-index: 1;
        }

        .login-prompt .btn:hover {
            background: var(--light-gray);
            transform: translateY(-2px);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: var(--spacing-3xl);
            color: var(--secondary-text);
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: var(--spacing-lg);
            color: var(--divider-color);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .community-layout {
                grid-template-columns: 1fr;
                gap: var(--spacing-xl);
            }

            .sidebar {
                order: -1;
                position: static;
            }

            .community-header h1 {
                font-size: 2.5rem;
            }

            .post-header {
                flex-direction: column;
                align-items: flex-start;
                gap: var(--spacing-lg);
            }

            .post-actions {
                flex-wrap: wrap;
            }

            .search-filter-bar {
                flex-direction: column;
                align-items: center;
            }

            .search-input {
                min-width: 100%;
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
            <!-- Search and sort -->
            <form method="get" action="community.php" style="margin-top: 1rem; display: flex; gap: 0.75rem; justify-content: center;">
                <input type="text" name="q" value="<?php echo htmlspecialchars($q ?? ''); ?>" class="form-input" placeholder="Search posts..." style="max-width: 400px;">
                <select name="sort" class="form-input" style="max-width: 200px;">
                    <option value="newest" <?php echo (($sort ?? 'newest') === 'newest') ? 'selected' : ''; ?>>Newest</option>
                    <option value="most_commented" <?php echo (($sort ?? '') === 'most_commented') ? 'selected' : ''; ?>>Most Commented</option>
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
                        <a class="btn btn-outline" href="community.php?page=<?php echo $page + 1; ?>&q=<?php echo urlencode($q ?? ''); ?>&sort=<?php echo urlencode($sort ?? 'newest'); ?>">
                            <i class="fas fa-plus"></i> Load More Posts
                        </a>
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

        // (Likes removed to align with normalized schema)

        document.addEventListener('DOMContentLoaded', function() {
            // Auto-expand textarea
            const textareas = document.querySelectorAll('textarea');
            textareas.forEach(textarea => {
                textarea.addEventListener('input', function() {
                    this.style.height = 'auto';
                    this.style.height = this.scrollHeight + 'px';
                });
            });

            // Character count for post creation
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
        // (Likes removed to align with normalized schema)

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