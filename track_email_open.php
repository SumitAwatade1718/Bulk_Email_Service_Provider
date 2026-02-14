<?php
require 'config.php';

// This file will be called when someone opens an email
// It should be included as a tracking pixel in emails

try {
    // Get parameters from URL
    $email_log_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $recipient_email = isset($_GET['email']) ? $_GET['email'] : '';
    
    if ($email_log_id <= 0 || empty($recipient_email)) {
        // Return a 1x1 transparent pixel
        header('Content-Type: image/gif');
        header('Content-Length: 43');
        echo base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');
        exit;
    }
    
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
    
    // Check if this email_log_id exists
    $stmt = $pdo->prepare("SELECT id FROM email_log WHERE id = ? AND email = ?");
    $stmt->execute([$email_log_id, $recipient_email]);
    $email_exists = $stmt->fetch();
    
    if (!$email_exists) {
        // Return a 1x1 transparent pixel
        header('Content-Type: image/gif');
        header('Content-Length: 43');
        echo base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');
        exit;
    }
    
    // Check if we already have an open record for this email
    $stmt = $pdo->prepare("SELECT id, open_count FROM email_opens WHERE email_log_id = ?");
    $stmt->execute([$email_log_id]);
    $existing_open = $stmt->fetch();
    
    if ($existing_open) {
        // Update existing record - increment open count
        $new_count = $existing_open['open_count'] + 1;
        $stmt = $pdo->prepare("UPDATE email_opens SET 
                              open_count = ?, 
                              last_opened_at = NOW(), 
                              ip_address = ?, 
                              user_agent = ?,
                              device_type = ?
                              WHERE email_log_id = ?");
        $stmt->execute([$new_count, $ip_address, $user_agent, $device_type, $email_log_id]);
        
        // Update email_log status to opened
        $stmt = $pdo->prepare("UPDATE email_log SET status = 'opened' WHERE id = ?");
        $stmt->execute([$email_log_id]);
        
        error_log("Email re-opened: ID $email_log_id, Count: $new_count");
    } else {
        // Create new open record
        $stmt = $pdo->prepare("INSERT INTO email_opens 
                              (email_log_id, recipient_email, opened_at, last_opened_at, ip_address, user_agent, open_count, device_type, time_spent) 
                              VALUES (?, ?, NOW(), NOW(), ?, ?, 1, ?, 0)");
        $stmt->execute([$email_log_id, $recipient_email, $ip_address, $user_agent, $device_type]);
        
        // Update email_log status to opened
        $stmt = $pdo->prepare("UPDATE email_log SET status = 'opened' WHERE id = ?");
        $stmt->execute([$email_log_id]);
        
        error_log("Email opened: ID $email_log_id, Email: $recipient_email, IP: $ip_address");
    }
    
    // Return a 1x1 transparent pixel
    header('Content-Type: image/gif');
    header('Content-Length: 43');
    echo base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');
    
} catch (Exception $e) {
    error_log("Email tracking error: " . $e->getMessage());
    // Return a 1x1 transparent pixel even on error
    header('Content-Type: image/gif');
    header('Content-Length: 43');
    echo base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');
}
?>
