<?php
require_once 'includes/session.php'; // starts session + security
require_once 'includes/db_connect.php';
date_default_timezone_set('Asia/Yangon');

$pdo = getDB();

$user = getCurrentUser();
$user_logged_in = isLoggedIn();

// One-time welcome
$show_welcome = $_SESSION['show_welcome'] ?? false;
if ($show_welcome) {
    unset($_SESSION['show_welcome']);
}

// Helpers
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function excerpt($text, $len = 160) {
    $t = trim(strip_tags((string)$text));
    return mb_strlen($t) > $len ? mb_substr($t, 0, $len) . '…' : $t;
}
function time_ago($ts) {
    $dt = new DateTime(is_numeric($ts) ? '@'.$ts : $ts);
    $diff = (new DateTime())->getTimestamp() - $dt->getTimestamp();
    if ($diff < 60) return $diff . 's ago';
    if ($diff < 3600) return floor($diff/60) . 'm ago';
    if ($diff < 86400) return floor($diff/3600) . 'h ago';
    if ($diff < 7*86400) return floor($diff/86400) . 'd ago';
    return $dt->format('M j, Y');
}
function total_minutes($prep, $cook) {
    $p = (int)$prep; $c = (int)$cook;
    return max(0, $p + $c);
}

// Fetch dynamic content
try {
    // Featured recipes (latest)
    $stmt = $pdo->query("
        SELECT *
        FROM Recipe_Summary
        ORDER BY created_at DESC
        LIMIT 6
    ");
    $featuredRecipes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Upcoming events
    $stmt = $pdo->prepare("
        SELECT e.event_id, e.title, e.description, e.full_description, 
            e.event_date, e.start_time, e.end_time, e.location, 
            e.image_url, e.price, u.first_name, u.last_name
        FROM Events e
        LEFT JOIN Users u ON e.user_id = u.user_id
        WHERE e.event_date >= CURDATE() AND e.is_active = TRUE
        ORDER BY e.event_date ASC
        LIMIT 6
    ");
    $stmt->execute();
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Community highlights (latest with comments count)
    $stmt = $pdo->query("
        SELECT p.post_id, p.title, p.content, p.created_at,
               u.first_name, u.last_name,
               COUNT(c.comment_id) AS comments_count
        FROM Community_Posts p
        JOIN Users u ON u.user_id = p.user_id
        LEFT JOIN Comments c ON c.post_id = p.post_id
        GROUP BY p.post_id
        ORDER BY p.created_at DESC
        LIMIT 6
    ");
    $communityPosts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Stats for fun counters
    $stats = [];
    foreach (['Users','Recipes','Community_Posts','Comments'] as $tbl) {
        $stats[$tbl] = (int)$pdo->query("SELECT COUNT(*) FROM {$tbl}")->fetchColumn();
    }
} catch (Exception $e) {
    // In production, log this
    $featuredRecipes = $featuredRecipes ?? [];
    $events = $events ?? [];
    $communityPosts = $communityPosts ?? [];
    $stats = $stats ?? ['Users'=>0,'Recipes'=>0,'Community_Posts'=>0,'Comments'=>0];
}
// Fetch culinary trends data
try {
    // 1. Trending Recipes (most viewed in last 7 days)
    $stmt = $pdo->query("
        SELECT 
            r.recipe_id,
            r.title,
            r.slug,
            r.description,
            r.image_url,
            r.view_count,
            ct.cuisine_name,
            r.created_at,
            CONCAT(u.first_name, ' ', u.last_name) as author_name,
            (SELECT COUNT(*) FROM Recipe_Ratings WHERE recipe_id = r.recipe_id 
             AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) as recent_ratings,
            (SELECT COUNT(*) FROM Recipe_Favorites WHERE recipe_id = r.recipe_id 
             AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) as recent_favorites
        FROM Recipes r
        LEFT JOIN Users u ON r.user_id = u.user_id
        LEFT JOIN Cuisine_Types ct ON r.cuisine_id = ct.cuisine_id
        WHERE r.is_published = TRUE
        AND r.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        ORDER BY (r.view_count * 0.4 + 
                 (SELECT COUNT(*) FROM Recipe_Ratings WHERE recipe_id = r.recipe_id 
                  AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) * 0.3 +
                 (SELECT COUNT(*) FROM Recipe_Favorites WHERE recipe_id = r.recipe_id 
                  AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) * 0.3) DESC
        LIMIT 3
    ");
    $trendingRecipes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 2. Popular Cuisines (based on recent recipes and engagement)
    $stmt = $pdo->query("
        SELECT 
            ct.cuisine_name,
            ct.cuisine_id,
            COUNT(DISTINCT r.recipe_id) as recipe_count,
            AVG(r.view_count) as avg_views,
            COUNT(DISTINCT rr.rating_id) as total_ratings
        FROM Cuisine_Types ct
        INNER JOIN Recipes r ON ct.cuisine_id = r.cuisine_id
        LEFT JOIN Recipe_Ratings rr ON r.recipe_id = rr.recipe_id
        WHERE r.is_published = TRUE
        AND r.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY ct.cuisine_id, ct.cuisine_name
        ORDER BY (COUNT(DISTINCT r.recipe_id) * 0.5 + AVG(r.view_count) * 0.3 + COUNT(DISTINCT rr.rating_id) * 0.2) DESC
        LIMIT 5
    ");
    $popularCuisines = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 3. Most Used Ingredients This Month
    $stmt = $pdo->query("
        SELECT 
            i.ingredient_name,
            i.category,
            COUNT(DISTINCT ri.recipe_id) as usage_count,
            COUNT(DISTINCT r.user_id) as chef_count
        FROM Ingredients i
        INNER JOIN Recipe_Ingredients ri ON i.ingredient_id = ri.ingredient_id
        INNER JOIN Recipes r ON ri.recipe_id = r.recipe_id
        WHERE r.is_published = TRUE
        AND r.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY i.ingredient_id, i.ingredient_name, i.category
        ORDER BY usage_count DESC
        LIMIT 8
    ");
    $trendingIngredients = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 4. Rising Stars (new recipes gaining traction quickly)
    $stmt = $pdo->query("
        SELECT 
            r.recipe_id,
            r.title,
            r.slug,
            r.image_url,
            r.difficulty,
            CONCAT(u.first_name, ' ', u.last_name) as author_name,
            DATEDIFF(NOW(), r.created_at) as days_old,
            r.view_count,
            (r.view_count / GREATEST(DATEDIFF(NOW(), r.created_at), 1)) as daily_avg_views
        FROM Recipes r
        LEFT JOIN Users u ON r.user_id = u.user_id
        WHERE r.is_published = TRUE
        AND r.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        AND r.view_count > 3
        ORDER BY daily_avg_views DESC
        LIMIT 4
    ");
    $risingStars = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 5. Seasonal Trends (simplified - you can enhance with actual seasonal logic)
    $currentMonth = date('n');
    $season = '';
    if ($currentMonth >= 3 && $currentMonth <= 5) {
        $season = 'Spring';
        $seasonalKeywords = ['fresh', 'salad', 'light', 'green', 'herb'];
    } elseif ($currentMonth >= 6 && $currentMonth <= 8) {
        $season = 'Summer';
        $seasonalKeywords = ['grill', 'bbq', 'cold', 'fresh', 'fruit'];
    } elseif ($currentMonth >= 9 && $currentMonth <= 11) {
        $season = 'Autumn';
        $seasonalKeywords = ['pumpkin', 'soup', 'warm', 'comfort', 'spice'];
    } else {
        $season = 'Winter';
        $seasonalKeywords = ['hearty', 'soup', 'stew', 'warm', 'comfort'];
    }

} catch (Exception $e) {
    $trendingRecipes = [];
    $popularCuisines = [];
    $trendingIngredients = [];
    $risingStars = [];
}

// For JS to know login state (do not expose sensitive info)
$isLoggedInFlag = $user_logged_in ? 'true' : 'false';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FoodFusion - Discover Culinary Excellence</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <!-- Font Awesome Free 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/header.css">
    <link rel="stylesheet" href="assets/css/event-styles.css">
    <style>
        :root {
            --primary: #1C1C1C;
            --secondary: #2d2d2d;
            --light: #f5f6fa;
            --dark: #1a1d29;
            --gray: #6b7280;
            --accent: #6C5CE7;
            --accent-light: #A29BFE;
            --card-radius: 15px;
            --transition: all 0.3s ease;
            --success-color: #55da5cff; 
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Inter', sans-serif; 
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: var(--light); 
            line-height: 1.6;
            overflow-x: hidden;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .btn { 
            padding: 12px 28px; 
            border-radius: 50px; 
            font-weight: 600; 
            text-decoration: none; 
            transition: var(--transition); 
            cursor: pointer; 
            display: inline-block; 
            text-align: center; 
            border: none;
            font-size: 1.1rem;
        }
        .btn-primary { 
            background-color: rgba(108, 92, 231, 0.8);
            backdrop-filter: blur(1px);
            color: var(--light);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .btn-primary:hover { 
            background-color: rgba(108, 92, 231, 0.9);
            backdrop-filter: blur(10px);
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.4);
        }
        .btn-outline { 
            background: transparent; 
            color: var(--light); 
            border: 2px solid var(--light); 
        }
        .btn-outline:hover { 
            background-color: var(--light); 
            color: var(--dark); 
            transform: translateY(-3px);
        }

        /* Alerts */
        .welcome-alert { 
            background: linear-gradient(135deg, var(--success-color), #48BB78); 
            color: white; 
            padding: 1rem; 
            text-align: center; 
            position: fixed; 
            top: 80px; 
            left: 50%; 
            transform: translateX(-50%); 
            border-radius: 8px; 
            box-shadow: 0 4px 20px rgba(0,0,0,0.1); 
            z-index: 1002; 
            max-width: 500px; 
            width: 90%; 
        }
        .welcome-alert .close-btn { 
            position: absolute; 
            top: 0.5rem; 
            right: 0.75rem; 
            background: none; 
            border: none; 
            color: white; 
            font-size: 1.2rem; 
            cursor: pointer; 
            opacity: 0.8; 
        }

        /* Hero */
        .hero { 
            padding: 150px 0 40px; 
            text-align: center;  
            background: 
                linear-gradient(rgba(0,0,0,0.7), rgba(0,0,0,0.7)), 
                url('https://images.unsplash.com/photo-1543353071-087092ec393a?q=80&w=2070&auto=format&fit=crop') no-repeat center center;
            background-size: cover; 
            background-attachment: fixed;
            position: relative;
            overflow: hidden;
        }
        .hero-container { 
            max-width: 1200px; 
            margin: 0 auto; 
            padding: 0 2rem; 
            position: relative;
            z-index: 2;
        }
        .hero h1 { 
            font-family: 'Poppins', sans-serif; 
            font-size: 3.2rem; 
            font-weight: 700; 
            margin-bottom: 1rem; 
            text-shadow: 0 2px 8px rgba(0,0,0,0.5);
        }
        .hero p { 
            font-size: 1.35rem; 
            color: rgba(255, 255, 255, 0.8); 
            margin-bottom: 1.5rem; 
            max-width: 700px; 
            margin-left: auto; 
            margin-right: auto; 
            text-shadow: 0 1px 3px rgba(0,0,0,0.5);
        }
        .hero-cta { 
            display: flex; 
            gap: 1rem; 
            justify-content: center; 
            margin-bottom: 2rem; 
        }

        /* Search + suggestions */
        .search-container { 
            max-width: 540px; 
            margin: 0 auto; 
            position: relative; 
        }
        .search-bar { 
            width: 100%; 
            padding: 1rem 1.5rem 1rem 3rem; 
            border: 2px solid rgba(255, 255, 255, 0.2); 
            border-radius: 50px; 
            font-size: 1rem; 
            transition: var(--transition); 
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            color: var(--light);
        }
        .search-bar:focus { 
            outline: none; 
            border-color: var(--accent); 
            background: rgba(255, 255, 255, 0.15);
        }
        .search-bar::placeholder {
            color: rgba(255, 255, 255, 0.7);
        }
        .search-icon { 
            position: absolute; 
            left: 1.2rem; 
            top: 50%; 
            transform: translateY(-50%); 
            color: rgba(255, 255, 255, 0.7); 
        }
        .suggestions { 
            position: absolute; 
            top: 100%; 
            left: 0; 
            right: 0; 
            background: rgba(28, 28, 28, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1); 
            border-radius: 12px; 
            margin-top: 8px; 
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.3); 
            display: none; 
            overflow: hidden; 
            z-index: 1100; 
        }
        .suggestion-item { 
            padding: 0.75rem 1rem; 
            cursor: pointer; 
            color: var(--light);
            transition: var(--transition);
        }
        .suggestion-item:hover, .suggestion-item.active { 
            background: rgba(255, 255, 255, 0.1); 
        }

        /* Sections */
        .section-container { 
            max-width: 1200px; 
            margin: 0 auto; 
            padding: 80px 0;
        }
        .section-header { 
            text-align: center; 
            margin-bottom: 3rem; 
        }
        .section-header h2 { 
            font-family: 'Poppins', sans-serif; 
            font-size: 2.5rem; 
            font-weight: 700; 
            margin-bottom: 1rem; 
            position: relative;
            display: inline-block;
        }
        .section-header h2::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 4px;
            background: var(--accent);
            border-radius: 2px;
        }
        .section-header p { 
            color: rgba(255, 255, 255, 0.7); 
            font-size: 1.1rem;
        }

        /* Recipe grid */
        .recipe-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); 
            gap: 1.5rem; 
        }
        .recipe-card { 
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: var(--card-radius); 
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
            overflow: hidden; 
            transition: var(--transition); 
            cursor: pointer; 
            display: flex; 
            flex-direction: column; 
        }
        .recipe-card:hover { 
            transform: translateY(-10px); 
            box-shadow: 0 15px 30px rgba(0,0,0,0.2);
        }
        .recipe-image { 
            width: 100%; 
            height: 200px; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            position: relative; 
            overflow: hidden;
        }
        .recipe-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: var(--transition);
        }
        .recipe-card:hover .recipe-image img {
            transform: scale(1.05);
        }
        .recipe-content { 
            padding: 1.5rem; 
            flex: 1; 
            display: flex; 
            flex-direction: column; 
        }
        .recipe-title { 
            font-family: 'Poppins', sans-serif; 
            font-size: 1.3rem; 
            font-weight: 600; 
            margin-bottom: 0.5rem; 
            color: var(--light);
        }
        .recipe-description { 
            color: rgba(255, 255, 255, 0.8); 
            font-size: 0.95rem; 
            margin-bottom: 1rem; 
            flex-grow: 1;
        }
        .recipe-tags { 
            display: flex; 
            gap: 0.5rem; 
            margin-top: auto; 
            flex-wrap: wrap; 
        }
        .tag { 
            background: rgba(255, 255, 255, 0.1); 
            color: rgba(255, 255, 255, 0.9); 
            padding: 0.35rem 0.75rem; 
            border-radius: 16px; 
            font-size: 0.8rem; 
            font-weight: 500; 
        }
        .tag.difficulty { 
            background: var(--accent); 
            color: white; 
        }
        .call-to-action-card {
            background: rgba(255, 255, 255, 0.05);
            border: 2px dashed rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: var(--transition);
        }
        .call-to-action-card:hover {
            border-color: var(--accent);
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.2);
        }

        /* Stats Section */
        .stats { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); 
            gap: 1.5rem; 
            margin-top: 3rem;
        }
        .stat { 
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: var(--card-radius); 
            padding: 1.5rem; 
            text-align: center; 
            transition: var(--transition);
        }
        .stat:hover {
            transform: translateY(-5px);
        }
        .stat .num { 
            font-size: 2.5rem; 
            font-weight: 700; 
            color: var(--accent);
            margin-bottom: 0.5rem;
        }
        .stat .label { 
            color: rgba(255, 255, 255, 0.8); 
            font-size: 0.9rem; 
        }
        /* Culinary Trends Section */
        .trends-section {
            padding: 80px 0;
            background: linear-gradient(135deg, rgba(108, 92, 231, 0.05) 0%, rgba(162, 155, 254, 0.05) 100%);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            margin: 40px 0;
            position: relative;
            overflow: hidden;
        }

        .trends-section::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, rgba(108, 92, 231, 0.1) 0%, transparent 70%);
            animation: float 20s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translate(0, 0) rotate(0deg); }
            33% { transform: translate(-30px, -30px) rotate(120deg); }
            66% { transform: translate(30px, -30px) rotate(240deg); }
        }

        .trends-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-top: 3rem;
        }

        .trend-card {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: var(--card-radius);
            padding: 2rem;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .trend-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.2);
            border-color: var(--accent);
        }

        .trend-card-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .trend-icon {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-light) 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
        }

        .trend-card h3 {
            font-family: 'Poppins', sans-serif;
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--light);
            margin: 0;
        }

        .trending-items {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .trending-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.75rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 10px;
            transition: var(--transition);
            cursor: pointer;
            text-decoration: none;
            color: inherit;
        }

        .trending-item:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateX(5px);
        }

        .trending-item-image {
            width: 60px;
            height: 60px;
            border-radius: 8px;
            object-fit: cover;
            background: rgba(255, 255, 255, 0.1);
        }

        .trending-item-info {
            flex: 1;
        }

        .trending-item-title {
            font-weight: 600;
            color: var(--light);
            margin-bottom: 0.25rem;
        }

        .trending-item-meta {
            color: rgba(255, 255, 255, 0.6);
            font-size: 0.85rem;
        }

        .trend-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: var(--accent);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .cuisine-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .cuisine-pill {
            padding: 0.5rem 1rem;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            color: var(--light);
            font-size: 0.9rem;
            transition: var(--transition);
            cursor: pointer;
            text-decoration: none;
        }

        .cuisine-pill:hover {
            background: var(--accent);
            border-color: var(--accent);
            transform: translateY(-2px);
        }

        .cuisine-pill-count {
            background: rgba(255, 255, 255, 0.2);
            padding: 0.1rem 0.4rem;
            border-radius: 10px;
            margin-left: 0.5rem;
            font-size: 0.8rem;
        }

        .ingredients-cloud {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
            margin-top: 1rem;
        }

        .ingredient-tag {
            padding: 0.4rem 0.8rem;
            background: linear-gradient(135deg, rgba(108, 92, 231, 0.2), rgba(162, 155, 254, 0.2));
            border: 1px solid rgba(108, 92, 231, 0.3);
            border-radius: 15px;
            color: var(--light);
            font-size: 0.85rem;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .ingredient-tag:hover {
            transform: scale(1.05);
            background: linear-gradient(135deg, rgba(108, 92, 231, 0.3), rgba(162, 155, 254, 0.3));
        }

        .ingredient-tag .count {
            font-weight: 600;
            color: var(--accent-light);
        }

        .rising-stars-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }

        .rising-star-card {
            position: relative;
            height: 120px;
            border-radius: 12px;
            overflow: hidden;
            cursor: pointer;
            transition: var(--transition);
        }

        .rising-star-card:hover {
            transform: scale(1.03);
        }

        .rising-star-bg {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .rising-star-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(to top, rgba(0,0,0,0.8), rgba(0,0,0,0.2));
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            padding: 1rem;
        }

        .rising-star-title {
            color: white;
            font-weight: 600;
            font-size: 0.9rem;
            margin-bottom: 0.25rem;
        }

        .rising-star-meta {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.75rem;
        }

        .fire-icon {
            color: #ff6b6b;
            margin-right: 0.25rem;
        }

        @media (max-width: 992px) {
            .trends-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .rising-stars-grid {
                grid-template-columns: 1fr;
            }
            
            .trending-item {
                padding: 0.5rem;
            }
            
            .trending-item-image {
                width: 50px;
                height: 50px;
            }
        }
        /* Events Showcase - Dark Theme */
        .events-showcase {
            padding: 100px 0;
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            margin: 40px 0;
            position: relative;
            overflow: hidden;
        }

        .events-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 2rem;
        }

        .events-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 3.5rem;
        }

        .header-content h2 {
            font-family: 'Poppins', sans-serif;
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--light);
            margin-bottom: 0.5rem;
            letter-spacing: -0.02em;
        }

        .header-content p {
            color: rgba(255, 255, 255, 0.7);
            font-size: 1.1rem;
        }

        .view-all-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            background: transparent;
            border: 2px solid var(--light);
            border-radius: 50px;
            color: var(--light);
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .view-all-btn:hover {
            background: var(--light);
            color: var(--dark);
            transform: translateX(-4px);
        }

        .view-all-btn i {
            transition: transform 0.3s ease;
        }

        .view-all-btn:hover i {
            transform: translateX(4px);
        }

        /* View Details Button */
        .view-details-btn {
            padding: 10px 20px;
            background: var(--accent);
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.95rem;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .view-details-btn:hover {
            background: var(--accent-light);
            transform: translateY(-2px);
        }

        /* Event Cards - Dark Theme */
        .events-carousel-container {
            position: relative;
        }

        .carousel-viewport {
            overflow: hidden;
            border-radius: 20px;
            position: relative;
        }

        .carousel-track {
            display: flex;
            transition: transform 1s cubic-bezier(0.23, 0.1235, 0.32, 1);
            gap: 24px;
            padding: 4px;
        }

        .event-card-wrapper {
            flex: 0 0 calc(33.333% - 16px);
            min-width: 0;
        }

        .event-card {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: var(--card-radius);
            overflow: hidden;
            transition: var(--transition);
            display: flex;
            flex-direction: column;
            height: 100%;
        }

        .event-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2);
        }

        .card-visual {
            height: 200px;
            position: relative;
            overflow: hidden;
        }

        .event-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: var(--transition);
        }

        .event-card:hover .event-image {
            transform: scale(1.05);
        }

        .event-pattern {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        .pattern-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.3);
        }

        .event-icon {
            font-size: 3rem;
            color: white;
            z-index: 2;
        }

        .date-badge {
            position: absolute;
            top: 16px;
            left: 16px;
            background: rgba(28, 28, 28, 0.9);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            padding: 10px;
            text-align: center;
            min-width: 60px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
        }

        .month {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--accent);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .day {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--light);
            line-height: 1;
        }

        .event-category-badge {
            position: absolute;
            top: 16px;
            right: 16px;
            background: var(--accent);
            color: white;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .card-content {
            padding: 1.5rem;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .event-title {
            font-family: 'Poppins', sans-serif;
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--light);
            margin-bottom: 10px;
            line-height: 1.3;
        }

        .event-description {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.95rem;
            line-height: 1.6;
            margin-bottom: 20px;
            flex-grow: 1;
        }

        .event-meta {
            display: flex;
            flex-direction: column;
            gap: 12px;
            padding: 16px 0;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 20px;
        }

        .meta-row {
            display: flex;
            align-items: center;
            gap: 10px;
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.9rem;
        }

        .meta-row i {
            color: var(--accent);
            width: 16px;
            text-align: center;
        }

        .card-footer {
            margin-top: auto;
        }

        /* Navigation Buttons */
        .nav-btn {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 48px;
            height: 48px;
            background: rgba(28, 28, 28, 0.8);
            backdrop-filter: blur(10px);
            border: 2px solid rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            z-index: 10;
            color: var(--light);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }

        .nav-btn:hover:not(.disabled) {
            background: var(--accent);
            color: white;
            border-color: var(--accent);
            transform: translateY(-50%) scale(1.1);
        }

        .nav-btn.disabled {
            opacity: 0.3;
            cursor: not-allowed;
        }

        .nav-prev {
            left: -24px;
        }

        .nav-next {
            right: -24px;
        }

        /* Progress Bar */
        .carousel-progress {
            margin-top: 32px;
            height: 4px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 2px;
            overflow: hidden;
        }

        .progress-bar {
            height: 100%;
            background: var(--accent);
            border-radius: 2px;
            transition: width 0.6s cubic-bezier(0.23, 1, 0.32, 1);
            width: 33.333%;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 80px 20px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 20px;
            border: 2px dashed rgba(255, 255, 255, 0.2);
        }

        .empty-icon {
            font-size: 4rem;
            color: rgba(255, 255, 255, 0.3);
            margin-bottom: 24px;
        }

        .empty-state h3 {
            font-family: 'Poppins', sans-serif;
            font-size: 1.5rem;
            color: var(--light);
            margin-bottom: 8px;
        }

        .empty-state p {
            color: rgba(255, 255, 255, 0.7);
            margin-bottom: 24px;
        }

        /* Community Section */
        .community-section { 
            padding: 80px 0; 
        }
        .community-list { 
            display: grid; 
            grid-template-columns: 1fr; 
            gap: 1.5rem; 
        }
        .post-card { 
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: var(--card-radius); 
            padding: 1.5rem; 
            transition: var(--transition); 
        }
        .post-card:hover { 
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.2);
        }
        .post-header { 
            display: flex; 
            align-items: center; 
            gap: 0.75rem; 
            margin-bottom: 1rem; 
        }
        .post-avatar { 
            width: 40px; 
            height: 40px; 
            border-radius: 50%; 
            background: linear-gradient(135deg, var(--accent), var(--accent-light)); 
            color: white; 
            display:flex; 
            align-items:center; 
            justify-content:center; 
            font-weight: 600; 
        }
        .post-title {
            font-family: 'Poppins', sans-serif;
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--light);
            margin-bottom: 0.5rem;
        }
        .post-excerpt {
            color: rgba(255, 255, 255, 0.8);
            line-height: 1.6;
        }
        .post-time {
            color: rgba(255, 255, 255, 0.6);
            font-size: 0.9rem;
        }

        /* Footer */
        footer {
            background-color: var(--primary);
            color: #fff;
            border-radius: 10px;
            margin-top: 50px;
            padding: 30px;
        }

        .social-icons {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-bottom: 20px;
        }

        .social-icons a {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            transition: var(--transition);
            color: white;
            text-decoration: none;
        }

        .social-icons a:hover {
            background: var(--accent);
            transform: translateY(-3px);
        }

        .footer-links {
            display: flex;
            justify-content: center;
            gap: 25px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .footer-links a {
            color: #fff;
            text-decoration: none;
            transition: var(--transition);
        }

        .footer-links a:hover {
            color: var(--accent);
        }

        .copyright {
            font-size: 0.9rem;
            color: rgba(255, 255, 255, 0.7);
            text-align: center;
        }

        /* Cookie banner */
        .cookie-banner { 
            position: fixed; 
            bottom: 0; 
            left: 0; 
            right: 0; 
            background: var(--primary); 
            color: white; 
            padding: 1rem 2rem; 
            z-index: 1001; 
            display: none; 
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }
        .cookie-content { 
            max-width: 1200px; 
            margin: 0 auto; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            gap: 1rem; 
        }

        /* Modal (join) */
        .modal { 
            display: none; 
            position: fixed; 
            top: 0; 
            left: 0; 
            width: 100%; 
            height: 100%; 
            background: rgba(0,0,0,0.7); 
            z-index: 2000; 
            justify-content: center; 
            align-items: center; 
        }
        .modal-content { 
            background: rgba(28, 28, 28, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            padding: 2rem; 
            border-radius: var(--card-radius); 
            max-width: 400px; 
            width: 90%; 
            text-align: center; 
            position: relative; 
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }
        .modal-close { 
            position: absolute; 
            top: 1rem; 
            right: 1rem; 
            background: none; 
            border: none; 
            font-size: 1.5rem; 
            cursor: pointer; 
            color: rgba(255, 255, 255, 0.7); 
            transition: var(--transition);
        }
        .modal-close:hover {
            color: var(--accent);
        }

        /* Event Modal Styles */
        .event-modal-image {
            width: 100%;
            height: 250px;
            object-fit: cover;
            border-radius: 12px;
            margin-bottom: 1.5rem;
        }

        .event-modal-header {
            margin-bottom: 1.5rem;
        }

        .event-modal-title {
            font-family: 'Poppins', sans-serif;
            font-size: 1.8rem;
            font-weight: 600;
            color: var(--light);
            margin-bottom: 0.5rem;
        }

        .event-modal-meta {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
            padding: 1.5rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 12px;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--light);
        }

        .meta-item i {
            color: var(--accent);
            width: 16px;
        }

        .event-modal-description {
            line-height: 1.6;
            color: rgba(255, 255, 255, 0.9);
            margin-bottom: 1.5rem;
        }

        .event-modal-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 2rem;
        }

        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .animate-fade {
            animation: fadeIn 0.8s ease forwards;
        }
        
        .delay-1 { animation-delay: 0.1s; }
        .delay-2 { animation-delay: 0.2s; }
        .delay-3 { animation-delay: 0.3s; }
        .delay-4 { animation-delay: 0.4s; }

        /* Responsive Design */
        @media (max-width: 1200px) {
            .event-card-wrapper {
                flex: 0 0 calc(50% - 12px);
            }
            
            .progress-bar {
                width: 50%;
            }
        }

        @media (max-width: 992px) {
            .hero h1 {
                font-size: 2.8rem;
            }
            
            .section-header h2 {
                font-size: 2.2rem;
            }
            
            .events-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 20px;
            }
        }

        @media (max-width: 768px) {
            .hero {
                padding: 120px 0 40px;
            }
            
            .hero h1 {
                font-size: 2.4rem;
            }
            
            .hero p {
                font-size: 1.1rem;
            }
            
            .hero-cta {
                flex-direction: column;
                align-items: center;
            }
            
            .section-container {
                padding: 60px 0;
            }
            
            .recipe-grid {
                grid-template-columns: 1fr;
            }
            
            .events-showcase {
                padding: 60px 0;
            }
            
            .header-content h2 {
                font-size: 2rem;
            }
            
            .event-card-wrapper {
                flex: 0 0 100%;
            }
            
            .progress-bar {
                width: 100%;
            }
            
            .nav-prev {
                left: 10px;
            }
            
            .nav-next {
                right: 10px;
            }
            
            .card-visual {
                height: 180px;
            }
            
            .event-title {
                font-size: 1.15rem;
            }
            
            .event-meta {
                flex-direction: column;
                gap: 10px;
            }
            
            .footer-links {
                flex-direction: column;
                gap: 15px;
            }
            
            .cookie-content {
                flex-direction: column;
                text-align: center;
            }
        }

        @media (max-width: 576px) {
            .hero h1 {
                font-size: 2rem;
            }
            
            .section-header h2 {
                font-size: 1.8rem;
            }
            
            .stats {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .card-footer {
                flex-direction: column;
                gap: 12px;
            }
            
            .view-details-btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
<?php if ($show_welcome && $user_logged_in): ?>
    <div class="welcome-alert" id="welcome-alert" role="alert" aria-live="polite">
        <button class="close-btn" onclick="document.getElementById('welcome-alert').remove()" aria-label="Close welcome alert">&times;</button>
        <strong>Welcome to FoodFusion, <?php echo h($user['first_name']); ?>!</strong>
        <p>Your account has been created successfully. Start exploring recipes and connecting with fellow food enthusiasts!</p>
    </div>
<?php endif; ?>
<?php require_once 'includes/header.php'; ?>

<!-- Hero -->
<section class="hero" aria-labelledby="hero-title">
    <div class="hero-container">
        <?php if ($user_logged_in): ?>
            <h1 id="hero-title" class="animate-fade">Welcome back, <?php echo h($user['first_name']); ?>!</h1>
            <p class="animate-fade delay-1">Ready to discover new recipes and share your culinary creations with our community?</p>
            <div class="hero-cta animate-fade delay-2">
                <a href="recipes/create.php" class="btn btn-primary">Share Recipe</a>
                <a href="recipes.php" class="btn btn-outline">Browse Recipes</a>
            </div>
        <?php else: ?>
            <h1 id="hero-title" class="animate-fade">Discover Culinary Excellence</h1>
            <p class="animate-fade delay-1">Join our vibrant community of food enthusiasts, share recipes, and explore culinary traditions from around the world.</p>
            <div class="hero-cta animate-fade delay-2">
                <button class="btn btn-primary" onclick="openSignupModal()">Join Community</button>
                <a href="recipes.php" class="btn btn-outline">Explore Recipes</a>
            </div>
        <?php endif; ?>

        <!-- Search with suggestions -->
        <div class="search-container animate-fade delay-3">
            <i class="fas fa-search search-icon" aria-hidden="true"></i>
            <input type="text" class="search-bar" id="search-bar" placeholder="Search recipes, ingredients, cuisines..." aria-label="Search recipes">
            <div class="suggestions" id="suggestions" role="listbox" aria-label="Search suggestions"></div>
        </div>

        <!-- Fun stats -->
        <div class="stats" aria-label="Site statistics">
            <div class="stat animate-fade delay-1">
                <div class="num"><?php echo number_format($stats['Recipes']); ?></div>
                <div class="label">Recipes</div>
            </div>
            <div class="stat animate-fade delay-2">
                <div class="num"><?php echo number_format($stats['Users']); ?></div>
                <div class="label">Foodies</div>
            </div>
            <div class="stat animate-fade delay-3">
                <div class="num"><?php echo number_format($stats['Community_Posts']); ?></div>
                <div class="label">Community Posts</div>
            </div>
            <div class="stat animate-fade delay-4">
                <div class="num"><?php echo number_format($stats['Comments']); ?></div>
                <div class="label">Comments</div>
            </div>
        </div>
    </div>
</section>

<!-- Featured Recipes -->
<section class="section-container" aria-labelledby="featured-title">
    <div class="section-header">
        <h2 id="featured-title">Featured Recipes</h2>
        <p>Discover our most popular and trending recipes from the community</p>
    </div>
    <div class="recipe-grid">
        <?php if (!$featuredRecipes): ?>
            <p style="text-align:center; color: rgba(255, 255, 255, 0.7); grid-column: 1 / -1;">No recipes yet. Be the first to share one!</p>
            <article class="recipe-card call-to-action-card" onclick="location.href='recipes.php'" role="button" tabindex="0" aria-label="View all recipes" style="grid-column: 1 / -1; margin-top: 1rem;">
                <div class="recipe-content" style="text-align: center; justify-content: center; height: 100%;">
                    <h3 class="recipe-title" style="font-size: 1.5rem; margin-bottom: 0.5rem; color: var(--accent);">
                        View All Recipes
                    </h3>
                    <p class="recipe-description" style="margin-bottom: 1rem;">
                        Can't find what you're looking for? Explore our full collection!
                    </p>
                    <div style="font-size: 2.5rem; color: var(--accent);">
                        <i class="fas fa-arrow-right"></i>
                    </div>
                </div>
            </article>
        <?php else: foreach ($featuredRecipes as $r):
            $img = $r['image_url'] ?: 'images/placeholder-recipe.jpg';
            $minutes = total_minutes($r['prep_time'], $r['cook_time']);
            ?>
            <article class="recipe-card animate-fade" onclick="location.href='recipe-detail.php?slug=<?php echo urlencode($r['slug']); ?>'" role="button" tabindex="0" aria-label="<?php echo h($r['title']); ?>">
                <div class="recipe-image">
                    <img src="<?php echo h($img); ?>" alt="<?php echo h($r['title']); ?>" loading="lazy">
                </div>
                <div class="recipe-content">
                    <h3 class="recipe-title"><?php echo h($r['title']); ?></h3>
                    <p class="recipe-description"><?php echo h(excerpt($r['description'],50)); ?></p>
                    <div class="recipe-tags">
                        <?php if (!empty($r['cuisine_name'])): ?><span class="tag"><?php echo h($r['cuisine_name']); ?></span><?php endif; ?>
                        <?php if ($minutes): ?><span class="tag"><?php echo $minutes; ?> mins</span><?php endif; ?>
                        <?php if (!empty($r['difficulty'])): ?><span class="tag difficulty"><?php echo h($r['difficulty']); ?></span><?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
            <article class="recipe-card call-to-action-card animate-fade" onclick="location.href='recipes.php'" role="button" tabindex="0" aria-label="View all recipes">
                <div class="recipe-content" style="text-align: center; justify-content: center; height: 100%;">
                    <h3 class="recipe-title" style="font-size: 1.5rem; margin-bottom: 0.5rem; color: var(--accent);">
                        View All Recipes
                    </h3>
                    <p class="recipe-description" style="margin-bottom: 1rem;">
                        Can't find what you're looking for? Explore our full collection!
                    </p>
                    <div style="font-size: 2.5rem; color: var(--accent);">
                        <i class="fas fa-arrow-right"></i>
                    </div>
                </div>
            </article>
        <?php endif; ?>
    </div>
</section>
<!-- Add this HTML section after the Featured Recipes section in your index.php -->
<section class="trends-section" aria-labelledby="trends-title">
    <div class="section-container">
        <div class="section-header">
            <h2 id="trends-title">Culinary Trends</h2>
            <p>Discover what's hot in the kitchen right now</p>
        </div>

        <div class="trends-grid">
            <!-- Trending Recipes Card -->
            <div class="trend-card animate-fade">
                <div class="trend-badge">Hot</div>
                <div class="trend-card-header">
                    <div class="trend-icon">
                        <i class="fas fa-fire"></i>
                    </div>
                    <h3>Trending Recipes</h3>
                </div>
                <div class="trending-items">
                    <?php if (empty($trendingRecipes)): ?>
                        <p style="color: rgba(255, 255, 255, 0.6);">No trending recipes yet. Be the first to start a trend!</p>
                    <?php else: ?>
                        <?php foreach ($trendingRecipes as $recipe): ?>
                            <a href="recipe-detail.php?slug=<?php echo urlencode($recipe['slug']); ?>" class="trending-item">
                                <?php if ($recipe['image_url']): ?>
                                    <img src="<?php echo h($recipe['image_url']); ?>" alt="<?php echo h($recipe['title']); ?>" class="trending-item-image">
                                <?php else: ?>
                                    <div class="trending-item-image" style="display: flex; align-items: center; justify-content: center;">
                                        <i class="fas fa-utensils" style="color: rgba(255, 255, 255, 0.3);"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="trending-item-info">
                                    <div class="trending-item-title"><?php echo h($recipe['title']); ?></div>
                                                                         <div class="trending-item-meta">
                                                                            <i class="fas fa-eye"></i> <span id="view-count-<?php echo $recipe['recipe_id']; ?>"><?php echo number_format($recipe['view_count']); ?></span> views
                                                                            <?php if ($recipe['recent_favorites'] > 0): ?>
                                                                                • <i class="fas fa-heart" style="color: #ff6b6b;"></i> <?php echo $recipe['recent_favorites']; ?> this week
                                                                            <?php endif; ?>
                                                                        </div>                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Popular Cuisines Card -->
            <div class="trend-card animate-fade delay-1">
                <div class="trend-card-header">
                    <div class="trend-icon">
                        <i class="fas fa-globe-americas"></i>
                    </div>
                    <h3>Popular Cuisines</h3>
                </div>
                <div class="cuisine-pills">
                    <?php if (empty($popularCuisines)): ?>
                        <p style="color: rgba(255, 255, 255, 0.6);">Explore different cuisines by sharing recipes!</p>
                    <?php else: ?>
                        <?php foreach ($popularCuisines as $cuisine): ?>
                            <a href="recipes.php?cuisine=<?php echo urlencode($cuisine['cuisine_id']); ?>" class="cuisine-pill">
                                <?php echo h($cuisine['cuisine_name']); ?>
                                <span class="cuisine-pill-count"><?php echo $cuisine['recipe_count']; ?></span>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Trending Ingredients Card -->
            <div class="trend-card animate-fade delay-2">
                <div class="trend-card-header">
                    <div class="trend-icon">
                        <i class="fas fa-carrot"></i>
                    </div>
                    <h3>Trending Ingredients</h3>
                </div>
                <div class="ingredients-cloud">
                    <?php if (empty($trendingIngredients)): ?>
                        <p style="color: rgba(255, 255, 255, 0.6);">Share recipes to see trending ingredients!</p>
                    <?php else: ?>
                        <?php foreach ($trendingIngredients as $ingredient): ?>
                            <div class="ingredient-tag">
                                <?php echo h($ingredient['ingredient_name']); ?>
                                <span class="count">(<?php echo $ingredient['usage_count']; ?>)</span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Rising Stars Card -->
            <div class="trend-card animate-fade delay-3">
                <div class="trend-card-header">
                    <div class="trend-icon">
                        <i class="fas fa-star"></i>
                    </div>
                    <h3>Rising Stars</h3>
                </div>
                <div class="rising-stars-grid">
                    <?php if (empty($risingStars)): ?>
                        <p style="color: rgba(255, 255, 255, 0.6); grid-column: 1 / -1;">Get 3+ views within 7 days of posting to become a Rising Star!</p>
                    <?php else: ?>
                        <?php foreach ($risingStars as $star): 
                            $defaultGradient = 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)';
                        ?>
                            <div class="rising-star-card" onclick="location.href='recipe-detail.php?slug=<?php echo urlencode($star['slug']); ?>'">
                                <?php if ($star['image_url']): ?>
                                    <img src="<?php echo h($star['image_url']); ?>" alt="<?php echo h($star['title']); ?>" class="rising-star-bg">
                                <?php else: ?>
                                    <div class="rising-star-bg" style="background: <?php echo $defaultGradient; ?>;"></div>
                                <?php endif; ?>
                                <div class="rising-star-overlay">
                                    <div class="rising-star-title"><?php echo h($star['title']); ?></div>
                                    <div class="rising-star-meta">
                                        <i class="fas fa-fire fire-icon"></i>
                                        <?php echo round($star['daily_avg_views']); ?> views/day
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Seasonal Highlight -->
        <div class="trend-card animate-fade delay-4" style="margin-top: 2rem;">
            <div class="trend-card-header">
                <div class="trend-icon">
                    <i class="fas fa-leaf"></i>
                </div>
                <h3><?php echo $season; ?> Favorites</h3>
            </div>
            <p style="color: rgba(255, 255, 255, 0.8); margin-bottom: 1rem;">
                Perfect time for <?php echo implode(', ', array_slice($seasonalKeywords, 0, 3)); ?> recipes!
            </p>
            <a href="recipes.php?season=<?php echo strtolower($season); ?>" class="btn btn-primary">
                Explore <?php echo $season; ?> Recipes
            </a>
        </div>
    </div>
</section>
<!-- Events Section - Modern Carousel -->
<section class="events-showcase" aria-labelledby="events-title">
    <div class="events-container">
        <div class="events-header">
            <div class="header-content">
                <h2 id="events-title">Upcoming Events</h2>
                <p>Join exclusive culinary experiences crafted by master chefs</p>
            </div>
            <div class="header-controls">
                <?php if ($user_logged_in && in_array($user['role'], ['admin', 'moderator'])): ?>
                    <button class="btn btn-primary" onclick="location.href='events/create.php'" style="margin-right: 1rem;">
                        <i class="fas fa-plus"></i> Add Event
                    </button>
                <?php endif; ?>
                <a href="event-details.php" class="view-all-btn">
                    View All Events
                    <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
        
        <?php if (!empty($events)): ?>
        <div class="events-carousel-container">
            <div class="carousel-viewport" id="events-viewport">
                <div class="carousel-track" id="events-track">
                    <?php foreach ($events as $index => $e): 
                        $dateObj = DateTime::createFromFormat('Y-m-d', $e['event_date']);
                        $day = $dateObj ? $dateObj->format('d') : '';
                        $month = $dateObj ? $dateObj->format('M') : '';
                        $time = !empty($e['start_time']) ? date('g:i A', strtotime($e['start_time'])) : '';
                        
                        // Generate gradient backgrounds if no image
                        $gradients = [
                            'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
                            'linear-gradient(135deg, #f093fb 0%, #f5576c 100%)',
                            'linear-gradient(135deg, #4facfe 0%, #00f2fe 100%)',
                            'linear-gradient(135deg, #43e97b 0%, #38f9d7 100%)',
                            'linear-gradient(135deg, #fa709a 0%, #fee140 100%)',
                            'linear-gradient(135deg, #30cfd0 0%, #330867 100%)'
                        ];
                        $defaultGradient = $gradients[$index % count($gradients)];
                    ?>
                    <div class="event-card-wrapper" data-index="<?php echo $index; ?>">
                        <article class="event-card">
                            <div class="card-visual">
                                <?php if (!empty($e['image_url'])): ?>
                                    <img src="<?php echo h($e['image_url']); ?>" 
                                        alt="<?php echo h($e['title']); ?>" 
                                        class="event-image"
                                        loading="lazy">
                                <?php else: ?>
                                    <div class="event-pattern" style="background: <?php echo $defaultGradient; ?>;">
                                        <div class="pattern-overlay"></div>
                                        <i class="fas fa-utensils event-icon"></i>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="date-badge">
                                    <div class="month"><?php echo h($month); ?></div>
                                    <div class="day"><?php echo h($day); ?></div>
                                </div>
                                
                                <div class="event-category-badge">Workshop</div>
                            </div>
                            
                            <div class="card-content">
                                <h3 class="event-title"><?php echo h($e['title']); ?></h3>
                                <p class="event-description"><?php echo h($e['description']); ?></p>
                                
                                <div class="event-meta">
                                    <?php if ($time): ?>
                                    <div class="meta-row">
                                        <i class="far fa-clock"></i>
                                        <span><?php echo h($time); ?></span>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($e['location'])): ?>
                                    <div class="meta-row">
                                        <i class="fas fa-map-marker-alt"></i>
                                        <span><?php echo h($e['location']); ?></span>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($e['price'] > 0): ?>
                                    <div class="meta-row">
                                        <i class="fas fa-ticket-alt"></i>
                                        <span>$<?php echo number_format($e['price'], 2); ?></span>
                                    </div>
                                    <?php else: ?>
                                    <div class="meta-row" style="color: var(--success-color); font-weight: 600;">
                                        <i class="fas fa-check-circle"></i>
                                        <span>Free Event</span>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="card-footer">
                                <button class="view-details-btn" 
                                        onclick="location.href='event-details.php?open=<?php echo (int)$e['event_id']; ?>#open'">
                                    View Details
                                    <i class="fas fa-arrow-right"></i>
                                </button>
                            </div>
                        </article>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Modern Navigation -->
            <button class="nav-btn nav-prev" id="nav-prev" aria-label="Previous">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="15 18 9 12 15 6"></polyline>
                </svg>
            </button>
            <button class="nav-btn nav-next" id="nav-next" aria-label="Next">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="9 18 15 12 9 6"></polyline>
                </svg>
            </button>
            
            <!-- Progress Indicator -->
            <div class="carousel-progress">
                <div class="progress-bar" id="progress-bar"></div>
            </div>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon">
                <i class="far fa-calendar-times"></i>
            </div>
            <h3>No upcoming events</h3>
            <p>We're planning something special. Check back soon!</p>
            <?php if ($user_logged_in && in_array($user['role'], ['admin', 'moderator'])): ?>
                <button class="btn btn-primary" onclick="location.href='events/create.php'">
                    <i class="fas fa-plus"></i> Create First Event
                </button>
            <?php else: ?>
                <button class="btn btn-outline" onclick="location.href='newsletter.php'">
                    Get Notified
                </button>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- Event Details Modal -->
<div class="modal" id="event-modal" role="dialog" aria-modal="true" aria-labelledby="event-modal-title">
    <div class="modal-content" style="max-width: 600px;">
        <button class="modal-close" onclick="closeEventModal()" aria-label="Close">&times;</button>
        <div class="event-modal" id="event-modal-content">
            <!-- Content will be dynamically populated by JavaScript -->
        </div>
    </div>
</div>

<!-- Community -->
<section class="community-section" aria-labelledby="community-title">
    <div class="section-container">
        <div class="section-header">
            <h2 id="community-title">Community Highlights</h2>
            <p>See what our community is cooking and sharing</p>
        </div>
        <div class="community-list">
            <?php if (!$communityPosts): ?>
                <p style="text-align:center; color: rgba(255, 255, 255, 0.7);">No posts yet. Start the conversation!</p>
            <?php else: foreach ($communityPosts as $p): 
                $initial = strtoupper(substr($p['first_name'], 0, 1));
                ?>
                <article class="post-card animate-fade">
                    <div class="post-header">
                        <div class="post-avatar" aria-hidden="true"><?php echo h($initial); ?></div>
                        <div>
                            <div style="font-weight:600;"><?php echo h($p['first_name'] . ' ' . $p['last_name']); ?></div>
                            <div class="post-time"><?php echo h(time_ago($p['created_at'])); ?> • <?php echo (int)$p['comments_count']; ?> comments</div>
                        </div>
                    </div>
                    <h3 class="post-title"><?php echo h($p['title']); ?></h3>
                    <p class="post-excerpt"><?php echo h(excerpt($p['content'])); ?></p>
                </article>
            <?php endforeach; endif; ?>
        </div>
        <div style="text-align:center; margin-top: 1.5rem;">
            <a href="community.php" class="btn btn-primary">View All Posts</a>
        </div>
    </div>
</section>
    <?php include 'includes/footer.php'; ?>


<!-- Cookie Banner -->
<div class="cookie-banner" id="cookie-banner" role="dialog" aria-label="Cookie consent">
    <div class="cookie-content">
        <p>We use cookies to enhance your experience. By continuing, you consent to our use of cookies.</p>
        <div>
            <a href="cookies.php" class="btn btn-outline">Learn More</a>
            <button class="btn btn-primary" onclick="acceptCookies()">Accept All</button>
        </div>
    </div>
</div>

<!-- Signup Modal -->
<div class="modal" id="signup-modal" role="dialog" aria-modal="true" aria-labelledby="signup-title">
    <div class="modal-content">
        <button class="modal-close" onclick="closeSignupModal()" aria-label="Close">&times;</button>
        <h2 id="signup-title">Join FoodFusion</h2>
        <p>Ready to share your culinary adventures? Join our community of passionate food lovers!</p>
        <div style="display:flex;gap:1rem;justify-content:center;">
            <a href="auth/register.php" class="btn btn-primary">Sign Up Now</a>
            <button class="btn btn-outline" onclick="closeSignupModal()">Maybe Later</button>
        </div>
    </div>
</div>

<script>
    // Login state to avoid nagging guests repeatedly
    const userLoggedIn = <?php echo $isLoggedInFlag; ?>;

    // Cookie banner
    document.addEventListener('DOMContentLoaded', () => {
        if (!localStorage.getItem('cookiesAccepted')) {
            document.getElementById('cookie-banner').style.display = 'block';
        }
    });
    function acceptCookies() {
        localStorage.setItem('cookiesAccepted', 'true');
        document.getElementById('cookie-banner').style.display = 'none';
    }

    // Profile dropdown
    function toggleProfileDropdown() {
        const dd = document.getElementById('profile-dropdown');
        const expanded = dd.classList.toggle('show');
        document.querySelector('.profile-button').setAttribute('aria-expanded', expanded ? 'true' : 'false');
    }
    window.addEventListener('click', (e) => {
        if (!e.target.closest('.profile-dropdown')) {
            const dd = document.getElementById('profile-dropdown');
            dd && dd.classList.remove('show');
        }
    });

    // Signup modal
    function openSignupModal() { document.getElementById('signup-modal').style.display = 'flex'; }
    function closeSignupModal() { document.getElementById('signup-modal').style.display = 'none'; }
    // Auto show once for guests after 20s
    setTimeout(() => {
        if (!userLoggedIn && !localStorage.getItem('signupModalShown')) {
            openSignupModal();
            localStorage.setItem('signupModalShown', 'true');
        }
    }, 20000);

    // Search: enter-to-search
    const searchBar = document.getElementById('search-bar');
    searchBar.addEventListener('keypress', (e) => {
        if (e.key === 'Enter') {
            const q = searchBar.value.trim();
            if (q) window.location.href = 'recipes.php?search=' + encodeURIComponent(q);
        }
    });

    // Search: typeahead suggestions (lightweight)
    const suggestionsBox = document.getElementById('suggestions');
    let activeIndex = -1;
    let items = [];

    function showSuggestions(list) {
        if (!list.length) {
            suggestionsBox.style.display = 'none';
            return;
        }
        items = list;
        suggestionsBox.innerHTML = list.map((s, i) =>
            `<div class="suggestion-item" role="option" data-index="${i}" data-id="${s.id}">${s.title}</div>`
        ).join('');
        suggestionsBox.style.display = 'block';
    }

    function fetchSuggestions(q) {
        if (q.length < 2) { suggestionsBox.style.display = 'none'; return; }
        fetch('api/search_suggestions.php?q=' + encodeURIComponent(q))
            .then(r => r.json())
            .then(data => showSuggestions(data))
            .catch(() => suggestionsBox.style.display = 'none');
    }

    let debounceTimer;
    searchBar.addEventListener('input', (e) => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => fetchSuggestions(e.target.value.trim()), 200);
    });

    suggestionsBox.addEventListener('click', (e) => {
        const item = e.target.closest('.suggestion-item');
        if (!item) return;
        const title = item.textContent || '';
        if (title) window.location.href = 'recipes.php?search=' + encodeURIComponent(title);
    });

    searchBar.addEventListener('keydown', (e) => {
        const children = [...suggestionsBox.querySelectorAll('.suggestion-item')];
        if (!children.length) return;
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            activeIndex = (activeIndex + 1) % children.length;
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            activeIndex = (activeIndex - 1 + children.length) % children.length;
        } else if (e.key === 'Enter' && activeIndex >= 0) {
            e.preventDefault();
            children[activeIndex].click();
            return;
        } else {
            return;
        }
        children.forEach(el => el.classList.remove('active'));
        children[activeIndex].classList.add('active');
    });

    document.addEventListener('click', (e) => {
        if (!e.target.closest('.search-container')) {
            suggestionsBox.style.display = 'none';
        }
    });

    // Modern Events Carousel Controller - Simple & Reliable
    class EventsCarousel {
        constructor() {
            this.track = document.getElementById('events-track');
            this.viewport = document.getElementById('events-viewport');
            this.prevBtn = document.getElementById('nav-prev');
            this.nextBtn = document.getElementById('nav-next');
            this.progressBar = document.getElementById('progress-bar');
            
            if (!this.track) return;
            
            this.cards = this.track.querySelectorAll('.event-card-wrapper');
            this.currentIndex = 0;
            this.cardsPerView = this.getCardsPerView();
            this.maxIndex = Math.max(0, this.cards.length - this.cardsPerView);
            
            // Simple throttling - only one animation at a time
            this.isAnimating = false;
            this.pendingDirection = null;
            this.animationDuration = 600;
            
            this.init();
        }
        
        init() {
            this.setupEventListeners();
            this.updateView();
            this.setupAutoplay();
            this.setupTouchEvents();
            this.observeCards();
        }
        
        getCardsPerView() {
            const width = window.innerWidth;
            if (width <= 768) return 1;
            if (width <= 1200) return 2;
            return 3;
        }
        
        // Simple, reliable navigation
        next() {
            if (this.isAnimating) {
                // Store the last click direction to execute after current animation
                this.pendingDirection = 'next';
                return;
            }
            
            if (this.currentIndex >= this.maxIndex) return;
            
            this.currentIndex++;
            this.animate();
        }
        
        prev() {
            if (this.isAnimating) {
                // Store the last click direction to execute after current animation
                this.pendingDirection = 'prev';
                return;
            }
            
            if (this.currentIndex <= 0) return;
            
            this.currentIndex--;
            this.animate();
        }
        
        animate() {
            if (this.isAnimating) return;
            
            this.isAnimating = true;
            
            // Calculate transform
            const gap = 24;
            const cardWidth = 100 / this.cardsPerView;
            const offset = -this.currentIndex * (cardWidth + gap/this.cards.length);
            
            // Apply smooth transition
            this.track.style.transition = `transform ${this.animationDuration}ms cubic-bezier(0.25, 0.46, 0.45, 0.94)`;
            this.track.style.transform = `translateX(${offset}%)`;
            
            // Update UI immediately
            this.updateView();
            
            // Reset after animation completes
            setTimeout(() => {
                this.isAnimating = false;
                this.track.style.transition = '';
                
                // Execute pending click if there was one
                if (this.pendingDirection) {
                    const direction = this.pendingDirection;
                    this.pendingDirection = null;
                    
                    // Small delay to prevent overwhelming animations
                    setTimeout(() => {
                        if (direction === 'next') {
                            this.next();
                        } else {
                            this.prev();
                        }
                    }, 50);
                }
            }, this.animationDuration);
        }
        
        updateView() {
            // Update navigation buttons
            this.prevBtn.classList.toggle('disabled', this.currentIndex === 0);
            this.nextBtn.classList.toggle('disabled', this.currentIndex === this.maxIndex);
            
            // Update progress bar
            const progress = ((this.currentIndex + this.cardsPerView) / this.cards.length) * 100;
            this.progressBar.style.width = `${Math.min(progress, 100)}%`;
        }
        
        setupEventListeners() {
            // Simple click handlers with disabled state check
            this.prevBtn?.addEventListener('click', (e) => {
                e.preventDefault();
                if (!this.prevBtn.classList.contains('disabled')) {
                    this.prev();
                }
            });
            
            this.nextBtn?.addEventListener('click', (e) => {
                e.preventDefault();
                if (!this.nextBtn.classList.contains('disabled')) {
                    this.next();
                }
            });
            
            // Handle resize
            let resizeTimer;
            window.addEventListener('resize', () => {
                clearTimeout(resizeTimer);
                resizeTimer = setTimeout(() => {
                    this.cardsPerView = this.getCardsPerView();
                    this.maxIndex = Math.max(0, this.cards.length - this.cardsPerView);
                    this.currentIndex = Math.min(this.currentIndex, this.maxIndex);
                    
                    // Force immediate update without animation
                    this.track.style.transition = '';
                    const gap = 24;
                    const cardWidth = 100 / this.cardsPerView;
                    const offset = -this.currentIndex * (cardWidth + gap/this.cards.length);
                    this.track.style.transform = `translateX(${offset}%)`;
                    this.updateView();
                }, 250);
            });
            
            // Keyboard navigation
            document.addEventListener('keydown', (e) => {
                if (e.target.closest('.search-bar')) return;
                
                if (e.key === 'ArrowLeft') {
                    e.preventDefault();
                    this.prev();
                }
                if (e.key === 'ArrowRight') {
                    e.preventDefault();
                    this.next();
                }
            });
        }
        
        setupAutoplay() {
            let interval;
            
            const startAutoplay = () => {
                interval = setInterval(() => {
                    // Don't autoplay if currently animating or have pending actions
                    if (this.isAnimating || this.pendingDirection) {
                        return;
                    }
                    
                    if (this.currentIndex === this.maxIndex) {
                        this.currentIndex = 0;
                    } else {
                        this.currentIndex++;
                    }
                    this.animate();
                }, 3600);
            };
            
            const stopAutoplay = () => clearInterval(interval);
            
            // Start autoplay
            startAutoplay();
            
            // Pause on hover
            this.viewport?.addEventListener('mouseenter', stopAutoplay);
            this.viewport?.addEventListener('mouseleave', startAutoplay);
            
            // Pause on focus
            this.track?.addEventListener('focusin', stopAutoplay);
            this.track?.addEventListener('focusout', startAutoplay);
        }
        
        setupTouchEvents() {
            let startX = 0;
            let currentX = 0;
            let isDragging = false;
            
            const handleStart = (e) => {
                // Don't start drag if currently animating
                if (this.isAnimating) return;
                
                isDragging = true;
                startX = e.type.includes('mouse') ? e.clientX : e.touches[0].clientX;
            };
            
            const handleMove = (e) => {
                if (!isDragging || this.isAnimating) return;
                currentX = e.type.includes('mouse') ? e.clientX : e.touches[0].clientX;
            };
            
            const handleEnd = () => {
                if (!isDragging || this.isAnimating) return;
                isDragging = false;
                
                const diff = startX - currentX;
                const threshold = 50;
                
                if (Math.abs(diff) > threshold) {
                    if (diff > 0) {
                        this.next();
                    } else {
                        this.prev();
                    }
                }
            };
            
            // Touch events
            this.viewport?.addEventListener('touchstart', handleStart, { passive: true });
            this.viewport?.addEventListener('touchmove', handleMove, { passive: true });
            this.viewport?.addEventListener('touchend', handleEnd);
            
            // Mouse events
            this.viewport?.addEventListener('mousedown', handleStart);
            this.viewport?.addEventListener('mousemove', handleMove);
            this.viewport?.addEventListener('mouseup', handleEnd);
            this.viewport?.addEventListener('mouseleave', handleEnd);
        }
        
        observeCards() {
            if (!window.IntersectionObserver) return;
            
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            }, {
                threshold: 0.1,
                rootMargin: '50px'
            });
            
            this.cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                card.style.transition = `opacity 0.6s ease ${index * 0.1}s, transform 0.6s ease ${index * 0.1}s`;
                observer.observe(card);
            });
        }
    }

    // Initialize carousel when DOM is ready
    document.addEventListener('DOMContentLoaded', () => {
        new EventsCarousel();
    });

    // Event Modal Functions
    function openEventModal(eventData) {
        const modal = document.getElementById('event-modal');
        const content = document.getElementById('event-modal-content');
        
        // Format date and time
        const dateObj = new Date(eventData.event_date + 'T00:00:00');
        const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
        const formattedDate = dateObj.toLocaleDateString('en-US', options);
        
        const startTime = eventData.start_time ? new Date('1970-01-01T' + eventData.start_time).toLocaleTimeString('en-US', { 
            hour: 'numeric', 
            minute: '2-digit',
            hour12: true 
        }) : '';
        
        const endTime = eventData.end_time ? new Date('1970-01-01T' + eventData.end_time).toLocaleTimeString('en-US', { 
            hour: 'numeric', 
            minute: '2-digit',
            hour12: true 
        }) : '';
        
        const timeDisplay = startTime && endTime ? `${startTime} - ${endTime}` : startTime;
        
        // Build modal content
        content.innerHTML = `
            ${eventData.image_url ? `
                <img src="${eventData.image_url}" alt="${eventData.title}" class="event-modal-image">
            ` : ''}
            
            <div class="event-modal-header">
                <h2 class="event-modal-title" id="event-modal-title">${eventData.title}</h2>
                ${eventData.first_name ? `
                    <p style="color: rgba(255, 255, 255, 0.7);">Hosted by ${eventData.first_name} ${eventData.last_name}</p>
                ` : ''}
            </div>
            
            <div class="event-modal-meta">
                <div class="meta-item">
                    <i class="far fa-calendar"></i>
                    <span>${formattedDate}</span>
                </div>
                ${timeDisplay ? `
                    <div class="meta-item">
                        <i class="far fa-clock"></i>
                        <span>${timeDisplay}</span>
                    </div>
                ` : ''}
                ${eventData.location ? `
                    <div class="meta-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <span>${eventData.location}</span>
                    </div>
                ` : ''}
                ${eventData.price > 0 ? `
                    <div class="meta-item">
                        <i class="fas fa-tag"></i>
                        <span>$${parseFloat(eventData.price).toFixed(2)}</span>
                    </div>
                ` : ''}
            </div>
            
            <div class="event-modal-description">
                ${eventData.full_description ? eventData.full_description : eventData.description}
            </div>
            
            <div class="event-modal-actions">
                <button class="btn btn-outline" onclick="closeEventModal()">Close</button>
                ${eventData.price > 0 ? `
                    <button class="btn btn-primary" onclick="location.href='event.php?id=${eventData.event_id}'">
                        Register Now
                    </button>
                ` : `
                    <button class="btn btn-primary" onclick="location.href='event.php?id=${eventData.event_id}'">
                        Learn More
                    </button>
                `}
            </div>
        `;
        
        modal.style.display = 'flex';
    }

    function closeEventModal() {
        document.getElementById('event-modal').style.display = 'none';
    }

    // Close modal when clicking outside
    document.getElementById('event-modal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeEventModal();
        }
    });
</script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.trending-item').forEach(item => {
        item.addEventListener('click', function(e) {
            const recipeId = this.href.split('=').pop();
            updateViewCount(recipeId);
        });
    });

    async function updateViewCount(recipeId) {
        try {
            const formData = new FormData();
            formData.append('recipe_id', recipeId);

            const response = await fetch('auth/update_recipe_views.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                const viewCountElement = document.getElementById(`view-count-${recipeId}`);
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