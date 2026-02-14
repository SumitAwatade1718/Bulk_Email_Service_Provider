<?php
/**
 * Script to update all PHP files with new SMTP configuration
 * Run this after updating smtp_config.php
 */

require_once 'smtp_config.php';

// Load the new configuration
$config = include 'smtp_config.php';

// Files that need to be updated (relative to this script)
$files_to_update = [
    'process_scheduled_emails.php',
    'sm.php',
    'sm1.php', 
    'sm3.php',
    'sendemails.php',
    'sendemail1.php',
    'sendemail3.php',
    'send_otp.php',
    'a.php'
];

// Old Gmail configuration to replace
$old_config_patterns = [
    "'host' => 'smtp.gmail.com'",
    "'username' => 'bulkemailservice1@gmail.com'",
    "'password' => 'rsvswrdgvkjuibfi'",
    "'from' => 'bulkemailservice1@gmail.com'",
    'Host = \'smtp.gmail.com\'',
    'Username = \'bulkemailservice1@gmail.com\'',
    'Password = \'rsvswrdgvkjuibfi\'',
    'setFrom(\'bulkemailservice1@gmail.com\'',
    'bulkemailservice1@gmail.com'
];

// New configuration replacements
$new_config_values = [
    "'host' => '{$config['smtp']['host']}'",
    "'username' => '{$config['smtp']['username']}'", 
    "'password' => '{$config['smtp']['password']}'",
    "'from' => '{$config['email']['from_email']}'",
    "Host = '{$config['smtp']['host']}'",
    "Username = '{$config['smtp']['username']}'",
    "Password = '{$config['smtp']['password']}'",
    "setFrom('{$config['email']['from_email']}'",
    $config['email']['from_email']
];

function updateFileWithNewConfig($file_path, $old_patterns, $new_values) {
    if (!file_exists($file_path)) {
        return ['status' => 'error', 'message' => "File not found: $file_path"];
    }
    
    $content = file_get_contents($file_path);
    $original_content = $content;
    $changes_made = 0;
    
    // Replace old configuration with new one
    for ($i = 0; $i < count($old_patterns); $i++) {
        $old = $old_patterns[$i];
        $new = $new_values[$i];
        
        if (strpos($content, $old) !== false) {
            $content = str_replace($old, $new, $content);
            $changes_made++;
        }
    }
    
    // Also update hardcoded email references
    $content = str_replace(
        'Bulk Email Service',
        $config['email']['from_name'],
        $content
    );
    
    if ($content !== $original_content) {
        if (file_put_contents($file_path, $content) !== false) {
            return ['status' => 'success', 'changes' => $changes_made, 'message' => "✅ Updated $file_path"];
        } else {
            return ['status' => 'error', 'message' => "❌ Failed to write to $file_path"];
        }
    } else {
        return ['status' => 'no_changes', 'message' => "ℹ️ No changes needed for $file_path"];
    }
}

// Function to create updated email sending function
function createUpdatedEmailFunction($config) {
    return "
function sendEmail(\$recipient, \$subject, \$body, \$attachment_path = null, \$email_log_id = null) {
    global \$config;
    \$mail = new PHPMailer(true);
    
    try {
        // Load SMTP configuration from centralized config
        if (!isset(\$config)) {
            \$config = include 'smtp_config.php';
        }
        
        \$mail->isSMTP();
        \$mail->Host = \$config['smtp']['host'];
        \$mail->SMTPAuth = true;
        \$mail->Username = \$config['smtp']['username'];
        \$mail->Password = \$config['smtp']['password'];
        \$mail->SMTPSecure = \$config['smtp']['encryption'] === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        \$mail->Port = \$config['smtp']['port'];
        \$mail->Timeout = \$config['smtp']['timeout'] ?? 30;
        \$mail->setFrom(\$config['email']['from_email'], \$config['email']['from_name']);
        
        \$mail->addAddress(\$recipient);
        if (isset(\$config['email']['reply_to'])) {
            \$mail->addReplyTo(\$config['email']['reply_to']);
        }
        
        \$mail->isHTML(true);
        \$mail->Subject = \$subject;
        \$mail->Body = \$body;
        
        if (\$attachment_path && file_exists(\$attachment_path)) {
            \$mail->addAttachment(\$attachment_path);
        }
        
        return \$mail->send();
    } catch (Exception \$e) {
        error_log('Mailer Error: ' . \$e->getMessage());
        return false;
    }
}";
}

// Main update process
echo "<h2>🔄 Updating SMTP Configuration Across All Files</h2>";
echo "<div style='font-family: monospace; background: #f8f9fa; padding: 15px; margin: 10px 0;'>";

$results = [];
$total_changes = 0;

foreach ($files_to_update as $file) {
    if (file_exists($file)) {
        $result = updateFileWithNewConfig($file, $old_config_patterns, $new_config_values);
        $results[] = $result;
        
        if ($result['status'] === 'success') {
            $total_changes += $result['changes'];
        }
        
        echo $result['message'] . "<br>";
    } else {
        echo "⚠️ File not found: $file<br>";
    }
}

echo "</div>";

echo "<div style='background: #d4edda; padding: 15px; margin: 20px 0; border-left: 4px solid #28a745;'>";
echo "<h3>📋 Update Summary</h3>";
echo "• Total changes made: $total_changes<br>";
echo "• Files processed: " . count($files_to_update) . "<br>";
echo "• Domain: {$config['domain']['name']}<br>";
echo "• SMTP Host: {$config['smtp']['host']}<br>";
echo "• From Email: {$config['email']['from_email']}<br>";
echo "</div>";

echo "<div style='background: #fff3cd; padding: 15px; margin: 20px 0; border-left: 4px solid #ffc107;'>";
echo "<h3>⚠️ Next Steps Required:</h3>";
echo "1. Update your DNS records (SPF, DKIM, DMARC)<br>";
echo "2. Test your configuration using test_smtp_config.php<br>";
echo "3. Send a few test emails to verify deliverability<br>";
echo "4. Monitor bounce rates and spam folder placement<br>";
echo "5. Gradually increase sending volume<br>";
echo "</div>";

echo "<div style='background: #e2e3e5; padding: 15px; margin: 20px 0; border-left: 4px solid #6c757d;'>";
echo "<h3>📖 Documentation:</h3>";
echo "• Complete setup guide: <strong>DOMAIN_SMTP_SETUP.md</strong><br>";
echo "• Test script: <strong>test_smtp_config.php</strong><br>";
echo "• Configuration file: <strong>smtp_config.php</strong><br>";
echo "</div>";

if (php_sapi_name() !== 'cli') {
    echo "</body></html>";
}
?>

