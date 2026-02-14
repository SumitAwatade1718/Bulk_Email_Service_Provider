<?php
require 'vendor/autoload.php';

// Database configuration
$host = 'localhost';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';
$port = 4306;
$dbName = 'sukdya';

try {
    $dsn = "mysql:host=$host;port=$port;dbname=$dbName;charset=$charset";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    switch ($_POST['action']) {
        case 'delete_email':
            try {
                $id = (int)$_POST['id'];
                $stmt = $pdo->prepare("DELETE FROM scheduled_emails WHERE id = ?");
                $stmt->execute([$id]);
                echo json_encode(['success' => true, 'message' => 'Email deleted successfully']);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            }
            exit;
            
        case 'retry_email':
            try {
                $id = (int)$_POST['id'];
                $stmt = $pdo->prepare("UPDATE scheduled_emails SET status = 'pending', processing_started_at = NULL WHERE id = ?");
                $stmt->execute([$id]);
                echo json_encode(['success' => true, 'message' => 'Email queued for retry']);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            }
            exit;
            
        case 'get_stats':
            try {
                $stats = getDetailedStats($pdo);
                echo json_encode(['success' => true, 'stats' => $stats]);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            }
            exit;
    }
}

// Get detailed statistics
function getDetailedStats($pdo) {
    $stats = [];
    
    // Basic counts
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM scheduled_emails");
    $stats['total'] = $stmt->fetch()['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as pending FROM scheduled_emails WHERE status = 'pending'");
    $stats['pending'] = $stmt->fetch()['pending'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as sent FROM scheduled_emails WHERE status = 'sent'");
    $stats['sent'] = $stmt->fetch()['sent'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as failed FROM scheduled_emails WHERE status = 'failed'");
    $stats['failed'] = $stmt->fetch()['failed'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as partial FROM scheduled_emails WHERE status = 'partial'");
    $stats['partial'] = $stmt->fetch()['partial'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as processing FROM scheduled_emails WHERE status = 'processing'");
    $stats['processing'] = $stmt->fetch()['processing'];
    
    // Today's statistics
    $stmt = $pdo->query("SELECT COUNT(*) as today FROM scheduled_emails WHERE DATE(created_at) = CURDATE()");
    $stats['today'] = $stmt->fetch()['today'];
    
    // This week's statistics
    $stmt = $pdo->query("SELECT COUNT(*) as week FROM scheduled_emails WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
    $stats['week'] = $stmt->fetch()['week'];
    
    // Success rate
    $total_processed = $stats['sent'] + $stats['failed'] + $stats['partial'];
    $stats['success_rate'] = $total_processed > 0 ? round(($stats['sent'] / $total_processed) * 100, 1) : 0;
    
    // Average recipients per email
    $stmt = $pdo->query("SELECT AVG(JSON_LENGTH(recipients)) as avg_recipients FROM scheduled_emails WHERE recipients IS NOT NULL");
    $stats['avg_recipients'] = round($stmt->fetch()['avg_recipients'] ?? 0, 1);
    
    return $stats;
}

// Get statistics
$stats = getDetailedStats($pdo);

// Get recent scheduled emails with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 15;
$offset = ($page - 1) * $limit;

$recent_emails = [];
try {
    $stmt = $pdo->prepare("
        SELECT * FROM scheduled_emails 
        ORDER BY created_at DESC 
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$limit, $offset]);
    $recent_emails = $stmt->fetchAll();
    
    // Get total count for pagination
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM scheduled_emails");
    $total_emails = $stmt->fetch()['total'];
    $total_pages = ceil($total_emails / $limit);
    
} catch (Exception $e) {
    $recent_emails = ['error' => $e->getMessage()];
    $total_pages = 0;
}

// Get recent email logs with pagination
$log_page = isset($_GET['log_page']) ? (int)$_GET['log_page'] : 1;
$log_limit = 20;
$log_offset = ($log_page - 1) * $log_limit;

$recent_logs = [];
try {
    $stmt = $pdo->prepare("
        SELECT el.*, se.subject 
        FROM email_log el 
        LEFT JOIN scheduled_emails se ON el.scheduled_email_id = se.id 
        ORDER BY el.date_sent DESC 
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$log_limit, $log_offset]);
    $recent_logs = $stmt->fetchAll();
    
    // Get total count for pagination
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM email_log");
    $total_logs = $stmt->fetch()['total'];
    $total_log_pages = ceil($total_logs / $log_limit);
    
} catch (Exception $e) {
    $recent_logs = ['error' => $e->getMessage()];
    $total_log_pages = 0;
}

// Get system health
$system_health = [];
try {
    // Check for stuck processing emails (older than 1 hour)
    $stmt = $pdo->query("SELECT COUNT(*) as stuck FROM scheduled_emails WHERE status = 'processing' AND processing_started_at < DATE_SUB(NOW(), INTERVAL 1 HOUR)");
    $system_health['stuck_emails'] = $stmt->fetch()['stuck'];
    
    // Check for failed emails in last 24 hours
    $stmt = $pdo->query("SELECT COUNT(*) as recent_failed FROM scheduled_emails WHERE status = 'failed' AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)");
    $system_health['recent_failed'] = $stmt->fetch()['recent_failed'];
    
    // Check database size
    $stmt = $pdo->query("SELECT ROUND(((data_length + index_length) / 1024 / 1024), 2) AS 'DB Size in MB' FROM information_schema.tables WHERE table_schema = '$dbName'");
    $system_health['db_size'] = $stmt->fetch()['DB Size in MB'];
    
} catch (Exception $e) {
    $system_health = ['error' => $e->getMessage()];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🚀 Advanced Email Dashboard - 1000/day Capacity</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        
        .main-container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            margin: 20px;
            padding: 30px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            backdrop-filter: blur(20px);
        }
        
        .header-section {
            text-align: center;
            margin-bottom: 40px;
            padding: 30px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 20px;
            color: white;
        }
        
        .header-section h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }
        
        .header-section p {
            font-size: 1.2rem;
            opacity: 0.9;
        }
        
        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            border: none;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #667eea, #764ba2);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
        }
        
        .stat-number {
            font-size: 2.8rem;
            font-weight: 700;
            color: #667eea;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #666;
            font-weight: 500;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .stat-icon {
            position: absolute;
            top: 20px;
            right: 20px;
            font-size: 2rem;
            opacity: 0.1;
        }
        
        .email-table {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            border: none;
            overflow: hidden;
        }
        
        .table-header {
            background: linear-gradient(135deg, #f8f9ff 0%, #e8f0ff 100%);
            padding: 20px 30px;
            border-bottom: 1px solid #e1e5e9;
        }
        
        .table-header h5 {
            margin: 0;
            color: #667eea;
            font-weight: 600;
            font-size: 1.2rem;
        }
        
        .table {
            margin: 0;
        }
        
        .table th {
            background: #f8f9fa;
            border: none;
            padding: 15px;
            font-weight: 600;
            color: #495057;
            text-transform: uppercase;
            font-size: 0.8rem;
            letter-spacing: 1px;
        }
        
        .table td {
            border: none;
            padding: 15px;
            vertical-align: middle;
        }
        
        .table tbody tr {
            transition: all 0.3s ease;
        }
        
        .table tbody tr:hover {
            background: #f8f9ff;
            transform: scale(1.01);
        }
        
        .status-badge {
            padding: 8px 16px;
            border-radius: 25px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .status-pending { 
            background: linear-gradient(135deg, #ffc107 0%, #ff8f00 100%); 
            color: white; 
        }
        .status-processing { 
            background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); 
            color: white; 
        }
        .status-sent { 
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%); 
            color: white; 
        }
        .status-failed { 
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); 
            color: white; 
        }
        .status-partial { 
            background: linear-gradient(135deg, #fd7e14 0%, #e55a00 100%); 
            color: white; 
        }
        
        .action-btn {
            padding: 8px 16px;
            border: none;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin: 2px;
        }
        
        .btn-retry {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
        }
        
        .btn-delete {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
            color: white;
        }
        
        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .pagination {
            justify-content: center;
            margin-top: 20px;
        }
        
        .page-link {
            border: none;
            color: #667eea;
            font-weight: 500;
            padding: 10px 15px;
            margin: 0 5px;
            border-radius: 10px;
            transition: all 0.3s ease;
        }
        
        .page-link:hover {
            background: #667eea;
            color: white;
            transform: translateY(-2px);
        }
        
        .page-item.active .page-link {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
        }
        
        .system-health {
            background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
            border: 2px solid #ffc107;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 30px;
        }
        
        .health-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid rgba(255, 193, 7, 0.3);
        }
        
        .health-item:last-child {
            border-bottom: none;
        }
        
        .health-status {
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .health-good {
            background: #d4edda;
            color: #155724;
        }
        
        .health-warning {
            background: #fff3cd;
            color: #856404;
        }
        
        .health-danger {
            background: #f8d7da;
            color: #721c24;
        }
        
        .refresh-btn {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
            transition: all 0.3s ease;
            z-index: 1000;
        }
        
        .refresh-btn:hover {
            transform: scale(1.1);
            box-shadow: 0 15px 40px rgba(102, 126, 234, 0.4);
        }
        
        .loading {
            display: none;
            text-align: center;
            padding: 20px;
        }
        
        .spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #667eea;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto 10px;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .alert {
            border: none;
            border-radius: 15px;
            padding: 15px 20px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            color: #155724;
        }
        
        .alert-danger {
            background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
            color: #721c24;
        }
        
        @media (max-width: 768px) {
            .main-container {
                margin: 10px;
                padding: 20px;
            }
            
            .header-section h1 {
                font-size: 2rem;
            }
            
            .stat-number {
                font-size: 2.2rem;
            }
        }
    </style>
</head>
<body>
    <div class="main-container">
        <!-- Header Section -->
        <div class="header-section">
            <h1><i class="fas fa-rocket"></i> Advanced Email Dashboard</h1>
            <p>High-Volume Email Management System - 1000 emails per day capacity</p>
        </div>

        <!-- System Health Check -->
        <?php if (!isset($system_health['error'])): ?>
        <div class="system-health">
            <h5><i class="fas fa-heartbeat"></i> System Health Status</h5>
            <div class="health-item">
                <span><i class="fas fa-database"></i> Database Size</span>
                <span class="health-status <?php echo $system_health['db_size'] > 100 ? 'health-warning' : 'health-good'; ?>">
                    <?php echo $system_health['db_size']; ?> MB
                </span>
            </div>
            <div class="health-item">
                <span><i class="fas fa-exclamation-triangle"></i> Stuck Emails</span>
                <span class="health-status <?php echo $system_health['stuck_emails'] > 0 ? 'health-danger' : 'health-good'; ?>">
                    <?php echo $system_health['stuck_emails']; ?>
                </span>
            </div>
            <div class="health-item">
                <span><i class="fas fa-times-circle"></i> Recent Failures (24h)</span>
                <span class="health-status <?php echo $system_health['recent_failed'] > 10 ? 'health-warning' : 'health-good'; ?>">
                    <?php echo $system_health['recent_failed']; ?>
                </span>
            </div>
        </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                <div class="stat-card text-center">
                    <i class="fas fa-inbox stat-icon"></i>
                    <div class="stat-number"><?php echo $stats['total'] ?? 0; ?></div>
                    <div class="stat-label">Total Emails</div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                <div class="stat-card text-center">
                    <i class="fas fa-clock stat-icon"></i>
                    <div class="stat-number"><?php echo $stats['pending'] ?? 0; ?></div>
                    <div class="stat-label">Pending</div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                <div class="stat-card text-center">
                    <i class="fas fa-cogs stat-icon"></i>
                    <div class="stat-number"><?php echo $stats['processing'] ?? 0; ?></div>
                    <div class="stat-label">Processing</div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                <div class="stat-card text-center">
                    <i class="fas fa-check-circle stat-icon"></i>
                    <div class="stat-number"><?php echo $stats['sent'] ?? 0; ?></div>
                    <div class="stat-label">Sent</div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                <div class="stat-card text-center">
                    <i class="fas fa-exclamation-triangle stat-icon"></i>
                    <div class="stat-number"><?php echo $stats['partial'] ?? 0; ?></div>
                    <div class="stat-label">Partial</div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                <div class="stat-card text-center">
                    <i class="fas fa-times-circle stat-icon"></i>
                    <div class="stat-number"><?php echo $stats['failed'] ?? 0; ?></div>
                    <div class="stat-label">Failed</div>
                </div>
            </div>
        </div>

        <!-- Additional Statistics -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card text-center">
                    <i class="fas fa-calendar-day stat-icon"></i>
                    <div class="stat-number"><?php echo $stats['today'] ?? 0; ?></div>
                    <div class="stat-label">Today's Emails</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card text-center">
                    <i class="fas fa-calendar-week stat-icon"></i>
                    <div class="stat-number"><?php echo $stats['week'] ?? 0; ?></div>
                    <div class="stat-label">This Week</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card text-center">
                    <i class="fas fa-percentage stat-icon"></i>
                    <div class="stat-number"><?php echo $stats['success_rate'] ?? 0; ?>%</div>
                    <div class="stat-label">Success Rate</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card text-center">
                    <i class="fas fa-users stat-icon"></i>
                    <div class="stat-number"><?php echo $stats['avg_recipients'] ?? 0; ?></div>
                    <div class="stat-label">Avg Recipients</div>
                </div>
            </div>
        </div>

        <!-- Recent Scheduled Emails -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="email-table">
                    <div class="table-header">
                        <h5><i class="fas fa-calendar-alt"></i> Recent Scheduled Emails</h5>
                    </div>
                    <div class="loading" id="emailsLoading">
                        <div class="spinner"></div>
                        <p>Loading emails...</p>
                    </div>
                    <div id="emailsContent">
                        <?php if (isset($recent_emails['error'])): ?>
                            <div class="alert alert-danger"><?php echo $recent_emails['error']; ?></div>
                        <?php elseif (empty($recent_emails)): ?>
                            <div class="text-center text-muted py-5">
                                <i class="fas fa-inbox fa-3x mb-3"></i>
                                <p>No scheduled emails found</p>
                                <a href="main.html" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Schedule Your First Email
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Subject</th>
                                            <th>Recipients</th>
                                            <th>Scheduled Time</th>
                                            <th>Status</th>
                                            <th>Created</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_emails as $email): ?>
                                            <tr>
                                                <td><strong>#<?php echo $email['id']; ?></strong></td>
                                                <td>
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($email['subject']); ?></strong>
                                                        <?php if ($email['attachment_path']): ?>
                                                            <i class="fas fa-paperclip text-muted ms-2" title="Has attachment"></i>
                                                        <?php endif; ?>
                                                    </div>
                                                    <small class="text-muted">
                                                        <?php echo substr(strip_tags($email['body']), 0, 50) . '...'; ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <?php 
                                                    $recipients = json_decode($email['recipients'], true);
                                                    $count = is_array($recipients) ? count($recipients) : 0;
                                                    echo '<span class="badge bg-primary">' . $count . ' recipient(s)</span>';
                                                    ?>
                                                </td>
                                                <td>
                                                    <div><?php echo date('M j, Y', strtotime($email['scheduled_time'])); ?></div>
                                                    <small class="text-muted"><?php echo date('g:i A', strtotime($email['scheduled_time'])); ?></small>
                                                </td>
                                                <td>
                                                    <span class="status-badge status-<?php echo $email['status']; ?>">
                                                        <?php echo ucfirst($email['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div><?php echo date('M j, Y', strtotime($email['created_at'])); ?></div>
                                                    <small class="text-muted"><?php echo date('g:i A', strtotime($email['created_at'])); ?></small>
                                                </td>
                                                <td>
                                                    <?php if ($email['status'] === 'failed' || $email['status'] === 'partial'): ?>
                                                        <button class="action-btn btn-retry" onclick="retryEmail(<?php echo $email['id']; ?>)">
                                                            <i class="fas fa-redo"></i> Retry
                                                        </button>
                                                    <?php endif; ?>
                                                    <?php if (in_array($email['status'], ['pending', 'failed', 'partial'])): ?>
                                                        <button class="action-btn btn-delete" onclick="deleteEmail(<?php echo $email['id']; ?>)">
                                                            <i class="fas fa-trash"></i> Delete
                                                        </button>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php if ($total_pages > 1): ?>
                                <nav aria-label="Email pagination">
                                    <ul class="pagination">
                                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                            <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                                <a class="page-link" href="?page=<?php echo $i; ?>&log_page=<?php echo $log_page; ?>">
                                                    <?php echo $i; ?>
                                                </a>
                                            </li>
                                        <?php endfor; ?>
                                    </ul>
                                </nav>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-12">
                <div class="email-table">
                    <div class="table-header">
                        <h5><i class="fas fa-list-alt"></i> Recent Email Activity</h5>
                    </div>
                    <div class="loading" id="logsLoading">
                        <div class="spinner"></div>
                        <p>Loading activity...</p>
                    </div>
                    <div id="logsContent">
                        <?php if (isset($recent_logs['error'])): ?>
                            <div class="alert alert-danger"><?php echo $recent_logs['error']; ?></div>
                        <?php elseif (empty($recent_logs)): ?>
                            <div class="text-center text-muted py-5">
                                <i class="fas fa-list fa-3x mb-3"></i>
                                <p>No email activity found</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Email Address</th>
                                            <th>Subject</th>
                                            <th>Status</th>
                                            <th>Date Sent</th>
                                            <th>Retries</th>
                                            <th>Error Message</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_logs as $log): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <i class="fas fa-envelope text-muted me-2"></i>
                                                        <span><?php echo htmlspecialchars($log['email']); ?></span>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($log['subject'] ?? 'N/A'); ?></strong>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="status-badge status-<?php echo $log['status']; ?>">
                                                        <?php echo ucfirst($log['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div><?php echo date('M j, Y', strtotime($log['date_sent'])); ?></div>
                                                    <small class="text-muted"><?php echo date('g:i A', strtotime($log['date_sent'])); ?></small>
                                                </td>
                                                <td>
                                                    <?php if ($log['retry_count'] > 0): ?>
                                                        <span class="badge bg-warning text-dark"><?php echo $log['retry_count']; ?> retries</span>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if (!empty($log['error_message'])): ?>
                                                        <span class="text-danger" title="<?php echo htmlspecialchars($log['error_message']); ?>">
                                                            <i class="fas fa-exclamation-triangle"></i>
                                                            <?php echo substr(htmlspecialchars($log['error_message']), 0, 30) . '...'; ?>
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>  
                            <?php if ($total_log_pages > 1): ?>
                                <nav aria-label="Log pagination">
                                    <ul class="pagination">
                                        <?php for ($i = 1; $i <= $total_log_pages; $i++): ?>
                                            <li class="page-item <?php echo $i === $log_page ? 'active' : ''; ?>">
                                                <a class="page-link" href="?page=<?php echo $page; ?>&log_page=<?php echo $i; ?>">
                                                    <?php echo $i; ?>
                                                </a>
                                            </li>
                                        <?php endfor; ?>
                                    </ul>
                                </nav>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="row mt-4">
            <div class="col-12 text-center">
                <a href="main.html" class="btn btn-primary btn-lg me-3">
                    <i class="fas fa-plus"></i> Schedule New Email
                </a>
                <a href="main1.html" class="btn btn-success btn-lg me-3">
                    <i class="fas fa-rocket"></i> High-Volume Sender
                </a>
                <a href="test_scheduling.php" class="btn btn-info btn-lg me-3">
                    <i class="fas fa-cog"></i> Test System
                </a>
                <button onclick="refreshDashboard()" class="btn btn-secondary btn-lg">
                    <i class="fas fa-sync-alt"></i> Refresh
                </button>
            </div>
        </div>
    </div>

    <!-- Floating Refresh Button -->
    <button class="refresh-btn" onclick="refreshDashboard()" title="Refresh Dashboard">
        <i class="fas fa-sync-alt"></i>
    </button>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Global variables
        let refreshInterval;
        let isRefreshing = false;

        // Initialize dashboard
        document.addEventListener('DOMContentLoaded', function() {
            // Start auto-refresh
            startAutoRefresh();
            
            // Add loading states
            hideLoadingStates();
        });

        // Auto-refresh functionality
        function startAutoRefresh() {
            refreshInterval = setInterval(function() {
                if (!isRefreshing) {
                    refreshStats();
                }
            }, 30000); // Refresh every 30 seconds
        }

        function stopAutoRefresh() {
            if (refreshInterval) {
                clearInterval(refreshInterval);
            }
        }

        // Refresh dashboard
        function refreshDashboard() {
            if (isRefreshing) return;
            
            isRefreshing = true;
            showLoadingStates();
            
            // Refresh stats
            refreshStats();
            
            // Reload page after a short delay
            setTimeout(function() {
                location.reload();
            }, 1000);
        }

        // Refresh statistics
        function refreshStats() {
            fetch('email_dashboard.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=get_stats'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateStatsDisplay(data.stats);
                }
            })
            .catch(error => {
                console.error('Error refreshing stats:', error);
            });
        }

        // Update stats display
        function updateStatsDisplay(stats) {
            // Update stat numbers with animation
            animateNumber('total', stats.total);
            animateNumber('pending', stats.pending);
            animateNumber('processing', stats.processing);
            animateNumber('sent', stats.sent);
            animateNumber('partial', stats.partial);
            animateNumber('failed', stats.failed);
            animateNumber('today', stats.today);
            animateNumber('week', stats.week);
            animateNumber('success_rate', stats.success_rate);
            animateNumber('avg_recipients', stats.avg_recipients);
        }

        // Animate number changes
        function animateNumber(statType, newValue) {
            const elements = document.querySelectorAll(`[data-stat="${statType}"]`);
            elements.forEach(element => {
                const currentValue = parseInt(element.textContent) || 0;
                if (currentValue !== newValue) {
                    element.style.transform = 'scale(1.1)';
                    element.style.color = '#ff6b6b';
                    setTimeout(() => {
                        element.textContent = newValue;
                        element.style.transform = 'scale(1)';
                        element.style.color = '';
                    }, 200);
                }
            });
        }

        // Show loading states
        function showLoadingStates() {
            document.getElementById('emailsLoading').style.display = 'block';
            document.getElementById('logsLoading').style.display = 'block';
            document.getElementById('emailsContent').style.opacity = '0.5';
            document.getElementById('logsContent').style.opacity = '0.5';
        }

        // Hide loading states
        function hideLoadingStates() {
            document.getElementById('emailsLoading').style.display = 'none';
            document.getElementById('logsLoading').style.display = 'none';
            document.getElementById('emailsContent').style.opacity = '1';
            document.getElementById('logsContent').style.opacity = '1';
        }

        // Retry email function
        function retryEmail(emailId) {
            if (!confirm('Are you sure you want to retry this email?')) {
                return;
            }

            const formData = new FormData();
            formData.append('action', 'retry_email');
            formData.append('id', emailId);

            fetch('email_dashboard.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('success', data.message);
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showNotification('error', data.message);
                }
            })
            .catch(error => {
                showNotification('error', 'Network error: ' + error.message);
            });
        }

        // Delete email function
        function deleteEmail(emailId) {
            if (!confirm('Are you sure you want to delete this email? This action cannot be undone.')) {
                return;
            }

            const formData = new FormData();
            formData.append('action', 'delete_email');
            formData.append('id', emailId);

            fetch('email_dashboard.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('success', data.message);
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showNotification('error', data.message);
                }
            })
            .catch(error => {
                showNotification('error', 'Network error: ' + error.message);
            });
        }

        // Show notification
        function showNotification(type, message) {
            // Remove existing notifications
            const existingNotifications = document.querySelectorAll('.notification');
            existingNotifications.forEach(notification => notification.remove());

            // Create notification element
            const notification = document.createElement('div');
            notification.className = `notification alert alert-${type === 'success' ? 'success' : 'danger'}`;
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                z-index: 9999;
                min-width: 300px;
                box-shadow: 0 10px 30px rgba(0,0,0,0.2);
                border-radius: 15px;
                padding: 15px 20px;
                animation: slideIn 0.3s ease-out;
            `;
            notification.innerHTML = `
                <div class="d-flex align-items-center">
                    <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-triangle'} me-2"></i>
                    <span>${message}</span>
                    <button class="btn-close ms-auto" onclick="this.parentElement.parentElement.remove()"></button>
                </div>
            `;

            // Add to page
            document.body.appendChild(notification);

            // Auto remove after 5 seconds
            setTimeout(() => {
                if (notification.parentElement) {
                    notification.remove();
                }
            }, 5000);
        }

        // Add CSS for notification animation
        const style = document.createElement('style');
        style.textContent = `
            @keyframes slideIn {
                from {
                    transform: translateX(100%);
                    opacity: 0;
                }
                to {
                    transform: translateX(0);
                    opacity: 1;
                }
            }
        `;
        document.head.appendChild(style);

        // Handle page visibility change
        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                stopAutoRefresh();
            } else {
                startAutoRefresh();
                refreshStats();
            }
        });

        // Handle window focus
        window.addEventListener('focus', function() {
            refreshStats();
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl+R or F5 to refresh
            if ((e.ctrlKey && e.key === 'r') || e.key === 'F5') {
                e.preventDefault();
                refreshDashboard();
            }
            
            // Escape to stop auto-refresh
            if (e.key === 'Escape') {
                if (refreshInterval) {
                    stopAutoRefresh();
                    showNotification('info', 'Auto-refresh stopped. Press F5 to refresh manually.');
                } else {
                    startAutoRefresh();
                    showNotification('info', 'Auto-refresh started.');
                }
            }
        });

        // Add data attributes to stat elements for animation
        document.addEventListener('DOMContentLoaded', function() {
            const statElements = {
                'total': document.querySelectorAll('.stat-number')[0],
                'pending': document.querySelectorAll('.stat-number')[1],
                'processing': document.querySelectorAll('.stat-number')[2],
                'sent': document.querySelectorAll('.stat-number')[3],
                'partial': document.querySelectorAll('.stat-number')[4],
                'failed': document.querySelectorAll('.stat-number')[5],
                'today': document.querySelectorAll('.stat-number')[6],
                'week': document.querySelectorAll('.stat-number')[7],
                'success_rate': document.querySelectorAll('.stat-number')[8],
                'avg_recipients': document.querySelectorAll('.stat-number')[9]
            };

            Object.keys(statElements).forEach(key => {
                if (statElements[key]) {
                    statElements[key].setAttribute('data-stat', key);
                }
            });
        });
    </script>
</body>
</html>
