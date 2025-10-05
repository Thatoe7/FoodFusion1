<?php
/**
 * FoodFusion - Culinary Resources Page
 * Dynamic page displaying downloadable culinary resources
 */

// Include necessary files
require_once 'includes/db_connect.php';
require_once 'includes/session.php';

// Get current user info
$user_logged_in = isLoggedIn();
$user = getCurrentUser();

// Initialize variables
$resources = [];
$categories = [];
$types = [];
$selectedCategory = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$selectedType = isset($_GET['type']) ? (int)$_GET['type'] : 0;
$searchQuery = isset($_GET['search']) ? trim($_GET['search']) : '';

try {
    $pdo = getDB();
    
    // Get resource categories (only culinary)
    $stmt = $pdo->prepare("SELECT * FROM resource_categories WHERE category_id = 1");
    $stmt->execute();
    $categories = $stmt->fetchAll();
    
    // Get resource types
    $stmt = $pdo->prepare("SELECT * FROM resource_types ORDER BY type_name");
    $stmt->execute();
    $types = $stmt->fetchAll();
    
    // Build query for resources
    $whereConditions = ["r.category_id = 1"]; // Only culinary resources
    $params = [];
    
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
    error_log("Error fetching resources: " . $e->getMessage());
    $error_message = "Unable to load resources. Please try again later.";
}

// Function to get file icon based on type
function getFileIcon($type_name) {
    switch (strtolower($type_name)) {
        case 'pdf':
            return 'fas fa-file-pdf';
        case 'video':
            return 'fas fa-play-circle';
        case 'infographic':
            return 'fas fa-image';
        case 'tutorial':
            return 'fas fa-graduation-cap';
        case 'recipe card':
            return 'fas fa-utensils';
        default:
            return 'fas fa-file';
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
    <title>Culinary Resources - FoodFusion</title>
    <meta name="description" content="Download recipe cards, cooking tutorials, and instructional videos. Master various cooking techniques and kitchen hacks with our comprehensive culinary resources.">
    
    <!-- Stylesheets -->
    <link rel="stylesheet" href="assets/css/header.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ========== GLOBAL IMPROVEMENTS ========== */
        :root {
            --primary: #1C1C1C;
            --secondary: #2d2d2d;
            --light: #f5f6fa;
            --dark: #1a1d29;
            --gray: #6b7280;
            --accent: #667eea;
            --accent-light: #764ba2;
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
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            padding-top: 80px;
        }

        /* ========== MAIN CONTENT IMPROVEMENTS ========== */
        .main-content {
            width: 100%;
            padding: 20px;
            max-width: 1400px;
            margin: 0 auto;
        }

        .section-title {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            position: relative;
            display: inline-block;
        }

        .section-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 0;
            width: 60px;
            height: 4px;
            background: var(--accent);
            border-radius: 2px;
        }

        .section-subtitle {
            font-size: 1.1rem;
            color: rgba(255, 255, 255, 0.7);
            font-weight: 400;
            margin-bottom: 2rem;
        }

        /* ========== HERO SECTION IMPROVEMENTS ========== */
        .hero-section {
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-light) 100%);
            color: white;
            padding: 4rem 0;
            text-align: center;
            position: relative;
            overflow: hidden;
            border-radius: var(--card-radius);
            margin-bottom: 40px;
        }
        
        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,%3Csvg width="60" height="60" viewBox="0 0 60 60" xmlns="http://www.w3.org/2000/svg"%3E%3Cg fill="none" fill-rule="evenodd"%3E%3Cg fill="%23ffffff" fill-opacity="0.1"%3E%3Ccircle cx="30" cy="30" r="2"/%3E%3C/g%3E%3C/g%3E%3C/svg%3E') repeat;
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

        /* ========== STATS SECTION IMPROVEMENTS ========== */
        .stats-section {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 3rem;
        }
        
        .stat-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            padding: 1.5rem;
            border-radius: var(--card-radius);
            border: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
            transition: var(--transition);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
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

        /* ========== FILTERS SECTION IMPROVEMENTS ========== */
        .filters-section {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            padding: 2rem;
            border-radius: var(--card-radius);
            border: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 3rem;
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
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: var(--card-radius);
            font-size: 1rem;
            transition: var(--transition);
            color: var(--light);
        }
        
        .search-input:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.2);
        }
        
        .search-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: rgba(255, 255, 255, 0.7);
        }
        
        select {
            width: 100%;
            padding: 0.75rem 1rem;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: var(--card-radius);
            font-size: 1rem;
            color: var(--light);
        }
        
        select:focus {
            outline: none;
            border-color: var(--accent);
        }
        
        .btn-primary {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(1px);
            color: var(--light);
            padding: 0.75rem 1.5rem;
            font-size: 1rem;
            border-radius: 50px;
            font-weight: 600;
            transition: var(--transition);
            border: 1px solid rgba(255, 255, 255, 0.2);
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        
        .btn-primary:hover {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.2);
            color: var(--light);
        }
        
        .clear-filters {
            background: rgba(255, 255, 255, 0.1);
            color: var(--light);
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 0.75rem 1rem;
            border-radius: var(--card-radius);
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            display: inline-block;
        }
        
        .clear-filters:hover {
            background: rgba(255, 255, 255, 0.15);
            transform: translateY(-2px);
            color: var(--light);
        }

        /* ========== RESOURCES GRID IMPROVEMENTS ========== */
        .resources-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 2rem;
        }
        
        .resource-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border-radius: var(--card-radius);
            border: 1px solid rgba(255, 255, 255, 0.1);
            overflow: hidden;
            transition: var(--transition);
        }
        
        .resource-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.3);
            border-color: rgba(102, 126, 234, 0.3);
        }
        
        .resource-header {
            padding: 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .resource-type {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-light) 100%);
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
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-light) 100%);
            color: white;
            border: none;
            padding: 0.75rem 1rem;
            border-radius: var(--card-radius);
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            text-decoration: none;
        }
        
        .download-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }

        /* ========== EMPTY STATE IMPROVEMENTS ========== */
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

        /* ========== UPLOAD MODAL IMPROVEMENTS ========== */
        .modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(5px);
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }

        .modal-content {
            background: var(--secondary);
            border-radius: var(--card-radius);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
            width: 100%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .modal-header {
            padding: 1.5rem 2rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h3 {
            margin: 0;
            color: var(--light);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .close-btn {
            background: none;
            border: none;
            font-size: 1.5rem;
            color: rgba(255, 255, 255, 0.7);
            cursor: pointer;
            padding: 0.25rem;
            border-radius: 50%;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .close-btn:hover {
            background: rgba(255, 255, 255, 0.1);
            color: var(--light);
        }

        .modal-body {
            padding: 2rem;
        }

        .modal-footer {
            padding: 1.5rem 2rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--light);
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem 1rem;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: var(--card-radius);
            font-size: 1rem;
            transition: var(--transition);
            font-family: inherit;
            color: var(--light);
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.2);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        /* File Upload Styles */
        .file-upload {
            position: relative;
        }

        .file-upload input[type="file"] {
            position: absolute;
            left: -9999px;
        }

        .file-upload-label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1rem;
            background: rgba(255, 255, 255, 0.08);
            border: 2px dashed rgba(255, 255, 255, 0.2);
            border-radius: var(--card-radius);
            cursor: pointer;
            transition: var(--transition);
            text-align: center;
            justify-content: center;
            color: var(--light);
        }

        .file-upload-label:hover {
            border-color: var(--accent);
            background: rgba(102, 126, 234, 0.1);
        }

        .file-info {
            margin-top: 0.5rem;
            font-size: 0.9rem;
            color: rgba(255, 255, 255, 0.7);
            text-align: center;
        }

        /* Upload Progress */
        .upload-progress {
            margin-top: 1rem;
            padding: 1rem;
            background: rgba(255, 255, 255, 0.08);
            border-radius: var(--card-radius);
        }

        .progress-bar {
            width: 100%;
            height: 8px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 4px;
            overflow: hidden;
            margin-bottom: 0.5rem;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-light) 100%);
            border-radius: 4px;
            width: 0%;
            transition: width 0.3s ease;
        }

        .progress-text {
            text-align: center;
            font-size: 0.9rem;
            color: rgba(255, 255, 255, 0.7);
            font-weight: 500;
        }

        /* Floating Action Button */
        .upload-fab {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            z-index: 999;
        }

        .fab-btn {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-light) 100%);
            color: white;
            border: none;
            cursor: pointer;
            box-shadow: 0 4px 20px rgba(102, 126, 234, 0.4);
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
        }

        .fab-btn:hover {
            transform: translateY(-2px) scale(1.05);
            box-shadow: 0 6px 25px rgba(102, 126, 234, 0.5);
        }

        /* Success Message */
        .upload-success {
            background: rgba(21, 87, 36, 0.3);
            color: #d4edda;
            padding: 1rem;
            border-radius: var(--card-radius);
            border: 1px solid rgba(195, 230, 203, 0.3);
            margin-bottom: 1rem;
            display: none;
        }

        /* Delete Button */
        .delete-resource-btn {
            margin-top: 0.75rem;
            width: 100%;
            background: rgba(244, 67, 54, 0.2);
            color: #f44336;
            border: 1px solid rgba(244, 67, 54, 0.3);
            border-radius: var(--card-radius);
            padding: 0.5rem;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
        }

        .delete-resource-btn:hover {
            background: rgba(244, 67, 54, 0.3);
            transform: translateY(-2px);
        }

        /* ========== BOTTOM SECTION ========== */
        .bottom-section {
            margin-top: 4rem;
            text-align: center;
            padding: 3rem;
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border-radius: var(--card-radius);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .btn-outline {
            background: transparent;
            color: var(--light);
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 0.75rem 1.5rem;
            border-radius: 50px;
            font-weight: 600;
            transition: var(--transition);
            text-decoration: none;
            display: inline-block;
        }

        .btn-outline:hover {
            background: rgba(255, 255, 255, 0.1);
            color: var(--light);
            transform: translateY(-2px);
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
        .delay-5 { animation-delay: 0.5s; }

        /* ========== RESPONSIVE DESIGN ========== */
        @media (max-width: 1200px) {
            .main-content {
                padding: 20px;
            }
        }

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
            
            .hero-section {
                padding: 3rem 0;
            }
            
            .filters-grid {
                grid-template-columns: 1fr;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .resources-grid {
                grid-template-columns: 1fr;
            }
            
            .modal {
                padding: 1rem;
            }
            
            .upload-fab {
                bottom: 1rem;
                right: 1rem;
            }
        }

        @media (max-width: 576px) {
            .hero-title {
                font-size: 2rem;
            }
            
            .section-title {
                font-size: 2rem;
            }
            
            .stats-section {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            }
        }
    </style>
</head>
<body>

    <?php include 'includes/header.php'; ?>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Hero Section -->
        <section class="hero-section animate-fade">
            <div class="hero-content">
                <h1 class="hero-title">Culinary Resources</h1>
                <p class="hero-subtitle">
                    Discover our comprehensive collection of recipe cards, cooking tutorials, and instructional videos. 
                    Master various cooking techniques and kitchen hacks with resources created by our community of culinary experts.
                </p>
            </div>
        </section>
        
        <!-- Statistics Section -->
        <section class="stats-section">
            <div class="stat-card animate-fade delay-1">
                <div class="stat-icon">
                    <i class="fas fa-file-pdf"></i>
                </div>
                <div class="stat-number"><?php echo count(array_filter($resources, function($r) { return strtolower($r['type_name']) === 'pdf'; })); ?></div>
                <div class="stat-label">PDF Guides</div>
            </div>
            <div class="stat-card animate-fade delay-2">
                <div class="stat-icon">
                    <i class="fas fa-play-circle"></i>
                </div>
                <div class="stat-number"><?php echo count(array_filter($resources, function($r) { return strtolower($r['type_name']) === 'video'; })); ?></div>
                <div class="stat-label">Video Tutorials</div>
            </div>
            <div class="stat-card animate-fade delay-3">
                <div class="stat-icon">
                    <i class="fas fa-utensils"></i>
                </div>
                <div class="stat-number"><?php echo count(array_filter($resources, function($r) { return strtolower($r['type_name']) === 'recipe card'; })); ?></div>
                <div class="stat-label">Recipe Cards</div>
            </div>
            <div class="stat-card animate-fade delay-4">
                <div class="stat-icon">
                    <i class="fas fa-download"></i>
                </div>
                <div class="stat-number"><?php echo count($resources); ?></div>
                <div class="stat-label">Total Resources</div>
            </div>
        </section>
        
        <!-- Upload Resource Modal -->
        <div id="uploadModal" class="modal" style="display: none;">
            <div class="modal-content">
                <div class="modal-header">
                    <h3><i class="fas fa-cloud-upload-alt"></i> Upload Resource</h3>
                    <button type="button" class="close-btn">&times;</button>
                </div>
                <form id="uploadForm" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="resourceTitle">Title *</label>
                            <input type="text" id="resourceTitle" name="title" required 
                                   placeholder="Enter resource title...">
                        </div>
                        
                        <div class="form-group">
                            <label for="resourceDescription">Description *</label>
                            <textarea id="resourceDescription" name="description" required 
                                      placeholder="Describe your resource..." rows="3"></textarea>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="resourceType">Type *</label>
                                <select id="resourceType" name="type_id" required>
                                    <option value="">Select type...</option>
                                    <?php foreach ($types as $type): ?>
                                        <option value="<?php echo $type['type_id']; ?>">
                                            <?php echo htmlspecialchars($type['type_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="resourceFile">File *</label>
                                <div class="file-upload">
                                    <input type="file" id="resourceFile" name="resource_file" 
                                           accept=".pdf,.jpg,.jpeg,.png,.mp4,.mov,.avi,.doc,.docx" required>
                                    <label for="resourceFile" class="file-upload-label">
                                        <i class="fas fa-file-upload"></i>
                                        <span>Choose File</span>
                                    </label>
                                    <div class="file-info" id="fileInfo">No file chosen</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="upload-progress" id="uploadProgress" style="display: none;">
                            <div class="progress-bar">
                                <div class="progress-fill" id="progressFill"></div>
                            </div>
                            <div class="progress-text" id="progressText">0%</div>
                        </div>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline close-btn">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-upload"></i> Upload Resource
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Upload Button -->
        <?php if ($user_logged_in): ?>
        <div class="upload-fab">
            <button id="uploadFab" class="fab-btn" title="Upload Resource">
                <i class="fas fa-plus"></i>
            </button>
        </div>
        <?php endif; ?>
        
        <!-- Filters Section -->
        <section class="filters-section animate-fade">
            <h3 style="margin-bottom: 1.5rem; color: var(--light);">
                <i class="fas fa-filter" style="margin-right: 0.5rem; color: var(--accent);"></i>
                Filter Resources
            </h3>
            
            <form method="GET" class="filters-grid">
                <div class="search-box">
                    <label for="search" class="form-label">Search Resources</label>
                    <input type="text" 
                           id="search" 
                           name="search" 
                           class="search-input" 
                           placeholder="Search by title or description..." 
                           value="<?php echo htmlspecialchars($searchQuery); ?>">
                    <i class="fas fa-search search-icon"></i>
                </div>
                
                <div>
                    <label for="type" class="form-label">Resource Type</label>
                    <select name="type" id="type" class="form-select">
                        <option value="0">All Types</option>
                        <?php foreach ($types as $type): ?>
                            <option value="<?php echo $type['type_id']; ?>" 
                                    <?php echo ($selectedType == $type['type_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($type['type_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                        <i class="fas fa-search"></i>
                        Filter
                    </button>
                </div>
                
                <div>
                    <?php if ($selectedType > 0 || !empty($searchQuery)): ?>
                        <a href="culinary-resources.php" class="clear-filters">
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
                <div class="alert alert-error" style="background: rgba(244, 67, 54, 0.2); color: #f44336; padding: 1rem; border-radius: var(--card-radius); border: 1px solid rgba(244, 67, 54, 0.3); margin-bottom: 2rem;">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php elseif (empty($resources)): ?>
                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="fas fa-folder-open"></i>
                    </div>
                    <h3>No Resources Found</h3>
                    <p>
                        <?php if ($selectedType > 0 || !empty($searchQuery)): ?>
                            No resources match your current filters. Try adjusting your search criteria.
                        <?php else: ?>
                            We're working on adding more culinary resources. Check back soon!
                        <?php endif; ?>
                    </p>
                    <?php if ($selectedType > 0 || !empty($searchQuery)): ?>
                        <a href="culinary-resources.php" class="btn btn-primary" style="margin-top: 1rem;">
                            <i class="fas fa-refresh"></i>
                            View All Resources
                        </a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="resources-grid">
                    <?php foreach ($resources as $index => $resource): ?>
                        <div class="resource-card animate-fade delay-<?php echo ($index % 5) + 1; ?>">
                            <div class="resource-header">
                                <div class="resource-type">
                                    <i class="<?php echo getFileIcon($resource['type_name']); ?>"></i>
                                    <?php echo htmlspecialchars($resource['type_name']); ?>
                                </div>
                                <h3 class="resource-title">
                                    <?php echo htmlspecialchars($resource['title']); ?>
                                </h3>
                                <p class="resource-description">
                                    <?php echo htmlspecialchars($resource['description']); ?>
                                </p>
                            </div>
                            <div class="resource-body">
                                <div class="resource-meta">
                                    <div class="resource-author">
                                        <i class="fas fa-user"></i>
                                        <?php echo htmlspecialchars($resource['first_name'] . ' ' . $resource['last_name']); ?>
                                    </div>
                                    <div class="resource-size">
                                        <?php echo getFileSize($resource['file_path']); ?>
                                    </div>
                                </div>
                                <a href="api/track_download.php?resource_id=<?php echo $resource['resource_id']; ?>" 
                                   class="download-btn"
                                   target="_blank">
                                    <i class="fas fa-download"></i>
                                    Download Resource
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
        
        <!-- Bottom Section -->
        <section class="bottom-section animate-fade">
            <h2 style="color: var(--light); margin-bottom: 1rem;">
                <i class="fas fa-lightbulb" style="color: var(--accent); margin-right: 0.5rem;"></i>
                Need More Resources?
            </h2>
            <p style="color: rgba(255, 255, 255, 0.7); margin-bottom: 2rem; max-width: 600px; margin-left: auto; margin-right: auto;">
                Can't find what you're looking for? Our community is always creating new content. 
                Join our community to request specific resources or contribute your own!
            </p>
            <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
                <a href="community.php" class="btn btn-primary">
                    <i class="fas fa-users"></i>
                    Join Community
                </a>
                <a href="contact.php" class="btn btn-outline">
                    <i class="fas fa-envelope"></i>
                    Request Resource
                </a>
            </div>
        </section>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <!-- Scripts -->
    <script>
        // Upload Modal Functionality
        const uploadModal = document.getElementById('uploadModal');
        const uploadFab = document.getElementById('uploadFab');
        const closeButtons = document.querySelectorAll('.close-btn');
        const uploadForm = document.getElementById('uploadForm');
        const fileInput = document.getElementById('resourceFile');
        const fileInfo = document.getElementById('fileInfo');
        const uploadProgress = document.getElementById('uploadProgress');
        const progressFill = document.getElementById('progressFill');
        const progressText = document.getElementById('progressText');

        // Open modal
        if (uploadFab) {
            uploadFab.addEventListener('click', () => {
                uploadModal.style.display = 'flex';
                document.body.style.overflow = 'hidden';
            });
        }

        // Close modal
        closeButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                uploadModal.style.display = 'none';
                document.body.style.overflow = 'auto';
                resetForm();
            });
        });

        // Close modal when clicking outside
        uploadModal.addEventListener('click', (e) => {
            if (e.target === uploadModal) {
                uploadModal.style.display = 'none';
                document.body.style.overflow = 'auto';
                resetForm();
            }
        });

        // File input change handler
        fileInput.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (file) {
                const fileSize = (file.size / 1024 / 1024).toFixed(2);
                fileInfo.textContent = `${file.name} (${fileSize} MB)`;
                fileInfo.style.color = 'var(--light)';
            } else {
                fileInfo.textContent = 'No file chosen';
                fileInfo.style.color = 'rgba(255, 255, 255, 0.7)';
            }
        });

        // Form submission (AJAX, category_id=1 for culinary)
        uploadForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(uploadForm);
            formData.append('category_id', 1);
            // Rename file field to 'file' for backend compatibility
            if (formData.has('resource_file')) {
                formData.append('file', formData.get('resource_file'));
                formData.delete('resource_file');
            }
            uploadProgress.style.display = 'block';
            try {
                const response = await fetch('api/upload_resource.php', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                if (result.success) {
                    showSuccessMessage('Resource uploaded successfully!');
                    setTimeout(() => {
                        uploadModal.style.display = 'none';
                        document.body.style.overflow = 'auto';
                        resetForm();
                        location.reload();
                    }, 1200);
                } else {
                    throw new Error(result.message || 'Upload failed');
                }
            } catch (error) {
                alert('Upload failed: ' + error.message);
                console.error('Upload error:', error);
            } finally {
                uploadProgress.style.display = 'none';
            }
        });
        
        // Delete Resource (AJAX)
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

        function resetForm() {
            uploadForm.reset();
            fileInfo.textContent = 'No file chosen';
            fileInfo.style.color = 'rgba(255, 255, 255, 0.7)';
            uploadProgress.style.display = 'none';
            progressFill.style.width = '0%';
            progressText.textContent = '0%';
        }

        function showSuccessMessage(message) {
            // Create or show success message
            let successMsg = document.querySelector('.upload-success');
            if (!successMsg) {
                successMsg = document.createElement('div');
                successMsg.className = 'upload-success';
                uploadForm.parentNode.insertBefore(successMsg, uploadForm);
            }
            
            successMsg.innerHTML = `<i class="fas fa-check-circle"></i> ${message}`;
            successMsg.style.display = 'block';
        }

        // Auto-submit form on select change
        document.getElementById('type').addEventListener('change', function() {
            this.form.submit();
        });
        
        // Add loading state to download buttons
        document.querySelectorAll('.download-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const icon = this.querySelector('i');
                const originalClass = icon.className;
                icon.className = 'fas fa-spinner fa-spin';
                
                setTimeout(() => {
                    icon.className = originalClass;
                }, 2000);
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
        
        document.querySelectorAll('.resource-card, .stat-card, .filters-section, .bottom-section').forEach(el => {
            observer.observe(el);
        });
    </script>
</body>
</html>