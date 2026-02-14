# Email Scheduling System Setup Guide

## Overview
This system allows you to schedule bulk emails to be sent at specific times. It includes:
- Email scheduling interface
- CSV file upload support
- File attachment support
- Automatic email processing
- Monitoring dashboard
- Comprehensive logging

## Prerequisites
- XAMPP (Apache + MySQL + PHP)
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Composer (for PHPMailer)

## Installation Steps

### 1. Database Setup
1. Start XAMPP and ensure MySQL is running
2. Create a new database called `email` in phpMyAdmin
3. Import the `create_tables.sql` file to create required tables

```sql
-- Run this in phpMyAdmin or MySQL command line
CREATE DATABASE IF NOT EXISTS `email`;
USE `email`;
-- Then import create_tables.sql
```

### 2. Verify Database Configuration
Ensure your database settings match in these files:
- `db.php` - Uses database `email`
- `schedule_email.php` - Uses database `email`
- `process_scheduled_emails.php` - Uses database `email`

### 3. Test the System
1. Open `test_scheduling.php` in your browser
2. Verify all tests pass (green checkmarks)
3. Check that the test email was scheduled

### 4. Set Up Automated Processing

#### Option A: Windows Task Scheduler
1. Open Task Scheduler (search in Start menu)
2. Create Basic Task
3. Name: "Email Scheduler"
4. Trigger: Every 1 minute
5. Action: Start a program
6. Program: `php`
7. Arguments: `[full_path_to_your_project]/cron_script.php`
8. Start in: `[full_path_to_your_project]`

#### Option B: Linux/Mac Cron
```bash
# Edit crontab
crontab -e

# Add this line (replace with your actual path)
* * * * * php /path/to/your/project/cron_script.php
```

#### Option C: Manual Testing
You can manually test by running:
```bash
php cron_script.php
```

## Usage

### 1. Schedule Emails
1. Open `main.html` in your browser
2. Fill in email details:
   - Subject
   - Body (HTML supported)
   - Recipients (manual or CSV upload)
   - Attachments (optional)
   - Choose "Schedule for Later"
   - Set date and time
3. Click "Schedule Emails"

### 2. Monitor Progress
1. Open `email_dashboard.php` to view:
   - Email statistics
   - Recent scheduled emails
   - Email activity logs
2. Dashboard auto-refreshes every 30 seconds

### 3. Check Logs
- `cron_log.txt` - Cron job execution logs
- Database tables - Email status and logs

## File Structure
```
├── main.html                 # Main email scheduling interface
├── schedule_email.php        # Backend for scheduling emails
├── process_scheduled_emails.php # Email processing engine
├── cron_script.php          # Automated processing script
├── email_dashboard.php      # Monitoring dashboard
├── test_scheduling.php      # System testing script
├── create_tables.sql        # Database schema
├── db.php                   # Database connection
├── uploads/                 # File upload directory (auto-created)
└── vendor/                  # PHPMailer library
```

## Configuration

### SMTP Settings
Edit `process_scheduled_emails.php` to configure your email provider:

```php
'smtp' => [
    'host' => 'smtp.gmail.com',        // Your SMTP server
    'username' => 'your-email@gmail.com', // Your email
    'password' => 'your-app-password',   // App password (not regular password)
    'port' => 587,                      // SMTP port
    'timeout' => 30                     // Connection timeout
]
```

### Processing Settings
```php
'processing' => [
    'batch_size' => 150,                // Emails per batch
    'delay_between_emails' => 1,        // Seconds between emails
    'max_retries' => 2                  // Retry attempts for failed emails
]
```

## Troubleshooting

### Common Issues

1. **Database Connection Failed**
   - Verify MySQL is running in XAMPP
   - Check database name is `email`
   - Ensure port 3306 is correct

2. **Tables Don't Exist**
   - Run `create_tables.sql` in phpMyAdmin
   - Check database permissions

3. **Emails Not Sending**
   - Verify SMTP settings
   - Check `cron_log.txt` for errors
   - Ensure cron job is running

4. **File Uploads Fail**
   - Check `uploads/` directory exists
   - Verify directory permissions (755)
   - Check file size limits in PHP

### Testing Steps
1. Run `test_scheduling.php` to verify system
2. Check database tables exist
3. Test email scheduling
4. Verify cron job runs
5. Monitor dashboard for activity

## Security Notes
- Keep SMTP credentials secure
- Use app passwords, not regular passwords
- Limit file upload types and sizes
- Monitor logs for suspicious activity
- Use HTTPS in production

## Performance Tips
- Adjust batch size based on your SMTP provider limits
- Set appropriate delays between emails
- Monitor memory usage for large batches
- Clean up old attachments regularly
- Use database indexes for better performance

## Support
If you encounter issues:
1. Check `cron_log.txt` for error messages
2. Verify database connectivity
3. Test SMTP settings
4. Check file permissions
5. Review PHP error logs

## Next Steps
After setup:
1. Test with a few emails first
2. Monitor the dashboard
3. Adjust settings as needed
4. Set up regular backups
5. Consider production optimizations
