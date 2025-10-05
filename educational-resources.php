<?php
/**
 * FoodFusion - Educational Resources Page
 * Dynamic page displaying downloadable educational materials
 */

// Include necessary files
require_once 'includes/db_connect.php';
require_once 'includes/session.php';

// Get current user info
$user_logged_in = isLoggedIn();
$user = getCurrentUser();

// Initialize variables
$resources = [];
$types = [];
$selectedType = isset($_GET['type']) ? (int)$_GET['type'] : 0;
$searchQuery = isset($_GET['search']) ? trim($_GET['search']) : '';
$educational_category_id = 2; // Assuming '2' is the ID for Educational Resources

try {
    $pdo = getDB();
    
    // Get all resource types
    $stmt = $pdo->prepare("SELECT * FROM resource_types ORDER BY type_name");
    $stmt->execute();
    $types = $stmt->fetchAll();
    
    // Build query for resources
    // KEY CHANGE: Filtering for the educational category
    $whereConditions = ["r.category_id = ?"];
    $params = [$educational_category_id];
    
    if ($selectedType > 0) {
        $whereConditions[] = "r.type_id = ?";
        $params[] = $selectedType;
    }
    
    if (!empty($searchQuery)) {
        $whereConditions[] = "(r.title LIKE ? OR r.description LIKE ?)";
        $params[] = "%$searchQuery%";
        $params[] = "%$searchQuery%";
    }
    
    $whereClause = implode(" AND ", $whereConditions);
    
    // Get resources with user and type information
    $sql = "SELECT r.*, u.first_name, u.last_name, rt.type_name 
            FROM resources r 
            LEFT JOIN Users u ON r.user_id = u.user_id 
            LEFT JOIN resource_types rt ON r.type_id = rt.type_id 
            WHERE $whereClause 
            ORDER BY r.uploaded_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $resources = $stmt->fetchAll();
    
} catch (Exception $e) {
    error_log("Error fetching educational resources: " . $e->getMessage());
    $error_message = "Unable to load educational resources. Please try again later.";
}

// Function to get file icon based on type (can be expanded for educational types)
function getFileIcon($type_name) {
    switch (strtolower($type_name)) {
        case 'pdf':
            return 'fas fa-file-pdf';
        case 'video':
            return 'fas fa-video';
        case 'infographic':
            return 'fas fa-chart-pie';
        case 'tutorial':
            return 'fas fa-chalkboard-teacher';
        case 'article':
            return 'fas fa-newspaper';
        case 'e-book':
            return 'fas fa-book-open';
        default:
            return 'fas fa-file-alt';
    }
}

// Function to get file size
function getFileSize($filePath) {
    $fullPath = __DIR__ . '/uploads/resources/' . basename($filePath);
    if (file_exists($fullPath)) {
        $bytes = filesize($fullPath);
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        } else {
            return $bytes . ' bytes';
        }
    }
    return 'Unknown';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Educational Resources - FoodFusion</title>
    <meta name="description" content="Explore educational materials on nutrition, food science, and sustainable practices. Download infographics, articles, and video lectures from experts.">
    
    <!-- Stylesheets -->
    <link rel="stylesheet" href="assets/css/header.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        /* ========== GLOBAL IMPROVEMENTS ========== */
        :root {
            --primary: #1C1C1C;
            --secondary: #2d2d2d;
            --light: #f5f6fa;
            --dark: #1a1d29;
            --gray: #6b7280;
            --accent: #1D976C;
            --accent-light: #93F9B9;
            --accent-gradient: linear-gradient(135deg, var(--accent) 0%, var(--accent-light) 100%);
            --card-radius: 15px;
            --transition: all 0.3s ease;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Poppins', sans-serif;
            color: var(--light);
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            padding-top: 80px;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased; 
            -moz-osx-font-smoothing: grayscale;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* ========== HERO SECTION ========== */
        .hero-section {
            background-image: linear-gradient(rgba(0,0,0,0.7), rgba(0,0,0,0.7)), var(--accent-gradient);
            background-size: cover;
            background-position: center;
            padding: 80px 0;
            border-radius: var(--card-radius);
            margin-bottom: 40px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .hero-section::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background-image: url('data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 40 40"%3E%3Cg fill-rule="evenodd"%3E%3Cg fill="%23ffffff" fill-opacity="0.1"%3E%3Cpath d="M0 38.59l2.83-2.83 1.41 1.41L1.41 40H0v-1.41zM0 1.4l2.83 2.83 1.41-1.41L1.41 0H0v1.41zM38.59 40l-2.83-2.83 1.41-1.41L40 38.59V40h-1.41zM40 1.41l-2.83 2.83-1.41-1.41L38.59 0H40v1.41zM20 18.6l2.83-2.83 1.41 1.41L21.41 20l2.83 2.83-1.41 1.41L20 21.41l-2.83 2.83-1.41-1.41L18.59 20l-2.83-2.83 1.41-1.41L20 18.59z"/%3E%3C/g%3E%3C/g%3E%3C/svg%3E');
            z-index: 0;
        }

        .hero-content {
            position: relative;
            z-index: 1;
            max-width: 800px;
            margin: 0 auto;
            padding: 0 2rem;
        }

        .hero-title {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 1rem;
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .hero-subtitle {
            font-size: 1.25rem;
            opacity: 0.9;
            margin-bottom: 2rem;
            line-height: 1.6;
        }

        /* ========== UPLOAD BUTTON ========== */
        .upload-section {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 2rem;
        }

        .upload-btn {
            background: var(--accent);
            color: white;
            font-weight: 600;
            border-radius: 8px;
            padding: 0.75rem 2rem;
            border: none;
            box-shadow: 0 2px 8px rgba(29,151,108,0.08);
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .upload-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(29,151,108,0.2);
        }

        /* ========== UPLOAD MODAL ========== */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(0,0,0,0.7);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: var(--secondary);
            border-radius: 16px;
            max-width: 500px;
            width: 100%;
            padding: 2rem;
            box-shadow: 0 8px 32px rgba(0,0,0,0.3);
            position: relative;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .modal-close {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--light);
            cursor: pointer;
            opacity: 0.7;
            transition: var(--transition);
        }

        .modal-close:hover {
            opacity: 1;
        }

        .modal-title {
            margin-bottom: 1.5rem;
            color: var(--accent);
            font-weight: 700;
            font-size: 1.5rem;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-label {
            display: block;
            font-weight: 500;
            margin-bottom: 0.5rem;
            color: var(--light);
        }

        .form-input, .form-select {
            width: 100%;
            padding: 0.75rem;
            border-radius: 6px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(255, 255, 255, 0.05);
            color: var(--light);
            font-size: 1rem;
            transition: var(--transition);
        }

        .form-input:focus, .form-select:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(29, 151, 108, 0.1);
        }

        .submit-btn {
            background: var(--accent);
            color: white;
            width: 100%;
            font-weight: 600;
            border-radius: 8px;
            padding: 0.75rem;
            border: none;
            cursor: pointer;
            transition: var(--transition);
            margin-top: 1rem;
        }

        .submit-btn:hover {
            background: var(--accent-light);
        }

        /* ========== STATS SECTION ========== */
        .stats-section {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 3rem;
        }

        .stat-card {
            background: var(--secondary);
            padding: 1.5rem;
            border-radius: var(--card-radius);
            box-shadow: 0 6px 18px rgba(0,0,0,0.12);
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: var(--transition);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        }

        .stat-icon {
            font-size: 2rem;
            color: var(--accent);
            margin-bottom: 0.5rem;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--light);
            margin-bottom: 0.25rem;
        }

        .stat-label {
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.9rem;
        }

        /* ========== FILTERS SECTION ========== */
        .filters-section {
            background: var(--secondary);
            padding: 2rem;
            border-radius: var(--card-radius);
            box-shadow: 0 6px 18px rgba(0,0,0,0.12);
            margin-bottom: 3rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .filters-title {
            margin-bottom: 1.5rem;
            color: var(--light);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .filters-title i {
            color: var(--accent);
        }

        .filters-grid {
            display: grid;
            grid-template-columns: 1fr 200px 200px auto;
            gap: 1rem;
            align-items: end;
        }

        .search-box {
            position: relative;
        }

        .search-input {
            width: 100%;
            padding: 0.75rem 1rem 0.75rem 3rem;
            border: 2px solid rgba(255, 255, 255, 0.1);
            border-radius: 6px;
            font-size: 1rem;
            transition: var(--transition);
            background: rgba(255, 255, 255, 0.05);
            color: var(--light);
        }

        .search-input:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(29, 151, 108, 0.1);
        }

        .search-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: rgba(255, 255, 255, 0.5);
        }

        .filter-btn {
            width: 100%;
            background: var(--accent);
            color: white;
            border: none;
            padding: 0.75rem 1rem;
            border-radius: 6px;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .filter-btn:hover {
            background: var(--accent-light);
            transform: translateY(-2px);
        }

        .clear-filters {
            background: var(--gray);
            color: white;
            border: none;
            padding: 0.75rem 1rem;
            border-radius: 6px;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .clear-filters:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        /* ========== RESOURCES GRID ========== */
        .resources-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 2rem;
        }

        .resource-card {
            background: var(--secondary);
            border-radius: var(--card-radius);
            box-shadow: 0 6px 18px rgba(0,0,0,0.12);
            overflow: hidden;
            transition: var(--transition);
            border: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            flex-direction: column;
        }

        .resource-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.2);
        }

        .resource-header {
            padding: 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .resource-type {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: var(--accent-gradient);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            margin-bottom: 1rem;
        }

        .resource-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--light);
            margin-bottom: 0.5rem;
            line-height: 1.3;
        }

        .resource-description {
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.9rem;
            line-height: 1.5;
        }

        .resource-body {
            padding: 1.5rem;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }

        .resource-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            font-size: 0.85rem;
            color: rgba(255, 255, 255, 0.7);
        }

        .resource-author {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .resource-size {
            background: rgba(255, 255, 255, 0.1);
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
            font-weight: 500;
        }

        .download-btn {
            width: 100%;
            background: var(--accent-gradient);
            color: white;
            border: none;
            padding: 0.75rem 1rem;
            border-radius: 6px;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            text-decoration: none;
            margin-top: auto;
        }

        .download-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(29, 151, 108, 0.3);
        }

        .delete-resource-btn {
            margin-top: 0.75rem;
            width: 100%;
            background: #f44336;
            color: white;
            border: none;
            border-radius: 6px;
            padding: 0.5rem;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .delete-resource-btn:hover {
            background: #d32f2f;
        }

        /* ========== EMPTY STATE ========== */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: rgba(255, 255, 255, 0.7);
        }

        .empty-icon {
            font-size: 4rem;
            color: rgba(255, 255, 255, 0.2);
            margin-bottom: 1rem;
        }

        .empty-state h3 {
            margin-bottom: 1rem;
            color: var(--light);
        }

        .empty-state p {
            margin-bottom: 1.5rem;
        }

        .empty-state .btn {
            background: var(--accent);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 6px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: var(--transition);
        }

        .empty-state .btn:hover {
            background: var(--accent-light);
        }

        /* ========== ALERT ========== */
        .alert {
            padding: 1rem;
            border-radius: 6px;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .alert-error {
            background: rgba(244, 67, 54, 0.1);
            border: 1px solid rgba(244, 67, 54, 0.3);
            color: #f44336;
        }

        /* ========== RESPONSIVE DESIGN ========== */
        @media (max-width: 992px) {
            .filters-grid {
                grid-template-columns: 1fr 1fr;
                gap: 1rem;
            }
            
            .resources-grid {
                grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .hero-title {
                font-size: 2.5rem;
            }
            
            .filters-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .resources-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-section {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 576px) {
            .hero-title {
                font-size: 2rem;
            }
            
            .stats-section {
                grid-template-columns: 1fr;
            }
            
            .upload-section {
                justify-content: center;
            }
            
            .upload-btn {
                width: 100%;
            }
        }

        /* ========== ANIMATIONS ========== */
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
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <!-- Hero Section -->
    <section class="hero-section">
        <div class="hero-content">
            <h1 class="hero-title">Educational Resources</h1>
            <p class="hero-subtitle">
                Deepen your understanding of food science, nutrition, and sustainable culinary practices. 
                Explore a curated library of articles, infographics, and expert tutorials.
            </p>
        </div>
    </section>
    
    <!-- Main Content -->
    <div class="container">
        <!-- Upload Button -->
        <div class="upload-section">
            <?php if ($user_logged_in): ?>
                <button id="show-upload-modal" class="upload-btn">
                    <i class="fas fa-upload"></i> Upload Resource
                </button>
            <?php endif; ?>
        </div>

        <!-- Upload Modal -->
        <div id="upload-modal" class="modal-overlay">
            <div class="modal-content">
                <button id="close-upload-modal" class="modal-close">
                    <i class="fas fa-times"></i>
                </button>
                <h2 class="modal-title">Upload Educational Resource</h2>
                <form id="upload-resource-form" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="resource-title" class="form-label">Title</label>
                        <input type="text" id="resource-title" name="title" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label for="resource-description" class="form-label">Description</label>
                        <textarea id="resource-description" name="description" class="form-input" required></textarea>
                    </div>
                    <div class="form-group">
                        <label for="resource-type" class="form-label">Type</label>
                        <select id="resource-type" name="type_id" class="form-select" required>
                            <option value="">Select type</option>
                            <?php foreach ($types as $type): ?>
                                <option value="<?php echo $type['type_id']; ?>"><?php echo htmlspecialchars($type['type_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="resource-file" class="form-label">File</label>
                        <input type="file" id="resource-file" name="file" class="form-input" required>
                    </div>
                    <input type="hidden" name="category_id" value="<?php echo $educational_category_id; ?>">
                    <button type="submit" class="submit-btn">Upload</button>
                    <div id="upload-feedback" class="form-group" style="margin-top: 1rem;"></div>
                </form>
            </div>
        </div>

        <!-- Stats Section -->
        <section class="stats-section">
            <div class="stat-card animate-fade delay-1">
                <div class="stat-icon"><i class="fas fa-chart-pie"></i></div>
                <div class="stat-number"><?php echo count(array_filter($resources, function($r) { return strtolower($r['type_name']) === 'infographic'; })); ?></div>
                <div class="stat-label">Infographics</div>
            </div>
            <div class="stat-card animate-fade delay-2">
                <div class="stat-icon"><i class="fas fa-book-open"></i></div>
                <div class="stat-number"><?php echo count(array_filter($resources, function($r) { return strtolower($r['type_name']) === 'article'; })); ?></div>
                <div class="stat-label">Articles & Guides</div>
            </div>
            <div class="stat-card animate-fade delay-3">
                <div class="stat-icon"><i class="fas fa-video"></i></div>
                <div class="stat-number"><?php echo count(array_filter($resources, function($r) { return strtolower($r['type_name']) === 'video'; })); ?></div>
                <div class="stat-label">Video Lectures</div>
            </div>
            <div class="stat-card animate-fade delay-4">
                <div class="stat-icon"><i class="fas fa-graduation-cap"></i></div>
                <div class="stat-number"><?php echo count($resources); ?></div>
                <div class="stat-label">Total Resources</div>
            </div>
        </section>
        
        <!-- Filters Section -->
        <section class="filters-section animate-fade">
            <h3 class="filters-title">
                <i class="fas fa-filter"></i>
                Find Learning Materials
            </h3>
            
            <form method="GET" class="filters-grid">
                <div class="search-box">
                    <label for="search" class="form-label">Search Resources</label>
                    <input type="text" id="search" name="search" class="search-input" placeholder="Search by title or topic..." value="<?php echo htmlspecialchars($searchQuery); ?>">
                    <i class="fas fa-search search-icon"></i>
                </div>
                
                <div>
                    <label for="type" class="form-label">Resource Type</label>
                    <select name="type" id="type" class="form-select">
                        <option value="0">All Types</option>
                        <?php foreach ($types as $type): ?>
                            <option value="<?php echo $type['type_id']; ?>" <?php echo ($selectedType == $type['type_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($type['type_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <button type="submit" class="filter-btn">
                        <i class="fas fa-search"></i>
                        Filter
                    </button>
                </div>
                
                <div>
                    <?php if ($selectedType > 0 || !empty($searchQuery)): ?>
                        <a href="educational-resources.php" class="clear-filters">
                            <i class="fas fa-times"></i>
                            Clear
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </section>
        
        <!-- Resources Grid -->
        <section class="resources-section">
            <?php if (isset($error_message)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php elseif (empty($resources)): ?>
                <div class="empty-state">
                    <div class="empty-icon"><i class="fas fa-books"></i></div>
                    <h3>No Learning Materials Found</h3>
                    <p>
                        <?php if ($selectedType > 0 || !empty($searchQuery)): ?>
                            No resources match your search. Please adjust your filters.
                        <?php else: ?>
                            Our library is always growing. Check back soon for new educational content!
                        <?php endif; ?>
                    </p>
                    <?php if ($selectedType > 0 || !empty($searchQuery)): ?>
                        <a href="educational-resources.php" class="btn">
                            <i class="fas fa-sync-alt"></i>
                            View All Resources
                        </a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="resources-grid">
                    <?php foreach ($resources as $index => $resource): ?>
                        <div class="resource-card animate-fade delay-<?php echo ($index % 4) + 1; ?>">
                            <div class="resource-header">
                                <div class="resource-type">
                                    <i class="<?php echo getFileIcon($resource['type_name']); ?>"></i>
                                    <?php echo htmlspecialchars($resource['type_name']); ?>
                                </div>
                                <h3 class="resource-title"><?php echo htmlspecialchars($resource['title']); ?></h3>
                                <p class="resource-description"><?php echo htmlspecialchars($resource['description']); ?></p>
                            </div>
                            <div class="resource-body">
                                <div class="resource-meta">
                                    <div class="resource-author">
                                        <i class="fas fa-user-graduate"></i>
                                        <?php echo htmlspecialchars($resource['first_name'] . ' ' . $resource['last_name']); ?>
                                    </div>
                                    <div class="resource-size">
                                        <?php echo getFileSize($resource['file_path']); ?>
                                    </div>
                                </div>
                                <a href="api/track_download.php?resource_id=<?php echo $resource['resource_id']; ?>" class="download-btn" target="_blank">
                                    <i class="fas fa-download"></i>
                                    Download Material
                                </a>
                                <?php if ($user_logged_in && $user && $user['user_id'] == $resource['user_id']): ?>
                                    <button class="delete-resource-btn" data-resource-id="<?php echo $resource['resource_id']; ?>">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <!-- Scripts -->
    <script>
        // Auto-submit form on select change
        document.getElementById('type').addEventListener('change', function() {
            this.form.submit();
        });

        // Upload Modal Logic
        const uploadModal = document.getElementById('upload-modal');
        const showUploadBtn = document.getElementById('show-upload-modal');
        const closeUploadBtn = document.getElementById('close-upload-modal');
        if (showUploadBtn) showUploadBtn.onclick = () => { uploadModal.style.display = 'flex'; };
        if (closeUploadBtn) closeUploadBtn.onclick = () => { uploadModal.style.display = 'none'; document.getElementById('upload-feedback').innerHTML = ''; };
        window.onclick = function(e) { if (e.target === uploadModal) { uploadModal.style.display = 'none'; document.getElementById('upload-feedback').innerHTML = ''; } };

        // AJAX Upload
        const uploadForm = document.getElementById('upload-resource-form');
        if (uploadForm) {
            uploadForm.onsubmit = function(e) {
                e.preventDefault();
                const feedback = document.getElementById('upload-feedback');
                feedback.innerHTML = '<span style="color:#888;"><i class="fas fa-spinner fa-spin"></i> Uploading...</span>';
                const formData = new FormData(uploadForm);
                fetch('api/upload_resource.php', {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        feedback.innerHTML = '<span style="color:var(--accent);"><i class="fas fa-check-circle"></i> ' + data.message + '</span>';
                        setTimeout(() => { location.reload(); }, 1200);
                    } else {
                        feedback.innerHTML = '<span style="color:#f44336;"><i class="fas fa-times-circle"></i> ' + (data.message || 'Upload failed.') + '</span>';
                    }
                })
                .catch(() => {
                    feedback.innerHTML = '<span style="color:#f44336;"><i class="fas fa-times-circle"></i> Upload failed. Try again.</span>';
                });
            }
        }

        // Delete Resource
        document.querySelectorAll('.delete-resource-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                if (!confirm('Are you sure you want to delete this resource?')) return;
                const resourceId = this.getAttribute('data-resource-id');
                this.disabled = true;
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Deleting...';
                fetch('api/delete_resource.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'resource_id=' + encodeURIComponent(resourceId)
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        this.innerHTML = '<i class="fas fa-check"></i> Deleted';
                        setTimeout(() => { location.reload(); }, 900);
                    } else {
                        this.innerHTML = '<i class="fas fa-times"></i> Failed';
                        this.disabled = false;
                        alert(data.message || 'Delete failed.');
                    }
                })
                .catch(() => {
                    this.innerHTML = '<i class="fas fa-times"></i> Failed';
                    this.disabled = false;
                    alert('Delete failed.');
                });
            });
        });

        // Add loading state to download buttons
        document.querySelectorAll('.download-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const icon = this.querySelector('i');
                const originalClass = icon.className;
                icon.className = 'fas fa-spinner fa-spin';
                setTimeout(() => { icon.className = originalClass; }, 2000);
            });
        });

        // Add scroll animation observer
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('animate-fade');
                }
            });
        }, {
            threshold: 0.1
        });
        
        document.querySelectorAll('.stat-card, .filters-section, .resource-card').forEach(el => {
            observer.observe(el);
        });
    </script>
</body>
</html>