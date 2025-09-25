<?php
require_once 'includes/session.php'; // starts session + security
require_once 'includes/db_connect.php';
date_default_timezone_set('Asia/Yangon');

$pdo = getDB();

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
    // Featured recipes (latest) - Updated for normalized schema
    $stmt = $pdo->query("
        SELECT 
            r.recipe_id, 
            r.title, 
            r.description, 
            r.image_url, 
            r.slug,
            ct.cuisine_name as cuisine_type, 
            dt.dietary_name as dietary_type, 
            r.difficulty, 
            r.servings, 
            r.prep_time, 
            r.cook_time, 
            r.total_time,
            r.view_count,
            r.is_featured,
            r.created_at,
            CONCAT(u.first_name, ' ', u.last_name) as author_name,
            AVG(rr.rating) as average_rating,
            COUNT(rr.rating_id) as rating_count
        FROM Recipes r
        LEFT JOIN Cuisine_Types ct ON r.cuisine_id = ct.cuisine_id
        LEFT JOIN Dietary_Types dt ON r.dietary_id = dt.dietary_id
        LEFT JOIN Users u ON r.user_id = u.user_id
        LEFT JOIN Recipe_Ratings rr ON r.recipe_id = rr.recipe_id
        WHERE r.is_published = TRUE
        GROUP BY r.recipe_id
        ORDER BY r.is_featured DESC, r.created_at DESC
        LIMIT 6
    ");
    $featuredRecipes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Upcoming events
    $stmt = $pdo->prepare("
        SELECT event_id, title, description, event_date, image_url
        FROM Events
        WHERE event_date >= CURDATE()
        ORDER BY event_date ASC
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
    <link rel="stylesheet" href="assets/css/jevelin-theme.css">
    <link rel="stylesheet" href="assets/css/header.css">
    <style>
        /* Override theme variables for homepage specific styling */
        :root {
            --hero-gradient: linear-gradient(135deg, rgba(44, 62, 80, 0.9) 0%, rgba(231, 76, 60, 0.8) 100%);
            --hero-overlay: linear-gradient(135deg, rgba(255, 255, 255, 0.1) 0%, rgba(0, 0, 0, 0.2) 100%);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: var(--primary-bg); color: var(--primary-text); line-height: 1.6; }


        .btn { padding: 0.75rem 1.5rem; border: none; border-radius: 8px; font-weight: 500; text-decoration: none; transition: var(--transition); cursor: pointer; display: inline-block; text-align: center; }
        .btn-primary { background: var(--accent-color); color: white; }
        .btn-primary:hover { background: var(--hover-color); transform: translateY(-2px); }
        .btn-outline { background: transparent; color: var(--primary-text); border: 2px solid var(--primary-text); }
        .btn-outline:hover { border-color: var(--accent-color); color: var(--accent-color); }

        /* Alerts */
        .welcome-alert { background: linear-gradient(135deg, var(--success-color), #48BB78); color: white; padding: 1rem; text-align: center; position: fixed; top: 80px; left: 50%; transform: translateX(-50%); border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); z-index: 1002; max-width: 500px; width: 90%; }
        .welcome-alert .close-btn { position: absolute; top: 0.5rem; right: 0.75rem; background: none; border: none; color: white; font-size: 1.2rem; cursor: pointer; opacity: 0.8; }

        /* Hero Section - Jevelin Inspired */
        .hero { 
            padding: 160px 0 80px; 
            text-align: center;
            background: var(--hero-gradient),
                        url('images/carbonara.jpg') no-repeat center center;
            background-size: cover; 
            background-attachment: fixed;
            position: relative;
            overflow: hidden;
        }
        
        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: var(--hero-overlay);
            z-index: 1;
        }
        
        .hero-container {
            position: relative;
            z-index: 2;
        }
        .hero-container { max-width: 1200px; margin: 0 auto; padding: 0 2rem; }
        .hero h1 { font-family: 'Poppins', sans-serif; font-size: 3.2rem; font-weight: 700; margin-bottom: 1rem; }
        .hero p { font-size: 1.1rem; color: var(--secondary-text); margin-bottom: 1.5rem; max-width: 700px; margin-left: auto; margin-right: auto; }
        .hero-cta { display: flex; gap: 1rem; justify-content: center; margin-bottom: 2rem; }

        /* Search + suggestions */
        .search-container { max-width: 540px; margin: 0 auto; position: relative; }
        .search-bar { width: 100%; padding: 1rem 1.5rem 1rem 3rem; border: 2px solid var(--divider-color); border-radius: 50px; font-size: 1rem; transition: var(--transition); }
        .search-bar:focus { outline: none; border-color: var(--accent-color); }
        .search-icon { position: absolute; left: 1.2rem; top: 50%; transform: translateY(-50%); color: var(--secondary-text); }
        .suggestions { position: absolute; top: 100%; left: 0; right: 0; background: #fff; border: 1px solid var(--divider-color); border-radius: 12px; margin-top: 8px; box-shadow: 0 8px 30px var(--card-shadow); display: none; overflow: hidden; z-index: 1100; }
        .suggestion-item { padding: 0.75rem 1rem; cursor: pointer; }
        .suggestion-item:hover, .suggestion-item.active { background: #f8f9fa; }

        /* Sections */
        .section-container { max-width: 1200px; margin: 0 auto; padding: 0 2rem; }
        .section-header { text-align: center; margin: 3rem 0 2rem; }
        .section-header h2 { font-family: 'Poppins', sans-serif; font-size: 2.1rem; font-weight: 600; margin-bottom: 0.5rem; }
        .section-header p { color: var(--secondary-text); }

        /* Recipe Grid - Jevelin Style */
        .recipe-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); 
            gap: var(--space-8); 
            margin: var(--space-12) 0;
        }
        
        .recipe-card { 
            background: var(--white); 
            border-radius: var(--radius-3xl); 
            box-shadow: var(--shadow-md); 
            overflow: hidden; 
            transition: var(--transition-all); 
            cursor: pointer; 
            display: flex; 
            flex-direction: column;
            border: 1px solid var(--border-light);
            position: relative;
        }
        
        .recipe-card:hover { 
            transform: translateY(-8px); 
            box-shadow: var(--shadow-2xl);
            border-color: var(--accent-primary);
        }
        
        .recipe-image { 
            width: 100%; 
            height: 240px; 
            position: relative;
            overflow: hidden;
        }
        
        .recipe-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: var(--transition-slow);
        }
        
        .recipe-card:hover .recipe-image img {
            transform: scale(1.1);
        }
        
        .recipe-badge {
            position: absolute;
            top: var(--space-4);
            right: var(--space-4);
            background: var(--accent-primary);
            color: var(--white);
            padding: var(--space-2) var(--space-3);
            border-radius: var(--radius-full);
            font-size: var(--text-xs);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .recipe-content { 
            padding: var(--space-6); 
            flex: 1; 
            display: flex; 
            flex-direction: column; 
        }
        
        .recipe-title { 
            font-family: var(--font-heading); 
            font-size: var(--text-xl); 
            font-weight: 600; 
            margin-bottom: var(--space-3); 
            color: var(--text-primary);
            line-height: var(--leading-tight);
        }
        
        .recipe-description { 
            color: var(--text-secondary); 
            font-size: var(--text-sm); 
            margin-bottom: var(--space-4); 
            line-height: var(--leading-relaxed);
            flex: 1;
        }
        
        .recipe-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: var(--space-4);
            padding-bottom: var(--space-4);
            border-bottom: 1px solid var(--border-light);
        }
        
        .recipe-time {
            display: flex;
            align-items: center;
            gap: var(--space-2);
            color: var(--text-muted);
            font-size: var(--text-sm);
        }
        
        .recipe-rating {
            display: flex;
            align-items: center;
            gap: var(--space-1);
            color: var(--accent-secondary);
            font-size: var(--text-sm);
        }
        
        .recipe-tags { 
            display: flex; 
            gap: var(--space-2); 
            margin-top: auto; 
            flex-wrap: wrap; 
        }
        
        .tag { 
            background: var(--bg-secondary); 
            color: var(--text-secondary); 
            padding: var(--space-1) var(--space-3); 
            border-radius: var(--radius-full); 
            font-size: var(--text-xs); 
            font-weight: 500; 
            border: 1px solid var(--border-light);
        }
        
        .tag.difficulty { 
            background: var(--accent-primary); 
            color: var(--white); 
            border-color: var(--accent-primary);
        }
        
        .tag.cuisine {
            background: var(--accent-info);
            color: var(--white);
            border-color: var(--accent-info);
        }
        .call-to-action-card {
            background-color: #f8f9fa; /* A subtle background color */
            border: 2px dashed var(--divider-color); /* A dashed border to stand out */
            display: flex; /* Flexbox is still good here */
            align-items: center; /* Center vertically */
            justify-content: center; /* Center horizontally */
            text-decoration: none; /* Remove underline from a link */
        }

        .call-to-action-card:hover {
            border-color: var(--accent-color); /* Change border color on hover */
            transform: translateY(-6px); /* Consistent hover effect */
            box-shadow: 0 8px 30px var(--card-shadow); /* Consistent box shadow on hover */
        }
        /* Events Showcase - Modern Design */
        .events-showcase {
            padding: 100px 0;
            background: #ffffff;
            position: relative;
            overflow: hidden;
        }

        .events-showcase::before {
            content: '';
            position: absolute;
            top: -200px;
            right: -200px;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(255,112,67,0.03) 0%, transparent 70%);
            pointer-events: none;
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
            color: var(--primary-text);
            margin-bottom: 0.5rem;
            letter-spacing: -0.02em;
        }

        .header-content p {
            color: var(--secondary-text);
            font-size: 1.1rem;
        }

        .view-all-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            background: transparent;
            border: 2px solid var(--primary-text);
            border-radius: 50px;
            color: var(--primary-text);
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .view-all-btn:hover {
            background: var(--primary-text);
            color: white;
            transform: translateX(-4px);
        }

        .view-all-btn i {
            transition: transform 0.3s ease;
        }

        .view-all-btn:hover i {
            transform: translateX(4px);
        }

        /* Carousel Container */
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

        /* Event Card Design */
        .event-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 4px 24px rgba(0, 0, 0, 0.06);
            transition: all 0.4s cubic-bezier(0.23, 1, 0.32, 1);
            height: 100%;
            display: flex;
            flex-direction: column;
            border: 1px solid rgba(0, 0, 0, 0.06);
        }

        .event-card:hover {
            transform: translateY(-1px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.12);
            border-color: var(--accent-color);
        }

        /* Card Visual Section */
        .card-visual {
            position: relative;
            height: 220px;
            overflow: hidden;
            background: #f8f9fa;
        }

        .event-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.6s ease;
        }

        .event-card:hover .event-image {
            transform: scale(1.1);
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
            inset: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.1'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
            opacity: 0.3;
        }

        .event-icon {
            font-size: 3rem;
            color: rgba(255, 255, 255, 0.9);
            z-index: 1;
            position: relative;
        }

        /* Date Float Badge */
        .date-float {
            position: absolute;
            top: 16px;
            left: 16px;
            background: white;
            border-radius: 12px;
            padding: 8px 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            text-align: center;
            min-width: 60px;
        }

        .date-month {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--accent-color);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .date-day {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary-text);
            line-height: 1;
        }

        /* Category Badge */
        .event-category {
            position: absolute;
            top: 16px;
            right: 16px;
            background: var(--accent-color);
            color: white;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Card Content */
        .card-content {
            padding: 24px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .content-main {
            flex: 1;
        }

        .event-name {
            font-family: 'Poppins', sans-serif;
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--primary-text);
            margin-bottom: 10px;
            line-height: 1.3;
        }

        .event-desc {
            color: var(--secondary-text);
            font-size: 0.95rem;
            line-height: 1.6;
            margin-bottom: 20px;
        }

        /* Event Details */
        .event-details {
            display: flex;
            gap: 20px;
            padding: 16px 0;
            border-top: 1px solid var(--divider-color);
            border-bottom: 1px solid var(--divider-color);
            margin-bottom: 20px;
        }

        .detail-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--secondary-text);
            font-size: 0.9rem;
        }

        .detail-item i {
            color: var(--accent-color);
            font-size: 0.9rem;
        }

        /* Card Footer */
        .card-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: auto;
        }

        .spots-indicator {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            background: #fef5f1;
            border-radius: 20px;
            color: var(--accent-color);
            font-size: 0.85rem;
            font-weight: 600;
        }

        .spot-count {
            font-weight: 700;
        }

        .register-btn {
            padding: 10px 20px;
            background: var(--primary-text);
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.95rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .register-btn:hover {
            background: var(--accent-color);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(255, 112, 67, 0.3);
        }

        /* Navigation Buttons */
        .nav-btn {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 48px;
            height: 48px;
            background: white;
            border: 2px solid var(--divider-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            z-index: 10;
            color: var(--primary-text);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }

        .nav-btn:hover:not(.disabled) {
            background: var(--primary-text);
            color: white;
            border-color: var(--primary-text);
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
            background: var(--divider-color);
            border-radius: 2px;
            overflow: hidden;
        }

        .progress-bar {
            height: 100%;
            background: var(--accent-color);
            border-radius: 2px;
            transition: width 0.6s cubic-bezier(0.23, 1, 0.32, 1);
            width: 33.333%;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 80px 20px;
            background: #f8f9fa;
            border-radius: 20px;
            border: 2px dashed var(--divider-color);
        }

        .empty-icon {
            font-size: 4rem;
            color: var(--divider-color);
            margin-bottom: 24px;
        }

        .empty-state h3 {
            font-family: 'Poppins', sans-serif;
            font-size: 1.5rem;
            color: var(--primary-text);
            margin-bottom: 8px;
        }

        .empty-state p {
            color: var(--secondary-text);
            margin-bottom: 24px;
        }

        /* Responsive Design */
        @media (max-width: 1200px) {
            .event-card-wrapper {
                flex: 0 0 calc(50% - 12px);
            }
            
            .progress-bar {
                width: 50%;
            }
        }

        @media (max-width: 768px) {
            .events-showcase {
                padding: 60px 0;
            }
            
            .events-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 20px;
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
            
            .event-name {
                font-size: 1.15rem;
            }
            
            .event-details {
                flex-direction: column;
                gap: 10px;
            }
        }

        @media (max-width: 480px) {
            .events-container {
                padding: 0 1rem;
            }
            
            .card-footer {
                flex-direction: column;
                gap: 12px;
            }
            
            .register-btn {
                width: 100%;
            }
        }
        /* Community */
        .community-section { padding: 60px 0; }
        .community-list { display: grid; grid-template-columns: 1fr; gap: 1rem; }
        .post-card { background: white; border: 1px solid var(--divider-color); border-radius: 12px; padding: 1rem; transition: var(--transition); }
        .post-card:hover { box-shadow: 0 8px 30px var(--card-shadow); }
        .post-header { display: flex; align-items: center; gap: 0.75rem; margin-bottom: 0.5rem; }
        .post-avatar { width: 40px; height: 40px; border-radius: 50%; background: var(--accent-color); color: white; display:flex; align-items:center; justify-content:center; font-weight: 600; }

        /* Stats */
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 1rem; margin-top: 20px; }
        .stat { background: white; border: 1px solid var(--divider-color); border-radius: 12px; padding: 1rem; text-align: center; }
        .stat .num { font-size: 1.4rem; font-weight: 700; }
        .stat .label { color: var(--secondary-text); font-size: 0.9rem; }

        /* Footer */
        .footer { background: var(--primary-text); color: white; padding: 3rem 0 2rem; margin-top: 40px; }
        .footer-container { max-width: 1200px; margin: 0 auto; padding: 0 2rem; display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 2rem; }
        .footer-links { list-style: none; }
        .footer-links a { color: #ccc; text-decoration: none; }
        .footer-links a:hover { color: var(--accent-color); }
        .social-links { display: flex; gap: 1rem; margin-top: 1rem; }
        .social-link { width: 40px; height: 40px; border-radius: 50%; background: var(--accent-color); color: white; display:flex; align-items:center; justify-content:center; text-decoration: none; }
        .footer-bottom { border-top: 1px solid #333; margin-top: 2rem; padding-top: 2rem; text-align: center; color: #ccc; }

        /* Cookie banner */
        .cookie-banner { position: fixed; bottom: 0; left: 0; right: 0; background: var(--primary-text); color: white; padding: 1rem 2rem; z-index: 1001; display: none; }
        .cookie-content { max-width: 1200px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; gap: 1rem; }

        /* Modal (join) */
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 2000; justify-content: center; align-items: center; }
        .modal-content { background: white; padding: 2rem; border-radius: 16px; max-width: 400px; width: 90%; text-align: center; position: relative; }
        .modal-close { position: absolute; top: 1rem; right: 1rem; background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--secondary-text); }

        @media (max-width: 768px) {
            .nav-menu { display: none; }
            .hero h1 { font-size: 2.4rem; }
            .recipe-grid { grid-template-columns: 1fr; }
            .events-grid { grid-template-columns: 1fr; }
            .cookie-content { flex-direction: column; text-align: center; }
            .footer-container { grid-template-columns: 1fr; text-align: center; }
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
            <h1 id="hero-title">Welcome back, <?php echo h($user['first_name']); ?>!</h1>
            <p>Ready to discover new recipes and share your culinary creations with our community?</p>
            <div class="hero-cta">
                <a href="recipes/create.php" class="btn btn-primary">Share Recipe</a>
                <a href="recipes.php" class="btn btn-outline">Browse Recipes</a>
            </div>
        <?php else: ?>
            <h1 id="hero-title">Discover Culinary Excellence</h1>
            <p>Join our vibrant community of food enthusiasts, share recipes, and explore culinary traditions from around the world.</p>
            <div class="hero-cta">
                <button class="btn btn-primary" onclick="openSignupModal()">Join Community</button>
                <a href="recipes.php" class="btn btn-outline">Explore Recipes</a>
            </div>
        <?php endif; ?>

        <!-- Search with suggestions -->
        <div class="search-container">
            <i class="fas fa-search search-icon" aria-hidden="true"></i>
            <input type="text" class="search-bar" id="search-bar" placeholder="Search recipes, ingredients, cuisines..." aria-label="Search recipes">
            <div class="suggestions" id="suggestions" role="listbox" aria-label="Search suggestions"></div>
        </div>

        <!-- Fun stats -->
        <div class="stats section-container" aria-label="Site statistics">
            <div class="stat"><div class="num"><?php echo number_format($stats['Recipes']); ?></div><div class="label">Recipes</div></div>
            <div class="stat"><div class="num"><?php echo number_format($stats['Users']); ?></div><div class="label">Foodies</div></div>
            <div class="stat"><div class="num"><?php echo number_format($stats['Community_Posts']); ?></div><div class="label">Community Posts</div></div>
            <div class="stat"><div class="num"><?php echo number_format($stats['Comments']); ?></div><div class="label">Comments</div></div>
        </div>
    </div>
</section>

<!-- Featured Recipes -->
<section class="section-container" aria-labelledby="featured-title" style="padding: 40px 0;">
    <div class="section-header">
        <h2 id="featured-title">Featured Recipes</h2>
        <p>Discover our most popular and trending recipes from the community</p>
    </div>
    <div class="recipe-grid">
        <?php if (!$featuredRecipes): ?>
            <p style="text-align:center; color: var(--secondary-text); grid-column: 1 / -1;">No recipes yet. Be the first to share one!</p>
            <article class="recipe-card call-to-action-card" onclick="location.href='recipes.php'" role="button" tabindex="0" aria-label="View all recipes" style="grid-column: 1 / -1; margin-top: 1rem;">
                <div class="recipe-content" style="text-align: center; justify-content: center; height: 100%;">
                    <h3 class="recipe-title" style="font-size: 1.5rem; margin-bottom: 0.5rem; color: var(--accent-color);">
                        View All Recipes
                    </h3>
                    <p class="recipe-description" style="margin-bottom: 1rem;">
                        Can't find what you're looking for? Explore our full collection!
                    </p>
                    <div style="font-size: 2.5rem; color: var(--accent-color);">
                        <i class="fas fa-arrow-right"></i>
                    </div>
                </div>
            </article>
        <?php else: foreach ($featuredRecipes as $r):
            $img = $r['image_url'] ?: 'images/placeholder-recipe.jpg';
            $minutes = total_minutes($r['prep_time'], $r['cook_time']);
            ?>
            <article class="recipe-card animate-slideUp" onclick="location.href='recipe-detail.php?id=<?php echo (int)$r['recipe_id']; ?>'" role="button" tabindex="0" aria-label="<?php echo h($r['title']); ?>">
                <div class="recipe-image">
                    <img src="<?php echo h($img); ?>" alt="<?php echo h($r['title']); ?>" loading="lazy">
                    <?php if (!empty($r['average_rating'])): ?>
                        <div class="recipe-badge">
                            <i class="fas fa-star"></i> <?php echo number_format($r['average_rating'], 1); ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="recipe-content">
                    <h3 class="recipe-title"><?php echo h($r['title']); ?></h3>
                    <p class="recipe-description"><?php echo h(excerpt($r['description'], 80)); ?></p>
                    
                    <div class="recipe-meta">
                        <div class="recipe-time">
                            <i class="far fa-clock"></i>
                            <span><?php echo $minutes ? $minutes . ' mins' : ($r['total_time'] ? $r['total_time'] . ' mins' : 'N/A'); ?></span>
                        </div>
                        <?php if (!empty($r['rating_count'])): ?>
                            <div class="recipe-rating">
                                <i class="fas fa-star"></i>
                                <span><?php echo (int)$r['rating_count']; ?> reviews</span>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="recipe-tags">
                        <?php if (!empty($r['cuisine_type'])): ?><span class="tag cuisine"><?php echo h($r['cuisine_type']); ?></span><?php endif; ?>
                        <?php if (!empty($r['dietary_type'])): ?><span class="tag"><?php echo h($r['dietary_type']); ?></span><?php endif; ?>
                        <?php if (!empty($r['difficulty'])): ?><span class="tag difficulty"><?php echo h($r['difficulty']); ?></span><?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
            <article class="recipe-card call-to-action-card" onclick="location.href='recipes.php'" role="button" tabindex="0" aria-label="View all recipes" style="width: 200%; margin-top: 1rem;">
                <div class="recipe-content" style="text-align: center; justify-content: center; height: 100%;">
                    <h3 class="recipe-title" style="font-size: 1.5rem; margin-bottom: 0.5rem; color: var(--accent-color);">
                        View All Recipes
                    </h3>
                    <p class="recipe-description" style="margin-bottom: 1rem;">
                        Can't find what you're looking for? Explore our full collection!
                    </p>
                    <div style="font-size: 2.5rem; color: var(--accent-color);">
                        <i class="fas fa-arrow-right"></i>
                    </div>
                </div>
            </article>
        <?php endif; ?>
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
                <button class="view-all-btn" onclick="location.href='events.php'">
                    View All Events
                    <i class="fas fa-arrow-right"></i>
                </button>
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
                        $year = $dateObj ? $dateObj->format('Y') : '';
                        $time = $dateObj ? $dateObj->format('g:i A') : '';
                        $dayName = $dateObj ? $dateObj->format('l') : '';
                        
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
                                    <img src="<?php echo h($e['image_url']); ?>" alt="<?php echo h($e['title']); ?>" class="event-image">
                                <?php else: ?>
                                    <div class="event-pattern" style="background: <?php echo $defaultGradient; ?>;">
                                        <div class="pattern-overlay"></div>
                                        <i class="fas fa-utensils event-icon"></i>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="date-float">
                                    <div class="date-month"><?php echo h($month); ?></div>
                                    <div class="date-day"><?php echo h($day); ?></div>
                                </div>
                                
                                <div class="event-category">Workshop</div>
                            </div>
                            
                            <div class="card-content">
                                <div class="content-main">
                                    <h3 class="event-name"><?php echo h($e['title']); ?></h3>
                                    <p class="event-desc"><?php echo h(excerpt($e['description'], 100)); ?></p>
                                </div>
                                
                                <div class="event-details">
                                    <div class="detail-item">
                                        <i class="far fa-calendar"></i>
                                        <span><?php echo h($dayName); ?>, <?php echo h($month . ' ' . $day); ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <i class="far fa-clock"></i>
                                        <span><?php echo h($time ?: '10:00 AM'); ?></span>
                                    </div>
                                </div>
                                
                                <div class="card-footer">
                                    <div class="event-spots">
                                        <div class="spots-indicator">
                                            <span class="spot-count">12</span> spots left
                                        </div>
                                    </div>
                                    <button class="register-btn" onclick="location.href='event.php?id=<?php echo (int)$e['event_id']; ?>'">
                                        Register Now
                                    </button>
                                </div>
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
            <button class="btn btn-outline" onclick="location.href='newsletter.php'">
                Get Notified
            </button>
        </div>
        <?php endif; ?>
    </div>
</section>
<!-- Community -->
<section class="community-section" aria-labelledby="community-title">
    <div class="section-container">
        <div class="section-header">
            <h2 id="community-title">Community Highlights</h2>
            <p>See what our community is cooking and sharing</p>
        </div>
        <div class="community-list">
            <?php if (!$communityPosts): ?>
                <p style="text-align:center; color: var(--secondary-text);">No posts yet. Start the conversation!</p>
            <?php else: foreach ($communityPosts as $p): 
                $initial = strtoupper(substr($p['first_name'], 0, 1));
                ?>
                <article class="post-card">
                    <div class="post-header">
                        <div class="post-avatar" aria-hidden="true"><?php echo h($initial); ?></div>
                        <div>
                            <div style="font-weight:600;"><?php echo h($p['first_name'] . ' ' . $p['last_name']); ?></div>
                            <div class="post-time" style="color:var(--secondary-text); font-size:0.9rem;"><?php echo h(time_ago($p['created_at'])); ?> • <?php echo (int)$p['comments_count']; ?> comments</div>
                        </div>
                    </div>
                    <h3 class="post-title" style="font-size:1.05rem; margin-bottom:0.35rem;"><?php echo h($p['title']); ?></h3>
                    <p class="post-excerpt" style="color:var(--secondary-text);"><?php echo h(excerpt($p['content'])); ?></p>
                </article>
            <?php endforeach; endif; ?>
        </div>
        <div style="text-align:center; margin-top: 1.5rem;">
            <a href="community.php" class="btn btn-primary">View All Posts</a>
        </div>
    </div>
</section>

<!-- Footer -->
<footer class="footer">
    <div class="footer-container">
        <div>
            <h3>FoodFusion</h3>
            <p>Bringing culinary enthusiasts together to share, learn, and celebrate the art of cooking.</p>
            <div class="social-links">
                <a href="#" class="social-link" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                <a href="#" class="social-link" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                <a href="#" class="social-link" aria-label="X"><i class="fab fa-x-twitter"></i></a>
                <a href="#" class="social-link" aria-label="YouTube"><i class="fab fa-youtube"></i></a>
            </div>
        </div>
        <div>
            <h3>Quick Links</h3>
            <ul class="footer-links">
                <li><a href="recipes.php">Recipe Collection</a></li>
                <li><a href="community.php">Community Cookbook</a></li>
                <li><a href="resources.php">Culinary Resources</a></li>
                <li><a href="about.php">About Us</a></li>
            </ul>
        </div>
        <div>
            <h3>Support</h3>
            <ul class="footer-links">
                <li><a href="contact.php">Contact Us</a></li>
                <li><a href="privacy.php">Privacy Policy</a></li>
                <li><a href="cookies.php">Cookie Policy</a></li>
                <li><a href="#">FAQ</a></li>
            </ul>
        </div>
        <div>
            <h3>Newsletter</h3>
            <p>Subscribe to get the latest recipes and cooking tips delivered to your inbox.</p>
            <div style="margin-top: 1rem;">
                <button class="btn btn-primary" onclick="openSignupModal()">Subscribe Now</button>
            </div>
        </div>
    </div>
    <div class="footer-bottom">
        <p>&copy; <?php echo date('Y'); ?> FoodFusion. All rights reserved. Made with <i class="fas fa-heart" style="color: var(--accent-color);" aria-hidden="true"></i> for food lovers.</p>
    </div>
</footer>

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
        const id = item.getAttribute('data-id');
        if (id) window.location.href = 'recipe.php?id=' + id;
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

    // Navbar scroll effect
    window.addEventListener('scroll', () => {
        const navbar = document.querySelector('.navbar');
        if (window.scrollY > 100) {
            navbar.style.background = 'rgba(255,255,255,0.95)';
            navbar.style.backdropFilter = 'blur(10px)';
        } else {
            navbar.style.background = 'var(--primary-bg)';
            navbar.style.backdropFilter = 'none';
        }
    });

        // Modern Events Carousel Controller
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
</script>

<!-- Modern Interactions Script -->
<script src="assets/js/modern-interactions.js"></script>
</body>
</html>