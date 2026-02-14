<?php
require 'config.php';

echo "<h2>Email Logging Test</h2>";

try {
    // Check if email_log table exists and show recent records
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM email_log");
    $total = $stmt->fetch()['total'];
    echo "<p><strong>Total email records in database:</strong> $total</p>";
    
    if ($total > 0) {
        echo "<h3>Recent Email Records:</h3>";
        $stmt = $pdo->query("SELECT email, date_sent, status, subject FROM email_log ORDER BY date_sent DESC LIMIT 10");
        $records = $stmt->fetchAll();
        
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Email</th><th>Date Sent</th><th>Status</th><th>Subject</th></tr>";
        
        foreach ($records as $record) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($record['email']) . "</td>";
            echo "<td>" . htmlspecialchars($record['date_sent']) . "</td>";
            echo "<td>" . htmlspecialchars($record['status']) . "</td>";
            echo "<td>" . htmlspecialchars($record['subject']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p><em>No email records found. Send some emails to see records here.</em></p>";
    }
    
    // Check which files are sending emails
    echo "<h3>Email Sending Files Status:</h3>";
    $files = [
        'sendemails.php' => 'Bulk email sending',
        'sendemail1.php' => 'Contact form emails',
        'sendemail3.php' => 'Advanced bulk email',
        'sm.php' => 'Simple email sending'
    ];
    
    foreach ($files as $file => $description) {
        if (file_exists($file)) {
            echo "<p>✅ <strong>$file</strong> - $description (exists)</p>";
        } else {
            echo "<p>❌ <strong>$file</strong> - $description (missing)</p>";
        }
    }
    
    echo "<h3>Database Connection Test:</h3>";
    echo "<p>✅ Database connection successful</p>";
    echo "<p>✅ email_log table accessible</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>

<p><a href="email_tracking_dashboard.php">Go to Email Tracking Dashboard</a></p>
<p><a href="main1.html">Go to Main Email Sending Page</a></p>
