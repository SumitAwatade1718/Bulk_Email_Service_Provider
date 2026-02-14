<?php
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;


set_time_limit(400); // 300 seconds (5 minutes)
$mail = new PHPMailer(true);


$host = 'localhost';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';
$port = 4306;
$dbName = 'sukdya';


$mail->Timeout = 20; // 30 seconds instead of 1000
    $mail->SMTPKeepAlive = false; 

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
    
    // Create table if it doesn't exist
    $pdo->exec("CREATE TABLE IF NOT EXISTS `email_log` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `email` VARCHAR(255) NOT NULL,
        `date_sent` DATETIME NOT NULL,
        `content` TEXT NOT NULL,
        `status` VARCHAR(50) DEFAULT 'sent',
        `subject` VARCHAR(500) DEFAULT '',
        `scheduled_email_id` INT NULL
    )");
    
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

$successMessages = [];
$errorMessages = [];

// Function to get base URL
function getBaseUrl() {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $script = dirname($_SERVER['SCRIPT_NAME']);
    return $protocol . '://' . $host . $script . '/';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get raw HTML content from editor
    $subject = $_POST['subject'];
    $body = $_POST['body'];
    $attachment = $_FILES['attachment'];
    $recipients = [];

    // Handle email sources
    if ($_POST['emailMethod'] === 'manual') {
        $emails = $_POST['emails'];
        $recipients = array_map('trim', explode(',', $emails));
    } elseif ($_POST['emailMethod'] === 'csv' && isset($_FILES['csv_file'])) {
        $csvFile = $_FILES['csv_file']['tmp_name'];
        if (($handle = fopen($csvFile, 'r')) !== false) {
            while (($data = fgetcsv($handle, 1000, ',')) !== false) {
                $recipients[] = trim($data[0]);
            }
            fclose($handle);
        }
    }
    
    // Validate inputs
    if (!empty($recipients) && !empty($subject) && !empty($body)) {
        $validRecipients = [];
        $invalidRecipients = [];
        
        // Separate valid and invalid emails
        foreach ($recipients as $email) {
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $validRecipients[] = $email;
            } else {
                $invalidRecipients[] = $email;
            }
        }
        
        // Log invalid emails with failed status
        foreach ($invalidRecipients as $invalidEmail) {
            try {
                $stmt = $pdo->prepare("INSERT INTO email_log (email, date_sent, content, status, subject) VALUES (?, NOW(), ?, ?, ?)");
                $stmt->execute([$invalidEmail, $body, 'failed', $subject]);
                $errorMessages[] = 'Invalid email address: ' . htmlspecialchars($invalidEmail);
            } catch (PDOException $e) {
                $errorMessages[] = "Database error: " . $e->getMessage();
            }
        }
        
        // Process valid emails
        if (!empty($validRecipients)) {
            foreach ($validRecipients as $recipient) {
                // First, insert the email_log record to get the ID
                $email_log_id = null;
                try {
                    $stmt = $pdo->prepare("INSERT INTO email_log (email, date_sent, content, status, subject) VALUES (?, NOW(), ?, ?, ?)");
                    $stmt->execute([$recipient, $body, 'pending', $subject]);
                    $email_log_id = $pdo->lastInsertId();
                } catch (PDOException $e) {
                    $errorMessages[] = "Database error: " . $e->getMessage();
                    continue;
                }
                
                // Set the global variable for tracking
                $GLOBALS['current_email_log_id'] = $email_log_id;
                
                if (sendEmail($recipient, $subject, $body, $attachment)) {
                    $successMessages[] = 'Message sent to: ' . htmlspecialchars($recipient);
                    
                    // Update status to sent
                    try {
                        $stmt = $pdo->prepare("UPDATE email_log SET status = 'sent' WHERE id = ?");
                        $stmt->execute([$email_log_id]);
                    } catch (PDOException $e) {
                        $errorMessages[] = "Database error: " . $e->getMessage();
                    }
                } else {
                    $errorMessages[] = 'Failed to send to: ' . htmlspecialchars($recipient);
                    
                    // Update status to failed
                    try {
                        $stmt = $pdo->prepare("UPDATE email_log SET status = 'failed' WHERE id = ?");
                        $stmt->execute([$email_log_id]);
                    } catch (PDOException $e) {
                        $errorMessages[] = "Database error: " . $e->getMessage();
                    }
                }
            }
        } else {
            $errorMessages[] = "No valid email addresses found";
        }
    } else {
        $errorMessages[] = "Required fields missing";
    }
}

function sendEmail($recipient, $subject, $body, $attachment) {
    $mail = new PHPMailer(true);
    try {
           //gmail
           $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'bulkemailservice1@gmail.com';
            $mail->Password = 'rsvswrdgvkjuibfi';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;
            
        

        
        // Sender/recipient setup
        $mail->setFrom('bulkemailservice1@gmail.com', 'Bulk Email Service');
        
        
        $mail->addAddress($recipient);

        // Email content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        





        // Add tracking pixel to email body
        $tracking_pixel = '<img src="' . getBaseUrl() . 'track_email_open.php?id=' . $GLOBALS['current_email_log_id'] . '&email=' . urlencode($recipient) . '" width="1" height="1" style="display:none;" />';
        
        // Add tracking pixel to the end of the email body
        if (strpos($body, '</body>') !== false) {
            $mail->Body = str_replace('</body>', $tracking_pixel . '</body>', $body);
        } else {
            $mail->Body = $body . $tracking_pixel;
        }

        // Handle attachments
        if ($attachment['error'] == UPLOAD_ERR_OK) {
            $mail->addAttachment(
                $attachment['tmp_name'],
                $attachment['name']
            );
        }
        return $mail->send();
    } catch (Exception $e) {
        error_log('Mailer Error: ' . $e->getMessage());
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
    <title>Bulk Service Email</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        body {
            background-color: #f4f4f4;
            font-family: 'Arial', sans-serif;
        }
        .container {
            max-width: 700px;
            margin-top: 50px;
            background-color: #fff;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }
        h2 {
            text-align: center;
            margin-bottom: 30px;
            color: #2c3e50;
        }
        footer {
            text-align: center;
            padding: 20px;
            background-color: #34495e;
            color: #fff;
            margin-top: 50px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Email Sending Status</h2>
        <div>
            <?php
                foreach ($successMessages as $message) {
                    echo '<div class="alert alert-success">' . $message . '</div>';
                }
                foreach ($errorMessages as $message) {
                    echo '<div class="alert alert-danger">' . $message . '</div>';
                }
            ?>
        </div>
        <div class="text-center mt-4">
            <a href="main.html" class="btn btn-primary">Send More Emails</a>
        </div>
    </div>

    <footer>
        <p>&copy; 2025 Bulk Email Sender. All rights reserved.</p>
    </footer>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.2/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>