<?php
require 'vendor/autoload.php';

// Set proper headers for JSON response
header('Content-Type: application/json');

// Debug logging (remove in production)
error_log("Schedule Email Request: Method=" . $_SERVER['REQUEST_METHOD'] . ", POST=" . print_r($_POST, true));

// Database configuration
$host = 'localhost';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';
$port = 4306;
$dbName = 'sukdya';

// Create database connection
try {
    $dsn = "mysql:host=$host;port=$port;dbname=$dbName;charset=$charset";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    
    $pdo = new PDO($dsn, $user, $pass, $options);
    // Ensure dedupe_key exists (in case migration not applied)
    try {
        $colCheck = $pdo->prepare("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'scheduled_emails' AND COLUMN_NAME = 'dedupe_key'");
        $colCheck->execute();
        if (!$colCheck->fetch()) {
            $pdo->exec("ALTER TABLE `scheduled_emails` ADD COLUMN `dedupe_key` varchar(64) DEFAULT NULL");
        }
        // Add unique index if not exists
        try {
            $pdo->exec("ALTER TABLE `scheduled_emails` ADD UNIQUE KEY `uniq_dedupe_key` (`dedupe_key`)");
        } catch (PDOException $e) {
            // ignore if index already exists
        }
    } catch (PDOException $e) {
        // Non-fatal; continue without merge if permissions restricted
    }
} catch (PDOException $e) {
    http_response_code(500);
    die(json_encode(['status' => 'error', 'message' => 'Database connection failed']));
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate required fields
    $required = ['subject', 'body', 'emailMethod', 'send_option'];
    foreach ($required as $field) {
        if (empty($_POST[$field])) {
            http_response_code(400);
            die(json_encode(['status' => 'error', 'message' => "$field is required"]));
        }
    }

    // Only require scheduled_time if scheduling
    if ($_POST['send_option'] === 'schedule' && empty($_POST['scheduled_time'])) {
        http_response_code(400);
        die(json_encode(['status' => 'error', 'message' => "Scheduled time is required"]));
    }

    // Sanitize inputs
    $subject = htmlspecialchars($_POST['subject'], ENT_QUOTES, 'UTF-8');
    $body = $_POST['body'];
    $send_option = $_POST['send_option'];
    $scheduled_time = $send_option === 'schedule' ? $_POST['scheduled_time'] : date('Y-m-d H:i:s');
    $recipients = [];

    // Handle recipients input
    if ($_POST['emailMethod'] === 'manual') {
        if (empty($_POST['emails'])) {
            http_response_code(400);
            die(json_encode(['status' => 'error', 'message' => 'Email addresses are required']));
        }
        $recipients = array_map('trim', explode(',', $_POST['emails']));
    } elseif ($_POST['emailMethod'] === 'csv') {
        if (empty($_FILES['csv_file']['tmp_name'])) {
            http_response_code(400);
            die(json_encode(['status' => 'error', 'message' => 'CSV file is required']));
        }

        // Validate CSV file
        $csvFile = $_FILES['csv_file']['tmp_name'];
        $mime = mime_content_type($csvFile);
        if (!in_array($mime, ['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'])) {
            http_response_code(400);
            die(json_encode(['status' => 'error', 'message' => 'Invalid file type. Please upload a CSV file']));
        }

        if (($handle = fopen($csvFile, 'r')) !== FALSE) {
            while (($data = fgetcsv($handle, 1000, ',')) !== FALSE) {
                if (!empty($data[0])) {
                    $recipients[] = trim($data[0]);
                }
            }
            fclose($handle);
        }
    }

    // Validate recipients
    $valid_recipients = array_filter($recipients, function($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL);
    });
    // Normalize and de-duplicate recipients for stable dedupe key
    $valid_recipients = array_values(array_unique(array_map(function($e){ return strtolower(trim($e)); }, $valid_recipients)));

    if (empty($valid_recipients)) {
        http_response_code(400);
        die(json_encode(['status' => 'error', 'message' => 'No valid email addresses provided']));
    }

    // Validate scheduled time if scheduling
    if ($send_option === 'schedule') {
        $now = new DateTime();
        $scheduled_datetime = new DateTime($scheduled_time);
        if ($scheduled_datetime < $now) {
            http_response_code(400);
            die(json_encode(['status' => 'error', 'message' => 'Scheduled time must be in the future']));
        }
    }

    // Handle file upload
    $attachment_path = null;
    if (!empty($_FILES['attachment']['tmp_name'])) {
        $upload_dir = 'uploads/';
        if (!is_dir($upload_dir)) {
            if (!mkdir($upload_dir, 0755, true)) {
                http_response_code(500);
                die(json_encode(['status' => 'error', 'message' => 'Failed to create upload directory']));
            }
        }

        // Validate file
        $file_info = $_FILES['attachment'];
        $max_size = 5 * 1024 * 1024; // 5MB
        $allowed_types = ['image/jpeg', 'image/png', 'application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        
        if ($file_info['size'] > $max_size) {
            http_response_code(400);
            die(json_encode(['status' => 'error', 'message' => 'File size exceeds 5MB limit']));
        }

        if (!in_array($file_info['type'], $allowed_types)) {
            http_response_code(400);
            die(json_encode(['status' => 'error', 'message' => 'Invalid file type']));
        }

        // Generate unique filename
        $ext = pathinfo($file_info['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . '.' . $ext;
        $attachment_path = $upload_dir . $filename;

        if (!move_uploaded_file($file_info['tmp_name'], $attachment_path)) {
            http_response_code(500);
            die(json_encode(['status' => 'error', 'message' => 'Failed to upload file']));
        }
    }

    // Store in database (whether immediate or scheduled)
    try {
        $pdo->beginTransaction();
        
        // Compute dedupe key to merge identical schedules
        $dedupe_material = $subject . "|" . $body . "|" . json_encode($valid_recipients) . "|" . $scheduled_time;
        $dedupe_key = hash('sha256', $dedupe_material);
        
        $stmt = $pdo->prepare("INSERT INTO scheduled_emails 
                              (subject, body, attachment_path, recipients, scheduled_time, status, created_at, dedupe_key) 
                              VALUES (?, ?, ?, ?, ?, ?, NOW(), ?)");
        
        // Set status based on send option
        $status = $send_option === 'schedule' ? 'pending' : 'processing';
        
        try {
            $stmt->execute([
                $subject,
                $body,
                $attachment_path,
                json_encode($valid_recipients),
                $scheduled_time,
                $status,
                $dedupe_key
            ]);
            $email_id = $pdo->lastInsertId();
            $pdo->commit();
        } catch (PDOException $e) {
            // Handle duplicate by merging into existing scheduled email
            if ($e->getCode() === '23000') { // Integrity constraint violation
                // Reset the failed transaction before merging
                $pdo->rollBack();
                $pdo->beginTransaction();
                // Fetch existing row
                $stmtSel = $pdo->prepare("SELECT id, recipients FROM scheduled_emails WHERE dedupe_key = ? FOR UPDATE");
                $stmtSel->execute([$dedupe_key]);
                $existing = $stmtSel->fetch();
                if ($existing) {
                    $existingRecipients = json_decode($existing['recipients'], true) ?: [];
                    $mergedRecipients = array_values(array_unique(array_map(function($e){ return strtolower(trim($e)); }, array_merge($existingRecipients, $valid_recipients))));
                    // Update recipients and ensure status is pending if scheduling
                    $stmtUpd = $pdo->prepare("UPDATE scheduled_emails SET 
                        subject = ?,
                        body = ?,
                        attachment_path = COALESCE(?, attachment_path),
                        recipients = ?,
                        scheduled_time = ?,
                        status = CASE WHEN ? = 'schedule' THEN 'pending' ELSE status END
                        WHERE id = ?");
                    $stmtUpd->execute([
                        $subject,
                        $body,
                        $attachment_path,
                        json_encode($mergedRecipients),
                        $scheduled_time,
                        $send_option,
                        $existing['id']
                    ]);
                    $email_id = $existing['id'];
                    $pdo->commit();
                } else {
                    // If somehow not found, rethrow
                    $pdo->rollBack();
                    throw $e;
                }
            } else {
                // For non-duplicate errors, roll back and rethrow
                $pdo->rollBack();
                throw $e;
            }
        }

        // If immediate send, process right away
        if ($send_option === 'now') {
            require_once 'process_scheduled_emails.php';
            processSingleEmail($email_id);
        }

        http_response_code(200);
        echo json_encode([
            'status' => 'success', 
            'message' => $send_option === 'schedule' ? 'Email scheduled successfully' : 'Emails sent successfully',
            'scheduled_time' => date('Y-m-d H:i', strtotime($scheduled_time)),
            'recipient_count' => count($valid_recipients)
        ]);
    } catch (PDOException $e) {
        $pdo->rollBack();
        http_response_code(500);
        error_log("Database error (" . $e->getCode() . "): " . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Failed to process email']);
    }
} else {
    // Return detailed error for debugging
    http_response_code(405);
    die(json_encode([
        'status' => 'error', 
        'message' => 'Method not allowed',
        'debug' => [
            'request_method' => $_SERVER['REQUEST_METHOD'],
            'post_data' => $_POST,
            'form_submitted' => isset($_POST['subject']) ? 'yes' : 'no'
        ]
    ]));
}
?>