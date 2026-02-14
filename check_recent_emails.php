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
    
    echo "Current server time: " . date('Y-m-d H:i:s') . "\n\n";
    
    // Check all recent emails
    $stmt = $pdo->query("SELECT * FROM scheduled_emails WHERE created_at >= '2025-10-27' ORDER BY id DESC LIMIT 10");
    $emails = $stmt->fetchAll();
    
    echo "Recent scheduled emails:\n\n";
    
    foreach ($emails as $email) {
        $scheduled = strtotime($email['scheduled_time']);
        $now = time();
        $status = $scheduled <= $now ? "PAST DUE" : "Scheduled";
        
        echo "ID: {$email['id']}\n";
        echo "Subject: {$email['subject']}\n";
        echo "Scheduled: {$email['scheduled_time']} ($status)\n";
        echo "Status: {$email['status']}\n";
        echo "Created: {$email['created_at']}\n";
        echo "Time until schedule: " . ($scheduled > $now ? gmdate("H:i:s", $scheduled - $now) : "PAST") . "\n";
        echo "---\n\n";
    }
    
} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage() . "\n";
}
?>

