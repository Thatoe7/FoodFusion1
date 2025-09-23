<?php
require_once 'includes/session.php';
require_once 'includes/db_connect.php';
date_default_timezone_set('Asia/Yangon');

$pdo = getDB();
$user = getCurrentUser();
$user_logged_in = isLoggedIn();

// Helper functions
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function excerpt($text, $len = 120) {
    $t = trim(strip_tags((string)$text));
    return mb_strlen($t) > $len ? mb_substr($t, 0, $len) . '…' : $t;
}
function formatFileSize($bytes) {
    if ($bytes >= 1048576) return round($bytes / 1048576, 1) . ' MB';
    if ($bytes >= 1024) return round($bytes / 1024, 1) . ' KB';
    return $bytes . ' bytes';
}

// Handle search and filters
$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? 'all';
$level = $_GET['level'] ?? 'all';

// Build query with filters
$where = "WHERE resource_type = 'educational'";
$params = [];

if (!empty($search)) {
    $where .= " AND title LIKE ?";
    $params[] = '%' . $search . '%';
}

try {
    // Get educational resources with search/filter
    $stmt = $pdo->prepare("
        SELECT resource_id, title, file_url, uploaded_at
        FROM Resources 
        {$where}
        ORDER BY uploaded_at DESC
    ");
    $stmt->execute($params);
    $resources = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get resource count for stats
    $totalResources = count($resources);

    // Get featured resources (simulate with random selection)
    $stmt = $pdo->prepare("
        SELECT resource_id, title, file_url, uploaded_at
        FROM Resources 
        WHERE resource_type = 'educational'
        ORDER BY RAND()
        LIMIT 4
    ");
    $stmt->execute();
    $featuredResources = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    $resources = [];
    $totalResources = 0;
    $featuredResources = [];
    error_log("Educational resources error: " . $e->getMessage());
}

// Educational categories for filtering/display
$educationalCategories = [
    'nutrition' => [
        'icon' => 'fa-apple-alt',
        'name' => 'Nutrition Science',
        'color' => '#4CAF50',
        'description' => 'Understanding macros, micros, and balanced eating'
    ],
    'food-science' => [
        'icon' => 'fa-flask',
        'name' => 'Food Science',
        'color' => '#2196F3',
        'description' => 'The chemistry and physics behind cooking'
    ],
    'safety' => [
        'icon' => 'fa-shield-alt',
        'name' => 'Food Safety',
        'color' => '#FF9800',
        'description' => 'Safe handling and storage practices'
    ],
    'history' => [
        'icon' => 'fa-history',
        'name' => 'Culinary History',
        'color' => '#9C27B0',
        'description' => 'Food traditions and cultural evolution'
    ],
    'sustainability' => [
        'icon' => 'fa-leaf',
        'name' => 'Sustainability',
        'color' => '#00BCD4',
        'description' => 'Eco-friendly cooking and food systems'
    ],
    'equipment' => [
        'icon' => 'fa-utensils',
        'name' => 'Kitchen Equipment',
        'color' => '#795548',
        'description' => 'Tools, gadgets, and appliance guides'
    ]
];

// Learning levels
$learningLevels = [
    'beginner' => ['icon' => 'fa-seedling', 'name' => 'Beginner', 'color' => '#81C784'],
    'intermediate' => ['icon' => 'fa-fire', 'name' => 'Intermediate', 'color' => '#FFB74D'],
    'advanced' => ['icon' => 'fa-crown', 'name' => 'Advanced', 'color' => '#E57373']
];

function getCategoryFromTitle($title) {
    $title = strtolower($title);
    if (strpos($title, 'nutrition') !== false) return 'nutrition';
    if (strpos($title, 'safety') !== false) return 'safety';
    if (strpos($title, 'equipment') !== false || strpos($title, 'kitchen') !== false) return 'equipment';
    if (strpos($title, 'seasonal') !== false || strpos($title, 'produce') !== false) return 'sustainability';
    if (strpos($title, 'storage') !== false || strpos($title, 'food safety') !== false) return 'safety';
    if (strpos($title, 'measurement') !== false || strpos($title, 'conversion') !== false) return 'food-science';
    return 'food-science';
}

function getLevelFromTitle($title) {
    $title = strtolower($title);
    if (strpos($title, 'basic') !== false || strpos($title, 'guide') !== false) return 'beginner';
    if (strpos($title, 'advanced') !== false || strpos($title, 'professional') !== false) return 'advanced';
    return 'intermediate';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Educational Resources - FoodFusion</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/header.css">
    <style>
        :root {
            --primary-bg: #FFFFFF;
            --secondary-bg: #000000ff;
            --primary-text: #212121;
            --secondary-text: #6E6E6E;
            --accent-color: #2196F3;
            --hover-color: #42A5F5;
            --divider-color: #E0E0E0;
            --card-shadow: rgba(0, 0, 0, 0.08);
            --transition: all 0.3s ease;
            --success-color: #4CAF50;
            --warning-color: #FF9800;
            --info-color: #00BCD4;
        }
        
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: var(--primary-bg); color: var(--primary-text); line-height: 1.6; }

        /* Page Header with Animated Background */
        .page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 120px 0 60px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        .page-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="rgba(255,255,255,0.1)" fill-opacity="1" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,122.7C672,117,768,139,864,154.7C960,171,1056,181,1152,170.7C1248,160,1344,128,1392,112L1440,96L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>') no-repeat bottom;
            background-size: cover;
            animation: wave 10s linear infinite;
        }
        @keyframes wave {
            0% { transform: translateX(0); }
            100% { transform: translateX(-50%); }
        }
        
        .page-header-content { max-width: 1200px; margin: 0 auto; padding: 0 2rem; position: relative; z-index: 1; }
        .page-header h1 { font-family: 'Poppins', sans-serif; font-size: 3rem; font-weight: 700; margin-bottom: 1rem; }
        .page-header p { font-size: 1.2rem; opacity: 0.95; max-width: 700px; margin: 0 auto 2rem; }
        
        /* Interactive Stats Cards */
        .stats-container {
            display: flex;
            gap: 1.5rem;
            justify-content: center;
            margin-top: 2rem;
            flex-wrap: wrap;
        }
        .stat-card {
            background: rgba(255,255,255,0.15);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 20px;
            padding: 1.5rem 2rem;
            text-align: center;
            transition: var(--transition);
            cursor: pointer;
        }
        .stat-card:hover {
            background: rgba(255,255,255,0.25);
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .stat-icon {
            font-size: 2rem;
            margin-bottom: 0.5rem;
            opacity: 0.9;
        }
        .stat-number { font-size: 1.8rem; font-weight: 700; }
        .stat-label { font-size: 0.9rem; opacity: 0.9; margin-top: 0.25rem; }

        /* Main Container */
        .main-container { max-width: 1200px; margin: -30px auto 0; padding: 0 2rem; position: relative; z-index: 2; }

        /* Category Grid Section */
        .categories-section {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 8px 30px var(--card-shadow);
            margin-bottom: 3rem;
        }
        .categories-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        .categories-title {
            font-family: 'Poppins', sans-serif;
            font-size: 1.8rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        .categories-subtitle {
            color: var(--secondary-text);
            font-size: 1rem;
        }
        
        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 1rem;
        }
        .category-card {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 1.5rem;
            text-align: center;
            transition: var(--transition);
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }
        .category-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--accent-color);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }
        .category-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        }
        .category-card:hover::before {
            transform: scaleX(1);
        }
        .category-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 1.5rem;
            color: white;
            transition: var(--transition);
        }
        .category-card:hover .category-icon {
            transform: scale(1.1) rotate(5deg);
        }
        .category-name {
            font-weight: 600;
            font-size: 0.95rem;
            margin-bottom: 0.25rem;
        }
        .category-count {
            font-size: 0.8rem;
            color: var(--secondary-text);
        }

        /* Search and Filter Section */
        .search-filter-section {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 8px 30px var(--card-shadow);
            margin-bottom: 3rem;
        }
        .search-bar {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        .search-input {
            flex: 1;
            padding: 0.875rem 1.5rem;
            border: 2px solid var(--divider-color);
            border-radius: 50px;
            font-size: 1rem;
            transition: var(--transition);
        }
        .search-input:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(33, 150, 243, 0.1);
        }
        .btn {
            padding: 0.875rem 1.5rem;
            border: none;
            border-radius: 50px;
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        .btn-primary {
            background: var(--accent-color);
            color: white;
        }
        .btn-primary:hover {
            background: var(--hover-color);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(33, 150, 243, 0.3);
        }
        
        /* Level Filter Pills */
        .filter-pills {
            display: flex;
            gap: 0.75rem;
            flex-wrap: wrap;
            align-items: center;
        }
        .filter-label {
            font-weight: 600;
            font-size: 0.9rem;
            margin-right: 0.5rem;
        }
        .level-pill {
            padding: 0.5rem 1rem;
            border-radius: 25px;
            background: #f8f9fa;
            color: var(--secondary-text);
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 500;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            border: 2px solid transparent;
        }
        .level-pill:hover {
            background: var(--accent-color);
            color: white;
            transform: translateY(-1px);
        }
        .level-pill.active {
            background: var(--accent-color);
            color: white;
            border-color: var(--hover-color);
        }

        /* Resources Grid */
        .resources-section {
            margin-bottom: 3rem;
        }
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        .section-title {
            font-family: 'Poppins', sans-serif;
            font-size: 1.8rem;
            font-weight: 600;
        }
        .view-toggle {
            display: flex;
            gap: 0.5rem;
            background: #f8f9fa;
            padding: 0.25rem;
            border-radius: 8px;
        }
        .view-btn {
            padding: 0.5rem 0.75rem;
            background: transparent;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            transition: var(--transition);
            color: var(--secondary-text);
        }
        .view-btn.active {
            background: white;
            color: var(--primary-text);
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .resources-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 1.5rem;
        }

        /* Enhanced Resource Card */
        .resource-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 20px var(--card-shadow);
            transition: var(--transition);
            position: relative;
            display: flex;
            flex-direction: column;
        }
        .resource-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 40px rgba(0,0,0,0.15);
        }

        .card-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: rgba(255,255,255,0.9);
            backdrop-filter: blur(10px);
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            z-index: 1;
        }

        .card-visual {
            height: 180px;
            background: linear-gradient(135deg, var(--accent-color), var(--hover-color));
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .card-visual-icon {
            font-size: 3rem;
            color: white;
            opacity: 0.9;
        }
        .card-visual-pattern {
            position: absolute;
            inset: 0;
            opacity: 0.1;
            background-image: 
                repeating-linear-gradient(45deg, transparent, transparent 35px, rgba(255,255,255,.1) 35px, rgba(255,255,255,.1) 70px);
        }

        .card-content {
            padding: 1.5rem;
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        .card-meta {
            display: flex;
            gap: 1rem;
            margin-bottom: 0.75rem;
            font-size: 0.85rem;
            color: var(--secondary-text);
        }
        .meta-item {
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }
        .card-title {
            font-family: 'Poppins', sans-serif;
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 0.75rem;
            line-height: 1.4;
        }
        .card-description {
            color: var(--secondary-text);
            font-size: 0.95rem;
            line-height: 1.6;
            margin-bottom: 1.5rem;
            flex: 1;
        }

        .card-actions {
            display: flex;
            gap: 0.75rem;
            padding-top: 1rem;
            border-top: 1px solid var(--divider-color);
        }
        .action-btn {
            flex: 1;
            padding: 0.625rem;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        .download-btn {
            background: var(--accent-color);
            color: white;
        }
        .download-btn:hover {
            background: var(--hover-color);
            transform: translateY(-1px);
        }
        .preview-btn {
            background: #f8f9fa;
            color: var(--primary-text);
        }
        .preview-btn:hover {
            background: #e9ecef;
        }

        /* Featured Resources Carousel */
        .featured-section {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 3rem;
        }
        .featured-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        .featured-title {
            font-family: 'Poppins', sans-serif;
            font-size: 1.8rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        .featured-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
        }
        .featured-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            text-align: center;
            transition: var(--transition);
            cursor: pointer;
        }
        .featured-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        .featured-icon {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent-color), var(--hover-color));
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 1.8rem;
            color: white;
        }
        .featured-name {
            font-weight: 600;
            font-size: 1rem;
            margin-bottom: 0.5rem;
        }
        .featured-desc {
            font-size: 0.85rem;
            color: var(--secondary-text);
            line-height: 1.4;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            grid-column: 1 / -1;
        }
        .empty-icon {
            font-size: 4rem;
            color: var(--divider-color);
            margin-bottom: 1rem;
        }
        .empty-message {
            font-size: 1.2rem;
            color: var(--secondary-text);
            margin-bottom: 0.5rem;
        }
        .empty-suggestion {
            color: var(--secondary-text);
            font-size: 0.95rem;
        }

        /* Loading Animation */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 2px solid #f3f3f3;
            border-top: 2px solid var(--accent-color);
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Notification Toast */
        .notification {
            position: fixed;
            top: 100px;
            right: 20px;
            background: white;
            padding: 1rem 1.5rem;
            border-radius: 12px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.15);
            z-index: 9999;
            transform: translateX(400px);
            transition: transform 0.3s ease;
            display: flex;
            align-items: center;
            gap: 1rem;
            max-width: 350px;
        }
        .notification.show {
            transform: translateX(0);
        }
        .notification-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .notification.success .notification-icon {
            background: #E8F5E9;
            color: var(--success-color);
        }
        .notification.info .notification-icon {
            background: #E3F2FD;
            color: var(--accent-color);
        }
        .notification-content {
            flex: 1;
        }
        .notification-title {
            font-weight: 600;
            font-size: 0.95rem;
            margin-bottom: 0.25rem;
        }
        .notification-message {
            font-size: 0.85rem;
            color: var(--secondary-text);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .page-header h1 { font-size: 2.2rem; }
            .page-header p { font-size: 1rem; }
            .stats-container { flex-direction: column; align-items: center; }
            .stat-card { width: 100%; max-width: 300px; }
            .categories-grid { grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); }
            .search-bar { flex-direction: column; }
            .filter-pills { justify-content: center; }
            .section-header { flex-direction: column; align-items: flex-start; gap: 1rem; }
            .resources-grid { grid-template-columns: 1fr; }
            .featured-grid { grid-template-columns: 1fr; }
        }

        @media (max-width: 480px) {
            .main-container { padding: 0 1rem; }
            .categories-grid { grid-template-columns: repeat(2, 1fr); gap: 0.75rem; }
            .category-card { padding: 1rem; }
            .category-icon { width: 50px; height: 50px; font-size: 1.2rem; }
            .card-actions { flex-direction: column; }
            .notification { right: 10px; left: 10px; max-width: none; }
        }

        /* Print Styles */
        @media print {
            .page-header, .search-filter-section, .categories-section, .featured-section { display: none; }
            .resources-grid { grid-template-columns: 1fr; }
            .resource-card { break-inside: avoid; box-shadow: none; border: 1px solid #ddd; }
        }
    </style>
</head>
<body>
<?php require_once 'includes/header.php'; ?>

<!-- Page Header -->
<section class="page-header">
    <div class="page-header-content">
        <h1>Educational Resources</h1>
        <p>Expand your culinary knowledge with our comprehensive educational materials. From food science to nutrition, discover the theory behind the practice.</p>
        
        <div class="stats-container">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-book-open"></i></div>
                <div class="stat-number"><?php echo $totalResources; ?></div>
                <div class="stat-label">Learning Materials</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-graduation-cap"></i></div>
                <div class="stat-number"><?php echo count($educationalCategories); ?></div>
                <div class="stat-label">Topics Covered</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-certificate"></i></div>
                <div class="stat-number">Expert</div>
                <div class="stat-label">Curated Content</div>
            </div>
        </div>
    </div>
</section>

<!-- Main Content -->
<div class="main-container">
    <?php if (isset($_GET['success'])): ?>
        <div class="notification success" style="display: block; margin-bottom: 1rem; background-color: #4CAF50; color: white; padding: 1rem; border-radius: 8px;">
            <?php echo htmlspecialchars($_GET['success']); ?>
        </div>
    <?php endif; ?>
    <?php if (isset($_GET['error'])): ?>
        <div class="notification error" style="display: block; margin-bottom: 1rem; background-color: #f44336; color: white; padding: 1rem; border-radius: 8px;">
            <?php echo htmlspecialchars($_GET['error']); ?>
        </div>
    <?php endif; ?>
    <!-- Upload Section -->
    <?php if ($user_logged_in): ?>
    <section class="upload-section" style="background: #f8f9fa; padding: 2rem; border-radius: 20px; margin-bottom: 2rem; box-shadow: 0 8px 30px var(--card-shadow);">
        <h2 class="section-title" style="margin-bottom: 1.5rem;">Upload an Educational Resource</h2>
        <form action="upload_resource.php" method="post" enctype="multipart/form-data" style="display: flex; gap: 1rem; align-items: center;">
            <input type="text" name="title" placeholder="Resource Title" required style="flex: 1; padding: 0.875rem 1.5rem; border: 2px solid var(--divider-color); border-radius: 50px; font-size: 1rem;">
            <input type="file" name="resourceFile" required style="flex: 1;" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.mp4,.mov,.avi,.mkv">
            <input type="hidden" name="resource_type" value="educational">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-upload"></i>
                Upload
            </button>
        </form>
        <div class="upload-note" style="margin-top: 0.75rem; color: var(--secondary-text); font-size: 0.9rem;">
            Max size: 100MB for documents/images; 500MB for videos (MP4/MOV/AVI/MKV). Allowed types: PDF, JPG, JPEG, PNG, DOC, DOCX, MP4, MOV, AVI, MKV.
        </div>
    </section>
    <?php endif; ?>
    <!-- Categories Section -->
    <section class="categories-section">
        <div class="categories-header">
            <h2 class="categories-title">Explore Learning Topics</h2>
            <p class="categories-subtitle">Choose a category to discover specialized educational content</p>
        </div>
        
        <div class="categories-grid">
            <?php foreach ($educationalCategories as $key => $cat): ?>
                <div class="category-card" onclick="filterByCategory('<?php echo h($key); ?>')">
                    <div class="category-icon" style="background: <?php echo h($cat['color']); ?>;">
                        <i class="fas <?php echo h($cat['icon']); ?>"></i>
                    </div>
                    <div class="category-name"><?php echo h($cat['name']); ?></div>
                    <div class="category-count"><?php echo h($cat['description']); ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Search and Filter Section -->
    <section class="search-filter-section">
        <form method="GET" class="search-bar" id="search-form">
            <input type="text" name="search" class="search-input" 
                   placeholder="Search for educational resources..." 
                   value="<?php echo h($search); ?>">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-search"></i>
                Search Resources
            </button>
        </form>
        
        <div class="filter-pills">
            <span class="filter-label">Difficulty Level:</span>
            <a href="?<?php echo http_build_query(array_merge($_GET, ['level' => 'all'])); ?>" 
               class="level-pill <?php echo $level === 'all' ? 'active' : ''; ?>">
                <i class="fas fa-layer-group"></i>
                All Levels
            </a>
            <?php foreach ($learningLevels as $key => $lvl): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['level' => $key])); ?>" 
                   class="level-pill <?php echo $level === $key ? 'active' : ''; ?>">
                    <i class="fas <?php echo h($lvl['icon']); ?>"></i>
                    <?php echo h($lvl['name']); ?>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Featured Resources -->
    <section class="featured-section">
        <div class="featured-header">
            <h2 class="featured-title">Featured Learning Materials</h2>
        </div>
        
        <div class="featured-grid">
            <?php if (!empty($featuredResources)): ?>
                <?php foreach (array_slice($featuredResources, 0, 4) as $featured): 
                    $categoryKey = getCategoryFromTitle($featured['title']);
                    $categoryInfo = $educationalCategories[$categoryKey] ?? $educationalCategories['food-science'];
                ?>
                    <div class="featured-card" onclick="downloadResourceUrl('<?php echo h($featured['file_url']); ?>', '<?php echo h(addslashes($featured['title'])); ?>')">
                        <div class="featured-icon" style="background: linear-gradient(135deg, <?php echo h($categoryInfo['color']); ?>, <?php echo h($categoryInfo['color']); ?>dd);">
                            <i class="fas <?php echo h($categoryInfo['icon']); ?>"></i>
                        </div>
                        <div class="featured-name"><?php echo h($featured['title']); ?></div>
                        <div class="featured-desc"><?php echo h($categoryInfo['description']); ?></div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="featured-card">
                    <div class="featured-icon">
                        <i class="fas fa-star"></i>
                    </div>
                    <div class="featured-name">Coming Soon</div>
                    <div class="featured-desc">Featured resources will appear here</div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Resources Grid -->
    <section class="resources-section">
        <div class="section-header">
            <h2 class="section-title">
                <?php if ($search): ?>
                    Search Results for "<?php echo h($search); ?>"
                <?php elseif ($category !== 'all'): ?>
                    <?php echo h($educationalCategories[$category]['name'] ?? 'Category'); ?> Resources
                <?php else: ?>
                    All Educational Resources
                <?php endif; ?>
            </h2>
            <div class="view-toggle">
                <button class="view-btn active" onclick="setView('grid')">
                    <i class="fas fa-th"></i>
                </button>
                <button class="view-btn" onclick="setView('list')">
                    <i class="fas fa-list"></i>
                </button>
            </div>
        </div>

        <div class="resources-grid" id="resources-grid">
            <?php if (empty($resources)): ?>
                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="fas fa-book"></i>
                    </div>
                    <div class="empty-message">No resources found</div>
                    <div class="empty-suggestion">
                        Try adjusting your search or explore different categories
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($resources as $resource): 
                    $categoryKey = getCategoryFromTitle($resource['title']);
                    $categoryInfo = $educationalCategories[$categoryKey] ?? $educationalCategories['food-science'];
                    $levelKey = getLevelFromTitle($resource['title']);
                    $levelInfo = $learningLevels[$levelKey] ?? $learningLevels['intermediate'];
                    $uploadDate = new DateTime($resource['uploaded_at']);
                    $file_extension = strtolower(pathinfo($resource['file_url'], PATHINFO_EXTENSION));
                    $video_types = ['mp4', 'mov', 'avi', 'mkv'];
                    $is_video = in_array($file_extension, $video_types);
                    
                    // Generate detailed descriptions based on title
                    $descriptions = [
                        'Food Safety Guidelines' => 'Comprehensive guide covering temperature control, cross-contamination prevention, and HACCP principles for safe food handling.',
                        'Nutrition Basics Infographic' => 'Visual guide to macronutrients, micronutrients, daily values, and balanced meal planning for optimal health.',
                        'Kitchen Equipment Guide' => 'Complete reference for essential and specialized kitchen tools, including selection, maintenance, and proper usage techniques.',
                        'Seasonal Produce Calendar' => 'Month-by-month guide to peak seasons for fruits and vegetables, with storage tips and recipe suggestions.',
                        'Food Storage Tips' => 'Maximize freshness and minimize waste with proper storage techniques for all food types, from pantry staples to fresh produce.',
                        'Cooking Measurement Conversions' => 'Essential conversion charts for metric/imperial measurements, temperature scales, and common ingredient substitutions.'
                    ];
                    $description = $descriptions[$resource['title']] ?? 'An educational resource designed to enhance your culinary knowledge and cooking expertise.';
                ?>
                    <article class="resource-card" data-category="<?php echo h($categoryKey); ?>" data-level="<?php echo h($levelKey); ?>">
                        <div class="card-badge" style="color: <?php echo h($levelInfo['color']); ?>;">
                            <i class="fas <?php echo h($levelInfo['icon']); ?>"></i> <?php echo h($levelInfo['name']); ?>
                        </div>
                        
                        <div class="card-visual" style="background: linear-gradient(135deg, <?php echo h($categoryInfo['color']); ?>, <?php echo h($categoryInfo['color']); ?>dd);">
                            <div class="card-visual-pattern"></div>
                            <div class="card-visual-icon">
                                <i class="fas <?php echo h($categoryInfo['icon']); ?>"></i>
                            </div>
                        </div>
                        
                        <div class="card-content">
                            <div class="card-meta">
                                <div class="meta-item">
                                    <i class="fas fa-folder"></i>
                                    <?php echo h($categoryInfo['name']); ?>
                                </div>
                                <div class="meta-item">
                                    <i class="fas fa-calendar"></i>
                                    <?php echo $uploadDate->format('M j, Y'); ?>
                                </div>
                            </div>
                            
                            <h3 class="card-title"><?php echo h($resource['title']); ?></h3>
                            <p class="card-description"><?php echo h($description); ?></p>
                            
                            <div class="card-actions">
                                <?php if ($is_video): ?>
                                    <button class="action-btn download-btn" onclick="watchVideo('<?php echo h($resource['file_url']); ?>', '<?php echo h(addslashes($resource['title'])); ?>', <?php echo (int)$resource['resource_id']; ?>)">
                                        <i class="fas fa-play"></i>
                                        Watch
                                    </button>
                                    <button class="action-btn preview-btn" onclick="previewResourceUrl('<?php echo h($resource['file_url']); ?>', '<?php echo h(addslashes($resource['title'])); ?>')">
                                        <i class="fas fa-external-link-alt"></i>
                                        Open
                                    </button>
                                    <button class="action-btn download-btn" onclick="window.location.href='download.php?id=<?php echo (int)$resource['resource_id']; ?>'">
                                        <i class="fas fa-download"></i>
                                        Download
                                    </button>
                                <?php else: ?>
                                    <button class="action-btn preview-btn" onclick="previewResourceUrl('<?php echo h($resource['file_url']); ?>', '<?php echo h(addslashes($resource['title'])); ?>')">
                                        <i class="fas fa-eye"></i>
                                        Preview
                                    </button>
                                    <button class="action-btn download-btn" onclick="window.location.href='download.php?id=<?php echo (int)$resource['resource_id']; ?>'">
                                        <i class="fas fa-download"></i>
                                        Download
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>
</div>

<!-- Footer -->
<?php require_once 'includes/footer.php'; ?>

<!-- Video Modal -->
<div id="video-modal" class="modal-overlay">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="video-modal-title"></h3>
            <button class="modal-close" onclick="closeModal()">&times;</button>
        </div>
        <div class="modal-body">
            <video id="video-player" width="100%" controls controlsList="nodownload">
                <source id="video-source" src="" type="video/mp4">
                Your browser does not support the video tag.
            </video>
            <div style="display:flex; gap:0.5rem; margin-top:0.75rem; justify-content:flex-end;">
                <button class="action-btn preview-btn" id="video-open-btn">
                    <i class="fas fa-external-link-alt"></i> Open in new tab
                </button>
                <button class="action-btn download-btn" id="video-download-btn">
                    <i class="fas fa-download"></i> Download
                </button>
            </div>
        </div>
    </div>
</div>

<script src="assets/js/dropdown.js"></script>
<script>
// Video Modal functionality
function setVideoSource(player, src) {
    const source = document.getElementById('video-source');
    source.src = src;
    // Guess MIME type from extension
    const ext = src.split('.').pop().toLowerCase();
    let type = 'video/mp4';
    if (ext === 'webm') type = 'video/webm';
    else if (ext === 'ogg' || ext === 'ogv') type = 'video/ogg';
    else if (ext === 'mkv' || ext === 'avi' || ext === 'mov') type = 'video/mp4'; // best-effort
    source.type = type;
    player.load();
}

function watchVideo(videoUrl, resourceTitle, resourceId = null) {
    const modal = document.getElementById('video-modal');
    const player = document.getElementById('video-player');
    const titleEl = document.getElementById('video-modal-title');

    setVideoSource(player, videoUrl);
    titleEl.textContent = resourceTitle;

    const openBtn = document.getElementById('video-open-btn');
    const downloadBtn = document.getElementById('video-download-btn');
    openBtn.onclick = () => window.open(videoUrl, '_blank');
    downloadBtn.onclick = () => {
        if (resourceId) {
            window.location.href = 'download.php?id=' + encodeURIComponent(resourceId);
        } else {
            window.open(videoUrl, '_blank');
        }
    };

    // Handle video loading errors
    player.onerror = () => {
        alert('Error: Could not load the video. If it\'s MKV/AVI/MOV, download to watch locally.');
        closeModal();
    };

    modal.classList.add('show');
    player.play().catch(() => {});
}

function closeModal() {
    const modal = document.getElementById('video-modal');
    const player = document.getElementById('video-player');

    modal.classList.remove('show');
    player.pause();
    player.src = ''; // Unload the video to stop background playback
}

// Close modal if overlay is clicked
document.getElementById('video-modal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeModal();
    }
});

// State management
let currentView = 'grid';
let downloadQueue = [];

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    initializeAnimations();
    setupKeyboardShortcuts();
    loadUserPreferences();
});

// Download functionality with progress tracking
function downloadResourceUrl(fileUrl, resourceTitle) {
    const btn = event.target.closest('.download-btn, .featured-card');
    const originalContent = btn ? btn.innerHTML : '';

    if (btn && btn.classList.contains('download-btn')) {
        btn.innerHTML = '<div class="loading"></div> Downloading...';
        btn.disabled = true;
    }

    simulateDownload(Date.now(), resourceTitle, (progress) => {
        if (btn && btn.classList.contains('download-btn')) {
            btn.innerHTML = `<div class=\"loading\"></div> ${progress}%`;
        }
    }).then(() => {
        const link = document.createElement('a');
        link.href = fileUrl;
        link.download = '';
        link.target = '_blank';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);

        if (btn && btn.classList.contains('download-btn')) {
            btn.innerHTML = originalContent;
            btn.disabled = false;
        }

        showNotification({
            type: 'success',
            title: 'Download Started',
            message: `"${resourceTitle}" is opening...`
        });

        trackResourceEngagement(fileUrl, 'download');
    }).catch(() => {
        if (btn && btn.classList.contains('download-btn')) {
            btn.innerHTML = originalContent;
            btn.disabled = false;
        }
        showNotification({
            type: 'error',
            title: 'Download Failed',
            message: 'Please try again later.'
        });
    });
}

function previewResourceUrl(fileUrl, resourceTitle) {
    showNotification({
        type: 'info',
        title: 'Opening Preview',
        message: `Loading preview for "${resourceTitle}"...`
    });
    trackResourceEngagement(fileUrl, 'preview');
    setTimeout(() => {
        window.open(fileUrl, '_blank');
    }, 300);
}

// Filter by category
function filterByCategory(category) {
    const url = new URL(window.location);
    url.searchParams.set('category', category);
    window.location.href = url.toString();
}

// View toggle functionality
function setView(view) {
    currentView = view;
    const grid = document.getElementById('resources-grid');
    const buttons = document.querySelectorAll('.view-btn');
    
    buttons.forEach(btn => {
        btn.classList.remove('active');
        if (btn.innerHTML.includes(view === 'grid' ? 'fa-th' : 'fa-list')) {
            btn.classList.add('active');
        }
    });

    if (view === 'list') {
        grid.style.gridTemplateColumns = '1fr';
    } else {
        grid.style.gridTemplateColumns = 'repeat(auto-fill, minmax(320px, 1fr))';
    }

    // Save preference
    localStorage.setItem('resourceViewPreference', view);
}

// Simulate download with progress
function simulateDownload(resourceId, title, onProgress) {
    return new Promise((resolve, reject) => {
        let progress = 0;
        const interval = setInterval(() => {
            progress += Math.random() * 30;
            if (progress >= 100) {
                progress = 100;
                clearInterval(interval);
                onProgress(progress);
                resolve();
            } else {
                onProgress(Math.floor(progress));
            }
        }, 200);
    });
}

// Enhanced notification system
function showNotification(options) {
    const notification = document.createElement('div');
    notification.className = `notification ${options.type}`;
    notification.innerHTML = `
        <div class="notification-icon">
            <i class="fas fa-${getNotificationIcon(options.type)}"></i>
        </div>
        <div class="notification-content">
            <div class="notification-title">${options.title}</div>
            <div class="notification-message">${options.message}</div>
        </div>
    `;

    document.body.appendChild(notification);

    // Animate in
    setTimeout(() => {
        notification.classList.add('show');
    }, 100);

    // Auto dismiss
    setTimeout(() => {
        notification.classList.remove('show');
        setTimeout(() => {
            document.body.removeChild(notification);
        }, 300);
    }, 4000);
}

function getNotificationIcon(type) {
    const icons = {
        success: 'check-circle',
        error: 'exclamation-circle',
        info: 'info-circle',
        warning: 'exclamation-triangle'
    };
    return icons[type] || 'info-circle';
}

// Track resource engagement
function trackResourceEngagement(resourceId, action) {
    const engagements = JSON.parse(localStorage.getItem('resourceEngagements') || '{}');
    if (!engagements[resourceId]) {
        engagements[resourceId] = { downloads: 0, previews: 0 };
    }
    
    if (action === 'download') {
        engagements[resourceId].downloads++;
    } else if (action === 'preview') {
        engagements[resourceId].previews++;
    }
    
    engagements[resourceId].lastAccessed = new Date().toISOString();
    localStorage.setItem('resourceEngagements', JSON.stringify(engagements));
}

// Initialize animations
function initializeAnimations() {
    // Animate cards on scroll
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry, index) => {
            if (entry.isIntersecting) {
                setTimeout(() => {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }, index * 50);
            }
        });
    }, { threshold: 0.1 });

    document.querySelectorAll('.resource-card, .featured-card, .category-card').forEach(card => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
        observer.observe(card);
    });
}

// Keyboard shortcuts
function setupKeyboardShortcuts() {
    document.addEventListener('keydown', function(e) {
        // Ctrl/Cmd + K to focus search
        if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
            e.preventDefault();
            document.querySelector('.search-input').focus();
        }
        
        // Ctrl/Cmd + G to toggle grid/list view
        if ((e.ctrlKey || e.metaKey) && e.key === 'g') {
            e.preventDefault();
            setView(currentView === 'grid' ? 'list' : 'grid');
        }
    });
}

// Load user preferences
function loadUserPreferences() {
    const viewPreference = localStorage.getItem('resourceViewPreference');
    if (viewPreference) {
        setView(viewPreference);
    }
}

// Search form enhancement
document.getElementById('search-form').addEventListener('submit', function(e) {
    const searchInput = this.querySelector('input[name="search"]');
    const btn = this.querySelector('button');
    
    if (searchInput.value.trim()) {
        btn.innerHTML = '<div class="loading"></div> Searching...';
    }
});

// Auto-focus search if there are no results
<?php if ($search && empty($resources)): ?>
setTimeout(() => {
    document.querySelector('.search-input').focus();
    document.querySelector('.search-input').select();
}, 500);
<?php endif; ?>
</script>

</body>
</html>