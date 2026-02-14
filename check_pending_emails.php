<?php
require 'vendor/autoload.php';

// Database configuration
$host = 'localhost';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';
$port = 4306;
$dbName = 'sukdya';

try {
    $dsn = "mysql:host=$host;port=$port;dbname=$dbName;charset=$charset";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    
    $pdo = new PDO($dsn, $user, $pass, $options);
    
    // Check pending emails
    $stmt = $pdo->query("SELECT * FROM scheduled_emails WHERE status='pending' AND scheduled_time <= NOW() ORDER BY scheduled_time ASC LIMIT 5");
    $emails = $stmt->fetchAll();
    
    echo "Found " . count($emails) . " pending emails\n\n";
    
    foreach ($emails as $email) {
        echo "ID: {$email['id']}\n";
        echo "Subject: {$email['subject']}\n";
        echo "Scheduled: {$email['scheduled_time']}\n";
        echo "Status: {$email['status']}\n";
        echo "Created: {$email['created_at']}\n\n";
    }
    
    // Now try to process one
    if (!empty($emails)) {
        echo "Processing first email...\n";
        require_once 'process_scheduled_emails.php';
        $result = processSingleEmail($emails[0]['id']);
        echo "Result: " . ($result ? "SUCCESS" : "FAILED") . "\n";
    }
    
} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage() . "\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>

