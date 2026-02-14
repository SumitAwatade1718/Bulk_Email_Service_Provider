<?php
/**
 * Cron Setup Helper for Email Scheduling System
 * This script helps set up the cron job for processing scheduled emails
 */

echo "=== Email Scheduling System - Cron Setup Helper ===\n\n";

// Check if running from command line
if (php_sapi_name() !== 'cli') {
    echo "This script should be run from command line only.\n";
    exit(1);
}

// Get current directory
$currentDir = __DIR__;
$sendemail3Path = $currentDir . '/sendemail3.php';

// Check if sendemail3.php exists
if (!file_exists($sendemail3Path)) {
    echo "ERROR: sendemail3.php not found in current directory.\n";
    exit(1);
}

echo "Current directory: $currentDir\n";
echo "Processor script: $sendemail3Path\n\n";

// Test the processor script
echo "Testing the email processor...\n";
$testOutput = shell_exec("php \"$sendemail3Path\" 2>&1");
echo "Test output: $testOutput\n";

// Generate cron job command
$cronCommand = "*/5 * * * * /usr/bin/php \"$sendemail3Path\" >> \"$currentDir/cron.log\" 2>&1";

echo "=== CRON JOB SETUP INSTRUCTIONS ===\n\n";
echo "1. Open your crontab for editing:\n";
echo "   crontab -e\n\n";

echo "2. Add this line to run the email processor every 5 minutes:\n";
echo "   $cronCommand\n\n";

echo "3. Save and exit the crontab editor\n\n";

echo "4. Verify the cron job was added:\n";
echo "   crontab -l\n\n";

echo "=== ALTERNATIVE FREQUENCIES ===\n\n";
echo "Every minute (for high-volume):\n";
echo "* * * * * /usr/bin/php \"$sendemail3Path\" >> \"$currentDir/cron.log\" 2>&1\n\n";

echo "Every 10 minutes:\n";
echo "*/10 * * * * /usr/bin/php \"$sendemail3Path\" >> \"$currentDir/cron.log\" 2>&1\n\n";

echo "Every hour:\n";
echo "0 * * * * /usr/bin/php \"$sendemail3Path\" >> \"$currentDir/cron.log\" 2>&1\n\n";

echo "=== WINDOWS TASK SCHEDULER (Alternative) ===\n\n";
echo "For Windows systems, you can use Task Scheduler instead:\n";
echo "1. Open Task Scheduler\n";
echo "2. Create Basic Task\n";
echo "3. Set trigger to repeat every 5 minutes\n";
echo "4. Set action to start program: php.exe\n";
echo "5. Add arguments: \"$sendemail3Path\"\n";
echo "6. Set start in directory: \"$currentDir\"\n\n";

echo "=== MANUAL PROCESSING ===\n\n";
echo "You can also process emails manually by visiting:\n";
echo "http://your-domain.com/sendemail3.php\n\n";
echo "Or run from command line:\n";
echo "php \"$sendemail3Path\"\n\n";

echo "=== LOG FILES ===\n\n";
echo "Cron log will be saved to: $currentDir/cron.log\n";
echo "PHP error log: Check your PHP error log configuration\n\n";

echo "Setup complete! The email scheduling system is ready to use.\n";
?>

