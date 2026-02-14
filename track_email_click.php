<?php
require_once 'config.php';

// Get tracking parameters
$email_log_id = $_GET['id'] ?? null;
$recipient_email = $_GET['email'] ?? null;
$original_url = $_GET['url'] ?? null;

if (!$email_log_id || !$recipient_email || !$original_url) {
    // Redirect to original URL if parameters are missing
    header('Location: ' . $original_url);
    exit;
}

try {
    // Get client IP address
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
    if (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip_address = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } elseif (isset($_SERVER['HTTP_X_REAL_IP'])) {
        $ip_address = $_SERVER['HTTP_X_REAL_IP'];
    }
    
    // Get user agent
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    // Get referrer
    $referrer = $_SERVER['HTTP_REFERER'] ?? '';
    
    // Create email_clicks table if it doesn't exist
    $pdo->exec("CREATE TABLE IF NOT EXISTS email_clicks (
        id INT AUTO_INCREMENT PRIMARY KEY,
        email_log_id INT NOT NULL,
        recipient_email VARCHAR(255) NOT NULL,
        clicked_url TEXT NOT NULL,
        clicked_at DATETIME NOT NULL,
        ip_address VARCHAR(45),
        user_agent TEXT,
        referrer TEXT,
        click_count INT DEFAULT 1,
        INDEX idx_email_log_id (email_log_id),
        INDEX idx_recipient_email (recipient_email),
        INDEX idx_clicked_at (clicked_at)
    )");
    
    // Check if this click already exists for this email and URL
    $stmt = $pdo->prepare("SELECT id, click_count FROM email_clicks WHERE email_log_id = ? AND recipient_email = ? AND clicked_url = ?");
    $stmt->execute([$email_log_id, $recipient_email, $original_url]);
    $existing_click = $stmt->fetch();
    
    if ($existing_click) {
        // Update click count
        $stmt = $pdo->prepare("UPDATE email_clicks SET click_count = click_count + 1, clicked_at = NOW() WHERE id = ?");
        $stmt->execute([$existing_click['id']]);
    } else {
        // Insert new click record
        $stmt = $pdo->prepare("INSERT INTO email_clicks (email_log_id, recipient_email, clicked_url, clicked_at, ip_address, user_agent, referrer, click_count) VALUES (?, ?, ?, NOW(), ?, ?, ?, 1)");
        $stmt->execute([$email_log_id, $recipient_email, $original_url, $ip_address, $user_agent, $referrer]);
    }
    
    // Log the click for debugging
    error_log("Email click tracked: ID=$email_log_id, Email=$recipient_email, URL=$original_url, IP=$ip_address");
    
} catch (Exception $e) {
    error_log("Click tracking error: " . $e->getMessage());
}

// Redirect to the original URL
header('Location: ' . $original_url);
exit;
?>
