<?php
/**
 * SMTP Configuration Test Script
 * Run this to test your new domain and SMTP settings
 */

require 'vendor/autoload.php';
require 'smtp_config.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Load configuration
$config = include 'smtp_config.php';

// Test email settings
$test_to_email = 'your-test-email@gmail.com'; // Change this to your test email
$test_subject = 'SMTP Test from ' . $config['domain']['name'];
$test_body = '
<html>
<head>
    <title>SMTP Configuration Test</title>
</head>
<body>
    <h2>🎉 SMTP Configuration Test Successful!</h2>
    <p>Your domain: <strong>' . $config['domain']['name'] . '</strong></p>
    <p>SMTP Server: <strong>' . $config['smtp']['host'] . '</strong></p>
    <p>From Email: <strong>' . $config['smtp']['username'] . '</strong></p>
    <p>Test sent at: <strong>' . date('Y-m-d H:i:s') . '</strong></p>
    
    <hr>
    <p><small>If you received this email, your SMTP configuration is working correctly!</small></p>
</body>
</html>
';

function testSMTPConfiguration($config, $to_email, $subject, $body) {
    $mail = new PHPMailer(true);
    
    try {
        echo "<h2>🔧 Testing SMTP Configuration...</h2>";
        echo "<div style='font-family: monospace; background: #f5f5f5; padding: 10px; margin: 10px 0;'>";
        
        // Display configuration
        echo "<h3>Current Configuration:</h3>";
        echo "Domain: " . $config['domain']['name'] . "<br>";
        echo "SMTP Host: " . $config['smtp']['host'] . "<br>";
        echo "Username: " . $config['smtp']['username'] . "<br>";
        echo "Port: " . $config['smtp']['port'] . "<br>";
        echo "Encryption: " . $config['smtp']['encryption'] . "<br>";
        echo "</div>";
        
        // SMTP Configuration
        $mail->isSMTP();
        $mail->Host = $config['smtp']['host'];
        $mail->SMTPAuth = true;
        $mail->Username = $config['smtp']['username'];
        $mail->Password = $config['smtp']['password'];
        $mail->SMTPSecure = $config['smtp']['encryption'] === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = $config['smtp']['port'];
        $mail->Timeout = $config['smtp']['timeout'];
        
        // Enable debugging if configured
        if ($config['smtp']['debug']) {
            $mail->SMTPDebug = 2;
        }
        
        // Email setup
        $mail->setFrom($config['email']['from_email'], $config['email']['from_name']);
        $mail->addAddress($to_email);
        $mail->addReplyTo($config['email']['reply_to']);
        
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $body;
        
        echo "<div style='background: #e8f5e8; padding: 10px; margin: 10px 0; border-left: 4px solid #4CAF50;'>";
        echo "✅ Attempting to send test email...<br>";
        
        $result = $mail->send();
        
        if ($result) {
            echo "✅ <strong>SUCCESS!</strong> Test email sent successfully!<br>";
            echo "📧 Check your inbox at: " . $to_email . "<br>";
            echo "🕐 Sent at: " . date('Y-m-d H:i:s');
            $success = true;
        } else {
            echo "❌ Failed to send email (unknown error)";
            $success = false;
        }
        echo "</div>";
        
        return $success;
        
    } catch (Exception $e) {
        echo "<div style='background: #fff3cd; padding: 10px; margin: 10px 0; border-left: 4px solid #ffc107;'>";
        echo "❌ <strong>ERROR:</strong> " . $e->getMessage() . "<br>";
        echo "<br><strong>Troubleshooting Tips:</strong><br>";
        echo "1. Check your SMTP server settings<br>";
        echo "2. Verify username and password<br>";
        echo "3. Ensure port " . $config['smtp']['port'] . " is accessible<br>";
        echo "4. Check firewall settings<br>";
        echo "5. Contact your hosting provider if issues persist";
        echo "</div>";
        
        return false;
    }
}

function validateConfiguration($config) {
    $errors = [];
    
    // Check required fields
    if (empty($config['domain']['name']) || $config['domain']['name'] === 'yourdomain.com') {
        $errors[] = "Domain name not configured";
    }
    
    if (empty($config['smtp']['host']) || strpos($config['smtp']['host'], 'yourdomain.com') !== false) {
        $errors[] = "SMTP host not configured";
    }
    
    if (empty($config['smtp']['username']) || strpos($config['smtp']['username'], 'yourdomain.com') !== false) {
        $errors[] = "SMTP username not configured";
    }
    
    if (empty($config['smtp']['password']) || $config['smtp']['password'] === 'your-email-password') {
        $errors[] = "SMTP password not configured";
    }
    
    return $errors;
}

// Check if running via web browser
if (php_sapi_name() !== 'cli') {
    echo "<!DOCTYPE html><html><head><title>SMTP Test</title></head><body>";
    echo "<h1>🧪 SMTP Configuration Test</h1>";
}

// Validate configuration first
$validation_errors = validateConfiguration($config);

if (!empty($validation_errors)) {
    echo "<div style='background: #f8d7da; padding: 15px; margin: 10px 0; border-left: 4px solid #dc3545;'>";
    echo "<h3>⚠️ Configuration Issues Found:</h3>";
    foreach ($validation_errors as $error) {
        echo "• " . $error . "<br>";
    }
    echo "<br><strong>Please update smtp_config.php with your actual domain and SMTP settings first!</strong>";
    echo "</div>";
} else {
    // Test the configuration
    if ($test_to_email === 'your-test-email@gmail.com') {
        echo "<div style='background: #fff3cd; padding: 15px; margin: 10px 0; border-left: 4px solid #ffc107;'>";
        echo "<strong>⚠️ Important:</strong> Please update the \$test_to_email variable on line 14 with your actual test email address before running this test.";
        echo "</div>";
    } else {
        testSMTPConfiguration($config, $test_to_email, $test_subject, $test_body);
    }
}

if (php_sapi_name() !== 'cli') {
    echo "</body></html>";
}
?>

