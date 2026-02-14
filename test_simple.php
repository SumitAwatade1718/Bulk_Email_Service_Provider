<?php
// Simple test script to verify database connection and table creation
require_once 'config.php';

echo "<h2>Database Connection Test</h2>";

try {
    // Test database connection
    echo "✅ Database connection successful!<br>";
    echo "Database: " . $pdo->query("SELECT DATABASE()")->fetchColumn() . "<br>";
    
    // Check if users table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
    if ($stmt->rowCount() > 0) {
        echo "✅ Users table exists!<br>";
        
        // Show table structure
        echo "<h3>Users Table Structure:</h3>";
        $stmt = $pdo->query("DESCRIBE users");
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        while ($row = $stmt->fetch()) {
            echo "<tr>";
            foreach ($row as $value) {
                echo "<td>" . htmlspecialchars($value ?? '') . "</td>";
            }
            echo "</tr>";
        }
        echo "</table>";
        
        // Count existing users
        $stmt = $pdo->query("SELECT COUNT(*) FROM users");
        $count = $stmt->fetchColumn();
        echo "<br>Total users in database: " . $count . "<br>";
        
    } else {
        echo "❌ Users table does not exist!<br>";
    }
    
} catch (PDOException $e) {
    echo "❌ Database error: " . $e->getMessage() . "<br>";
}

echo "<br><a href='new_register.php'>Go to Registration</a> | <a href='new_login.php'>Go to Login</a>";
?>