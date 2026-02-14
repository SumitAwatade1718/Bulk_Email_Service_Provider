<?php
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

set_time_limit(400); // 300 seconds (5 minutes)

// Database configuration
$host = 'localhost';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';
$port = 4306;
$dbName = 'sukdya';

// First connect to MySQL server without selecting a database
try {
    $dsn = "mysql:host=$host;port=$port;charset=$charset";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    
    $pdo = new PDO($dsn, $user, $pass, $options);
    
    // Check if database exists and create it if not
    $stmt = $pdo->query("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = '$dbName'");
    
    if ($stmt->rowCount() == 0) {
        $pdo->exec("CREATE DATABASE `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }
    
    // Now connect to the specific database
    $dsn = "mysql:host=$host;dbname=$dbName;port=$port;charset=$charset";
    $pdo = new PDO($dsn, $user, $pass, $options);
    
    // Create email_log table if it doesn't exist
    $pdo->exec("CREATE TABLE IF NOT EXISTS `email_log` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `email` VARCHAR(255) NOT NULL,
        `date_sent` DATETIME NOT NULL,
        `content` TEXT NOT NULL,
        `status` VARCHAR(50) DEFAULT 'sent',
        `subject` VARCHAR(500) DEFAULT '',
        `scheduled_email_id` INT DEFAULT NULL
    )");
    
    // Create scheduled_emails table if it doesn't exist
    $pdo->exec("CREATE TABLE IF NOT EXISTS `scheduled_emails` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `subject` VARCHAR(255) NOT NULL,
        `body` LONGTEXT NOT NULL,
        `attachment_path` VARCHAR(500) DEFAULT NULL,
        `recipients` LONGTEXT NOT NULL,
        `scheduled_time` DATETIME NOT NULL,
        `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `processing_started_at` DATETIME DEFAULT NULL,
        `processed_at` DATETIME DEFAULT NULL,
        PRIMARY KEY (`id`),
        INDEX `idx_status` (`status`),
        INDEX `idx_scheduled_time` (`scheduled_time`)
    )");
    
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

$successMessages = [];
$errorMessages = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $subject = $_POST['subject'] ?? '';
    $body = $_POST['body'] ?? '';
    $attachment = $_FILES['attachment'] ?? null;
    $send_option = $_POST['send_option'] ?? 'now';
    $scheduled_time = $_POST['scheduled_time'] ?? null;
    $recipients = [];

    // Handle email sources
    if ($_POST['emailMethod'] === 'manual') {
        $emails = $_POST['emails'] ?? '';
        $recipients = array_map('trim', explode(',', $emails));
    } elseif ($_POST['emailMethod'] === 'csv' && isset($_FILES['csv_file'])) {
        $csvFile = $_FILES['csv_file']['tmp_name'];
        if (($handle = fopen($csvFile, 'r')) !== false) {
            while (($data = fgetcsv($handle, 1000, ',')) !== false) {
                if (!empty($data[0])) {
                    $recipients[] = trim($data[0]);
                }
            }
            fclose($handle);
        }
    }
    
    // Validate inputs
    if (empty($recipients) || empty($subject) || empty($body)) {
        $errorMessages[] = "Required fields missing (recipients, subject, or body)";
    } else {
        // Filter valid email addresses
        $recipients = array_filter($recipients, function($email) {
            return filter_var($email, FILTER_VALIDATE_EMAIL);
        });

        if (empty($recipients)) {
            $errorMessages[] = "No valid email addresses found";
        } else {
            // Validate scheduled time if scheduling
            if ($send_option === 'schedule') {
                if (empty($scheduled_time)) {
                    $errorMessages[] = "Scheduled time is required when scheduling emails";
                } else {
                    $scheduled_datetime = new DateTime($scheduled_time);
                    $now = new DateTime();
                    if ($scheduled_datetime <= $now) {
                        $errorMessages[] = "Scheduled time must be in the future";
                    }
                }
            }
            
            if (empty($errorMessages)) {
                // Handle file attachment
                $attachment_path = null;
                if ($attachment && $attachment['error'] == UPLOAD_ERR_OK) {
                    $upload_dir = 'uploads/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    
                    $ext = pathinfo($attachment['name'], PATHINFO_EXTENSION);
                    $filename = uniqid() . '.' . $ext;
                    $attachment_path = $upload_dir . $filename;
                    
                    if (!move_uploaded_file($attachment['tmp_name'], $attachment_path)) {
                        $errorMessages[] = "Failed to upload attachment";
                        $attachment_path = null;
                    }
                }
                
                if (empty($errorMessages)) {
                    try {
                        if ($send_option === 'now') {
                            // Send immediately
                            $sent_count = 0;
                            $failed_count = 0;
                            
                            foreach ($recipients as $recipient) {
                                // First insert a pending record to get email_log_id
                                $email_log_id = null;
                                try {
                                    $stmt = $pdo->prepare("INSERT INTO email_log (email, date_sent, content, status, subject) VALUES (?, NOW(), ?, 'pending', ?)");
                                    $stmt->execute([$recipient, $body, $subject]);
                                    $email_log_id = $pdo->lastInsertId();
                                } catch (PDOException $e) {
                                    error_log("Database logging error: " . $e->getMessage());
                                }
                                
                                if (sendEmail($recipient, $subject, $body, $attachment_path, $email_log_id)) {
                                    $successMessages[] = 'Message sent to: ' . htmlspecialchars($recipient);
                                    $sent_count++;
                                    
                                    // Update status to sent
                                    if ($email_log_id) {
                                        try {
                                            $stmt = $pdo->prepare("UPDATE email_log SET status = 'sent' WHERE id = ?");
                                            $stmt->execute([$email_log_id]);
                                        } catch (PDOException $e) {
                                            error_log("Database update error: " . $e->getMessage());
                                        }
                                    }
                                } else {
                                    $errorMessages[] = 'Failed to send to: ' . htmlspecialchars($recipient);
                                    $failed_count++;
                                    
                                    // Update status to failed
                                    if ($email_log_id) {
                                        try {
                                            $stmt = $pdo->prepare("UPDATE email_log SET status = 'failed' WHERE id = ?");
                                            $stmt->execute([$email_log_id]);
                                        } catch (PDOException $e) {
                                            error_log("Database update error: " . $e->getMessage());
                                        }
                                    }
                                }
                            }
                            
                            // Clean up attachment after sending
                            if ($attachment_path && file_exists($attachment_path)) {
                                @unlink($attachment_path);
                            }
                            
                            if ($sent_count > 0) {
                                $successMessages[] = "Successfully sent $sent_count emails" . ($failed_count > 0 ? " ($failed_count failed)" : "");
                            }
                            
                        } else {
                            // Schedule for later
                            $scheduled_datetime = new DateTime($scheduled_time);
                            
                            $stmt = $pdo->prepare("INSERT INTO scheduled_emails 
                                                  (subject, body, attachment_path, recipients, scheduled_time, status, created_at) 
                                                  VALUES (?, ?, ?, ?, ?, 'pending', NOW())");
                            
                            if ($stmt->execute([
                                $subject,
                                $body,
                                $attachment_path,
                                json_encode($recipients),
                                $scheduled_datetime->format('Y-m-d H:i:s')
                            ])) {
                                $successMessages[] = "Email scheduled successfully for " . $scheduled_datetime->format('Y-m-d H:i:s');
                                $successMessages[] = "Recipients: " . count($recipients) . " email addresses";
                                $successMessages[] = "Your email will be sent automatically at the scheduled time.";
                            } else {
                                $errorMessages[] = "Failed to schedule email. Please try again.";
                            }
                        }
                        
                    } catch (Exception $e) {
                        $errorMessages[] = "Error processing request: " . $e->getMessage();
                        error_log("Email processing error: " . $e->getMessage());
                    }
                }
            }
        }
    }
}

function getBaseUrl() {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $script = $_SERVER['SCRIPT_NAME'];
    $path = dirname($script);
    return $protocol . '://' . $host . ($path === '/' ? '' : $path);
}

function addClickTracking($body, $email_log_id, $recipient_email) {
    // Get base URL for tracking
    $base_url = getBaseUrl();
    
    // Find all links in the email body
    $pattern = '/<a\s+[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)<\/a>/i';
    $body = preg_replace_callback($pattern, function($matches) use ($base_url, $email_log_id, $recipient_email) {
        $original_url = $matches[1];
        $link_text = $matches[2];
        
        // Skip if it's already a tracking link or mailto/phone links
        if (strpos($original_url, 'track_email_click.php') !== false || 
            strpos($original_url, 'mailto:') === 0 || 
            strpos($original_url, 'tel:') === 0) {
            return $matches[0];
        }
        
        // Create tracking URL
        $tracking_url = $base_url . '/track_email_click.php?id=' . $email_log_id . '&email=' . urlencode($recipient_email) . '&url=' . urlencode($original_url);
        
        // Return the modified link
        return '<a href="' . htmlspecialchars($tracking_url) . '">' . $link_text . '</a>';
    }, $body);
    
    return $body;
}

function sendEmail($recipient, $subject, $body, $attachment_path = null, $email_log_id = null) {
    $mail = new PHPMailer(true);
    try {
        // Gmail SMTP Configuration
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'bulkemailservice1@gmail.com';
        $mail->Password = 'rsvswrdgvkjuibfi';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->Timeout = 20;
        $mail->SMTPKeepAlive = false;

        // Sender/recipient setup
        $mail->setFrom('bulkemailservice1@gmail.com', 'Bulk Email Service');
        $mail->addAddress($recipient);

        // Add click tracking to email body if email_log_id is provided
        if ($email_log_id) {
            $body = addClickTracking($body, $email_log_id, $recipient);
        }

        // Email content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $body;

        // Handle attachments
        if ($attachment_path && file_exists($attachment_path)) {
            $mail->addAttachment($attachment_path);
        }

        return $mail->send();
    } catch (Exception $e) {
        error_log('Mailer Error for ' . $recipient . ': ' . $e->getMessage());
        return false;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="https://cdn-icons-png.flaticon.com/512/281/281769.png" type="image/x-icon">
    <title>Email Processing Status - Bulk Email Service</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            font-family: 'Arial', sans-serif;
            min-height: 100vh;
            padding: 20px 0;
        }
        .container {
            max-width: 800px;
            margin-top: 50px;
            background-color: #fff;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }
        h2 {
            text-align: center;
            margin-bottom: 30px;
            color: #2c3e50;
            font-weight: 600;
        }
        .status-icon {
            font-size: 48px;
            text-align: center;
            margin-bottom: 20px;
        }
        .success-icon {
            color: #28a745;
        }
        .error-icon {
            color: #dc3545;
        }
        .mixed-icon {
            color: #ffc107;
        }
        .alert {
            border-radius: 10px;
            border: none;
            padding: 15px 20px;
            margin-bottom: 15px;
        }
        .alert-success {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            color: #155724;
            border-left: 4px solid #28a745;
        }
        .alert-danger {
            background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
            color: #721c24;
            border-left: 4px solid #dc3545;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 25px;
            padding: 12px 30px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
        }
        .btn-secondary {
            background: linear-gradient(135deg, #6c757d 0%, #5a6268 100%);
            border: none;
            border-radius: 25px;
            padding: 12px 30px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-secondary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(108, 117, 125, 0.3);
        }
        footer {
            text-align: center;
            padding: 30px;
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            color: #fff;
            margin-top: 50px;
            border-radius: 10px;
        }
        .summary-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            border-left: 4px solid #007bff;
        }
        .summary-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        .summary-item:last-child {
            margin-bottom: 0;
        }
        .badge-custom {
            padding: 8px 12px;
            border-radius: 20px;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php if (!empty($successMessages) && !empty($errorMessages)): ?>
            <div class="status-icon mixed-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <h2>Partial Success</h2>
        <?php elseif (!empty($successMessages)): ?>
            <div class="status-icon success-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h2><?php echo ($_POST['send_option'] ?? 'now') === 'schedule' ? 'Email Scheduled Successfully' : 'Emails Sent Successfully'; ?></h2>
        <?php elseif (!empty($errorMessages)): ?>
            <div class="status-icon error-icon">
                <i class="fas fa-times-circle"></i>
            </div>
            <h2>Processing Failed</h2>
        <?php else: ?>
            <div class="status-icon">
                <i class="fas fa-envelope"></i>
            </div>
            <h2>Email Processing</h2>
        <?php endif; ?>

        <?php if (!empty($successMessages) || !empty($errorMessages)): ?>
            <div class="summary-card">
                <h5><i class="fas fa-chart-bar"></i> Processing Summary</h5>
                <div class="summary-item">
                    <span>Total Recipients:</span>
                    <span class="badge badge-info badge-custom"><?php echo count($recipients ?? []); ?></span>
                </div>
                <div class="summary-item">
                    <span>Successful:</span>
                    <span class="badge badge-success badge-custom"><?php echo count($successMessages); ?></span>
                </div>
                <div class="summary-item">
                    <span>Failed:</span>
                    <span class="badge badge-danger badge-custom"><?php echo count($errorMessages); ?></span>
                </div>
                <?php if (($_POST['send_option'] ?? 'now') === 'schedule'): ?>
                <div class="summary-item">
                    <span>Scheduled Time:</span>
                    <span class="badge badge-warning badge-custom">
                        <?php echo isset($_POST['scheduled_time']) ? date('Y-m-d H:i', strtotime($_POST['scheduled_time'])) : 'N/A'; ?>
                    </span>
                </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div>
            <?php foreach ($successMessages as $message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle me-2"></i>
                    <?php echo $message; ?>
                </div>
            <?php endforeach; ?>
            
            <?php foreach ($errorMessages as $message): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <?php echo $message; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="text-center mt-4">
            <a href="main1.html" class="btn btn-primary mr-3">
                <i class="fas fa-paper-plane"></i> Send More Emails
            </a>
            <a href="email_dashboard.php" class="btn btn-secondary">
                <i class="fas fa-chart-line"></i> View Dashboard
            </a>
        </div>
    </div>

    <footer>
        <p><i class="fas fa-envelope"></i> &copy; 2025 Bulk Email Service. All rights reserved.</p>
        <small>Powered by Advanced Email Scheduling System</small>
    </footer>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.2/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    
    <script>
        // Auto-redirect after successful scheduling
        <?php if (!empty($successMessages) && ($_POST['send_option'] ?? 'now') === 'schedule'): ?>
        setTimeout(function() {
            if (confirm('Email scheduled successfully! Would you like to view the email dashboard?')) {
                window.location.href = 'email_dashboard.php';
            } else {
                window.location.href = 'main1.html';
            }
        }, 3000);
        <?php endif; ?>
        
        // Show processing time if available
        document.addEventListener('DOMContentLoaded', function() {
            const startTime = performance.now();
            window.addEventListener('beforeunload', function() {
                const endTime = performance.now();
                console.log('Page processing time: ' + (endTime - startTime) + ' milliseconds');
            });
        });
    </script>
</body>
</html>
