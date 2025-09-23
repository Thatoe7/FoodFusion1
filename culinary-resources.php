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

// Build query with filters
$where = "WHERE resource_type = 'culinary'";
$params = [];

if (!empty($search)) {
    $where .= " AND title LIKE ?";
    $params[] = '%' . $search . '%';
}

try {
    // Get culinary resources with search/filter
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

    // Get popular downloads (simulate with random selection)
    $stmt = $pdo->prepare("
        SELECT resource_id, title, file_url, uploaded_at
        FROM Resources 
        WHERE resource_type = 'culinary'
        ORDER BY RAND()
        LIMIT 3
    ");
    $stmt->execute();
    $popularResources = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    $resources = [];
    $totalResources = 0;
    $popularResources = [];
    error_log("Culinary resources error: " . $e->getMessage());
}

// Resource categories for filtering/display
$resourceCategories = [
    'knife-skills' => ['icon' => 'fa-cut', 'name' => 'Knife Skills', 'color' => '#FF7043'],
    'spice-guide' => ['icon' => 'fa-seedling', 'name' => 'Spices & Seasonings', 'color' => '#66BB6A'],
    'cooking-techniques' => ['icon' => 'fa-fire', 'name' => 'Cooking Techniques', 'color' => '#42A5F5'],
    'meal-planning' => ['icon' => 'fa-calendar-alt', 'name' => 'Meal Planning', 'color' => '#AB47BC'],
    'food-storage' => ['icon' => 'fa-box', 'name' => 'Food Storage', 'color' => '#FFA726'],
    'troubleshooting' => ['icon' => 'fa-tools', 'name' => 'Troubleshooting', 'color' => '#EF5350']
];

function getCategoryFromTitle($title) {
    $title = strtolower($title);
    if (strpos($title, 'knife') !== false) return 'knife-skills';
    if (strpos($title, 'spice') !== false) return 'spice-guide';
    if (strpos($title, 'temperature') !== false || strpos($title, 'sauce') !== false) return 'cooking-techniques';
    if (strpos($title, 'meal') !== false || strpos($title, 'planning') !== false) return 'meal-planning';
    if (strpos($title, 'storage') !== false) return 'food-storage';
    if (strpos($title, 'troubleshooting') !== false || strpos($title, 'bread') !== false) return 'troubleshooting';
    return 'cooking-techniques';
}

function getFormatFromTitle($title) {
    $title = strtolower($title);
    if (strpos($title, 'tutorial') !== false || strpos($title, 'techniques') !== false || strpos($title, 'video') !== false) return 'video';
    return 'pdf';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Culinary Resources - FoodFusion</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/header.css">
    <style>
        :root {
            --primary-bg: #FFFFFF;
            --secondary-bg: #000000ff;
            --primary-text: #212121;
            --secondary-text: #6E6E6E;
            --accent-color: #FF7043;
            --hover-color: #FFA270;
            --divider-color: #E0E0E0;
            --card-shadow: rgba(0, 0, 0, 0.08);
            --transition: all 0.3s ease;
            --success-color: #55da5cff; 
        }
        
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: var(--primary-bg); color: var(--primary-text); line-height: 1.6; }

        /* Page Header */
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
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 200"><path fill="rgba(255,255,255,0.1)" d="M0,100 C150,200 350,0 500,100 C650,200 850,0 1000,100 L1000,200 L0,200 Z"></path></svg>') repeat-x bottom;
        }
        .page-header-content { max-width: 1200px; margin: 0 auto; padding: 0 2rem; position: relative; z-index: 1; }
        .page-header h1 { font-family: 'Poppins', sans-serif; font-size: 3rem; font-weight: 700; margin-bottom: 1rem; }
        .page-header p { font-size: 1.2rem; opacity: 0.9; max-width: 600px; margin: 0 auto 2rem; }
        
        /* Stats Bar */
        .stats-bar {
            background: white;
            border-radius: 50px;
            padding: 1rem 2rem;
            display: inline-flex;
            gap: 2rem;
            box-shadow: 0 8px 30px rgba(0,0,0,0.1);
            margin-top: 1rem;
        }
        .stat-item { text-align: center; }
        .stat-number { font-size: 1.5rem; font-weight: 700; color: var(--accent-color); }
        .stat-label { font-size: 0.9rem; color: var(--secondary-text); }

        /* Main Container */
        .main-container { max-width: 1200px; margin: -30px auto 0; padding: 0 2rem; position: relative; z-index: 2; }

        /* Search Section */
        .search-section {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 8px 30px var(--card-shadow);
            margin-bottom: 3rem;
        }
        .search-form { display: flex; gap: 1rem; margin-bottom: 1.5rem; }
        .search-input {
            flex: 1;
            padding: 0.875rem 1.5rem;
            border: 2px solid var(--divider-color);
            border-radius: 50px;
            font-size: 1rem;
            transition: var(--transition);
        }
        .search-input:focus { outline: none; border-color: var(--accent-color); }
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
        .btn-primary { background: var(--accent-color); color: white; }
        .btn-primary:hover { background: var(--hover-color); transform: translateY(-2px); }
        
        /* Category Pills */
        .category-filters {
            display: flex;
            gap: 0.75rem;
            flex-wrap: wrap;
        }
        .category-pill {
            padding: 0.5rem 1rem;
            border-radius: 25px;
            background: #f8f9fa;
            color: var(--secondary-text);
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        .category-pill:hover, .category-pill.active {
            background: var(--accent-color);
            color: white;
            transform: translateY(-1px);
        }

        /* Popular Resources Sidebar */
        .content-wrapper { display: grid; grid-template-columns: 1fr 300px; gap: 2rem; margin-bottom: 3rem; }
        
        .popular-sidebar {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 8px 30px var(--card-shadow);
            height: fit-content;
            position: sticky;
            top: 100px;
        }
        .sidebar-title {
            font-family: 'Poppins', sans-serif;
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .popular-item {
            padding: 0.75rem 0;
            border-bottom: 1px solid #f0f0f0;
            cursor: pointer;
            transition: var(--transition);
        }
        .popular-item:last-child { border-bottom: none; }
        .popular-item:hover { background: #f8f9fa; margin: 0 -0.75rem; padding-left: 0.75rem; padding-right: 0.75rem; border-radius: 8px; }
        .popular-item-title { font-size: 0.9rem; font-weight: 500; margin-bottom: 0.25rem; }
        .popular-item-meta { font-size: 0.8rem; color: var(--secondary-text); }

        /* Resources Grid */
        .resources-main {
            min-width: 0; /* Prevent grid overflow */
        }
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        .section-title { font-family: 'Poppins', sans-serif; font-size: 1.8rem; font-weight: 600; }
        .results-count { color: var(--secondary-text); font-size: 0.95rem; }

        .resources-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        /* Resource Card */
        .resource-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 20px var(--card-shadow);
            transition: var(--transition);
            position: relative;
        }
        .resource-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 40px rgba(0,0,0,0.15);
        }

        .card-header {
            padding: 1.5rem;
            background: linear-gradient(135deg, var(--accent-color), var(--hover-color));
            color: white;
            position: relative;
        }
        .card-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }
        .card-category {
            font-size: 0.8rem;
            opacity: 0.9;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .card-title {
            font-family: 'Poppins', sans-serif;
            font-size: 1.1rem;
            font-weight: 600;
            margin: 0.5rem 0;
            line-height: 1.3;
        }

        .card-body {
            padding: 1.5rem;
        }
        .card-description {
            color: var(--secondary-text);
            font-size: 0.95rem;
            line-height: 1.5;
            margin-bottom: 1.5rem;
        }

        .card-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .file-info {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--secondary-text);
            font-size: 0.85rem;
        }
        .download-btn {
            background: var(--accent-color);
            color: white;
            border: none;
            border-radius: 8px;
            padding: 0.6rem 1.2rem;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .download-btn:hover {
            background: var(--hover-color);
            transform: translateY(-1px);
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
            font-size: 1.1rem;
            color: var(--secondary-text);
            margin-bottom: 0.5rem;
        }
        .empty-suggestion {
            color: var(--secondary-text);
            font-size: 0.95rem;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .page-header h1 { font-size: 2.2rem; }
            .page-header p { font-size: 1rem; }
            .stats-bar { flex-direction: column; gap: 1rem; text-align: center; }
            .content-wrapper { grid-template-columns: 1fr; }
            .popular-sidebar { position: static; order: -1; }
            .search-form { flex-direction: column; }
            .category-filters { justify-content: center; }
            .section-header { flex-direction: column; align-items: flex-start; gap: 0.5rem; }
            .resources-grid { grid-template-columns: 1fr; }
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
        @keyframes slideIn {
    from {
        transform: translateX(100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

    .notification {
        animation: slideIn 0.3s ease-out;
    }

    /* Video Modal */
    .modal-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.7);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 1000;
        opacity: 0;
        transition: opacity 0.3s ease;
        pointer-events: none;
    }
    .modal-overlay.show {
        opacity: 1;
        pointer-events: auto;
    }
    .modal-content {
        background: white;
        border-radius: 16px;
        width: 90%;
        max-width: 800px;
        box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        transform: scale(0.9);
        transition: transform 0.3s ease;
    }
    .modal-overlay.show .modal-content {
        transform: scale(1);
    }
    .modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1rem 1.5rem;
        border-bottom: 1px solid var(--divider-color);
    }
    .modal-header h3 { font-family: 'Poppins', sans-serif; font-size: 1.2rem; }
    .modal-close {
        background: none;
        border: none;
        font-size: 2rem;
        cursor: pointer;
        color: var(--secondary-text);
    }
    .modal-body {
        padding: 1rem;
    }
    #video-player {
        border-radius: 8px;
        background: #000;
    }

    /* Enhance mobile experience */
    @media (max-width: 480px) {
        .main-container {
            padding: 0 1rem;
        }
        
        .resource-card {
            margin-bottom: 1rem;
        }
        
        .card-footer {
            flex-direction: column;
            gap: 1rem;
            align-items: stretch;
        }
        
        .download-btn {
            justify-content: center;
            width: 100%;
        }
        
        .file-info {
            justify-content: center;
        }
    }
    </style>
</head>
<body>
<?php require_once 'includes/header.php'; ?>

<!-- Page Header -->
<section class="page-header">
    <div class="page-header-content">
        <h1>Culinary Resources</h1>
        <p>Master your cooking skills with our comprehensive collection of guides, charts, and essential culinary references. Download or watch expert-curated resources to elevate your kitchen game.</p>
        
        <div class="stats-bar">
            <div class="stat-item">
                <div class="stat-number"><?php echo $totalResources; ?></div>
                <div class="stat-label">Resources Available</div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?php echo count($resourceCategories); ?></div>
                <div class="stat-label">Categories</div>
            </div>
            <div class="stat-item">
                <div class="stat-number">Free</div>
                <div class="stat-label">Always Free</div>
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
        <h2 class="section-title" style="margin-bottom: 1.5rem;">Upload a Culinary Resource</h2>
        <form action="upload_resource.php" method="post" enctype="multipart/form-data" style="display: flex; gap: 1rem; align-items: center;">
            <input type="text" name="title" placeholder="Resource Title" required style="flex: 1; padding: 0.875rem 1.5rem; border: 2px solid var(--divider-color); border-radius: 50px; font-size: 1rem;">
            <input type="file" name="resourceFile" required style="flex: 1;" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.mp4,.mov,.avi,.mkv">
            <input type="hidden" name="resource_type" value="culinary">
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
    <!-- Search Section -->
    <section class="search-section">
        <form method="GET" class="search-form" id="search-form">
            <input type="text" name="search" class="search-input" placeholder="Search resources..." value="<?php echo h($search); ?>">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-search"></i>
                Search
            </button>
        </form>
        
        <div class="category-filters">
            <a href="?<?php echo http_build_query(array_merge($_GET, ['category' => 'all'])); ?>" 
               class="category-pill <?php echo $category === 'all' ? 'active' : ''; ?>">
                <i class="fas fa-th"></i>
                All Categories
            </a>
            <?php foreach ($resourceCategories as $key => $cat): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['category' => $key])); ?>" 
                   class="category-pill <?php echo $category === $key ? 'active' : ''; ?>">
                    <i class="fas <?php echo h($cat['icon']); ?>"></i>
                    <?php echo h($cat['name']); ?>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Content Wrapper -->
    <div class="content-wrapper">
        <!-- Main Resources -->
        <main class="resources-main">
            <div class="section-header">
                <h2 class="section-title">
                    <?php if ($search): ?>
                        Search Results for "<?php echo h($search); ?>"
                    <?php elseif ($category !== 'all'): ?>
                        <?php echo h($resourceCategories[$category]['name'] ?? 'Category'); ?> Resources
                    <?php else: ?>
                        All Culinary Resources
                    <?php endif; ?>
                </h2>
                <div class="results-count">
                    <?php echo number_format($totalResources); ?> resource<?php echo $totalResources !== 1 ? 's' : ''; ?> found
                </div>
            </div>

            <div class="resources-grid" id="resources-grid">
                <?php if (empty($resources)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">
                            <i class="fas fa-search"></i>
                        </div>
                        <div class="empty-message">No resources found</div>
                        <div class="empty-suggestion">
                            Try adjusting your search terms or browse all categories
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($resources as $resource): 
                        $categoryKey = getCategoryFromTitle($resource['title']);
                        $categoryInfo = $resourceCategories[$categoryKey] ?? $resourceCategories['cooking-techniques'];
                        $uploadDate = new DateTime($resource['uploaded_at']);
                        $file_extension = strtolower(pathinfo($resource['file_url'], PATHINFO_EXTENSION));
                        $video_types = ['mp4', 'mov', 'avi', 'mkv'];
                        $format = in_array($file_extension, $video_types) ? 'video' : 'document';
                        
                        // Generate descriptions based on title
                        $descriptions = [
                            'Essential Knife Skills Guide' => 'Master professional cutting techniques, blade maintenance, and kitchen safety. Complete with grip guides and cut classifications.',
                            'Spice Pairing Chart' => 'Discover perfect spice combinations for any cuisine. Detailed flavor profiles and pairing suggestions for over 100 spices.',
                            'Cooking Temperature Guide' => 'Food safety temperatures and doneness levels for meats, poultry, and seafood. Never overcook or undercook again.',
                            'Sauce Making Basics' => 'Learn the five mother sauces and their derivatives. Step-by-step techniques for perfect emulsions and reductions.',
                            'Bread Baking Troubleshooting' => 'Solve common bread problems with this comprehensive guide. From dense loaves to collapsed dough solutions.',
                            'Meal Planning Template' => 'Streamline your weekly meal prep with our proven planning system. Includes shopping lists and prep schedules.',
                            'Knife Skills Video Tutorial' => 'A visual guide to mastering essential knife cuts, from julienne to brunoise. Perfect for beginners.'
                        ];
                        $description = $descriptions[$resource['title']] ?? 'A comprehensive culinary guide to enhance your cooking skills and knowledge.';
                    ?>
                        <article class="resource-card" data-category="<?php echo h($categoryKey); ?>">
                            <div class="card-header" style="background: linear-gradient(135deg, <?php echo h($categoryInfo['color']); ?>, <?php echo h($categoryInfo['color']); ?>cc);">
                                <div class="card-icon">
                                    <i class="fas <?php echo h($categoryInfo['icon']); ?>"></i>
                                </div>
                                <div class="card-category"><?php echo h($categoryInfo['name']); ?></div>
                                <h3 class="card-title"><?php echo h($resource['title']); ?></h3>
                            </div>
                            
                            <div class="card-body">
                                <p class="card-description">
                                    <?php echo h($description); ?>
                                </p>
                                
                                <div class="card-footer">
                                    <?php if ($format === 'video'): ?>
                                        <div class="file-info">
                                            <i class="fas fa-video"></i>
                                            <span>Video</span>
                                            <span>•</span>
                                            <span><?php echo $uploadDate->format('M j, Y'); ?></span>
                                        </div>
                                        <div style="display:flex; gap:0.5rem;">
                                            <button class="download-btn" onclick="watchVideo('<?php echo h($resource['file_url']); ?>', '<?php echo h(addslashes($resource['title'])); ?>', <?php echo (int)$resource['resource_id']; ?>)">
                                                <i class="fas fa-play"></i>
                                                Watch
                                            </button>
                                            <button class="download-btn" onclick="window.open('<?php echo h($resource['file_url']); ?>','_blank')">
                                                <i class="fas fa-external-link-alt"></i>
                                                Open
                                            </button>
                                            <button class="download-btn" onclick="window.location.href='download.php?id=<?php echo (int)$resource['resource_id']; ?>'">
                                                <i class="fas fa-download"></i>
                                                Download
                                            </button>
                                        </div>
                                    <?php else: ?>
                                        <div class="file-info">
                                            <i class="fas fa-file"></i>
                                            <span>File</span>
                                            <span>•</span>
                                            <span><?php echo $uploadDate->format('M j, Y'); ?></span>
                                        </div>
                                        <div style="display:flex; gap:0.5rem;">
                                            <button class="download-btn" onclick="window.open('<?php echo h($resource['file_url']); ?>','_blank')">
                                                <i class="fas fa-eye"></i>
                                                Preview
                                            </button>
                                            <button class="download-btn" onclick="window.location.href='download.php?id=<?php echo (int)$resource['resource_id']; ?>'">
                                                <i class="fas fa-download"></i>
                                                Download
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </main>

        <!-- Popular Resources Sidebar -->
        <aside class="popular-sidebar">
            <h3 class="sidebar-title">
                <i class="fas fa-fire"></i>
                Popular Resources
            </h3>
            
            <?php if (!empty($popularResources)): ?>
                <?php foreach ($popularResources as $popular): 
                    $file_extension = strtolower(pathinfo($popular['file_url'], PATHINFO_EXTENSION));
                    $video_types = ['mp4', 'mov', 'avi', 'mkv'];
                    $format = in_array($file_extension, $video_types) ? 'video' : 'document';
                ?>
                    <div class="popular-item" 
                         onclick="<?php echo $format === 'video' ? "watchVideo('".h($popular['file_url'])."', '".h(addslashes($popular['title']))."', ".(int)$popular['resource_id'].")" : "window.open('".h($popular['file_url'])."', '_blank')"; ?>">
                        <div class="popular-item-title"><?php echo h($popular['title']); ?></div>
                        <div class="popular-item-meta">
                            <i class="fas <?php echo $format === 'video' ? 'fa-video' : 'fa-file'; ?>" style="margin-right: 4px;"></i>
                            <?php 
                                $categoryKey = getCategoryFromTitle($popular['title']);
                                echo h($resourceCategories[$categoryKey]['name'] ?? 'Guide'); 
                            ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="popular-item">
                    <div class="popular-item-title">No resources yet</div>
                    <div class="popular-item-meta">Be the first to explore!</div>
                </div>
            <?php endif; ?>
            
            <!-- Call to Action -->
            <div style="margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #f0f0f0;">
                <h4 style="font-size: 0.95rem; margin-bottom: 0.5rem;">Need something specific?</h4>
                <p style="font-size: 0.85rem; color: var(--secondary-text); margin-bottom: 1rem;">
                    Can't find what you're looking for? Let us know what resources would help your cooking journey.
                </p>
                <a href="contact.php" class="btn" style="width: 100%; justify-content: center; background: #f8f9fa; color: var(--primary-text); font-size: 0.85rem;">
                    <i class="fas fa-envelope"></i>
                    Request Resource
                </a>
            </div>
        </aside>
    </div>
</div>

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
                <button class="download-btn" id="video-open-btn">
                    <i class="fas fa-external-link-alt"></i> Open in new tab
                </button>
                <button class="download-btn" id="video-download-btn">
                    <i class="fas fa-download"></i> Download
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Footer -->
<?php require_once 'includes/footer.php'; ?>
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
    else if (ext === 'mkv' || ext === 'avi' || ext === 'mov') type = 'video/mp4'; // try best-effort, may not play in all browsers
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
            // fallback to direct file
            window.open(videoUrl, '_blank');
        }
    };
    
    // Handle video loading errors
    player.onerror = () => {
        alert('Error: Could not load the video. The file may be corrupt or in an unsupported format. If it\'s MKV/AVI/MOV, consider downloading to watch locally.');
        closeModal();
    };

    modal.classList.add('show');
    player.play().catch(() => {/* ignore autoplay restrictions */});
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

// Download tracking and functionality
function downloadResource(resourceId, resourceTitle) {
    const btn = event.target.closest('.download-btn');
    if (!btn) return;
    const originalContent = btn.innerHTML;
    btn.innerHTML = '<div class="loading"></div> Downloading...';
    btn.disabled = true;

    setTimeout(() => {
        const link = document.createElement('a');
        link.href = `resources/download.php?id=${resourceId}`;
        link.download = resourceTitle + '.pdf';
        link.target = '_blank';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);

        btn.innerHTML = originalContent;
        btn.disabled = false;

        showNotification(`"${resourceTitle}" download started!`, 'success');
        trackDownload(resourceId, resourceTitle);
    }, 800);
}

// Track downloads for popular resources
function trackDownload(resourceId, resourceTitle) {
    const downloads = JSON.parse(localStorage.getItem('resourceDownloads') || '{}');
    downloads[resourceId] = {
        title: resourceTitle,
        count: (downloads[resourceId]?.count || 0) + 1,
        lastDownload: new Date().toISOString()
    };
    localStorage.setItem('resourceDownloads', JSON.stringify(downloads));
}

// Show notification
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <div style="display: flex; align-items: center; gap: 0.5rem;">
            <i class="fas fa-${type === 'success' ? 'check-circle' : 'info-circle'}"></i>
            <span>${message}</span>
        </div>
    `;
    
    Object.assign(notification.style, {
        position: 'fixed',
        top: '100px',
        right: '20px',
        background: type === 'success' ? '#4CAF50' : '#2196F3',
        color: 'white',
        padding: '1rem 1.5rem',
        borderRadius: '8px',
        boxShadow: '0 4px 12px rgba(0,0,0,0.15)',
        zIndex: '9999',
        transform: 'translateX(100%)',
        transition: 'transform 0.3s ease'
    });

    document.body.appendChild(notification);

    setTimeout(() => {
        notification.style.transform = 'translateX(0)';
    }, 100);

    setTimeout(() => {
        notification.style.transform = 'translateX(100%)';
        setTimeout(() => {
            if (document.body.contains(notification)) {
                document.body.removeChild(notification);
            }
        }, 300);
    }, 3000);
}

// Search functionality
document.getElementById('search-form').addEventListener('submit', function(e) {
    const searchInput = this.querySelector('input[name="search"]');
    const btn = this.querySelector('button');
    
    if (searchInput.value.trim()) {
        btn.innerHTML = '<div class="loading"></div> Searching...';
    }
});

// Filter functionality
document.addEventListener('DOMContentLoaded', function() {
    const categoryPills = document.querySelectorAll('.category-pill');
    categoryPills.forEach(pill => {
        pill.addEventListener('click', function(e) {
            if (!this.classList.contains('active')) {
                this.innerHTML += ' <div class="loading" style="width: 12px; height: 12px;"></div>';
            }
        });
    });

    const cards = document.querySelectorAll('.resource-card');
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, { threshold: 0.1 });

    cards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        card.style.transition = `opacity 0.6s ease ${index * 0.1}s, transform 0.6s ease ${index * 0.1}s`;
        observer.observe(card);
    });

    document.addEventListener('keydown', function(e) {
        if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
            e.preventDefault();
            document.querySelector('.search-input').focus();
        }
        if (e.key === 'Escape') {
            closeModal();
        }
    });

    <?php if ($search && empty($resources)): ?>
        setTimeout(() => {
            document.querySelector('.search-input').focus();
        }, 500);
    <?php endif; ?>
});
</script>

</body>
</html>