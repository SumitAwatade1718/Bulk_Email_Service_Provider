<?php
// ============================
// Database connection
// ============================
$host = 'localhost';
$database= 'sukdya';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';
$port = 4306;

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


// Fetch email logs
$query = "SELECT email, date_sent, status, subject, content FROM email_log ORDER BY date_sent DESC";
$statement = $pdo->prepare($query);
$statement->execute();
$emails = $statement->fetchAll();


// Group by date
$dateWiseEmails = [];
foreach ($emails as $email) {
    $date = date('Y-m-d', strtotime($email['date_sent']));
    $dateWiseEmails[$date][] = $email;
}

// Export to Excel (on-demand download)
// Lightweight CSV export first (no external libs)
if (isset($_GET['export']) && isset($_GET['fmt']) && strtolower($_GET['fmt']) === 'csv') {
	$filter = strtolower(trim($_GET['export'])); // all | sent | failed | all_failed
	if (!in_array($filter, ['all', 'sent', 'failed', 'all_failed'], true)) {
		$filter = 'all';
	}

	header('Content-Type: text/csv; charset=utf-8');
	$fileBase = 'email_log_' . $filter . '_' . date('Ymd_His') . '.csv';
	header('Content-Disposition: attachment; filename="' . $fileBase . '"');
	$out = fopen('php://output', 'w');

	$writeSection = function ($title, $rows) use ($out) {
		if ($title !== null) {
			fputcsv($out, [$title]);
		}
		fputcsv($out, ['Email', 'Date Sent', 'Status', 'Subject', 'Content']);
		foreach ($rows as $r) {
			fputcsv($out, [
				(string)$r['email'],
				(string)$r['date_sent'],
				isset($r['status']) ? ucfirst((string)$r['status']) : '',
				isset($r['subject']) ? (string)$r['subject'] : '',
				isset($r['content']) ? strip_tags((string)$r['content']) : ''
			]);
		}
	};

	if ($filter === 'all_failed') {
		$allRows = $emails;
		$failedRows = array_values(array_filter($emails, function ($e) { return strtolower($e['status']) === 'failed'; }));
		$writeSection('All', $allRows);
		fputcsv($out, []); // blank line
		$writeSection('Failed', $failedRows);
	} else {
		$data = $emails;
		if ($filter === 'sent') {
			$data = array_values(array_filter($emails, function ($e) { return strtolower($e['status']) === 'sent'; }));
		} elseif ($filter === 'failed') {
			$data = array_values(array_filter($emails, function ($e) { return strtolower($e['status']) === 'failed'; }));
		}
		$writeSection(null, $data);
	}

	fclose($out);
	exit;
}

// Excel export removed. Only CSV export above is supported.
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="https://cdn-icons-png.flaticon.com/512/281/281769.png" type="image/x-icon">
    <title>Bulk Email Service</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary-color:rgb(115, 138, 238);
            --secondary-color:rgb(84, 75, 237);
            --accent-color: #4cc9f0;
            --success-color: #4ad66d;
            --light-bg: #f8f9fa;
            --dark-text: #2b2d42;
            --light-text: #8d99ae;
        }
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f5f7fa;
            color: var(--dark-text);
            line-height: 1.6;
        }
        .container {
            max-width: 1000px;
            margin: 40px auto;
            background-color: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 1px solid #e9ecef;
        }
        h2 {
            color: var(--primary-color);
            font-weight: 600;
            margin: 0;
        }
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            padding: 8px 20px;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s;
        }
        .btn-primary:hover {
            background-color: var(--secondary-color);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(67, 97, 238, 0.2);
        }
        .date-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 12px 20px;
            border-radius: 8px;
            margin: 25px 0 15px;
            font-weight: 500;
            display: flex;
            align-items: center;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .date-header i {
            margin-right: 10px;
            font-size: 1.2rem;
        }
        .email-list {
            list-style: none;
            padding: 0;
        }
        .email-item {
            background-color: white;
            padding: 18px;
            margin-bottom: 12px;
            border-radius: 8px;
            border-left: 4px solid var(--accent-color);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .email-item:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        .email-info {
            flex: 1;
        }
        .email-actions {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 8px;
        }
        .view-detail-btn {
            background-color: var(--primary-color);
            color: white;
            border: 1px solid var(--primary-color);
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 0.8rem;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .view-detail-btn:hover {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        .email-address {
            font-weight: 500;
            color: var(--dark-text);
            margin-bottom: 5px;
        }
        .email-subject {
            font-size: 0.9rem;
            color: var(--dark-text);
            margin: 8px 0 5px 0;
            font-weight: 500;
        }
        .email-content {
            font-size: 0.85rem;
            color: var(--light-text);
            margin: 5px 0 8px 0;
        }
        .content-preview {
            background-color: #f8f9fa;
            padding: 8px;
            border-radius: 4px;
            margin-top: 3px;
            border-left: 3px solid var(--accent-color);
            font-style: italic;
        }
        .email-time {
            font-size: 0.85rem;
            color: var(--light-text);
            display: flex;
            align-items: center;
        }
        .email-time i {
            margin-right: 5px;
            font-size: 0.9rem;
        }
        .badge {
            background-color: var(--success-color);
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
            letter-spacing: 0.5px;
        }
        .no-emails {
            text-align: center;
            padding: 40px;
            color: var(--light-text);
        }
        .no-emails i {
            font-size: 2.5rem;
            color: #dee2e6;
            margin-bottom: 15px;
        }
        footer {
            text-align: center;
            padding: 20px;
            color: var(--light-text);
            font-size: 0.9rem;
        }
        @media (max-width: 768px) {
            .container {
                padding: 20px;
                margin: 20px auto;
            }
            .email-item {
                flex-direction: column;
                align-items: flex-start;
            }
            .badge {
                margin-top: 10px;
                align-self: flex-end;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2><i class="fas fa-envelope-open-text mr-2"></i>Email Log History</h2>
            <div>
                
                <a href="?export=all&fmt=csv" class="btn btn-primary" style="margin-right:8px"><i class="fas fa-file-csv mr-2"></i>CSV All</a>
                
                <a href="?export=all_failed&fmt=csv" class="btn btn-primary" style="margin-right:8px"><i class="fas fa-file-csv mr-2"></i>CSV All+Failed</a>
                
                <a href="?export=sent&fmt=csv" class="btn btn-primary" style="margin-right:8px"><i class="fas fa-file-csv mr-2"></i>CSV Sent</a>
                
                <a href="?export=failed&fmt=csv" class="btn btn-primary" style="margin-right:8px"><i class="fas fa-file-csv mr-2"></i>CSV Failed</a>
                <a href="main.html" class="btn btn-primary"><i class="fas fa-arrow-left mr-2"></i>Go Back</a>
            </div>
        </div>

        <?php if (!empty($dateWiseEmails)) : ?>
            <?php foreach ($dateWiseEmails as $date => $emailList) : ?>
                <div class="date-header">
                    <i class="far fa-calendar-alt"></i>
                    <?php echo htmlspecialchars(date('F j, Y', strtotime($date))); ?>
                </div>
                <ul class="email-list">
                    <?php foreach ($emailList as $email) : ?>
                        <li class="email-item">
                            <div class="email-info">
                                <div class="email-address">
                                    <?php echo htmlspecialchars($email['email']); ?>
                                </div>
                                <?php if (!empty($email['subject'])): ?>
                                <div class="email-subject">
                                    <strong>Subject:</strong> <?php echo htmlspecialchars($email['subject']); ?>
                                </div>
                                <?php endif; ?>
                                <?php if (!empty($email['content'])): ?>
                                <div class="email-content">
                                    <strong>Content:</strong> 
                                    <div class="content-preview">
                                        <?php 
                                        $content = strip_tags($email['content']);
                                        $preview = strlen($content) > 100 ? substr($content, 0, 100) . '...' : $content;
                                        echo htmlspecialchars($preview); 
                                        ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                                <div class="email-time">
                                    <i class="far fa-clock"></i>
                                    <?php echo htmlspecialchars(date('h:i A', strtotime($email['date_sent']))); ?>
                                </div>
                            </div>
                            <div class="email-actions">
                                <button class="btn btn-sm btn-outline-primary view-detail-btn" onclick="showEmailDetail(<?php echo htmlspecialchars(json_encode($email)); ?>)">
                                    <i class="fas fa-eye"></i> View Detail
                                </button>
                                <?php if (strtolower($email['status']) === 'sent'): ?>
                                    <span class="badge"><i class="fas fa-check mr-1"></i>Sent</span>
                                <?php else: ?>
                                    <span class="badge bg-danger"><i class="fas fa-times mr-1"></i>Failed</span>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endforeach; ?>
        <?php else : ?>
            <div class="no-emails">
                <i class="far fa-folder-open"></i>
                <h4>No emails found in the log</h4>
                <p>All sent emails will appear here</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Email Detail Modal -->
    <div id="emailDetailModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-envelope-open-text mr-2"></i>Email Details</h3>
                <span class="close" onclick="closeEmailDetail()">&times;</span>
            </div>
            <div class="modal-body">
                <div class="detail-section">
                    <h4><i class="fas fa-user mr-2"></i>Recipient</h4>
                    <p id="detail-email"></p>
                </div>
                <div class="detail-section">
                    <h4><i class="fas fa-clock mr-2"></i>Date & Time</h4>
                    <p id="detail-date"></p>
                </div>
                <div class="detail-section">
                    <h4><i class="fas fa-info-circle mr-2"></i>Status</h4>
                    <p id="detail-status"></p>
                </div>
                <div class="detail-section">
                    <h4><i class="fas fa-tag mr-2"></i>Subject</h4>
                    <p id="detail-subject"></p>
                </div>
                <div class="detail-section">
                    <h4><i class="fas fa-file-text mr-2"></i>Content</h4>
                    <div id="detail-content" class="content-display"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeEmailDetail()">Close</button>
            </div>
        </div>
    </div>

    <style>
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            animation: fadeIn 0.3s ease;
        }

        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 0;
            border-radius: 12px;
            width: 80%;
            max-width: 800px;
            max-height: 80vh;
            overflow-y: auto;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            animation: slideIn 0.3s ease;
        }

        .modal-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 20px;
            border-radius: 12px 12px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h3 {
            margin: 0;
            font-weight: 600;
        }

        .close {
            color: white;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            transition: color 0.3s;
        }

        .close:hover {
            color: #ff6b6b;
        }

        .modal-body {
            padding: 30px;
        }

        .detail-section {
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 1px solid #e9ecef;
        }

        .detail-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }

        .detail-section h4 {
            color: var(--primary-color);
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
        }

        .detail-section p {
            margin: 0;
            color: var(--dark-text);
            font-size: 1rem;
            line-height: 1.5;
        }

        .content-display {
            background-color: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 20px;
            margin-top: 10px;
            max-height: 300px;
            overflow-y: auto;
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
            line-height: 1.6;
        }

        .modal-footer {
            padding: 20px 30px;
            background-color: #f8f9fa;
            border-radius: 0 0 12px 12px;
            text-align: right;
        }

        .btn-secondary {
            background-color: #6c757d;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 1rem;
            transition: background-color 0.3s;
        }

        .btn-secondary:hover {
            background-color: #5a6268;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideIn {
            from { 
                opacity: 0;
                transform: translateY(-50px);
            }
            to { 
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 768px) {
            .modal-content {
                width: 95%;
                margin: 10% auto;
            }
            
            .modal-body {
                padding: 20px;
            }
            
            .detail-section h4 {
                font-size: 1rem;
            }
        }
    </style>

    <script>
        function showEmailDetail(emailData) {
            const modal = document.getElementById('emailDetailModal');
            
            // Populate modal with email data
            document.getElementById('detail-email').textContent = emailData.email;
            document.getElementById('detail-date').textContent = new Date(emailData.date_sent).toLocaleString();
            
            // Status with styling
            const statusElement = document.getElementById('detail-status');
            if (emailData.status.toLowerCase() === 'sent') {
                statusElement.innerHTML = '<span style="color: #28a745; font-weight: bold;"><i class="fas fa-check-circle"></i> Sent Successfully</span>';
            } else {
                statusElement.innerHTML = '<span style="color: #dc3545; font-weight: bold;"><i class="fas fa-times-circle"></i> Failed to Send</span>';
            }
            
            // Subject
            document.getElementById('detail-subject').textContent = emailData.subject || 'No Subject';
            
            // Content - show HTML content as-is
            const contentElement = document.getElementById('detail-content');
            if (emailData.content) {
                contentElement.innerHTML = emailData.content;
            } else {
                contentElement.textContent = 'No content available';
            }
            
            // Show modal
            modal.style.display = 'block';
            
            // Prevent body scroll when modal is open
            document.body.style.overflow = 'hidden';
        }

        function closeEmailDetail() {
            const modal = document.getElementById('emailDetailModal');
            modal.style.display = 'none';
            
            // Restore body scroll
            document.body.style.overflow = 'auto';
        }

        // Close modal when clicking outside of it
        window.onclick = function(event) {
            const modal = document.getElementById('emailDetailModal');
            if (event.target === modal) {
                closeEmailDetail();
            }
        }

        // Close modal with Escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeEmailDetail();
            }
        });
    </script>
</body>
</html>