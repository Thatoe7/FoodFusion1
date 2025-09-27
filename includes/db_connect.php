<?php
/**
 * FoodFusion Database Connection
 * Secure database connection with error handling
 */

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', 'Thatoe');
define('DB_NAME', 'FoodFusion');

// Enable error reporting for debugging (remove in production)
if (!defined('PRODUCTION')) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}

class Database {
    private static $instance = null;
    private $connection;
    
    private function __construct() {
        try {
            // First try to connect to the database
            $this->connection = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USERNAME,
                DB_PASSWORD,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
                ]
            );
        } catch (PDOException $e) {
            // If database doesn't exist, try to create it
            if ($e->getCode() == 1049) { // Database doesn't exist
                try {
                    $tempConnection = new PDO(
                        "mysql:host=" . DB_HOST . ";charset=utf8mb4",
                        DB_USERNAME,
                        DB_PASSWORD,
                        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
                    );
                    $tempConnection->exec("CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                    
                    // Now connect to the created database
                    $this->connection = new PDO(
                        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                        DB_USERNAME,
                        DB_PASSWORD,
                        [
                            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                            PDO::ATTR_EMULATE_PREPARES => false,
                            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
                        ]
                    );
                } catch (PDOException $e2) {
                    error_log("Database creation failed: " . $e2->getMessage());
                    die("Database connection failed. Please check your database configuration or run the setup script.");
                }
            } else {
                error_log("Database connection failed: " . $e->getMessage());
                die("Database connection failed. Please check your database configuration or run the setup script.");
            }
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->connection;
    }
    
    // Prevent cloning and unserialization
    private function __clone() {}
    public function __wakeup() {}
}

// Get database connection
function getDB() {
    return Database::getInstance()->getConnection();
}

// Test connection (optional - remove in production)
function testConnection() {
    try {
        $pdo = getDB();
        $stmt = $pdo->query("SELECT 1");
        return true;
    } catch (Exception $e) {
        error_log("Database test failed: " . $e->getMessage());
        return false;
    }
}

// Check if database is properly set up
function isDatabaseSetup() {
    try {
        $pdo = getDB();
        
        // Check if required tables exist
        $requiredTables = ['Users', 'Recipes', 'Community_Posts', 'Cuisine_Types', 'Dietary_Types'];
        $existingTables = [];
        
        foreach ($requiredTables as $table) {
            $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
            if ($stmt->rowCount() > 0) {
                $existingTables[] = $table;
            }
        }
        
        return count($existingTables) === count($requiredTables);
    } catch (Exception $e) {
        return false;
    }
}

// Get database status information
function getDatabaseStatus() {
    try {
        $pdo = getDB();
        $status = [
            'connected' => true,
            'database' => DB_NAME,
            'host' => DB_HOST,
            'tables' => [],
            'has_data' => false
        ];
        
        // Get all tables
        $stmt = $pdo->query("SHOW TABLES");
        $status['tables'] = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Check if there's any data
        if (in_array('Users', $status['tables'])) {
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM Users");
            $userCount = $stmt->fetch()['count'];
            $status['has_data'] = $userCount > 0;
        }
        
        return $status;
    } catch (Exception $e) {
        return [
            'connected' => false,
            'error' => $e->getMessage()
        ];
    }
}
?>