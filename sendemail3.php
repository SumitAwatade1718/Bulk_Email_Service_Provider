<?php
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Configuration
$config = [
    'db' => [
        'host' => 'localhost',
        'port' => 4306,
        'dbname' => 'sukdya',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4'
    ],
    'smtp' => [
        'host' => 'smtp.gmail.com',
        'username' => 'bulkemailservice1@gmail.com',
        'password' => 'rsvswrdgvkjuibfi',
        'port' => 587,
        'timeout' => 30
    ],
    'processing' => [
        'batch_size' => 100,
        'delay_between_emails' => 1, // seconds
        'max_retries' => 2
    ]
];

// Create database connection
try {
    $dsn = "mysql:host={$config['db']['host']};port={$config['db']['port']};dbname={$config['db']['dbname']};charset={$config['db']['charset']}";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    
    $pdo = new PDO($dsn, $config['db']['user'], $config['db']['pass'], $options);
    
    // Ensure tables exist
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
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS `email_log` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `scheduled_email_id` INT DEFAULT NULL,
        `email` VARCHAR(255) NOT NULL,
        `date_sent` DATETIME NOT NULL,
        `content` TEXT,
        `status` VARCHAR(50) DEFAULT 'sent',
        `subject` VARCHAR(500) DEFAULT '',
        `retry_count` INT DEFAULT 0,
        `error_message` TEXT DEFAULT NULL
    )");
    
} catch (PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    die("Database connection error. Please try again later.");
}

/**
 * Process a single scheduled email
 */
function processSingleEmail($email_id) {
    global $pdo, $config;
    
    try {
        $start_time = microtime(true);
        
        // Get the specific email with a lock to prevent concurrent processing
        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare("SELECT * FROM scheduled_emails WHERE id = ? AND status IN ('pending', 'processing') FOR UPDATE");
        $stmt->execute([$email_id]);
        $email = $stmt->fetch();
        
        if (!$email) {
            $pdo->rollBack();
            error_log("Email ID $email_id not found or already processed");
            return ['status' => 'error', 'message' => 'Email not found or already processed'];
        }
        
        // Update status to processing
        $pdo->prepare("UPDATE scheduled_emails SET status = 'processing', processing_started_at = NOW() WHERE id = ?")
            ->execute([$email['id']]);
        
        $pdo->commit();
        
        // Process the email
        $recipients = json_decode($email['recipients'], true);
        $success_count = 0;
        $failed_count = 0;
        $processed_recipients = 0;
        
        foreach ($recipients as $recipient) {
            $processed_recipients++;
            $retry_count = 0;
            $sent = false;
            $error_message = '';
            
            // Retry logic
            while ($retry_count <= $config['processing']['max_retries'] && !$sent) {
                $result = sendEmail($recipient, $email['subject'], $email['body'], $email['attachment_path']);
                
                if ($result['success']) {
                    $success_count++;
                    $sent = true;
                    
                    // Log successful send
                    $pdo->prepare("INSERT INTO email_log 
                                  (scheduled_email_id, email, date_sent, status, content, subject) 
                                  VALUES (?, ?, NOW(), 'sent', ?, ?)")
                        ->execute([$email['id'], $recipient, $email['body'], $email['subject']]);
                } else {
                    $retry_count++;
                    $error_message = $result['error'];
                    
                    if ($retry_count <= $config['processing']['max_retries']) {
                        sleep(1); // Wait before retry
                    } else {
                        $failed_count++;
                        // Log failure after max retries
                        $pdo->prepare("INSERT INTO email_log 
                                      (scheduled_email_id, email, date_sent, status, retry_count, error_message, subject) 
                                      VALUES (?, ?, NOW(), 'failed', ?, ?, ?)")
                            ->execute([$email['id'], $recipient, $retry_count, $error_message, $email['subject']]);
                    }
                }
            }
            
            // Rate limiting
            if ($processed_recipients < count($recipients)) {
                sleep($config['processing']['delay_between_emails']);
            }
        }
        
        // Update status based on success rate
        $status = ($success_count == count($recipients)) ? 'sent' : 
                 (($success_count > 0) ? 'partial' : 'failed');
        
        $pdo->prepare("UPDATE scheduled_emails SET status = ?, processed_at = NOW() WHERE id = ?")
            ->execute([$status, $email['id']]);
            
        // Clean up attachment if exists
        if ($email['attachment_path'] && file_exists($email['attachment_path'])) {
            @unlink($email['attachment_path']);
        }
        
        $processing_time = round(microtime(true) - $start_time, 2);
        error_log("Processed email ID {$email['id']} in {$processing_time}s - Status: $status - Success: $success_count, Failed: $failed_count");
        
        return [
            'status' => 'success',
            'message' => 'Email processed successfully',
            'stats' => [
                'total' => count($recipients),
                'success' => $success_count,
                'failed' => $failed_count,
                'processing_time' => $processing_time,
                'final_status' => $status
            ]
        ];
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("Error processing email ID $email_id: " . $e->getMessage());
        return ['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()];
    }
}

/**
 * Process all pending scheduled emails
 */
function processPendingEmails() {
    global $pdo, $config;
    
    try {
        $start_time = microtime(true);
        $pdo->beginTransaction();

        // Lock and retrieve pending emails
        $stmt = $pdo->prepare("
            SELECT * FROM scheduled_emails 
            WHERE status = 'pending' 
            AND scheduled_time <= NOW() 
            ORDER BY scheduled_time ASC
            LIMIT ?
            FOR UPDATE
        ");
        $stmt->execute([$config['processing']['batch_size']]);
        $emails = $stmt->fetchAll();

        $stats = [
            'processed' => 0,
            'recipients' => 0,
            'successes' => 0,
            'failures' => 0,
            'total_time' => 0
        ];
        
        foreach ($emails as $email) {
            $email_start = microtime(true);
            $recipients = json_decode($email['recipients'], true);
            $success_count = 0;
            $failed_count = 0;
            $processed_recipients = 0;
            
            // Update to processing
            $pdo->prepare("UPDATE scheduled_emails SET status = 'processing', processing_started_at = NOW() WHERE id = ?")
                ->execute([$email['id']]);
            
            foreach ($recipients as $recipient) {
                $stats['recipients']++;
                $processed_recipients++;
                $retry_count = 0;
                $sent = false;
                $error_message = '';
                
                // Retry logic
                while ($retry_count <= $config['processing']['max_retries'] && !$sent) {
                    $result = sendEmail($recipient, $email['subject'], $email['body'], $email['attachment_path']);
                    
                    if ($result['success']) {
                        $success_count++;
                        $stats['successes']++;
                        $sent = true;
                        
                        // Log successful send
                        $pdo->prepare("INSERT INTO email_log 
                                      (scheduled_email_id, email, date_sent, status, content, subject) 
                                      VALUES (?, ?, NOW(), 'sent', ?, ?)")
                            ->execute([$email['id'], $recipient, $email['body'], $email['subject']]);
                    } else {
                        $retry_count++;
                        $error_message = $result['error'];
                        
                        if ($retry_count <= $config['processing']['max_retries']) {
                            sleep(1); // Wait before retry
                        } else {
                            $failed_count++;
                            $stats['failures']++;
                            // Log failure after max retries
                            $pdo->prepare("INSERT INTO email_log 
                                          (scheduled_email_id, email, date_sent, status, retry_count, error_message, subject) 
                                          VALUES (?, ?, NOW(), 'failed', ?, ?, ?)")
                                ->execute([$email['id'], $recipient, $retry_count, $error_message, $email['subject']]);
                        }
                    }
                }
                
                // Rate limiting
                if ($processed_recipients < count($recipients)) {
                    sleep($config['processing']['delay_between_emails']);
                }
            }
            
            // Update status based on success rate
            $status = ($success_count == count($recipients)) ? 'sent' : 
                     (($success_count > 0) ? 'partial' : 'failed');
            
            $pdo->prepare("UPDATE scheduled_emails SET status = ?, processed_at = NOW() WHERE id = ?")
                ->execute([$status, $email['id']]);
                
            // Clean up attachment if exists
            if ($email['attachment_path'] && file_exists($email['attachment_path'])) {
                @unlink($email['attachment_path']);
            }
            
            $stats['processed']++;
            $email_time = round(microtime(true) - $email_start, 2);
            $stats['total_time'] += $email_time;
            
            error_log("Processed email ID {$email['id']} in {$email_time}s - Status: $status - Success: $success_count, Failed: $failed_count");
        }
        
        $pdo->commit();
        
        $stats['total_time'] = round($stats['total_time'], 2);
        $stats['avg_time'] = $stats['processed'] > 0 ? round($stats['total_time'] / $stats['processed'], 2) : 0;
        
        error_log("Batch processing completed. Stats: " . json_encode($stats));
        
        return $stats;
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("Scheduler error: " . $e->getMessage());
        return false;
    }
}

/**
 * Send individual email
 */
function sendEmail($recipient, $subject, $body, $attachment_path = null) {
    static $mailer = null;
    
    if ($mailer === null) {
        $mailer = new PHPMailer(true);
        try {
            global $config;
            // SMTP Configuration
            $mailer->isSMTP();
            $mailer->Host = $config['smtp']['host'];
            $mailer->SMTPAuth = true;
            $mailer->Username = $config['smtp']['username'];
            $mailer->Password = $config['smtp']['password'];
            $mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mailer->Port = $config['smtp']['port'];
            $mailer->setFrom($config['smtp']['username'], 'Bulk Email Service');
            $mailer->SMTPKeepAlive = true;
            $mailer->Timeout = $config['smtp']['timeout'];
        } catch (Exception $e) {
            error_log("Mailer initialization failed: " . $e->getMessage());
            return ['success' => false, 'error' => 'Mailer initialization failed'];
        }
    }
    
    try {
        $mailer->clearAddresses();
        $mailer->clearAttachments();
        $mailer->clearCustomHeaders();
        
        $mailer->addAddress($recipient);
        $mailer->Subject = $subject;
        $mailer->Body = $body;
        $mailer->isHTML(true);
        
        if ($attachment_path && file_exists($attachment_path)) {
            $mailer->addAttachment($attachment_path);
        }
        
        $send_result = $mailer->send();
        
        if (!$send_result) {
            throw new Exception($mailer->ErrorInfo);
        }
        
        return ['success' => true, 'error' => null];
    } catch (Exception $e) {
        $error_message = "Mailer Error for $recipient: " . $e->getMessage();
        error_log($error_message);
        return ['success' => false, 'error' => $error_message];
    }
}

/**
 * Clean up old processed emails and attachments
 */
function cleanupOldEmails() {
    global $pdo;
    
    try {
        // Delete emails processed more than 30 days ago
        $stmt = $pdo->prepare("
            SELECT attachment_path FROM scheduled_emails 
            WHERE processed_at < DATE_SUB(NOW(), INTERVAL 30 DAY)
            AND status IN ('sent', 'failed', 'partial')
            LIMIT 1000
        ");
        $stmt->execute();
        $old_emails = $stmt->fetchAll();
        
        $deleted_files = 0;
        foreach ($old_emails as $email) {
            if ($email['attachment_path'] && file_exists($email['attachment_path'])) {
                if (@unlink($email['attachment_path'])) {
                    $deleted_files++;
                }
            }
        }
        
        // Delete the database records
        $stmt = $pdo->prepare("
            DELETE FROM scheduled_emails 
            WHERE processed_at < DATE_SUB(NOW(), INTERVAL 30 DAY)
            AND status IN ('sent', 'failed', 'partial')
            LIMIT 1000
        ");
        $deleted_records = $stmt->execute();
        
        if ($deleted_files > 0 || $deleted_records) {
            error_log("Cleanup completed: $deleted_files files and database records cleaned");
        }
        
        return ['files' => $deleted_files, 'records' => $deleted_records];
    } catch (PDOException $e) {
        error_log("Cleanup error: " . $e->getMessage());
        return false;
    }
}

// Main execution logic
if (php_sapi_name() === 'cli') {
    // Running from command line (cron job)
    echo "Starting scheduled email processing...\n";
    
    $result = processPendingEmails();
    
    // Run cleanup occasionally (1 in 24 chance)
    if (rand(1, 24) === 1) {
        echo "Running cleanup...\n";
        cleanupOldEmails();
    }
    
    if ($result) {
        echo "Batch processing completed successfully.\n";
        echo "Stats: " . json_encode($result) . "\n";
        exit(0);
    } else {
        echo "Error processing scheduled emails.\n";
        exit(1);
    }
} elseif (isset($_GET['email_id'])) {
    // Process a single email via HTTP request
    header('Content-Type: application/json');
    
    $email_id = (int)$_GET['email_id'];
    $result = processSingleEmail($email_id);
    
    if ($result['status'] === 'success') {
        http_response_code(200);
    } else {
        http_response_code(500);
    }
    
    echo json_encode($result);
} elseif (isset($_GET['action']) && $_GET['action'] === 'process_pending') {
    // Process pending emails via HTTP request
    header('Content-Type: application/json');
    
    $result = processPendingEmails();
    
    if ($result) {
        echo json_encode([
            'status' => 'success',
            'message' => 'Batch processing completed',
            'stats' => $result
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'status' => 'error',
            'message' => 'Error processing scheduled emails'
        ]);
    }
} elseif (isset($_GET['action']) && $_GET['action'] === 'cleanup') {
    // Manual cleanup via HTTP request
    header('Content-Type: application/json');
    
    $result = cleanupOldEmails();
    
    if ($result) {
        echo json_encode([
            'status' => 'success',
            'message' => 'Cleanup completed',
            'stats' => $result
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'status' => 'error',
            'message' => 'Cleanup failed'
        ]);
    }
} else {
    // Web interface for manual processing
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Email Processing System</title>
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
            .btn-custom {
                border-radius: 25px;
                padding: 12px 30px;
                font-weight: 600;
                transition: all 0.3s ease;
                margin: 10px;
            }
            .btn-custom:hover {
                transform: translateY(-2px);
            }
        </style>
    </head>
    <body>
        <div class="container">
            <h2 class="text-center mb-4">
                <i class="fas fa-cogs"></i> Email Processing System
            </h2>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-body text-center">
                            <h5><i class="fas fa-play-circle"></i> Process Pending Emails</h5>
                            <p>Process all emails scheduled for now or earlier</p>
                            <button class="btn btn-primary btn-custom" onclick="processPending()">
                                <i class="fas fa-paper-plane"></i> Process Now
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-body text-center">
                            <h5><i class="fas fa-broom"></i> System Cleanup</h5>
                            <p>Clean up old processed emails and attachments</p>
                            <button class="btn btn-warning btn-custom" onclick="runCleanup()">
                                <i class="fas fa-trash-alt"></i> Cleanup
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row mt-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">
                            <h5><i class="fas fa-envelope"></i> Process Single Email</h5>
                            <div class="input-group">
                                <input type="number" class="form-control" id="emailId" placeholder="Enter Email ID">
                                <div class="input-group-append">
                                    <button class="btn btn-success" onclick="processSingle()">
                                        <i class="fas fa-play"></i> Process
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div id="results" class="mt-4"></div>
            
            <div class="text-center mt-4">
                <a href="main1.html" class="btn btn-secondary btn-custom">
                    <i class="fas fa-arrow-left"></i> Back to Main
                </a>
                <a href="email_dashboard.php" class="btn btn-info btn-custom">
                    <i class="fas fa-chart-line"></i> Dashboard
                </a>
            </div>
        </div>

        <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
        <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
        <script>
            function showResult(data, type = 'success') {
                const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
                const icon = type === 'success' ? 'check-circle' : 'exclamation-triangle';
                
                let html = `<div class="alert ${alertClass}">
                    <i class="fas fa-${icon}"></i> ${data.message}`;
                
                if (data.stats) {
                    html += `<br><small>Stats: ${JSON.stringify(data.stats)}</small>`;
                }
                
                html += '</div>';
                
                document.getElementById('results').innerHTML = html;
            }
            
            function processPending() {
                fetch('?action=process_pending')
                    .then(response => response.json())
                    .then(data => showResult(data, data.status))
                    .catch(error => showResult({message: 'Error: ' + error}, 'error'));
            }
            
            function runCleanup() {
                fetch('?action=cleanup')
                    .then(response => response.json())
                    .then(data => showResult(data, data.status))
                    .catch(error => showResult({message: 'Error: ' + error}, 'error'));
            }
            
            function processSingle() {
                const emailId = document.getElementById('emailId').value;
                if (!emailId) {
                    alert('Please enter an Email ID');
                    return;
                }
                
                fetch(`?email_id=${emailId}`)
                    .then(response => response.json())
                    .then(data => showResult(data, data.status))
                    .catch(error => showResult({message: 'Error: ' + error}, 'error'));
            }
        </script>
    </body>
    </html>
    <?php
}
?>
