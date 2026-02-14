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
    
    // Check all scheduled emails
    $stmt = $pdo->query("SELECT * FROM scheduled_emails ORDER BY id DESC LIMIT 5");
    $emails = $stmt->fetchAll();
    
    echo "Last 5 scheduled emails:\n\n";
    
    foreach ($emails as $email) {
        echo "ID: {$email['id']}\n";
        echo "Subject: {$email['subject']}\n";
        echo "Scheduled: {$email['scheduled_time']}\n";
        echo "Status: {$email['status']}\n";
        echo "Created: {$email['created_at']}\n";
        echo "Now: " . date('Y-m-d H:i:s') . "\n";
        echo "---\n\n";
    }
    
} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage() . "\n";
}
?>

