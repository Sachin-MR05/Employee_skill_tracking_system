<?php
require_once 'config.php';

// Test database connection
if (checkDatabaseConnection()) {
    echo "<h2>Database Connection Test</h2>";
    echo "<p style='color: green;'>✓ Database connection successful!</p>";
    
    // Test database operations
    try {
        // Test query
        $result = $conn->query("SELECT VERSION() as version");
        if ($result) {
            $row = $result->fetch_assoc();
            echo "<p>MySQL Version: " . htmlspecialchars($row['version']) . "</p>";
        }
        
        // Test table existence
        $tables = ['users', 'departments', 'activity_logs', 'training_programs', 'tasks'];
        echo "<h3>Table Status:</h3>";
        echo "<ul>";
        foreach ($tables as $table) {
            $result = $conn->query("SHOW TABLES LIKE '$table'");
            echo "<li>" . htmlspecialchars($table) . ": " . 
                 ($result->num_rows > 0 ? "✓ Exists" : "✗ Missing") . "</li>";
        }
        echo "</ul>";
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
} else {
    echo "<h2>Database Connection Test</h2>";
    echo "<p style='color: red;'>✗ Database connection failed!</p>";
    echo "<p>Please check:</p>";
    echo "<ul>";
    echo "<li>Database server is running</li>";
    echo "<li>Database credentials are correct</li>";
    echo "<li>Database 'employees_tracking_system' exists</li>";
    echo "<li>User has proper permissions</li>";
    echo "</ul>";
}

// Close connection
closeConnection();
?> 