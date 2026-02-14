<?php
require 'vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

session_start();

// Database configuration
$host = 'localhost';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';
$port = 4306;
$dbName = 'sukdya';

// Initialize variables
$successMessage = '';
$errorMessage = '';

// Database connection
try {
    $dsn = "mysql:host=$host;dbname=$dbName;port=$port;charset=$charset";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    $pdo = new PDO($dsn, $user, $pass, $options);

    $pdo->exec("CREATE TABLE IF NOT EXISTS `otp_logs` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `email` VARCHAR(255) NOT NULL,
        `otp` VARCHAR(10) NOT NULL,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        `is_verified` TINYINT(1) DEFAULT 0,
        INDEX `email_otp_index` (`email`, `otp`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Send OTP
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_otp'])) {
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);

    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);

        try {
            $stmt = $pdo->prepare("INSERT INTO otp_logs (email, otp) VALUES (?, ?)");
            $stmt->execute([$email, $otp]);

            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'bulkemailservice1@gmail.com';
            $mail->Password = 'rsvswrdgvkjuibfi';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;

            $mail->setFrom('bulkemailservice1@gmail.com', 'Bulk email service');
            $mail->addAddress($email);
            $mail->isHTML(true);
            $mail->Subject = 'Your One-Time Password (OTP)';
            $mail->Body = "
                <h2>OTP Verification</h2>
                <p>Your OTP code is: <strong>$otp</strong></p>
                <p>This code is valid with 5 minutes</p>
                <p>Thank you for visiting our Bulk Email Service. We appreciate your trust in us!</p>
                <p>If you didn't request this, please ignore this email.</p>
                
            ";

            $mail->send();
            $successMessage = "OTP sent successfully to $email";
            $_SESSION['otp_email'] = $email;
            $_SESSION['otp_attempts'] = 0;

        } catch (Exception $e) {
            $errorMessage = "Failed to send OTP: " . $e->getMessage();
        }
    } else {
        $errorMessage = "Invalid email address";
    }
}

// Verify OTP
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_otp'])) {
    $userOtp = trim($_POST['otp']);
    $email = $_SESSION['otp_email'] ?? '';

    if (!empty($email)) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM otp_logs 
                                  WHERE email = ? 
                                  AND otp = ? 
                                  AND is_verified = 0 
                                  ORDER BY created_at DESC 
                                  LIMIT 1");
            $stmt->execute([$email, $userOtp]);
            $otpRecord = $stmt->fetch();

            if ($otpRecord) {
                $pdo->prepare("UPDATE otp_logs SET is_verified = 1 WHERE id = ?")->execute([$otpRecord['id']]);
                $successMessage = "OTP verified successfully! Redirecting to reset password page...";
                echo "<script>
                         sessionStorage.setItem('resetEmail', '" . addslashes($email) . "');
                        setTimeout(function() {
                            window.location.href = 'reset.html';
                        }, 2000);
                      </script>";
                unset($_SESSION['otp_email']);
                unset($_SESSION['otp_attempts']);
            } else {
                $_SESSION['otp_attempts'] = ($_SESSION['otp_attempts'] ?? 0) + 1;
                $errorMessage = "Invalid OTP entered. Please try again.";
            }
        } catch (PDOException $e) {
            $errorMessage = "Database error: " . $e->getMessage();
        }
    } else {
        $errorMessage = "Email session expired. Please request a new OTP.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link rel="icon" href="https://cdn-icons-png.flaticon.com/512/281/281769.png" type="image/x-icon">
    <title>OTP Verification</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet"
          href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        body {
            background-color: #f0f2f5;
        }
        .container {
            max-width: 500px;
            margin-top: 60px;
            background-color: #fff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        .attempts-warning {
            color: #dc3545;
            font-size: 0.9em;
        }
    </style>
</head>
<body>

<div class="container">
    <h3 class="text-center mb-4">OTP Verification</h3>

    <?php if (!empty($successMessage)): ?>
        <div class="alert alert-success"><?php echo $successMessage; ?></div>
    <?php endif; ?>

    <?php if (!empty($errorMessage)): ?>
        <div class="alert alert-danger"><?php echo $errorMessage; ?></div>
        <?php if (($_SESSION['otp_attempts'] ?? 0) > 2): ?>
            <div class="attempts-warning text-center">
                Multiple failed attempts. Consider requesting a new OTP.
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- Send OTP Form -->
    <form method="POST" action="" id="otpRequestForm"
          <?php echo isset($_SESSION['otp_email']) ? 'style="display:none;"' : ''; ?>>
        <div class="form-group">
            <label>Email address</label>
            <input type="email" name="email" class="form-control"
                   required value="<?php echo htmlspecialchars($_SESSION['otp_email'] ?? ''); ?>">
        </div>
        <button type="submit" name="send_otp" class="btn btn-primary btn-block">Send OTP</button>
    </form>

    <!-- Verify OTP Form -->
    <form method="POST" action="" id="otpVerifyForm"
          <?php echo !isset($_SESSION['otp_email']) ? 'style="display:none;"' : ''; ?>>
        <div class="form-group">
            <label>Enter 6-digit OTP</label>
            <input type="text" name="otp" class="form-control" required pattern="\d{6}">
            <small class="form-text text-muted">Check your email. OTP is valid within 5 minutes</small>
        </div>
        <button type="submit" name="verify_otp" class="btn btn-success btn-block">Verify OTP</button>
        <button type="button" id="resendOtp" class="btn btn-link mt-2">Resend OTP</button>
    </form>
</div>

<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script>
    $('#resendOtp').click(function () {
        $.post('send_otp.php', {
            send_otp: true,
            email: '<?php echo $_SESSION['otp_email'] ?? ""; ?>'
        }, function () {
            alert('New OTP sent!');
            $('#otpRequestForm').hide();
            $('#otpVerifyForm').show();
        }).fail(function () {
            alert('Failed to resend OTP. Try again.');
        });
    });
</script>

</body>
</html>
