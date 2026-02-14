<?php
require 'vendor/autoload.php';

// Ensure consistent PHP timezone (adjust if your local timezone is different)
if (!ini_get('date.timezone')) {
    date_default_timezone_set('Asia/Kolkata');
}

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
        'batch_size' => 150,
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
    // Align MySQL session time zone with PHP time zone to keep NOW() consistent with scheduled_time values
    try {
        $tz = date('P'); // e.g., +05:30
        $pdo->exec("SET time_zone = '" . $tz . "'");
    } catch (Exception $e) {
        // Non-fatal if the server doesn't support named time zones
    }
} catch (PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    die("Database connection error. Please try again later.");
}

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
            return false;
        }
        
        // Update status to processing
        $pdo->prepare("UPDATE scheduled_emails SET status = 'processing', processing_started_at = NOW() WHERE id = ?")
            ->execute([$email['id']]);
        
        $pdo->commit();
        
        // Process the email
        $recipients = json_decode($email['recipients'], true);
        $success_count = 0;
        $processed_recipients = 0;
        
        foreach ($recipients as $recipient) {
            $processed_recipients++;
            $retry_count = 0;
            $sent = false;
            
                // Retry logic
                while ($retry_count <= $config['processing']['max_retries'] && !$sent) {
                    // First, create email log entry to get ID for tracking
                    $stmt_log = $pdo->prepare("INSERT INTO email_log 
                                              (scheduled_email_id, email, date_sent, status) 
                                              VALUES (?, ?, NOW(), 'sending')");
                    $stmt_log->execute([$email['id'], $recipient]);
                    $email_log_id = $pdo->lastInsertId();
                    
                    if (sendEmail($recipient, $email['subject'], $email['body'], $email['attachment_path'], $email_log_id)) {
                        $success_count++;
                        $sent = true;
                        
                        // Update log status to sent
                        $pdo->prepare("UPDATE email_log SET status = 'sent' WHERE id = ?")
                            ->execute([$email_log_id]);
                    } else {
                        $retry_count++;
                        if ($retry_count <= $config['processing']['max_retries']) {
                            // Update log for retry
                            $pdo->prepare("UPDATE email_log SET status = 'retrying', retry_count = ? WHERE id = ?")
                                ->execute([$retry_count, $email_log_id]);
                            sleep(1); // Wait before retry
                        } else {
                            // Update log for final failure
                            $pdo->prepare("UPDATE email_log SET status = 'failed', retry_count = ? WHERE id = ?")
                                ->execute([$retry_count, $email_log_id]);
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
        error_log("Processed email ID {$email['id']} in {$processing_time}s - Status: $status");
            
        return true;
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("Error processing email ID $email_id: " . $e->getMessage());
        return false;
    }
}

function processPendingEmails() {
    global $pdo, $config;
    
    try {
        $start_time = microtime(true);
        $pdo->beginTransaction();

        // Lock and retrieve pending emails (compatible with older MariaDB/MySQL)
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
            'total_time' => 0
        ];
        
        foreach ($emails as $email) {
            $email_start = microtime(true);
            $recipients = json_decode($email['recipients'], true);
            $success_count = 0;
            $processed_recipients = 0;
            
            foreach ($recipients as $recipient) {
                $stats['recipients']++;
                $processed_recipients++;
                $retry_count = 0;
                $sent = false;
                
                // Retry logic
                while ($retry_count <= $config['processing']['max_retries'] && !$sent) {
                    // First, create email log entry to get ID for tracking
                    $stmt_log = $pdo->prepare("INSERT INTO email_log 
                                              (scheduled_email_id, email, date_sent, status) 
                                              VALUES (?, ?, NOW(), 'sending')");
                    $stmt_log->execute([$email['id'], $recipient]);
                    $email_log_id = $pdo->lastInsertId();
                    
                    if (sendEmail($recipient, $email['subject'], $email['body'], $email['attachment_path'], $email_log_id)) {
                        $success_count++;
                        $stats['successes']++;
                        $sent = true;
                        
                        // Update log status to sent
                        $pdo->prepare("UPDATE email_log SET status = 'sent' WHERE id = ?")
                            ->execute([$email_log_id]);
                    } else {
                        $retry_count++;
                        if ($retry_count <= $config['processing']['max_retries']) {
                            // Update log for retry
                            $pdo->prepare("UPDATE email_log SET status = 'retrying', retry_count = ? WHERE id = ?")
                                ->execute([$retry_count, $email_log_id]);
                            sleep(1); // Wait before retry
                        } else {
                            // Update log for final failure
                            $pdo->prepare("UPDATE email_log SET status = 'failed', retry_count = ? WHERE id = ?")
                                ->execute([$retry_count, $email_log_id]);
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
            
            error_log("Processed email ID {$email['id']} in {$email_time}s - Status: $status");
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

function sendEmail($recipient, $subject, $body, $attachment_path = null, $email_log_id = null) {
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
            return false;
        }
    }
    
    try {
        $mailer->clearAddresses();
        $mailer->clearAttachments();
        $mailer->clearCustomHeaders();
        
        $mailer->addAddress($recipient);
        $mailer->Subject = $subject;
        
        // Add tracking pixel to email body if email_log_id is provided
        $email_body = $body;
        if ($email_log_id) {
            // Determine base URL for tracking
            $base_url = 'http://localhost/mail/mail'; // Default for local development
            if (isset($_SERVER['HTTP_HOST']) && isset($_SERVER['REQUEST_URI'])) {
                $base_url = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']);
            }
            
            $tracking_url = $base_url . "/email_tracking.php?id=" . $email_log_id . "&email=" . urlencode($recipient);
            $tracking_pixel = '<img src="' . $tracking_url . '" width="1" height="1" style="display:none;" alt="" />';
            
            // Add tracking pixel at the end of the email body
            if (stripos($email_body, '</body>') !== false) {
                $email_body = str_ireplace('</body>', $tracking_pixel . '</body>', $email_body);
            } else {
                $email_body .= $tracking_pixel;
            }
            
            // Log the tracking URL for debugging
            error_log("Added tracking pixel for email_log_id $email_log_id: $tracking_url");
        }
        
        $mailer->Body = $email_body;
        $mailer->isHTML(true);
        
        if ($attachment_path && file_exists($attachment_path)) {
            $mailer->addAttachment($attachment_path);
        }
        
        $send_result = $mailer->send();
        
        if (!$send_result) {
            throw new Exception($mailer->ErrorInfo);
        }
        
        return true;
    } catch (Exception $e) {
        error_log("Mailer Error for $recipient: " . $e->getMessage());
        return false;
    }
}

// Clean up old attachments (run once per day)
function cleanupOldAttachments() {
    global $pdo;
    
    try {
        // Find emails processed more than 7 days ago with attachments
        $stmt = $pdo->prepare("
            SELECT attachment_path FROM scheduled_emails 
            WHERE attachment_path IS NOT NULL 
            AND processed_at < DATE_SUB(NOW(), INTERVAL 7 DAY)
            LIMIT 1000
        ");
        $stmt->execute();
        $emails = $stmt->fetchAll();
        
        $deleted = 0;
        foreach ($emails as $email) {
            if ($email['attachment_path'] && file_exists($email['attachment_path'])) {
                if (@unlink($email['attachment_path'])) {
                    $deleted++;
                }
            }
        }
        
        if ($deleted > 0) {
            error_log("Cleaned up $deleted old attachments");
        }
        
        return $deleted;
    } catch (PDOException $e) {
        error_log("Attachment cleanup error: " . $e->getMessage());
        return false;
    }
}

// Main execution
if (php_sapi_name() === 'cli') {
    // Running from command line (cron job)
    $result = processPendingEmails();
    
    // Run cleanup once per day (based on random chance to avoid all instances running it)
    if (rand(1, 24) === 1) { // ~1 in 24 chance
        cleanupOldAttachments();
    }
    
    if ($result) {
        echo json_encode([
            'status' => 'success',
            'message' => 'Batch processing completed',
            'stats' => $result
        ]);
    } else {
        echo json_encode([
            'status' => 'error',
            'message' => 'Error processing scheduled emails'
        ]);
        exit(1);
    }
} elseif (isset($_GET['email_id'])) {
    // Process a single email via HTTP request
    $email_id = (int)$_GET['email_id'];
    if (processSingleEmail($email_id)) {
        echo json_encode(['status' => 'success', 'message' => 'Email processed successfully']);
    } else {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Failed to process email']);
    }
} else {
    // No action specified
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'No action specified']);
}