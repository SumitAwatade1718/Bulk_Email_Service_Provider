<?php
require 'vendor/autoload.php';
require 'config.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject = $_POST['subject'];
    $body = nl2br(htmlspecialchars($_POST['body'], ENT_QUOTES, 'UTF-8')); // Preserve newlines and spaces
    $attachment = $_FILES['attachment'];
    $recipients = [];

    if ($_POST['emailMethod'] === 'manual') {
        $emails = $_POST['emails'];
        $recipients = array_map('trim', explode(',', $emails));
    } elseif ($_POST['emailMethod'] === 'csv' && isset($_FILES['csv_file'])) {
        $csvFile = $_FILES['csv_file']['tmp_name'];

        if (($handle = fopen($csvFile, 'r')) !== FALSE) {
            while (($data = fgetcsv($handle, 1000, ',')) !== FALSE) {
                $recipients[] = trim($data[0]);
            }
            fclose($handle);
        }
    }

    if (!empty($recipients) && !empty($subject) && !empty($body)) {
        $recipients = array_filter($recipients, function($email) {
            return filter_var($email, FILTER_VALIDATE_EMAIL);
        });

        if (!empty($recipients)) {
            sendBulkEmails($recipients, $subject, $body, $attachment);
        } else {
            echo "No valid email addresses were provided.";
        }
    } else {
        echo "Please fill in all fields.";
    }
}

function sendBulkEmails($recipients, $subject, $body, $attachment) {
    global $pdo;
    
    // Function to get base URL
    function getBaseUrl() {
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'];
        $script = dirname($_SERVER['SCRIPT_NAME']);
        return $protocol . '://' . $host . $script . '/';
    }
    
    foreach ($recipients as $recipient) {
        // First, insert the email_log record to get the ID
        $email_log_id = null;
        try {
            $stmt = $pdo->prepare("INSERT INTO email_log (email, date_sent, content, status, subject) VALUES (?, NOW(), ?, ?, ?)");
            $stmt->execute([$recipient, $body, 'pending', $subject]);
            $email_log_id = $pdo->lastInsertId();
        } catch (Exception $e) {
            error_log("Database error in email logging: " . $e->getMessage());
            continue;
        }
        
        $mail = new PHPMailer(true);
        $emailSent = false;
        $errorMessage = '';
        
        try {
            // /gmail bulkemailservice1@gmail.com
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'bulkemailservice1@gmail.com';
            $mail->Password = 'rsvswrdgvkjuibfi';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;


            //gmail sumit
            // $mail->isSMTP();
            // $mail->Host = 'smtp.gmail.com';
            // $mail->SMTPAuth = true;
            // $mail->Username = 'awatadesumit1718@gmail.com';yvxjnhmynzyrdibz
            // $mail->Password = 'yvxjnhmynzyrdibz';
            // $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            // $mail->Port = 587;



            // // bulkemailservice
            // $mail->isSMTP();
            // $mail->Host = 'smtp-relay.brevo.com';
            // $mail->SMTPAuth = true;
            // $mail->Username = '8aa630001@smtp-brevo.com';
            // $mail->Password = 'r02sPYUBOx7MNWnh';
            // $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            // $mail->Port = 587;


            // //sumit
            // $mail->isSMTP();
            // $mail->Host = 'smtp-relay.brevo.com';
            // $mail->SMTPAuth = true;
            // $mail->Username = '836263004@smtp-brevo.com';
            // $mail->Password = 'PrOmGNjfdhc1k2AX';
            // $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            // $mail->Port = 587;


            ////baba
            // $mail->isSMTP();
            // $mail->Host = 'smtp-relay.brevo.com';
            // $mail->SMTPAuth = true;
            // $mail->Username = '7d507b002@smtp-brevo.com';
            // $mail->Password = 'SyOYICh79xQTvGLw';
            // $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            // $mail->Port = 587;

            // // //Vaishnavi
            // $mail->isSMTP();
            // $mail->Host = 'smtp-relay.brevo.com';
            // $mail->SMTPAuth = true;
            // $mail->Username = '7d507b002@smtp-brevo.com';
            // $mail->Password = 'SyOYICh79xQTvGLw';
            // $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            // $mail->Port = 587;

            // //icmeesd 
            // $mail->isSMTP();
            // $mail->Host = 'smtp-relay.brevo.com';
            // $mail->SMTPAuth = true;
            // $mail->Username = '876ac8001@smtp-brevo.com';
            // $mail->Password = 'pRBV9MP0YwHvab1C';
            // $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            // $mail->Port = 587;

            // //akanksha
            // $mail->isSMTP();
            // $mail->Host = 'smtp-relay.brevo.com';
            // $mail->SMTPAuth = true;
            // $mail->Username = '85bf0e001@smtp-brevo.com';
            // $mail->Password = 'kWLPBHnOshQpGgUD';
            // $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            // $mail->Port = 587;

            // $mail->setFrom('awatadesumit1718@gmail.com', 'Bulk Email Service');
            $mail->setFrom('bulkemailservice1@bulk.ac.com', 'Bulk Email Service');
            // $mail->addReplayTo('sumitawatade.sknscoe.comp@gmail.com', 'Sumit Awatade');

            //$mail->setFrom('vaishnavipadgal@gmail.com', 'Vaishnavi');
            // $mail->setFrom('bulkeamilservice1@gmail.com', 'Bulk Email Service');
            // $mail->setFrom('icmeesd@sknscoe.ac.in', 'icmeesd sknscoe');
            // $mail->setFrom('kavadeakanksha@gmail.com', 'Akanksha kavade');
            // $mail->setFrom('awatadesumit1718@gmail.com', 'Sumit Awatade');

            $mail->addAddress($recipient);

            $mail->isHTML(true);
            $mail->Subject = $subject;
            
            // Add tracking pixel to email body
            $tracking_pixel = '<img src="' . getBaseUrl() . 'track_email_open.php?id=' . $email_log_id . '&email=' . urlencode($recipient) . '" width="1" height="1" style="display:none;" />';
            $mail->Body = "<pre style='white-space: pre-wrap;'>$body</pre>" . $tracking_pixel; // Preserve newlines and spaces

            if (isset($attachment) && $attachment['error'] == UPLOAD_ERR_OK) {
                $mail->addAttachment($attachment['tmp_name'], $attachment['name']);
            }

            if ($mail->send()) {
                echo 'Message sent to: ' . htmlspecialchars($recipient) . '<br>';
                $emailSent = true;
                
                // Update status to sent
                try {
                    $stmt = $pdo->prepare("UPDATE email_log SET status = 'sent' WHERE id = ?");
                    $stmt->execute([$email_log_id]);
                } catch (Exception $e) {
                    error_log("Database error in status update: " . $e->getMessage());
                }
            } else {
                echo 'Failed to send to: ' . htmlspecialchars($recipient) . '. Error: ' . $mail->ErrorInfo . '<br>';
                $errorMessage = $mail->ErrorInfo;
                
                // Update status to failed
                try {
                    $stmt = $pdo->prepare("UPDATE email_log SET status = 'failed' WHERE id = ?");
                    $stmt->execute([$email_log_id]);
                } catch (Exception $e) {
                    error_log("Database error in status update: " . $e->getMessage());
                }
            }

            $mail->clearAddresses();
        } catch (Exception $e) {
            echo "Failed to send to $recipient. Error: {$mail->ErrorInfo}<br>";
            $errorMessage = $mail->ErrorInfo;
        }
        
        // Log email attempt to database
        try {
            $stmt = $pdo->prepare("INSERT INTO email_log (email, date_sent, content, status, subject) VALUES (?, NOW(), ?, ?, ?)");
            $status = $emailSent ? 'sent' : 'failed';
            $stmt->execute([$recipient, $body, $status, $subject]);
        } catch (Exception $e) {
            // Log database error but don't stop execution
            error_log("Database error in email logging: " . $e->getMessage());
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Sending Status</title>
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
                // Output the sending status messages here
            ?>
        </div>
        <div class="text-center mt-4">
            <a href="index.php" class="btn btn-primary">Go to Home</a>
        </div>
    </div>

    <footer>
        <p>&copy; 2024 Bulk Email Sender. All rights reserved.</p>
    </footer>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.2/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>
