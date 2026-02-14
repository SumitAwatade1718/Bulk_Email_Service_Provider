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
    
    // Create contact_messages table if it doesn't exist
    $pdo->exec("CREATE TABLE IF NOT EXISTS `contact_messages` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(255) NOT NULL,
        `email` VARCHAR(255) NOT NULL,
        `subject` VARCHAR(500) NOT NULL,
        `message` TEXT NOT NULL,
        `date_sent` DATETIME NOT NULL,
        `status` VARCHAR(50) DEFAULT 'sent'
    )");
    
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

$successMessages = [];
$errorMessages = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get contact form data
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    
    // Validate inputs
    if (!empty($name) && !empty($email) && !empty($subject) && !empty($message)) {
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            // Send email to admin/company email
            $adminEmail = 'bulkemailservice1@gmail.com'; // Change this to your company email
            $emailSubject = "Contact Form: " . $subject;
            $emailBody = "
                <h3>New Contact Form Submission</h3>
                <p><strong>Name:</strong> " . htmlspecialchars($name) . "</p>
                <p><strong>Email:</strong> " . htmlspecialchars($email) . "</p>
                <p><strong>Subject:</strong> " . htmlspecialchars($subject) . "</p>
                <p><strong>Message:</strong></p>
                <p>" . nl2br(htmlspecialchars($message)) . "</p>
                <hr>
                <p><small>Sent from: " . $_SERVER['HTTP_HOST'] . " on " . date('Y-m-d H:i:s') . "</small></p>
            ";
            
            if (sendContactEmail($adminEmail, $emailSubject, $emailBody, $email, $name)) {
                $successMessages[] = 'Thank you! Your message has been sent successfully. We will get back to you soon.';
                
                // Log to database
                try {
                    $stmt = $pdo->prepare("INSERT INTO contact_messages (name, email, subject, message, date_sent, status) VALUES (?, ?, ?, ?, NOW(), ?)");
                    $stmt->execute([$name, $email, $subject, $message, 'sent']);
                } catch (PDOException $e) {
                    $errorMessages[] = "Database error: " . $e->getMessage();
                }
            } else {
                $errorMessages[] = 'Sorry, there was an error sending your message. Please try again later.';
            }
        } else {
            $errorMessages[] = "Please enter a valid email address.";
        }
    } else {
        $errorMessages[] = "Please fill in all required fields.";
    }
}

function sendContactEmail($adminEmail, $subject, $body, $replyToEmail, $replyToName) {
    $mail = new PHPMailer(true);
    try {
        // Gmail SMTP configuration
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'bulkemailservice1@gmail.com';
        $mail->Password = 'rsvswrdgvkjuibfi';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        // Sender/recipient setup
        $mail->setFrom('bulkemailservice1@gmail.com', 'Contact Form - Bulk Email Service');
        $mail->addReplyTo($replyToEmail, $replyToName); // Reply to the person who submitted the form
        $mail->addAddress($adminEmail); // Send to admin/company email

        // Email content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $body;

        return $mail->send();
    } catch (Exception $e) {
        error_log('Contact Form Mailer Error: ' . $e->getMessage());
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
    <title>Contact Form - Message Status</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            font-family: 'Arial', sans-serif;
            min-height: 100vh;
            margin: 0;
            padding: 0;
        }
        
        .popup-container {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 10000;
            animation: fadeIn 0.5s ease-in-out;
        }
        
        .popup-content {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            text-align: center;
            max-width: 500px;
            width: 90%;
            animation: slideIn 0.6s ease-out;
            position: relative;
            overflow: hidden;
        }
        
        .popup-content::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, #28a745, #20c997);
        }
        
        .success-icon {
            font-size: 5rem;
            color: #28a745;
            margin-bottom: 20px;
            animation: bounce 1s ease-in-out;
        }
        
        .error-icon {
            font-size: 5rem;
            color: #dc3545;
            margin-bottom: 20px;
            animation: shake 0.5s ease-in-out;
        }
        
        .popup-title {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 15px;
            color: #2c3e50;
        }
        
        .popup-message {
            font-size: 1.1rem;
            color: #6c757d;
            margin-bottom: 30px;
            line-height: 1.6;
        }
        
        .popup-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .btn-popup {
            padding: 12px 30px;
            border-radius: 25px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
        }
        
        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(40, 167, 69, 0.4);
            color: white;
            text-decoration: none;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 123, 255, 0.4);
            color: white;
            text-decoration: none;
        }
        
        .btn-danger {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
            color: white;
        }
        
        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(220, 53, 69, 0.4);
            color: white;
            text-decoration: none;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideIn {
            from { 
                opacity: 0;
                transform: translateY(-50px) scale(0.9);
            }
            to { 
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }
        
        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% {
                transform: translateY(0);
            }
            40% {
                transform: translateY(-20px);
            }
            60% {
                transform: translateY(-10px);
            }
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
            20%, 40%, 60%, 80% { transform: translateX(5px); }
        }
        
        .auto-close {
            position: absolute;
            top: 15px;
            right: 15px;
            background: rgba(0, 0, 0, 0.1);
            border: none;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .auto-close:hover {
            background: rgba(0, 0, 0, 0.2);
        }
        
        @media (max-width: 576px) {
            .popup-content {
                padding: 30px 20px;
                margin: 20px;
            }
            
            .popup-title {
                font-size: 1.5rem;
            }
            
            .popup-buttons {
                flex-direction: column;
                align-items: center;
            }
            
            .btn-popup {
                width: 100%;
                max-width: 250px;
            }
        }
    </style>
</head>
<body>
    <div class="popup-container">
        <div class="popup-content">
            <button class="auto-close" onclick="closePopup()" title="Close">
                <i class="fas fa-times"></i>
            </button>
            
            <?php if (!empty($successMessages)): ?>
                <i class="fas fa-check-circle success-icon"></i>
                <h2 class="popup-title">Message Sent Successfully!</h2>
                <p class="popup-message">
                    Thank you for contacting us! We have received your message and will get back to you soon.
                </p>
                <div class="popup-buttons">
                    <a href="index1.html" class="btn-popup btn-success">
                        <i class="fas fa-home"></i>Back to Home
                    </a>
                    <a href="index1.html#contact" class="btn-popup btn-primary">
                        <i class="fas fa-envelope"></i>Send Another Message
                    </a>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($errorMessages)): ?>
                <i class="fas fa-exclamation-triangle error-icon"></i>
                <h2 class="popup-title">Oops! Something went wrong</h2>
                <p class="popup-message">
                    We're sorry, but there was an error sending your message. Please try again.
                </p>
                <div class="popup-buttons">
                    <a href="index1.html#contact" class="btn-popup btn-primary">
                        <i class="fas fa-redo"></i>Try Again
                    </a>
                    <a href="index1.html" class="btn-popup btn-danger">
                        <i class="fas fa-home"></i>Back to Home
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function closePopup() {
            window.location.href = 'index1.html#contact';
        }
        
        // Auto redirect after 5 seconds for success messages
        <?php if (!empty($successMessages)): ?>
        setTimeout(function() {
            window.location.href = 'index1.html#contact';
        }, 5000);
        <?php endif; ?>
        
        // Close popup on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closePopup();
            }
        });
        
        // Close popup on background click
        document.querySelector('.popup-container').addEventListener('click', function(e) {
            if (e.target === this) {
                closePopup();
            }
        });
    </script>
</body>
</html>
