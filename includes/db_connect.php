<?php
/**
 * FoodFusion Database Connection
 * Secure database connection with error handling
 */

// Database configuration - Optimized for Jevelin Theme
define('DB_HOST', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', 'Thatoe');
define('DB_NAME', 'FoodFusion');
define('DB_CHARSET', 'utf8mb4');
define('DB_COLLATION', 'utf8mb4_unicode_ci');

class Database {
    private static $instance = null;
    private $connection;
    
    private function __construct() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_PERSISTENT => false, // Disable persistent connections for better resource management
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET . " COLLATE " . DB_COLLATION,
                PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,
                PDO::ATTR_TIMEOUT => 30, // Connection timeout
                PDO::MYSQL_ATTR_COMPRESS => true, // Enable compression for better performance
            ];
            
            $this->connection = new PDO($dsn, DB_USERNAME, DB_PASSWORD, $options);
            
            // Set additional MySQL-specific settings for optimal performance
            $this->connection->exec("SET sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION'");
            $this->connection->exec("SET SESSION query_cache_type = ON");
            
        } catch (PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            // In production, you might want to redirect to a maintenance page
            die("Database connection failed. Please try again later.");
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

// Enhanced database utilities for Jevelin theme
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

// Optimized query function with caching support
function executeQuery($query, $params = [], $cacheKey = null, $cacheTime = 300) {
    try {
        $pdo = getDB();
        
        // Simple in-memory cache for this request
        static $queryCache = [];
        
        if ($cacheKey && isset($queryCache[$cacheKey])) {
            return $queryCache[$cacheKey];
        }
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        
        $result = $stmt->fetchAll();
        
        // Cache the result if cache key is provided
        if ($cacheKey) {
            $queryCache[$cacheKey] = $result;
        }
        
        return $result;
    } catch (Exception $e) {
        error_log("Query execution failed: " . $e->getMessage());
        return [];
    }
}

// Get paginated results for better performance
function getPaginatedResults($baseQuery, $params = [], $page = 1, $perPage = 12) {
    try {
        $pdo = getDB();
        $offset = ($page - 1) * $perPage;
        
        // Get total count
        $countQuery = "SELECT COUNT(*) FROM (" . $baseQuery . ") as count_table";
        $countStmt = $pdo->prepare($countQuery);
        $countStmt->execute($params);
        $totalRecords = $countStmt->fetchColumn();
        
        // Get paginated results
        $paginatedQuery = $baseQuery . " LIMIT :limit OFFSET :offset";
        $stmt = $pdo->prepare($paginatedQuery);
        
        // Bind original parameters
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        // Bind pagination parameters
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        
        $stmt->execute();
        $results = $stmt->fetchAll();
        
        return [
            'data' => $results,
            'total' => $totalRecords,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => ceil($totalRecords / $perPage)
        ];
    } catch (Exception $e) {
        error_log("Paginated query failed: " . $e->getMessage());
        return [
            'data' => [],
            'total' => 0,
            'page' => 1,
            'perPage' => $perPage,
            'totalPages' => 0
        ];
    }
}
?>