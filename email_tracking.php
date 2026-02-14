<?php
/**
 * FIXED Email Open Tracking System
 * This file handles tracking when emails are opened by recipients
 */

// Prevent any output before headers
ob_start();

require 'config.php';

// Set headers for tracking pixel
header('Content-Type: image/png');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Get tracking parameters
$email_log_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$recipient_email = isset($_GET['email']) ? $_GET['email'] : '';

// Clear any previous output
ob_clean();

if ($email_log_id > 0 && !empty($recipient_email)) {
    try {
        // Check if this email log entry exists
        $stmt = $pdo->prepare("SELECT * FROM email_log WHERE id = ? AND email = ?");
        $stmt->execute([$email_log_id, $recipient_email]);
        $email_log = $stmt->fetch();
        
        if ($email_log) {
            // Get user's IP address
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            if (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
                $ip_address = $_SERVER['HTTP_X_FORWARDED_FOR'];
            }
            
            // Get user agent
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
            
            // Detect device type from user agent
            $device_type = 'desktop';
            if (preg_match('/mobile|android|iphone|ipad|tablet/i', $user_agent)) {
                $device_type = 'mobile';
            }
            
            // Check if already tracked as opened
            $stmt2 = $pdo->prepare("SELECT * FROM email_opens WHERE email_log_id = ?");
            $stmt2->execute([$email_log_id]);
            $existing_open = $stmt2->fetch();
            
            if (!$existing_open) {
                // Record the first email open
                $stmt3 = $pdo->prepare("INSERT INTO email_opens 
                                       (email_log_id, recipient_email, opened_at, last_opened_at, ip_address, user_agent, open_count, device_type) 
                                       VALUES (?, ?, NOW(), NOW(), ?, ?, 1, ?)");
                
                $stmt3->execute([$email_log_id, $recipient_email, $ip_address, $user_agent, $device_type]);
                
                // Update email_log status to indicate it was opened
                $stmt4 = $pdo->prepare("UPDATE email_log SET status = 'opened' WHERE id = ?");
                $stmt4->execute([$email_log_id]);
                
                error_log("Email opened: ID $email_log_id, Email: $recipient_email, IP: $ip_address");
            } else {
                // Update existing record for repeat opens
                $stmt5 = $pdo->prepare("UPDATE email_opens SET 
                                       last_opened_at = NOW(), 
                                       open_count = open_count + 1,
                                       ip_address = ?,
                                       user_agent = ?,
                                       device_type = ?
                                       WHERE email_log_id = ?");
                $stmt5->execute([$ip_address, $user_agent, $device_type, $email_log_id]);
                
                error_log("Email re-opened: ID $email_log_id, Count: " . ($existing_open['open_count'] + 1));
            }
        }
    } catch (PDOException $e) {
        error_log("Email tracking error: " . $e->getMessage());
    }
}

// Output a 1x1 transparent PNG pixel
$pixel = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');
echo $pixel;
exit;
?>
