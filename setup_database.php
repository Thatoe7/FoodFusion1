<?php
/**
 * Database Setup Script for FoodFusion
 * This script will create the database and import the schema from database2.sql
 */

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', 'Thatoe');
define('DB_NAME', 'FoodFusion');

echo "<h1>FoodFusion Database Setup</h1>\n";
echo "<p>Setting up database connection and schema...</p>\n";

try {
    // First, connect without specifying database to create it if it doesn't exist
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";charset=utf8mb4",
        DB_USERNAME,
        DB_PASSWORD,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
    
    echo "<p>✓ Connected to MySQL server</p>\n";
    
    // Create database if it doesn't exist
    $pdo->exec("CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "<p>✓ Database '" . DB_NAME . "' created/verified</p>\n";
    
    // Select the database
    $pdo->exec("USE " . DB_NAME);
    echo "<p>✓ Using database '" . DB_NAME . "'</p>\n";
    
    // Read and execute the database2.sql file
    $sqlFile = __DIR__ . '/db/database2.sql';
    if (!file_exists($sqlFile)) {
        throw new Exception("Database schema file not found: " . $sqlFile);
    }
    
    $sql = file_get_contents($sqlFile);
    if ($sql === false) {
        throw new Exception("Could not read database schema file");
    }
    
    echo "<p>✓ Reading database schema from database2.sql</p>\n";
    
    // Split SQL into individual statements
    $statements = array_filter(
        array_map('trim', explode(';', $sql)),
        function($stmt) {
            return !empty($stmt) && !preg_match('/^--/', $stmt);
        }
    );
    
    $executedCount = 0;
    foreach ($statements as $statement) {
        if (!empty(trim($statement))) {
            try {
                $pdo->exec($statement);
                $executedCount++;
            } catch (PDOException $e) {
                // Skip errors for DROP TABLE statements if tables don't exist
                if (!strpos($statement, 'DROP TABLE') !== false) {
                    echo "<p style='color: orange;'>⚠ Warning: " . $e->getMessage() . "</p>\n";
                }
            }
        }
    }
    
    echo "<p>✓ Executed $executedCount SQL statements</p>\n";
    
    // Insert sample data
    echo "<p>Inserting sample data...</p>\n";
    
    // Insert sample cuisine types
    $cuisineTypes = [
        ['Italian', 'Traditional Italian cuisine with pasta, pizza, and Mediterranean flavors'],
        ['Asian', 'Diverse Asian cuisines including Chinese, Japanese, Thai, and Korean'],
        ['Mexican', 'Authentic Mexican dishes with bold flavors and spices'],
        ['American', 'Classic American comfort food and regional specialties'],
        ['Indian', 'Rich and aromatic Indian cuisine with diverse regional variations'],
        ['French', 'Elegant French cuisine known for its techniques and flavors'],
        ['Mediterranean', 'Healthy Mediterranean diet with fresh ingredients'],
        ['Thai', 'Spicy and aromatic Thai cuisine with perfect balance of flavors']
    ];
    
    $stmt = $pdo->prepare("INSERT IGNORE INTO Cuisine_Types (cuisine_name, description) VALUES (?, ?)");
    foreach ($cuisineTypes as $cuisine) {
        $stmt->execute($cuisine);
    }
    echo "<p>✓ Inserted " . count($cuisineTypes) . " cuisine types</p>\n";
    
    // Insert sample dietary types
    $dietaryTypes = [
        ['Vegetarian', 'Plant-based diet excluding meat and fish'],
        ['Vegan', 'Plant-based diet excluding all animal products'],
        ['Gluten-Free', 'Diet free from gluten-containing ingredients'],
        ['Dairy-Free', 'Diet excluding dairy products'],
        ['Keto', 'Low-carb, high-fat ketogenic diet'],
        ['Paleo', 'Diet based on presumed ancient human diet'],
        ['Low-Carb', 'Diet with reduced carbohydrate intake'],
        ['High-Protein', 'Diet emphasizing protein-rich foods']
    ];
    
    $stmt = $pdo->prepare("INSERT IGNORE INTO Dietary_Types (dietary_name, description) VALUES (?, ?)");
    foreach ($dietaryTypes as $dietary) {
        $stmt->execute($dietary);
    }
    echo "<p>✓ Inserted " . count($dietaryTypes) . " dietary types</p>\n";
    
    // Insert sample recipe categories
    $categories = [
        ['Appetizers', 'Small dishes served before the main course'],
        ['Main Course', 'Primary dish of a meal'],
        ['Desserts', 'Sweet course served at the end of a meal'],
        ['Beverages', 'Drinks and liquid refreshments'],
        ['Salads', 'Mixed dishes with vegetables and other ingredients'],
        ['Soups', 'Liquid dishes made by boiling ingredients'],
        ['Breakfast', 'Morning meal dishes'],
        ['Snacks', 'Light food items eaten between meals']
    ];
    
    $stmt = $pdo->prepare("INSERT IGNORE INTO Recipe_Categories (category_name, description) VALUES (?, ?)");
    foreach ($categories as $category) {
        $stmt->execute($category);
    }
    echo "<p>✓ Inserted " . count($categories) . " recipe categories</p>\n";
    
    // Insert sample ingredients
    $ingredients = [
        ['Tomato', 'vegetable', 'count'],
        ['Onion', 'vegetable', 'count'],
        ['Garlic', 'vegetable', 'count'],
        ['Olive Oil', 'fat', 'volume'],
        ['Salt', 'seasoning', 'weight'],
        ['Black Pepper', 'seasoning', 'weight'],
        ['Chicken Breast', 'protein', 'weight'],
        ['Rice', 'grain', 'weight'],
        ['Pasta', 'grain', 'weight'],
        ['Cheese', 'dairy', 'weight'],
        ['Eggs', 'protein', 'count'],
        ['Flour', 'grain', 'weight'],
        ['Sugar', 'sweetener', 'weight'],
        ['Butter', 'dairy', 'weight'],
        ['Milk', 'dairy', 'volume']
    ];
    
    $stmt = $pdo->prepare("INSERT IGNORE INTO Ingredients (ingredient_name, category, unit_type) VALUES (?, ?, ?)");
    foreach ($ingredients as $ingredient) {
        $stmt->execute($ingredient);
    }
    echo "<p>✓ Inserted " . count($ingredients) . " ingredients</p>\n";
    
    // Create a test user
    $testUser = [
        'username' => 'testuser',
        'first_name' => 'Test',
        'last_name' => 'User',
        'email' => 'test@foodfusion.com',
        'password_hash' => password_hash('password123', PASSWORD_DEFAULT),
        'role' => 'user',
        'is_active' => true,
        'email_verified' => true
    ];
    
    $stmt = $pdo->prepare("INSERT IGNORE INTO Users (username, first_name, last_name, email, password_hash, role, is_active, email_verified) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute(array_values($testUser));
    echo "<p>✓ Created test user (email: test@foodfusion.com, password: password123)</p>\n";
    
    // Insert sample recipes
    $sampleRecipes = [
        [
            'title' => 'Classic Spaghetti Carbonara',
            'description' => 'A traditional Italian pasta dish with eggs, cheese, and pancetta',
            'prep_time' => 15,
            'cook_time' => 20,
            'servings' => 4,
            'difficulty' => 'medium',
            'user_id' => 1,
            'cuisine_id' => 1,
            'category_id' => 2
        ],
        [
            'title' => 'Chicken Stir Fry',
            'description' => 'Quick and healthy Asian-inspired chicken stir fry with vegetables',
            'prep_time' => 10,
            'cook_time' => 15,
            'servings' => 3,
            'difficulty' => 'easy',
            'user_id' => 1,
            'cuisine_id' => 2,
            'category_id' => 2
        ],
        [
            'title' => 'Chocolate Chip Cookies',
            'description' => 'Soft and chewy homemade chocolate chip cookies',
            'prep_time' => 20,
            'cook_time' => 12,
            'servings' => 24,
            'difficulty' => 'easy',
            'user_id' => 1,
            'cuisine_id' => 4,
            'category_id' => 3
        ]
    ];
    
    $stmt = $pdo->prepare("INSERT IGNORE INTO Recipes (title, description, prep_time, cook_time, servings, difficulty, user_id, cuisine_id, category_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    foreach ($sampleRecipes as $recipe) {
        $stmt->execute(array_values($recipe));
    }
    echo "<p>✓ Inserted " . count($sampleRecipes) . " sample recipes</p>\n";
    
    // Insert sample community posts
    $samplePosts = [
        [
            'title' => 'Welcome to FoodFusion Community!',
            'content' => 'Welcome everyone to our amazing food community! Share your favorite recipes and cooking tips.',
            'user_id' => 1
        ],
        [
            'title' => 'Best Cooking Tips for Beginners',
            'content' => 'Here are some essential cooking tips that every beginner should know...',
            'user_id' => 1
        ]
    ];
    
    $stmt = $pdo->prepare("INSERT IGNORE INTO Community_Posts (title, content, user_id) VALUES (?, ?, ?)");
    foreach ($samplePosts as $post) {
        $stmt->execute(array_values($post));
    }
    echo "<p>✓ Inserted " . count($samplePosts) . " sample community posts</p>\n";
    
    echo "<h2>✅ Database Setup Complete!</h2>\n";
    echo "<p><strong>Database:</strong> " . DB_NAME . "</p>\n";
    echo "<p><strong>Host:</strong> " . DB_HOST . "</p>\n";
    echo "<p><strong>Test User:</strong> test@foodfusion.com / password123</p>\n";
    echo "<p><a href='index.php'>Go to FoodFusion Website</a></p>\n";
    
} catch (Exception $e) {
    echo "<h2 style='color: red;'>❌ Database Setup Failed</h2>\n";
    echo "<p style='color: red;'><strong>Error:</strong> " . $e->getMessage() . "</p>\n";
    echo "<p>Please check your database configuration in includes/db_connect.php</p>\n";
}
?>