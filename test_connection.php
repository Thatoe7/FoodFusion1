<?php
/**
 * Database Connection Test Script
 * This script tests the database connection and displays connection status
 */

require_once 'includes/db_connect.php';

echo "<h1>FoodFusion Database Connection Test</h1>\n";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .success { color: green; }
    .error { color: red; }
    .info { color: blue; }
    .warning { color: orange; }
    table { border-collapse: collapse; width: 100%; margin: 20px 0; }
    th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
    th { background-color: #f2f2f2; }
</style>\n";

echo "<h2>Database Configuration</h2>\n";
echo "<table>\n";
echo "<tr><th>Setting</th><th>Value</th></tr>\n";
echo "<tr><td>Host</td><td>" . DB_HOST . "</td></tr>\n";
echo "<tr><td>Database</td><td>" . DB_NAME . "</td></tr>\n";
echo "<tr><td>Username</td><td>" . DB_USERNAME . "</td></tr>\n";
echo "<tr><td>Password</td><td>" . (DB_PASSWORD ? '***' : 'Not set') . "</td></tr>\n";
echo "</table>\n";

echo "<h2>Connection Tests</h2>\n";

// Test 1: Basic connection
echo "<h3>1. Basic Connection Test</h3>\n";
try {
    $pdo = getDB();
    echo "<p class='success'>✅ Successfully connected to database!</p>\n";
    
    // Test 2: Database info
    echo "<h3>2. Database Information</h3>\n";
    $stmt = $pdo->query("SELECT DATABASE() as current_db, VERSION() as mysql_version");
    $info = $stmt->fetch();
    echo "<p class='info'>Current Database: " . $info['current_db'] . "</p>\n";
    echo "<p class='info'>MySQL Version: " . $info['mysql_version'] . "</p>\n";
    
    // Test 3: Check if tables exist
    echo "<h3>3. Table Structure Check</h3>\n";
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (empty($tables)) {
        echo "<p class='warning'>⚠️ No tables found in database. You may need to run the setup script.</p>\n";
        echo "<p><a href='setup_database.php'>Run Database Setup</a></p>\n";
    } else {
        echo "<p class='success'>✅ Found " . count($tables) . " tables:</p>\n";
        echo "<ul>\n";
        foreach ($tables as $table) {
            echo "<li>" . $table . "</li>\n";
        }
        echo "</ul>\n";
    }
    
    // Test 4: Check specific tables
    echo "<h3>4. Key Tables Check</h3>\n";
    $requiredTables = ['Users', 'Recipes', 'Community_Posts', 'Cuisine_Types', 'Dietary_Types'];
    $missingTables = [];
    
    foreach ($requiredTables as $table) {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() > 0) {
            echo "<p class='success'>✅ Table '$table' exists</p>\n";
        } else {
            echo "<p class='error'>❌ Table '$table' missing</p>\n";
            $missingTables[] = $table;
        }
    }
    
    if (!empty($missingTables)) {
        echo "<p class='warning'>⚠️ Some required tables are missing. Please run the database setup.</p>\n";
        echo "<p><a href='setup_database.php'>Run Database Setup</a></p>\n";
    }
    
    // Test 5: Sample data check
    echo "<h3>5. Sample Data Check</h3>\n";
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM Users");
        $userCount = $stmt->fetch()['count'];
        echo "<p class='info'>Users in database: $userCount</p>\n";
        
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM Recipes");
        $recipeCount = $stmt->fetch()['count'];
        echo "<p class='info'>Recipes in database: $recipeCount</p>\n";
        
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM Community_Posts");
        $postCount = $stmt->fetch()['count'];
        echo "<p class='info'>Community posts in database: $postCount</p>\n";
        
        if ($userCount == 0 || $recipeCount == 0) {
            echo "<p class='warning'>⚠️ Database appears to be empty. Consider running the setup script to add sample data.</p>\n";
            echo "<p><a href='setup_database.php'>Run Database Setup</a></p>\n";
        }
        
    } catch (Exception $e) {
        echo "<p class='error'>❌ Error checking sample data: " . $e->getMessage() . "</p>\n";
    }
    
    // Test 6: Test a simple query
    echo "<h3>6. Query Test</h3>\n";
    try {
        $stmt = $pdo->query("SELECT 1 as test_value");
        $result = $stmt->fetch();
        echo "<p class='success'>✅ Basic query test passed (result: " . $result['test_value'] . ")</p>\n";
    } catch (Exception $e) {
        echo "<p class='error'>❌ Query test failed: " . $e->getMessage() . "</p>\n";
    }
    
} catch (Exception $e) {
    echo "<p class='error'>❌ Database connection failed!</p>\n";
    echo "<p class='error'><strong>Error:</strong> " . $e->getMessage() . "</p>\n";
    
    echo "<h3>Troubleshooting Steps:</h3>\n";
    echo "<ol>\n";
    echo "<li>Check if MySQL server is running</li>\n";
    echo "<li>Verify database credentials in includes/db_connect.php</li>\n";
    echo "<li>Ensure the database exists</li>\n";
    echo "<li>Check if the user has proper permissions</li>\n";
    echo "</ol>\n";
}

echo "<h2>Next Steps</h2>\n";
echo "<ul>\n";
echo "<li><a href='index.php'>Go to FoodFusion Website</a></li>\n";
echo "<li><a href='setup_database.php'>Run Database Setup</a></li>\n";
echo "<li><a href='test_connection.php'>Refresh This Test</a></li>\n";
echo "</ul>\n";
?>