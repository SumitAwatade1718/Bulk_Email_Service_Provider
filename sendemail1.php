<?php
require 'vendor/autoload.php';
require 'config.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    
    if (!empty($name) && !empty($email) && !empty($subject) && !empty($message)) {
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            sendContactMessage($name, $email, $subject, $message);
        } else {
            echo "Invalid email address provided.";
        }
    } else {
        echo "Please fill in all required fields.";
    }
}

function sendContactMessage($name, $email, $subject, $message) {
    global $pdo;
    $mail = new PHPMailer(true);
    $emailSent = false;
    
    try {
        // Gmail SMTP configuration
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'bulkemailservice1@gmail.com';
        $mail->Password = 'rsvswrdgvkjuibfi';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        // Email setup
        $mail->setFrom('bulkemailservice1@gmail.com', 'Contact Form - Bulk Email Service');
        $mail->addReplyTo($email, $name); // Reply to the person who submitted the form
        $mail->addAddress('bulkemailservice1@gmail.com'); // Send to admin/company email

        // Email content
        $mail->isHTML(true);
        $mail->Subject = "Contact Form: " . $subject;
        
        $emailBody = "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 10px;'>
            <h2 style='color: #333; text-align: center; border-bottom: 2px solid #667eea; padding-bottom: 10px;'>
                New Contact Form Submission
            </h2>
            
            <div style='background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                <p style='margin: 10px 0;'><strong style='color: #667eea;'>Name:</strong> " . htmlspecialchars($name) . "</p>
                <p style='margin: 10px 0;'><strong style='color: #667eea;'>Email:</strong> " . htmlspecialchars($email) . "</p>
                <p style='margin: 10px 0;'><strong style='color: #667eea;'>Subject:</strong> " . htmlspecialchars($subject) . "</p>
            </div>
            
            <div style='background: #fff; padding: 20px; border-left: 4px solid #667eea; margin: 20px 0;'>
                <h4 style='color: #333; margin-top: 0;'>Message:</h4>
                <p style='line-height: 1.6; color: #555;'>" . nl2br(htmlspecialchars($message)) . "</p>
            </div>
            
            <hr style='border: none; border-top: 1px solid #eee; margin: 30px 0;'>
            
            <div style='text-align: center; color: #888; font-size: 12px;'>
                <p>Sent from: " . $_SERVER['HTTP_HOST'] . "</p>
                <p>Date: " . date('Y-m-d H:i:s') . "</p>
                <p style='margin-top: 15px;'>
                    <strong>Reply directly to this email to respond to " . htmlspecialchars($name) . "</strong>
                </p>
            </div>
        </div>";
        
        $mail->Body = $emailBody;

        if ($mail->send()) {
            $emailSent = true;
            echo '<div style="text-align: center; padding: 20px; font-family: Arial, sans-serif;">
                    <h2 style="color: #28a745;">✅ Message Sent Successfully!</h2>
                    <p>Thank you <strong>' . htmlspecialchars($name) . '</strong> for contacting us.</p>
                    <p>We have received your message and will get back to you soon.</p>
                    <div style="margin-top: 30px;">
                        <a href="index1.html" style="background: #667eea; color: white; padding: 12px 25px; text-decoration: none; border-radius: 25px; margin: 5px;">Back to Home</a>
                        <a href="index1.html#contact" style="background: #6c757d; color: white; padding: 12px 25px; text-decoration: none; border-radius: 25px; margin: 5px;">Send Another Message</a>
                    </div>
                  </div>';
        } else {
            echo '<div style="text-align: center; padding: 20px; font-family: Arial, sans-serif;">
                    <h2 style="color: #dc3545;">❌ Failed to Send Message</h2>
                    <p>Sorry, there was an error sending your message.</p>
                    <p>Error: ' . $mail->ErrorInfo . '</p>
                    <div style="margin-top: 30px;">
                        <a href="index1.html#contact" style="background: #dc3545; color: white; padding: 12px 25px; text-decoration: none; border-radius: 25px;">Try Again</a>
                    </div>
                  </div>';
        }
        
        // Log email attempt to database
        try {
            $stmt = $pdo->prepare("INSERT INTO email_log (email, date_sent, content, status, subject) VALUES (?, NOW(), ?, ?, ?)");
            $status = $emailSent ? 'sent' : 'failed';
            $content = "Contact Form: " . $subject . " - " . $message;
            $stmt->execute([$email, $content, $status, "Contact Form: " . $subject]);
        } catch (Exception $e) {
            // Log database error but don't stop execution
            error_log("Database error in email logging: " . $e->getMessage());
        }

    } catch (Exception $e) {
        echo '<div style="text-align: center; padding: 20px; font-family: Arial, sans-serif;">
                <h2 style="color: #dc3545;">❌ Error Occurred</h2>
                <p>Failed to send message. Error: ' . $e->getMessage() . '</p>
                <div style="margin-top: 30px;">
                    <a href="index1.html#contact" style="background: #dc3545; color: white; padding: 12px 25px; text-decoration: none; border-radius: 25px;">Try Again</a>
                </div>
              </div>';
              
        // Log failed email attempt to database
        try {
            $stmt = $pdo->prepare("INSERT INTO email_log (email, date_sent, content, status, subject) VALUES (?, NOW(), ?, ?, ?)");
            $content = "Contact Form: " . $subject . " - " . $message;
            $stmt->execute([$email, $content, 'failed', "Contact Form: " . $subject]);
        } catch (Exception $dbError) {
            // Log database error but don't stop execution
            error_log("Database error in email logging: " . $dbError->getMessage());
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Form - Message Status</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            font-family: 'Arial', sans-serif;
            min-height: 100vh;
            padding: 20px 0;
        }
        .container {
            max-width: 700px;
            margin: 50px auto;
            background-color: #fff;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }
        footer {
            text-align: center;
            padding: 30px;
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
            margin-top: 50px;
            border-radius: 15px;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php
            // The email sending status is displayed above in the PHP code
        ?>
    </div>

    <footer>
        <p>&copy; 2025 Bulk Email Service. All rights reserved.</p>
        <p><i class="fas fa-envelope text-primary"></i> Contact Form Handler</p>
    </footer>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.2/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>
