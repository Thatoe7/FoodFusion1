<?php
/**
 * Database Initialization Script for FoodFusion - Jevelin Theme
 * This script ensures the database is properly set up and optimized
 */

require_once 'includes/db_connect.php';

try {
    $pdo = getDB();
    echo "✅ Database connection successful!\n";
    
    // Check if database2.sql has been imported
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "📊 Found " . count($tables) . " tables in database:\n";
    foreach ($tables as $table) {
        echo "  - $table\n";
    }
    
    // Check if we have the new normalized structure
    $expectedTables = [
        'Users', 'Recipes', 'Recipe_Ingredients', 'Recipe_Steps',
        'Community_Posts', 'Comments', 'Recipe_Ratings', 'Recipe_Favorites',
        'Events', 'Resources', 'Contacts', 'Cuisine_Types', 'Dietary_Types',
        'Recipe_Categories', 'Ingredients', 'User_Login_Attempts'
    ];
    
    $missingTables = array_diff($expectedTables, $tables);
    
    if (empty($missingTables)) {
        echo "✅ All required tables are present!\n";
        
        // Test some basic queries
        echo "\n🔍 Testing database queries...\n";
        
        // Test Users table
        $userCount = $pdo->query("SELECT COUNT(*) FROM Users")->fetchColumn();
        echo "  Users: $userCount\n";
        
        // Test Recipes table
        $recipeCount = $pdo->query("SELECT COUNT(*) FROM Recipes")->fetchColumn();
        echo "  Recipes: $recipeCount\n";
        
        // Test Events table
        $eventCount = $pdo->query("SELECT COUNT(*) FROM Events")->fetchColumn();
        echo "  Events: $eventCount\n";
        
        // Test Community_Posts table
        $postCount = $pdo->query("SELECT COUNT(*) FROM Community_Posts")->fetchColumn();
        echo "  Community Posts: $postCount\n";
        
        echo "\n✅ Database is ready for the Jevelin theme!\n";
        
    } else {
        echo "\n⚠️  Missing tables detected:\n";
        foreach ($missingTables as $table) {
            echo "  - $table\n";
        }
        echo "\nPlease import database2.sql to set up the complete schema.\n";
        echo "You can do this via phpMyAdmin or command line:\n";
        echo "mysql -u root -p FoodFusion < db/database2.sql\n";
    }
    
    // Optimize database performance
    echo "\n🚀 Optimizing database performance...\n";
    
    // Check and create indexes if they don't exist
    $indexQueries = [
        "CREATE INDEX IF NOT EXISTS idx_recipes_featured ON Recipes(is_featured)",
        "CREATE INDEX IF NOT EXISTS idx_recipes_published ON Recipes(is_published)",
        "CREATE INDEX IF NOT EXISTS idx_recipes_created ON Recipes(created_at)",
        "CREATE INDEX IF NOT EXISTS idx_users_active ON Users(is_active)",
        "CREATE INDEX IF NOT EXISTS idx_posts_published ON Community_Posts(is_published)",
        "CREATE INDEX IF NOT EXISTS idx_events_active ON Events(is_active)",
        "CREATE INDEX IF NOT EXISTS idx_events_date ON Events(event_date)"
    ];
    
    foreach ($indexQueries as $query) {
        try {
            $pdo->exec($query);
            echo "  ✓ Index created/verified\n";
        } catch (PDOException $e) {
            // Index might already exist, which is fine
            if (!strpos($e->getMessage(), 'Duplicate key name')) {
                echo "  ⚠️  Index creation failed: " . $e->getMessage() . "\n";
            }
        }
    }
    
    echo "\n🎨 Database is optimized and ready for the Jevelin theme!\n";
    
} catch (Exception $e) {
    echo "❌ Database connection failed: " . $e->getMessage() . "\n";
    echo "Please check your database configuration in includes/db_connect.php\n";
}
?>