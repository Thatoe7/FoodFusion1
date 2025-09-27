<?php
/**
 * Database Status Page
 * Shows the current database connection status and setup information
 */

require_once 'includes/db_connect.php';

// Check if user is admin (optional - you can remove this check if you want)
// For now, we'll allow anyone to view the status for debugging purposes
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Status - FoodFusion</title>
    <link rel="stylesheet" href="assets/css/jevelin-theme.css">
    <style>
        .status-container {
            max-width: 800px;
            margin: 2rem auto;
            padding: 2rem;
        }
        .status-card {
            background: var(--white);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-medium);
            padding: var(--space-8);
            margin-bottom: var(--space-6);
        }
        .status-indicator {
            display: inline-block;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            margin-right: var(--space-2);
        }
        .status-success { background-color: #4CAF50; }
        .status-error { background-color: #F44336; }
        .status-warning { background-color: #FF9800; }
        .status-info { background-color: #2196F3; }
        .table-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: var(--space-2);
            margin-top: var(--space-4);
        }
        .table-item {
            background: var(--bg-secondary);
            padding: var(--space-2) var(--space-3);
            border-radius: var(--radius-md);
            font-family: monospace;
            font-size: var(--text-sm);
        }
    </style>
</head>
<body>
    <?php require_once 'includes/header.php'; ?>
    
    <div class="status-container">
        <h1>Database Status</h1>
        
        <?php
        $status = getDatabaseStatus();
        ?>
        
        <!-- Connection Status -->
        <div class="status-card">
            <h2>
                <span class="status-indicator <?php echo $status['connected'] ? 'status-success' : 'status-error'; ?>"></span>
                Connection Status
            </h2>
            <?php if ($status['connected']): ?>
                <p class="success">✅ Successfully connected to database</p>
                <p><strong>Host:</strong> <?php echo htmlspecialchars($status['host']); ?></p>
                <p><strong>Database:</strong> <?php echo htmlspecialchars($status['database']); ?></p>
            <?php else: ?>
                <p class="error">❌ Database connection failed</p>
                <p><strong>Error:</strong> <?php echo htmlspecialchars($status['error']); ?></p>
            <?php endif; ?>
        </div>
        
        <?php if ($status['connected']): ?>
        <!-- Tables Status -->
        <div class="status-card">
            <h2>
                <span class="status-indicator <?php echo !empty($status['tables']) ? 'status-success' : 'status-warning'; ?>"></span>
                Database Tables
            </h2>
            <?php if (!empty($status['tables'])): ?>
                <p>Found <?php echo count($status['tables']); ?> tables in the database:</p>
                <div class="table-list">
                    <?php foreach ($status['tables'] as $table): ?>
                        <div class="table-item"><?php echo htmlspecialchars($table); ?></div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="warning">⚠️ No tables found in the database</p>
                <p>The database exists but appears to be empty. You may need to run the setup script.</p>
            <?php endif; ?>
        </div>
        
        <!-- Data Status -->
        <div class="status-card">
            <h2>
                <span class="status-indicator <?php echo $status['has_data'] ? 'status-success' : 'status-warning'; ?>"></span>
                Sample Data
            </h2>
            <?php if ($status['has_data']): ?>
                <p class="success">✅ Database contains sample data</p>
            <?php else: ?>
                <p class="warning">⚠️ Database appears to be empty</p>
                <p>No sample data found. Consider running the setup script to populate the database.</p>
            <?php endif; ?>
        </div>
        
        <!-- Setup Status -->
        <div class="status-card">
            <h2>
                <span class="status-indicator <?php echo isDatabaseSetup() ? 'status-success' : 'status-warning'; ?>"></span>
                Setup Status
            </h2>
            <?php if (isDatabaseSetup()): ?>
                <p class="success">✅ Database is properly set up with all required tables</p>
            <?php else: ?>
                <p class="warning">⚠️ Database setup incomplete</p>
                <p>Some required tables are missing. Please run the database setup script.</p>
            <?php endif; ?>
        </div>
        
        <!-- Quick Actions -->
        <div class="status-card">
            <h2>
                <span class="status-indicator status-info"></span>
                Quick Actions
            </h2>
            <div style="display: flex; gap: var(--space-4); flex-wrap: wrap;">
                <a href="setup_database.php" class="btn btn-primary">Run Database Setup</a>
                <a href="test_connection.php" class="btn btn-outline">Test Connection</a>
                <a href="index.php" class="btn btn-outline">Go to Website</a>
            </div>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>