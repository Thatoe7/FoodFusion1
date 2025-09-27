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
    <link rel="stylesheet" href="assets/css/jevelin-theme.css">
    <link rel="stylesheet" href="assets/css/header.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        /* Page-specific styles */
        body {
            padding-top: 80px;
            background: linear-gradient(135deg, #FAFBFC 0%, #F8F9FA 100%);
        }
        
        .hero-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 4rem 0;
            text-align: center;
            position: relative;
            overflow: hidden;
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
        
        .main-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 3rem 2rem;
        }
        
        .filters-section {
            background: white;
            padding: 2rem;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--card-shadow);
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
            border: 2px solid var(--divider-color);
            border-radius: var(--border-radius);
            font-size: 1rem;
            transition: var(--transition);
        }
        
        .search-input:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(108, 92, 231, 0.1);
        }
        
        .search-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--secondary-text);
        }
        
        .resources-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 2rem;
        }
        
        .resource-card {
            background: white;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--card-shadow);
            overflow: hidden;
            transition: var(--transition);
            border: 1px solid var(--divider-color);
        }
        
        .resource-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--card-shadow-hover);
        }
        
        .resource-header {
            padding: 1.5rem;
            border-bottom: 1px solid var(--divider-color);
        }
        
        .resource-type {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: var(--gradient-accent);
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
            color: var(--primary-text);
            margin-bottom: 0.5rem;
            line-height: 1.3;
        }
        
        .resource-description {
            color: var(--secondary-text);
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
            color: var(--secondary-text);
        }
        
        .resource-author {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .resource-size {
            background: var(--light-gray);
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
            font-weight: 500;
        }
        
        .download-btn {
            width: 100%;
            background: var(--gradient-accent);
            color: white;
            border: none;
            padding: 0.75rem 1rem;
            border-radius: var(--border-radius);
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
            box-shadow: 0 4px 15px rgba(108, 92, 231, 0.3);
        }
        
        .stats-section {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 3rem;
        }
        
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--card-shadow);
            text-align: center;
            border: 1px solid var(--divider-color);
        }
        
        .stat-icon {
            font-size: 2rem;
            color: var(--accent-color);
            margin-bottom: 0.5rem;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary-text);
            margin-bottom: 0.25rem;
        }
        
        .stat-label {
            color: var(--secondary-text);
            font-size: 0.9rem;
        }
        
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--secondary-text);
        }
        
        .empty-icon {
            font-size: 4rem;
            color: var(--divider-color);
            margin-bottom: 1rem;
        }
        
        .clear-filters {
            background: var(--secondary-text);
            color: white;
            border: none;
            padding: 0.75rem 1rem;
            border-radius: var(--border-radius);
            cursor: pointer;
            transition: var(--transition);
        }
        
        .clear-filters:hover {
            background: var(--primary-text);
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .hero-title {
                font-size: 2rem;
            }
            
            .filters-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .resources-grid {
                grid-template-columns: 1fr;
            }
            
            .main-content {
                padding: 2rem 1rem;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <!-- Hero Section -->
    <section class="hero-section">
        <div class="hero-content">
            <h1 class="hero-title">Culinary Resources</h1>
            <p class="hero-subtitle">
                Discover our comprehensive collection of recipe cards, cooking tutorials, and instructional videos. 
                Master various cooking techniques and kitchen hacks with resources created by our community of culinary experts.
            </p>
        </div>
    </section>
    
    <!-- Main Content -->
    <main class="main-content">
        
        <!-- Statistics Section -->
        <section class="stats-section">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-file-pdf"></i>
                </div>
                <div class="stat-number"><?php echo count(array_filter($resources, function($r) { return strtolower($r['type_name']) === 'pdf'; })); ?></div>
                <div class="stat-label">PDF Guides</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-play-circle"></i>
                </div>
                <div class="stat-number"><?php echo count(array_filter($resources, function($r) { return strtolower($r['type_name']) === 'video'; })); ?></div>
                <div class="stat-label">Video Tutorials</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-utensils"></i>
                </div>
                <div class="stat-number"><?php echo count(array_filter($resources, function($r) { return strtolower($r['type_name']) === 'recipe card'; })); ?></div>
                <div class="stat-label">Recipe Cards</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-download"></i>
                </div>
                <div class="stat-number"><?php echo count($resources); ?></div>
                <div class="stat-label">Total Resources</div>
            </div>
        </section>
        
        <!-- Filters Section -->
        <section class="filters-section">
            <h3 style="margin-bottom: 1.5rem; color: var(--primary-text);">
                <i class="fas fa-filter" style="margin-right: 0.5rem; color: var(--accent-color);"></i>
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
                <div class="alert alert-error">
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
                    <?php foreach ($resources as $resource): ?>
                        <div class="resource-card">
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
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
        
        <!-- Additional Information -->
        <section style="margin-top: 4rem; text-align: center; padding: 3rem; background: white; border-radius: var(--border-radius-lg); box-shadow: var(--card-shadow);">
            <h2 style="color: var(--primary-text); margin-bottom: 1rem;">
                <i class="fas fa-lightbulb" style="color: var(--accent-color); margin-right: 0.5rem;"></i>
                Need More Resources?
            </h2>
            <p style="color: var(--secondary-text); margin-bottom: 2rem; max-width: 600px; margin-left: auto; margin-right: auto;">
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
    </main>
    
    <?php include 'includes/footer.php'; ?>
    
    <!-- Scripts -->
    <script src="assets/js/dropdown.js"></script>
    <script>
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
        
        // Smooth scroll for internal links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    </script>
</body>
</html>