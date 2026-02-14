<?php
// Enable output compression and buffering for faster page loads
if (!ob_get_level()) {
    ob_start('ob_gzhandler');
}

// SECURITY NOTE: In production, use environment variables or config files for credentials
$username = 'bulkemailservice1@gmail.com';
$password = 'rsvswrdgvkjuibfi';

// Define folders with icons
$folders = [
    'Inbox' => ['box' => '{imap.gmail.com:993/imap/ssl}INBOX', 'icon' => '📥'],
    'Sent'  => ['box' => '{imap.gmail.com:993/imap/ssl}[Gmail]/Sent Mail', 'icon' => '📤']
];

// Process form input
$selectedDate = $_POST['email_date'] ?? date('Y-m-d');
$searchTerm = $_POST['search_term'] ?? '';
$currentFolder = $_POST['folder'] ?? 'Inbox';

// Enhanced performance optimizations
$maxEmails = 15; // Reduced for faster loading
$cacheTimeout = 180; // 3 minutes cache for fresher data
$cacheFile = 'email_cache_' . md5($currentFolder . $selectedDate . $searchTerm) . '.json';

// Early cache check with JSON validation
$cachedData = null;
if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < $cacheTimeout) {
    $cacheContent = file_get_contents($cacheFile);
    $decodedCache = json_decode($cacheContent, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($decodedCache)) {
        $cachedData = $decodedCache;
    }
}

// Connection pooling - reuse IMAP connection
function getImapConnection($mailbox, $username, $password) {
    static $connections = [];
    $key = md5($mailbox . $username);
    
    if (!isset($connections[$key])) {
        $connections[$key] = imap_open($mailbox, $username, $password);
    }
    
    return $connections[$key];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bulk Email Service Provider</title>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: rgb(180, 40, 165);
            --secondary: rgb(30, 81, 166);
            --danger: #ea4335;
            --warning: #fbbc05;
            --light: #f5f5f5;
            --dark: #202124;
            --gray: #5f6368;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
        }
        
        /* Performance optimizations */
        .email-container {
            contain: layout style paint;
        }
        
        .email-card {
            will-change: transform;
            contain: layout style;
        }
        
        body {
            background-color: #fafafa;
            color: var(--dark);
            line-height: 1.6;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 20px 0;
            margin-bottom: 30px;
            border-radius: 0 0 10px 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        h1 {
            font-size: 24px;
            font-weight: 500;
        }
        
        .account-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: white;
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
        
        .control-panel {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }
        
        .control-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        
        .control-group label {
            font-weight: 500;
            color: var(--gray);
            font-size: 14px;
        }
        
        .control-group input, .control-group select {
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            width: 100%;
        }
        
        .control-group button {
            background-color: var(--primary);
            color: white;
            border: none;
            padding: 10px 16px;
            border-radius: 4px;
            cursor: pointer;
            transition: background-color 0.3s;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
            justify-content: center;
        }
        
        .control-group button:hover {
            background-color: #3367d6;
        }
        
        .folder-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 1px solid #e0e0e0;
            padding-bottom: 10px;
            flex-wrap: wrap;
        }
        
        .folder-tab {
            padding: 8px 16px;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 14px;
            border: 1px solid transparent;
        }
        
        .folder-tab:hover {
            background-color: rgba(66, 133, 244, 0.1);
            border-color: rgba(66, 133, 244, 0.3);
        }
        
        .folder-tab.active {
            background-color: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        .email-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
            gap: 20px;
        }
        
        .email-card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            display: flex;
            flex-direction: column;
        }
        
        .email-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
        }
        
        .email-header {
            padding: 16px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 10px;
        }
        
        .email-subject {
            font-weight: 500;
            font-size: 16px;
            margin-bottom: 4px;
            word-break: break-word;
        }
        
        .email-meta {
            color: var(--gray);
            font-size: 13px;
            display: flex;
            flex-direction: column;
            gap: 2px;
            word-break: break-word;
        }
        
        .email-body {
            padding: 16px;
            font-size: 15px;
            color: #333;
            white-space: pre-wrap;
            overflow-y: auto;
            flex-grow: 1;
            max-height: 300px;
            border-bottom: 1px solid #eee;
            line-height: 1.6;
            background-color: #fcfcfc;
        }
        
        .email-body pre {
            white-space: pre-wrap;
            word-wrap: break-word;
            background: #f5f5f5;
            padding: 10px;
            border-radius: 4px;
            margin: 10px 0;
        }
        
        .email-body blockquote {
            border-left: 3px solid #ccc;
            padding-left: 15px;
            margin: 10px 0;
            color: #666;
        }
        
        .email-body a {
            color: var(--primary);
            text-decoration: underline;
        }
        
        .email-actions {
            padding: 12px 16px;
            display: flex;
            gap: 10px;
            background: #f9f9f9;
        }
        
        .email-action-btn {
            background: none;
            border: none;
            color: var(--gray);
            cursor: pointer;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: color 0.2s;
        }
        
        .email-action-btn:hover {
            color: var(--primary);
        }
        
        .email-date {
            color: var(--gray);
            font-size: 12px;
            white-space: nowrap;
            margin-left: auto;
        }
        
        .empty-state {
            grid-column: 1 / -1;
            text-align: center;
            padding: 40px 0;
            color: var(--gray);
        }
        
        .email-count {
            background-color: var(--primary);
            color: white;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            margin-left: 5px;
        }
        
        .attachment-container {
            margin-top: 15px;
            border-top: 1px dashed #ddd;
            padding-top: 10px;
        }
        
        .attachment {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px;
            background: #f0f7ff;
            border-radius: 4px;
            margin-top: 10px;
            font-size: 13px;
        }
        
        .attachment a {
            color: var(--primary);
            text-decoration: none;
        }
        
        .attachment a:hover {
            text-decoration: underline;
        }
        
        #loading {
            display: none;
            text-align: center;
            padding: 20px;
        }
        
        @media (max-width: 768px) {
            .email-container {
                grid-template-columns: 1fr;
            }
            
            .header-content {
                flex-direction: column;
                text-align: center;
            }
            
            .control-panel {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="container header-content">
            <h1><i class="fas fa-envelope-open-text"></i> Bulk Email Service Provider</h1>
            <div class="account-info">
                <div class="avatar"><?= strtoupper(substr($username, 0, 1)) ?></div>
                <span><?= htmlspecialchars($username) ?></span>
            </div>
        </div>
    </header>
    
    <div class="container">
        <form method="POST" class="control-panel">
            <div class="control-group">
                <label for="email_date"><i class="fas fa-calendar-day"></i> Filter by Date</label>
                <input type="date" id="email_date" name="email_date" value="<?= htmlspecialchars($selectedDate) ?>" max="<?= date('Y-m-d') ?>">
            </div>
            
            <div class="control-group">
                <label for="search_term"><i class="fas fa-search"></i> Search Term</label>
                <input type="text" id="search_term" name="search_term" value="<?= htmlspecialchars($searchTerm) ?>" placeholder="Search in subject/sender...">
            </div>
            
            <div class="control-group">
                <label for="folder"><i class="fas fa-folder"></i> Mail Folder</label>
                <select id="folder" name="folder">
                    <?php foreach ($folders as $folderName => $folderData): ?>
                        <option value="<?= $folderName ?>" <?= $currentFolder === $folderName ? 'selected' : '' ?>>
                            <?= $folderData['icon'] ?> <?= $folderName ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="control-group">
                                <button type="submit"><i class="fas fa-filter"></i> Apply Filters</button>
            </div>
        </form>
        
        <div id="loading">
            <i class="fas fa-spinner fa-spin"></i> Loading emails...
        </div>
        
        <div class="folder-tabs">
            <?php foreach ($folders as $folderName => $folderData): ?>
                <div class="folder-tab <?= $currentFolder === $folderName ? 'active' : '' ?>" onclick="document.getElementById('folder').value='<?= $folderName ?>'; document.forms[0].submit()">
                    <?= $folderData['icon'] ?> <?= $folderName ?>
                    <?php
                    // Optimized count caching with connection reuse
                    $countCacheFile = 'count_cache_' . md5($folderName . $selectedDate . $searchTerm) . '.json';
                    $count = 0;
                    
                    if (file_exists($countCacheFile) && (time() - filemtime($countCacheFile)) < $cacheTimeout) {
                        $cachedCount = file_get_contents($countCacheFile);
                        $count = is_numeric($cachedCount) ? (int)$cachedCount : 0;
                    } else {
                        // Use optimized connection and search
                        $mailbox = $folderData['box'];
                        $mbox = getImapConnection($mailbox, $username, $password);
                        
                        if ($mbox) {
                            // Optimized search criteria
                            $searchCriteria = 'ON "' . date('d-M-Y', strtotime($selectedDate)) . '"';
                            if (!empty($searchTerm)) {
                                $searchCriteria .= ' TEXT "' . addslashes($searchTerm) . '"';
                            }
                            
                            // Use more efficient search method
                            try {
                                $emails = imap_search($mbox, $searchCriteria);
                                $count = $emails ? count($emails) : 0;
                                
                                // Cache the count immediately
                                file_put_contents($countCacheFile, (string)$count);
                            } catch (Exception $e) {
                                $count = 0;
                                file_put_contents($countCacheFile, '0');
                            }
                        }
                    }
                    echo '<span class="email-count">' . $count . '</span>';
                    ?>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div class="email-container">
            <?php
            // Enhanced caching with full email data
            if ($cachedData && isset($cachedData['full_emails'])) {
                $emails = $cachedData['emails'];
                $emailCount = $cachedData['count'];
                $fullEmails = $cachedData['full_emails'];
            } else {
                // Connect to mailbox using optimized connection
                $mailbox = $folders[$currentFolder]['box'];
                $mbox = getImapConnection($mailbox, $username, $password);
                
                if (!$mbox) {
                    echo '<div class="empty-state"><h3>Cannot connect to ' . $currentFolder . '</h3><p>Please check your connection and try again.</p></div>';
                    $emails = [];
                    $fullEmails = [];
                    $emailCount = 0;
                } else {
                    // Build optimized search criteria
                    $searchCriteria = 'ON "' . date('d-M-Y', strtotime($selectedDate)) . '"';
                    if (!empty($searchTerm)) {
                        $searchCriteria .= ' TEXT "' . addslashes($searchTerm) . '"';
                    }
                    
                    // Get email IDs with limit - optimized
                    try {
                        $allEmails = imap_search($mbox, $searchCriteria);
                        $emails = $allEmails ? array_slice(array_reverse($allEmails), 0, $maxEmails) : [];
                    } catch (Exception $e) {
                        $allEmails = false;
                        $emails = [];
                    }
                    $emailCount = $allEmails ? count($allEmails) : 0;
                    
                    // Pre-fetch all email data at once for caching
                    $fullEmails = [];
                    if (!empty($emails)) {
                        // Bulk fetch overview data - handle potential errors
                        try {
                            $overviews = imap_fetch_overview($mbox, implode(',', $emails));
                            
                            foreach ($emails as $index => $email_number) {
                                if (isset($overviews[$index])) {
                                    // Get minimal body content for preview safely
                                    try {
                                        $body = imap_body($mbox, $email_number, FT_PEEK);
                                        $bodyPreview = $body ? substr(strip_tags($body), 0, 500) : '';
                                    } catch (Exception $e) {
                                        $bodyPreview = '';
                                    }
                                    
                                    $fullEmails[$email_number] = [
                                        'overview' => (array)$overviews[$index],
                                        'body_preview' => $bodyPreview
                                    ];
                                }
                            }
                        } catch (Exception $e) {
                            // Fallback: create minimal email data
                            foreach ($emails as $email_number) {
                                $fullEmails[$email_number] = [
                                    'overview' => ['subject' => 'Email #' . $email_number, 'from' => 'Unknown', 'date' => date('Y-m-d H:i:s')],
                                    'body_preview' => ''
                                ];
                            }
                        }
                    }
                    
                    // Cache the complete results
                    $cacheData = [
                        'emails' => $emails,
                        'count' => $emailCount,
                        'full_emails' => $fullEmails,
                        'timestamp' => time()
                    ];
                    file_put_contents($cacheFile, json_encode($cacheData, JSON_UNESCAPED_UNICODE));
                }
            }
            ?>
            
            <?php if (!empty($emails)): ?>
                <?php foreach ($emails as $email_number): ?>
                    <?php
                    // Use cached data if available, otherwise fetch
                    if (isset($fullEmails[$email_number])) {
                        // Use pre-cached email data
                        $emailData = $fullEmails[$email_number];
                        $overview = [(object)$emailData['overview']];
                        $message = $emailData['body_preview'];
                    } else {
                        // Fallback to live fetch (should be rare with good caching)
                        $overview = imap_fetch_overview($mbox, $email_number, 0);
                        
                        // Optimized body fetching
                        $message = '';
                        try {
                            // Try direct body fetch first (faster for simple emails)
                            $body = imap_body($mbox, $email_number, FT_PEEK);
                            if ($body) {
                                $message = substr(strip_tags($body), 0, 500);
                            }
                        } catch (Exception $e) {
                            // Fallback to structure-based fetching if needed
                            $structure = imap_fetchstructure($mbox, $email_number);
                            if (isset($structure->parts)) {
                                foreach ($structure->parts as $partNum => $part) {
                                    if (in_array($part->subtype, ['PLAIN', 'HTML'])) {
                                        $message = substr(imap_fetchbody($mbox, $email_number, $partNum + 1), 0, 500);
                                        break;
                                    }
                                }
                            }
                        }
                    }
                    ?>
                    
                    <div class="email-card">
                        <div class="email-header">
                            <div>
                                <div class="email-subject"><?= htmlspecialchars($overview[0]->subject ?? '(No Subject)') ?></div>
                                <div class="email-meta">
                                    <span><?= $currentFolder === 'Sent' ? 'To: ' : 'From: ' ?><?= htmlspecialchars($overview[0]->from ?? $overview[0]->to ?? '(Unknown)') ?></span>
                                </div>
                            </div>
                            <span class="email-date"><?= htmlspecialchars($overview[0]->date ?? '(No Date)') ?></span>
                        </div>
                        
                        <div class="email-body">
                            <?php 
                            // Clean and format the message efficiently
                            $cleanMessage = htmlspecialchars($message);
                            $cleanMessage = nl2br($cleanMessage);
                            $cleanMessage = preg_replace('/&gt;/', '>', $cleanMessage);
                            $cleanMessage = preg_replace('/&lt;/', '<', $cleanMessage);
                            $cleanMessage = preg_replace('/&quot;/', '"', $cleanMessage);
                            $cleanMessage = preg_replace('/&amp;/', '&', $cleanMessage);
                            
                            echo $cleanMessage;
                            ?>
                        </div>
                        
                        <div class="email-actions">
                            <button class="email-action-btn"><i class="fas fa-reply"></i> Reply</button>
                            <button class="email-action-btn"><i class="fas fa-forward"></i> Forward</button>
                            <button class="email-action-btn"><i class="fas fa-trash-alt"></i> Delete</button>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <?php if (isset($emailCount) && $emailCount > $maxEmails): ?>
                    <div class="empty-state">
                        <p>Showing first <?= $maxEmails ?> emails of <?= $emailCount ?> total emails.</p>
                        <p>Use filters to narrow down results for better performance.</p>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="empty-state">
                    <h3>No emails found in <?= $currentFolder ?> for <?= htmlspecialchars($selectedDate) ?></h3>
                    <?php if (!empty($searchTerm)): ?>
                        <p>with search term "<?= htmlspecialchars($searchTerm) ?>"</p>
                    <?php endif; ?>
                    <p>Try adjusting your filters</p>
                </div>
            <?php endif; ?>
            
            <?php 
            // Cleanup IMAP connections properly
            if (isset($mbox) && is_resource($mbox)) {
                imap_close($mbox);
            }
            ?>
        </div>
        
        <?php if (!empty($emails) && count($emails) > 10): ?>
            <div class="pagination">
                <button><i class="fas fa-angle-double-left"></i></button>
                <button class="active">1</button>
                <button>2</button>
                <button>3</button>
                <button><i class="fas fa-angle-double-right"></i></button>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
        // Highly optimized JavaScript for maximum performance
        document.addEventListener('DOMContentLoaded', function() {
            // Cache DOM elements for better performance
            const folderTabs = document.querySelectorAll('.folder-tab');
            const emailBodies = document.querySelectorAll('.email-body');
            const form = document.forms[0];
            const loading = document.getElementById('loading');
            
            // Optimized folder tab clicks with event delegation
            document.addEventListener('click', function(e) {
                const tab = e.target.closest('.folder-tab');
                if (tab) {
                    e.preventDefault();
                    folderTabs.forEach(t => t.classList.remove('active'));
                    tab.classList.add('active');
                    
                    // Submit form with minimal delay
                    setTimeout(() => {
                        if (form) form.submit();
                    }, 50);
                }
            });
            
            // Optimized email action handlers with event delegation
            document.addEventListener('click', function(e) {
                const btn = e.target.closest('.email-action-btn');
                if (btn) {
                    if (btn.querySelector('.fa-trash-alt')) {
                        if (!confirm('Are you sure you want to delete this email?')) {
                            e.preventDefault();
                        }
                    }
                }
            });
            
            // Enhanced lazy loading with optimized observer
            if (emailBodies.length > 0 && 'IntersectionObserver' in window) {
                const observerOptions = {
                    rootMargin: '50px',
                    threshold: 0.1
                };
                
                const observer = new IntersectionObserver((entries) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            const body = entry.target;
                            
                            // Optimized text processing
                            if (!body.dataset.processed) {
                                let content = body.innerHTML;
                                // Fix long lines more efficiently
                                content = content.replace(/([^\s>]{40,})([^\s<]{10,})/g, '$1&nbsp;$2');
                                
                                // Optimize tables
                                const tables = body.querySelectorAll('table');
                                if (tables.length > 0) {
                                    tables.forEach(table => {
                                        table.style.maxWidth = '100%';
                                        table.style.display = 'block';
                                        table.style.overflowX = 'auto';
                                    });
                                }
                                
                                body.innerHTML = content;
                                body.dataset.processed = 'true';
                            }
                            
                            observer.unobserve(body);
                        }
                    });
                }, observerOptions);
                
                emailBodies.forEach(body => observer.observe(body));
            }
            
            // Optimized form submission with better UX
            if (form && loading) {
                form.addEventListener('submit', function() {
                    loading.style.display = 'block';
                    // Disable form elements more efficiently
                    const formElements = form.elements;
                    for (let i = 0; i < formElements.length; i++) {
                        formElements[i].disabled = true;
                    }
                });
            }
            
            // Optimized auto-refresh with visibility check
            let refreshInterval;
            function setupAutoRefresh() {
                refreshInterval = setInterval(() => {
                    if (document.hidden || !form) return;
                    
                    // Use fetch with timeout and better error handling
                    const controller = new AbortController();
                    const timeoutId = setTimeout(() => controller.abort(), 5000);
                    
                    fetch(window.location.href, {
                        method: 'POST',
                        body: new FormData(form),
                        signal: controller.signal
                    }).then(() => {
                        clearTimeout(timeoutId);
                        // Only reload if cache might be stale
                        const cacheAge = Date.now() - (window.cacheTime || 0);
                        if (cacheAge > 180000) { // 3 minutes
                            location.reload();
                        }
                    }).catch(() => {
                        clearTimeout(timeoutId);
                    });
                }, 180000); // 3 minutes instead of 5
            }
            
            setupAutoRefresh();
            
            // Pause refresh when tab is not visible
            document.addEventListener('visibilitychange', function() {
                if (document.hidden) {
                    clearInterval(refreshInterval);
                } else {
                    setupAutoRefresh();
                }
            });
            
            // Store page load time for cache management
            window.cacheTime = Date.now();
        });
    </script>
</body>
</html>