<?php
// Database connection
$host = 'localhost'; // Change if needed
$database = 'sukdya'; // Database name
$user = 'root'; // Database username
$pass = ''; // Database password
$charset = 'utf8mb4';
$port = 4306; // Using port 4306

$dsn = "mysql:host=$host;dbname=$database;port=$port;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Fetch emails from the database grouped by date
$query = "SELECT email, DATE(date_sent) AS date_sent FROM email_log ORDER BY date_sent DESC";
$statement = $pdo->prepare($query);
$statement->execute();
$emails = $statement->fetchAll();

$dateWiseEmails = [];
foreach ($emails as $email) {
    $dateWiseEmails[$email['date_sent']][] = $email['email'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="https://cdn-icons-png.flaticon.com/512/281/281769.png" type="image/x-icon">
    <title>Bulk Email Service - Email Log</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body { background-color: #f5f7fa; font-family: 'Poppins', sans-serif; }
        .top-bar { height: 75px; padding: 0 4rem; }
        .nav-bar { position: relative; padding: 0 4.75rem; transition: .5s; z-index: 9999; }
        .nav-bar.sticky-top { position: sticky; top: 0; padding: 0; z-index: 9999; background: white; box-shadow: 0 2px 15px rgba(0,0,0,0.1); }
        .navbar-light .navbar-nav .nav-link { margin-right: 30px; padding: 25px 0; color: #212529; font-size: 15px; font-weight: 600; text-transform: uppercase; }
        .navbar-light .navbar-nav .nav-link:hover, .navbar-light .navbar-nav .nav-link.active { color: #218838; }
        .page-wrap { max-width: 1000px; margin: 40px auto; background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .date-header { background: linear-gradient(135deg, #4361ee, #4cc9f0); color: #fff; padding: 10px 15px; border-radius: 8px; margin-top: 20px; }
        .email-list { list-style: none; padding-left: 0; }
        .email-item { background: #f8f9fa; padding: 12px 15px; border-radius: 8px; margin-bottom: 8px; display: flex; justify-content: space-between; align-items: center; border-left: 4px solid #4cc9f0; }
        .badge-sent { background: #28a745; color: #fff; padding: 6px 12px; border-radius: 20px; font-size: .75rem; }
        footer { background: linear-gradient(135deg, #2c3e50, #34495e); color: #fff; margin-top: 50px; }
    </style>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(window).scroll(function () {
            if ($(this).scrollTop() > 90) {
                $('.nav-bar').addClass('sticky-top shadow');
            } else {
                $('.nav-bar').removeClass('sticky-top shadow');
            }
        });
    </script>
    
</head>
<body>

    <div class="container-fluid bg-light d-none d-lg-block">
        <div class="row align-items-center top-bar">
            <div class="col-lg-3 col-md-12 text-center text-lg-start">
                <a href="index1.html" class="navbar-brand m-0 p-0">
                    <h1 class="text-primary m-0">Bulk Email Service</h1>
                </a>
            </div>
            <div class="col-lg-9 col-md-12 text-end">
                <div class="h-100 d-inline-flex align-items-center me-4">
                    <i class="fa fa-map-marker-alt text-primary me-2"></i>
                    <p class="m-0">Pandharpur, Maharashtra</p>
                </div>
                <div class="h-100 d-inline-flex align-items-center me-4">
                    <i class="far fa-envelope-open text-primary me-2"></i>
                    <p class="m-0">bulkemailservice1@gmail.com</p>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid nav-bar bg-light">
        <nav class="navbar navbar-expand-lg navbar-light bg-white p-3 py-lg-0 px-lg-4">
            <a href="index1.html" class="navbar-brand d-flex align-items-center m-0 p-0 d-lg-none">
                <h1 class="text-primary m-0">Bulk Email</h1>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarCollapse">
                <span class="fa fa-bars"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarCollapse">
                <div class="navbar-nav me-auto">
                    <a href="index1.html#home" class="nav-item nav-link">Home</a>
                    <a href="index1.html#services" class="nav-item nav-link">Services</a>
                    <a href="email_tracking_dashboard.php" class="nav-item nav-link">Tracking</a>
                    <a href="email_log_display.php" class="nav-item nav-link active">Email Log</a>
                </div>
                <a href="main1.html" class="btn btn-outline-primary ms-lg-3"><i class="fas fa-paper-plane me-2"></i>Compose</a>
            </div>
        </nav>
    </div>

    <div class="page-wrap">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="mb-0"><i class="fas fa-envelope-open-text me-2 text-primary"></i>Email Log</h2>
            <a href="index1.html" class="btn btn-sm btn-primary"><i class="fas fa-home me-2"></i>Home</a>
        </div>
        <div>
            <?php if (!empty($dateWiseEmails)) : ?>
                <?php foreach ($dateWiseEmails as $date => $emailList) : ?>
                    <div class="date-header"><?php echo htmlspecialchars($date); ?></div>
                    <ul class="email-list mt-2">
                        <?php foreach ($emailList as $email) : ?>
                            <li class="email-item">
                                <span><?php echo htmlspecialchars($email); ?></span>
                                <span class="badge-sent">Sent</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endforeach; ?>
            <?php else : ?>
                <div class="alert alert-info">No emails found in the log.</div>
            <?php endif; ?>
        </div>
    </div>

    <footer class="mt-5">
        <div class="container py-4">
            <div class="row">
                <div class="col text-center">
                    <p class="mb-0">&copy; 2025 Bulk Email Service. All Rights Reserved.</p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
