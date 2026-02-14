<?php
/**
 * Test script for email scheduling system
 * Run this to test if everything is working
 */

require 'vendor/autoload.php';

// Test database connection
echo "<h2>Testing Email Scheduling System</h2>";

// Test 1: Database Connection
echo "<h3>1. Testing Database Connection</h3>";
try {
    $host = 'localhost';
    $user = 'root';
    $pass = '';
    $charset = 'utf8mb4';
    $port = 4306;
    $dbName = 'sukdya';
    
    $dsn = "mysql:host=$host;port=$port;dbname=$dbName;charset=$charset";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    
    $pdo = new PDO($dsn, $user, $pass, $options);
    echo "✅ Database connection successful<br>";
    
    // Test 2: Check if tables exist
    echo "<h3>2. Checking Required Tables</h3>";
    $tables = ['scheduled_emails', 'email_log'];
    
    foreach ($tables as $table) {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() > 0) {
            echo "✅ Table '$table' exists<br>";
        } else {
            echo "❌ Table '$table' missing<br>";
        }
    }
    
    // Test 3: Test table structure
    echo "<h3>3. Testing Table Structure</h3>";
    try {
        $stmt = $pdo->query("DESCRIBE scheduled_emails");
        $columns = $stmt->fetchAll();
        echo "✅ scheduled_emails table structure:<br>";
        echo "<ul>";
        foreach ($columns as $column) {
            echo "<li>{$column['Field']} - {$column['Type']}</li>";
        }
        echo "</ul>";
    } catch (Exception $e) {
        echo "❌ Error checking table structure: " . $e->getMessage() . "<br>";
    }
    
    // Test 4: Test email scheduling
    echo "<h3>4. Testing Email Scheduling</h3>";
    try {
        // Schedule a test email for 2 minutes from now
        $test_time = date('Y-m-d H:i:s', strtotime('+2 minutes'));
        
        $stmt = $pdo->prepare("INSERT INTO scheduled_emails 
                              (subject, body, recipients, scheduled_time, status, created_at) 
                              VALUES (?, ?, ?, ?, ?, NOW())");
        
        $stmt->execute([
            'Test Email - ' . date('Y-m-d H:i:s'),
            'This is a test email to verify the scheduling system works.',
            json_encode(['test@example.com']),
            $test_time,
            'pending'
        ]);
        
        $email_id = $pdo->lastInsertId();
        echo "✅ Test email scheduled successfully (ID: $email_id)<br>";
        echo "📅 Scheduled for: $test_time<br>";
        
        // Test 5: Check if we can retrieve the scheduled email
        $stmt = $pdo->prepare("SELECT * FROM scheduled_emails WHERE id = ?");
        $stmt->execute([$email_id]);
        $email = $stmt->fetch();
        
        if ($email) {
            echo "✅ Scheduled email retrieved successfully<br>";
            echo "📧 Subject: {$email['subject']}<br>";
            echo "📅 Status: {$email['status']}<br>";
        } else {
            echo "❌ Failed to retrieve scheduled email<br>";
        }
        
    } catch (Exception $e) {
        echo "❌ Error testing email scheduling: " . $e->getMessage() . "<br>";
    }
    
    // Test 6: Test email processing
    echo "<h3>5. Testing Email Processing</h3>";
    try {
        // Include the processor
        require_once 'process_scheduled_emails.php';
        
        // Test if the function exists
        if (function_exists('processSingleEmail')) {
            echo "✅ Email processing functions loaded successfully<br>";
        } else {
            echo "❌ Email processing functions not found<br>";
        }
        
    } catch (Exception $e) {
        echo "❌ Error testing email processing: " . $e->getMessage() . "<br>";
    }
    
    // Test 7: Check uploads directory
    echo "<h3>6. Checking Uploads Directory</h3>";
    $upload_dir = 'uploads/';
    if (is_dir($upload_dir)) {
        echo "✅ Uploads directory exists<br>";
    } else {
        if (mkdir($upload_dir, 0755, true)) {
            echo "✅ Uploads directory created successfully<br>";
        } else {
            echo "❌ Failed to create uploads directory<br>";
        }
    }
    
    // Test 8: Check PHPMailer
    echo "<h3>7. Checking PHPMailer</h3>";
    try {
        $mailer = new PHPMailer\PHPMailer\PHPMailer(true);
        echo "✅ PHPMailer loaded successfully<br>";
    } catch (Exception $e) {
        echo "❌ PHPMailer error: " . $e->getMessage() . "<br>";
    }
    
} catch (PDOException $e) {
    echo "❌ Database connection failed: " . $e->getMessage() . "<br>";
}

echo "<hr>";
echo "<h3>Next Steps:</h3>";
echo "<ol>";
echo "<li>If all tests pass, your email scheduling system is ready!</li>";
echo "<li>Set up a cron job to run 'cron_script.php' every minute</li>";
echo "<li>Use the main interface to schedule emails</li>";
echo "<li>Monitor the cron_log.txt file for execution logs</li>";
echo "</ol>";

echo "<h3>To set up cron job (Windows Task Scheduler):</h3>";
echo "<ol>";
echo "<li>Open Task Scheduler</li>";
echo "<li>Create Basic Task</li>";
echo "<li>Set trigger to every 1 minute</li>";
echo "<li>Set action to start program: php</li>";
echo "<li>Add arguments: " . realpath('cron_script.php') . "</li>";
echo "<li>Set start in: " . realpath('.') . "</li>";
echo "</ol>";

echo "<h3>To set up cron job (Linux/Mac):</h3>";
echo "<p>Add this line to crontab (crontab -e):</p>";
echo "<code>* * * * * php " . realpath('cron_script.php') . "</code>";
?>
