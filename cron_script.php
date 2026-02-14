<?php
/**
 * Enhanced Cron job script to process scheduled emails
 * Run this script every minute using cron:
 * * * * * * php /path/to/your/project/cron_script.php
 */

// Set unlimited execution time for cron jobs
set_time_limit(0);
ini_set('memory_limit', '512M');

// Log the start of cron execution
$log_file = 'cron_log.txt';
$timestamp = date('Y-m-d H:i:s');

function logMessage($message) {
    global $log_file, $timestamp;
    $log_entry = "[$timestamp] $message\n";
    file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
}

logMessage("=== Cron job started ===");

try {
    // Check if required files exist
    if (!file_exists('process_scheduled_emails.php')) {
        throw new Exception("process_scheduled_emails.php not found");
    }
    
    // Include the email processor
    require_once 'process_scheduled_emails.php';
    
    // Check if database connection works
    global $pdo;
    if (!isset($pdo)) {
        throw new Exception("Database connection not available");
    }
    
    // Test database connection
    $pdo->query("SELECT 1");
    // Log PHP and MySQL time diagnostics
    $phpNow = date('Y-m-d H:i:s');
    $stmtDiag = $pdo->query("SELECT NOW() AS mysql_now, @@session.time_zone AS tz_session, @@global.time_zone AS tz_global");
    $diag = $stmtDiag->fetch();
    logMessage("Database connection verified");
    logMessage("PHP now: $phpNow | MySQL NOW(): {$diag['mysql_now']} | MySQL tz session: {$diag['tz_session']} | tz global: {$diag['tz_global']}");
    
    // Check for pending emails
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM scheduled_emails WHERE status = 'pending' AND scheduled_time <= NOW()");
    $pending_count = $stmt->fetch()['count'];
    
    logMessage("Found $pending_count pending emails to process");

    // Also log the next upcoming scheduled job for visibility
    $stmtNext = $pdo->query("SELECT id, scheduled_time, status FROM scheduled_emails WHERE status='pending' ORDER BY scheduled_time ASC LIMIT 1");
    if ($row = $stmtNext->fetch()) {
        logMessage("Next pending email: ID {$row['id']} at {$row['scheduled_time']} (now: $phpNow)");
    } else {
        logMessage("No pending rows in scheduled_emails");
    }
    
    if ($pending_count > 0) {
        // Process pending emails
        if (function_exists('processPendingEmails')) {
            $result = processPendingEmails();
            
            if ($result && is_array($result)) {
                $message = "Processed: {$result['processed']} emails, Recipients: {$result['recipients']}, Successes: {$result['successes']}, Time: {$result['total_time']}s";
                logMessage($message);
                echo json_encode(['status' => 'success', 'message' => $message, 'stats' => $result]);
            } else {
                $message = "processPendingEmails returned invalid result";
                logMessage($message);
                echo json_encode(['status' => 'error', 'message' => $message]);
            }
        } else {
            // Fallback: process emails manually
            logMessage("processPendingEmails function not found, processing manually");
            
            $stmt = $pdo->query("SELECT * FROM scheduled_emails WHERE status = 'pending' AND scheduled_time <= NOW() ORDER BY scheduled_time ASC LIMIT 10");
            $emails = $stmt->fetchAll();
            
            $processed = 0;
            $successes = 0;
            
            foreach ($emails as $email) {
                if (function_exists('processSingleEmail')) {
                    $result = processSingleEmail($email['id']);
                    $processed++;
                    if ($result) {
                        $successes++;
                    }
                }
            }
            
            $message = "Manually processed: $processed emails, Successes: $successes";
            logMessage($message);
            echo json_encode(['status' => 'success', 'message' => $message, 'processed' => $processed, 'successes' => $successes]);
        }
    } else {
        logMessage("No pending emails to process");
        echo json_encode(['status' => 'success', 'message' => 'No pending emails to process']);
    }
    
} catch (Exception $e) {
    $error_message = "Cron job failed: " . $e->getMessage();
    logMessage($error_message);
    echo json_encode(['status' => 'error', 'message' => $error_message]);
    exit(1);
}

// Clean up old attachments (run once per day)
if (rand(1, 24) === 1) {
    try {
        if (function_exists('cleanupOldAttachments')) {
            $deleted = cleanupOldAttachments();
            if ($deleted > 0) {
                logMessage("Cleaned up $deleted old attachments");
            }
        }
    } catch (Exception $e) {
        logMessage("Attachment cleanup failed: " . $e->getMessage());
    }
}

$end_timestamp = date('Y-m-d H:i:s');
logMessage("=== Cron job finished ===");
?>
