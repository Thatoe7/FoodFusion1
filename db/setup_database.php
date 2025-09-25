<?php
/**
 * Database Setup Script for FoodFusion
 * This script will create the database, run the schema, and insert sample data
 */

// Database configuration
$host = 'localhost';
$username = 'root';
$password = 'Thatoe';
$database = 'FoodFusion';

echo "🚀 FoodFusion Database Setup\n";
echo "============================\n\n";

try {
    // Connect to MySQL server (without selecting database)
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    
    echo "✓ Connected to MySQL server\n";
    
    // Create database if it doesn't exist
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "✓ Database '$database' created/verified\n";
    
    // Use the database
    $pdo->exec("USE `$database`");
    echo "✓ Using database '$database'\n\n";
    
    // Read and execute the schema file
    echo "📋 Running database schema (database2.sql)...\n";
    $schema = file_get_contents(__DIR__ . '/database2.sql');
    
    if (!$schema) {
        throw new Exception("Could not read database2.sql file");
    }
    
    // Split by semicolons and execute each statement
    $statements = explode(';', $schema);
    foreach ($statements as $statement) {
        $statement = trim($statement);
        if (!empty($statement) && !preg_match('/^--/', $statement)) {
            try {
                $pdo->exec($statement);
            } catch (PDOException $e) {
                // Some statements might fail (like DROP TABLE IF NOT EXISTS)
                // We'll ignore those and continue
                if (!str_contains($e->getMessage(), "doesn't exist")) {
                    echo "⚠️  Warning: " . $e->getMessage() . "\n";
                }
            }
        }
    }
    echo "✓ Database schema created successfully\n\n";
    
    // Check if we should insert sample data
    $stmt = $pdo->query("SELECT COUNT(*) FROM Users");
    $userCount = $stmt->fetchColumn();
    
    if ($userCount == 0) {
        echo "📝 Inserting sample data...\n";
        include __DIR__ . '/sample_data.php';
    } else {
        echo "ℹ️  Sample data already exists (found $userCount users)\n";
    }
    
    echo "\n🎉 Database setup completed successfully!\n\n";
    echo "📊 Database Summary:\n";
    echo "===================\n";
    
    // Show table counts
    $tables = [
        'Users' => 'SELECT COUNT(*) FROM Users WHERE is_active = 1',
        'Recipes' => 'SELECT COUNT(*) FROM Recipes WHERE is_published = 1',
        'Community_Posts' => 'SELECT COUNT(*) FROM Community_Posts WHERE is_published = 1',
        'Events' => 'SELECT COUNT(*) FROM Events WHERE is_active = 1',
        'Comments' => 'SELECT COUNT(*) FROM Comments WHERE is_approved = 1',
        'Recipe_Ratings' => 'SELECT COUNT(*) FROM Recipe_Ratings',
        'Recipe_Favorites' => 'SELECT COUNT(*) FROM Recipe_Favorites'
    ];
    
    foreach ($tables as $table => $query) {
        try {
            $stmt = $pdo->query($query);
            $count = $stmt->fetchColumn();
            echo "- $table: $count records\n";
        } catch (PDOException $e) {
            echo "- $table: Error counting records\n";
        }
    }
    
    echo "\n🔗 You can now access your FoodFusion website!\n";
    echo "Default admin login: admin@foodfusion.com / admin123\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>