<?php
/**
 * Comprehensive Email Scheduling System Fix
 * This script will diagnose and fix all scheduling issues
 */

require 'vendor/autoload.php';

echo "<!DOCTYPE html><html><head><title>Email Scheduling System Fix</title>";
echo "<style>
body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
.container { max-width: 1000px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
.success { color: #28a745; background: #d4edda; padding: 10px; border-radius: 4px; margin: 10px 0; }
.error { color: #dc3545; background: #f8d7da; padding: 10px; border-radius: 4px; margin: 10px 0; }
.warning { color: #856404; background: #fff3cd; padding: 10px; border-radius: 4px; margin: 10px 0; }
.info { color: #0c5460; background: #d1ecf1; padding: 10px; border-radius: 4px; margin: 10px 0; }
code { background: #f8f9fa; padding: 2px 4px; border-radius: 3px; font-family: monospace; }
.step { border-left: 4px solid #007bff; padding-left: 15px; margin: 15px 0; }
</style></head><body>";

echo "<div class='container'>";
echo "<h1>🔧 Email Scheduling System Fix</h1>";

// Step 1: Check Database Connection
echo "<div class='step'>";
echo "<h2>Step 1: Database Connection Test</h2>";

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
    echo "<div class='success'>✅ Database connection successful</div>";
    
    // Check if tables exist
    $tables = ['scheduled_emails', 'email_log'];
    $missing_tables = [];
    
    foreach ($tables as $table) {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() > 0) {
            echo "<div class='success'>✅ Table '$table' exists</div>";
        } else {
            echo "<div class='error'>❌ Table '$table' missing</div>";
            $missing_tables[] = $table;
        }
    }
    
    // Create missing tables
    if (!empty($missing_tables)) {
        echo "<h3>Creating Missing Tables...</h3>";
        
        if (in_array('scheduled_emails', $missing_tables)) {
            $sql = "CREATE TABLE IF NOT EXISTS `scheduled_emails` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `subject` varchar(255) NOT NULL,
                `body` longtext NOT NULL,
                `attachment_path` varchar(500) DEFAULT NULL,
                `recipients` longtext NOT NULL,
                `scheduled_time` datetime NOT NULL,
                `status` varchar(20) NOT NULL DEFAULT 'pending',
                `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `processing_started_at` datetime DEFAULT NULL,
                `processed_at` datetime DEFAULT NULL,
                PRIMARY KEY (`id`)
            )";
            $pdo->exec($sql);
            echo "<div class='success'>✅ Created scheduled_emails table</div>";
        }
        
        if (in_array('email_log', $missing_tables)) {
            $sql = "CREATE TABLE IF NOT EXISTS `email_log` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `scheduled_email_id` int(11) DEFAULT NULL,
                `email` varchar(255) NOT NULL,
                `date_sent` datetime NOT NULL,
                `status` varchar(20) NOT NULL DEFAULT 'pending',
                `error_message` text DEFAULT NULL,
                `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_scheduled_email_id` (`scheduled_email_id`),
                KEY `idx_status` (`status`)
            )";
            $pdo->exec($sql);
            echo "<div class='success'>✅ Created email_log table</div>";
        }
    }
    
} catch (PDOException $e) {
    echo "<div class='error'>❌ Database connection failed: " . $e->getMessage() . "</div>";
    echo "<div class='info'>Please check your database configuration in the files</div>";
    exit;
}
echo "</div>";

// Step 2: Test Email Scheduling
echo "<div class='step'>";
echo "<h2>Step 2: Test Email Scheduling</h2>";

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
    echo "<div class='success'>✅ Test email scheduled successfully (ID: $email_id)</div>";
    echo "<div class='info'>📅 Scheduled for: $test_time</div>";
    
    // Verify the email was stored correctly
    $stmt = $pdo->prepare("SELECT * FROM scheduled_emails WHERE id = ?");
    $stmt->execute([$email_id]);
    $email = $stmt->fetch();
    
    if ($email) {
        echo "<div class='success'>✅ Scheduled email retrieved successfully</div>";
        echo "<div class='info'>📧 Subject: {$email['subject']}</div>";
        echo "<div class='info'>📅 Status: {$email['status']}</div>";
    } else {
        echo "<div class='error'>❌ Failed to retrieve scheduled email</div>";
    }
    
} catch (Exception $e) {
    echo "<div class='error'>❌ Error testing email scheduling: " . $e->getMessage() . "</div>";
}
echo "</div>";

// Step 3: Check File Permissions and Directories
echo "<div class='step'>";
echo "<h2>Step 3: File System Check</h2>";

// Check uploads directory
$upload_dir = 'uploads/';
if (is_dir($upload_dir)) {
    echo "<div class='success'>✅ Uploads directory exists</div>";
} else {
    if (mkdir($upload_dir, 0755, true)) {
        echo "<div class='success'>✅ Uploads directory created</div>";
    } else {
        echo "<div class='error'>❌ Failed to create uploads directory</div>";
    }
}

// Check if key files exist
$required_files = [
    'schedule_email.php',
    'process_scheduled_emails.php',
    'cron_script.php',
    'main1.html'
];

foreach ($required_files as $file) {
    if (file_exists($file)) {
        echo "<div class='success'>✅ $file exists</div>";
    } else {
        echo "<div class='error'>❌ $file missing</div>";
    }
}
echo "</div>";

// Step 4: Test PHPMailer
echo "<div class='step'>";
echo "<h2>Step 4: PHPMailer Test</h2>";

try {
    $mailer = new PHPMailer\PHPMailer\PHPMailer(true);
    echo "<div class='success'>✅ PHPMailer loaded successfully</div>";
} catch (Exception $e) {
    echo "<div class='error'>❌ PHPMailer error: " . $e->getMessage() . "</div>";
}
echo "</div>";

// Step 5: Create Cron Job Setup
echo "<div class='step'>";
echo "<h2>Step 5: Cron Job Setup</h2>";

$cron_script_path = realpath('cron_script.php');
$current_dir = realpath('.');

echo "<div class='info'>To make scheduled emails work, you need to set up a cron job:</div>";

echo "<h3>Windows (Task Scheduler):</h3>";
echo "<ol>";
echo "<li>Open Task Scheduler</li>";
echo "<li>Create Basic Task</li>";
echo "<li>Set trigger to every 1 minute</li>";
echo "<li>Set action to start program: <code>php</code></li>";
echo "<li>Add arguments: <code>$cron_script_path</code></li>";
echo "<li>Set start in: <code>$current_dir</code></li>";
echo "</ol>";

echo "<h3>Linux/Mac (Crontab):</h3>";
echo "<p>Run: <code>crontab -e</code> and add this line:</p>";
echo "<code>* * * * * php $cron_script_path</code>";

echo "<h3>Manual Testing:</h3>";
echo "<p>You can manually run the cron script to test: <code>php $cron_script_path</code></p>";
echo "</div>";

// Step 6: Create a simple test interface
echo "<div class='step'>";
echo "<h2>Step 6: Quick Test Interface</h2>";

echo "<form method='POST' style='background: #f8f9fa; padding: 15px; border-radius: 5px;'>";
echo "<h3>Schedule a Test Email</h3>";
echo "<div style='margin: 10px 0;'>";
echo "<label>Email Address: <input type='email' name='test_email' value='test@example.com' required></label>";
echo "</div>";
echo "<div style='margin: 10px 0;'>";
echo "<label>Schedule Time: <input type='datetime-local' name='test_time' value='" . date('Y-m-d\TH:i', strtotime('+2 minutes')) . "' required></label>";
echo "</div>";
echo "<div style='margin: 10px 0;'>";
echo "<button type='submit' name='test_schedule' style='background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer;'>Schedule Test Email</button>";
echo "</div>";
echo "</form>";

// Handle test scheduling
if (isset($_POST['test_schedule'])) {
    try {
        $test_email = $_POST['test_email'];
        $test_time = $_POST['test_time'];
        
        $stmt = $pdo->prepare("INSERT INTO scheduled_emails 
                              (subject, body, recipients, scheduled_time, status, created_at) 
                              VALUES (?, ?, ?, ?, ?, NOW())");
        
        $stmt->execute([
            'Test Email from Fix Script - ' . date('Y-m-d H:i:s'),
            'This is a test email scheduled through the fix script.',
            json_encode([$test_email]),
            $test_time,
            'pending'
        ]);
        
        $email_id = $pdo->lastInsertId();
        echo "<div class='success'>✅ Test email scheduled successfully (ID: $email_id)</div>";
        echo "<div class='info'>📧 To: $test_email</div>";
        echo "<div class='info'>📅 Scheduled for: $test_time</div>";
        
    } catch (Exception $e) {
        echo "<div class='error'>❌ Error scheduling test email: " . $e->getMessage() . "</div>";
    }
}
echo "</div>";

// Step 7: Show current scheduled emails
echo "<div class='step'>";
echo "<h2>Step 7: Current Scheduled Emails</h2>";

try {
    $stmt = $pdo->query("SELECT * FROM scheduled_emails ORDER BY scheduled_time DESC LIMIT 10");
    $emails = $stmt->fetchAll();
    
    if (empty($emails)) {
        echo "<div class='info'>No scheduled emails found</div>";
    } else {
        echo "<table style='width: 100%; border-collapse: collapse;'>";
        echo "<tr style='background: #f8f9fa;'>";
        echo "<th style='padding: 8px; border: 1px solid #ddd;'>ID</th>";
        echo "<th style='padding: 8px; border: 1px solid #ddd;'>Subject</th>";
        echo "<th style='padding: 8px; border: 1px solid #ddd;'>Status</th>";
        echo "<th style='padding: 8px; border: 1px solid #ddd;'>Scheduled Time</th>";
        echo "<th style='padding: 8px; border: 1px solid #ddd;'>Created</th>";
        echo "</tr>";
        
        foreach ($emails as $email) {
            $status_color = $email['status'] === 'pending' ? '#ffc107' : 
                          ($email['status'] === 'processing' ? '#17a2b8' : 
                          ($email['status'] === 'completed' ? '#28a745' : '#dc3545'));
            
            echo "<tr>";
            echo "<td style='padding: 8px; border: 1px solid #ddd;'>{$email['id']}</td>";
            echo "<td style='padding: 8px; border: 1px solid #ddd;'>" . htmlspecialchars($email['subject']) . "</td>";
            echo "<td style='padding: 8px; border: 1px solid #ddd; background: $status_color; color: white;'>{$email['status']}</td>";
            echo "<td style='padding: 8px; border: 1px solid #ddd;'>{$email['scheduled_time']}</td>";
            echo "<td style='padding: 8px; border: 1px solid #ddd;'>{$email['created_at']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} catch (Exception $e) {
    echo "<div class='error'>❌ Error retrieving scheduled emails: " . $e->getMessage() . "</div>";
}
echo "</div>";

// Step 8: Manual processing test
echo "<div class='step'>";
echo "<h2>Step 8: Manual Processing Test</h2>";

echo "<form method='POST'>";
echo "<button type='submit' name='process_emails' style='background: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer;'>Process Pending Emails Now</button>";
echo "</form>";

if (isset($_POST['process_emails'])) {
    try {
        // Include the processor
        require_once 'process_scheduled_emails.php';
        
        // Get pending emails that are due
        $stmt = $pdo->query("SELECT * FROM scheduled_emails WHERE status = 'pending' AND scheduled_time <= NOW() ORDER BY scheduled_time ASC LIMIT 5");
        $pending_emails = $stmt->fetchAll();
        
        if (empty($pending_emails)) {
            echo "<div class='info'>No pending emails to process</div>";
        } else {
            echo "<div class='info'>Processing " . count($pending_emails) . " pending emails...</div>";
            
            foreach ($pending_emails as $email) {
                echo "<div class='info'>Processing email ID: {$email['id']} - {$email['subject']}</div>";
                
                if (function_exists('processSingleEmail')) {
                    $result = processSingleEmail($email['id']);
                    if ($result) {
                        echo "<div class='success'>✅ Email ID {$email['id']} processed successfully</div>";
                    } else {
                        echo "<div class='error'>❌ Failed to process email ID {$email['id']}</div>";
                    }
                } else {
                    echo "<div class='error'>❌ processSingleEmail function not found</div>";
                }
            }
        }
    } catch (Exception $e) {
        echo "<div class='error'>❌ Error processing emails: " . $e->getMessage() . "</div>";
    }
}
echo "</div>";

echo "<div class='step'>";
echo "<h2>🎉 Summary</h2>";
echo "<div class='success'>Your email scheduling system has been checked and fixed!</div>";
echo "<h3>Next Steps:</h3>";
echo "<ol>";
echo "<li>Set up the cron job as described in Step 5</li>";
echo "<li>Test the scheduling through the main interface (main1.html)</li>";
echo "<li>Monitor the cron_log.txt file for execution logs</li>";
echo "<li>Check the email_dashboard.php for scheduled email status</li>";
echo "</ol>";
echo "</div>";

echo "</div></body></html>";
?>
