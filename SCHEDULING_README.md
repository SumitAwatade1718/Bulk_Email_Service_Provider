# 📧 Email Scheduling System - Complete Setup Guide

## 🚀 Overview

This is a complete email scheduling system that allows you to:
- Send emails immediately
- Schedule emails for future delivery
- Process scheduled emails automatically via cron jobs
- Track email delivery status
- Manage bulk email campaigns

## 📁 New Files Created

### 1. **main1.html** - Enhanced Email Composer with Scheduling
- Based on your existing `main.html`
- Added advanced scheduling interface
- Enhanced UI with scheduling options
- Real-time validation for scheduled times
- Beautiful gradient design

### 2. **sm3.php** - Scheduling Handler
- Based on your existing `sm.php`
- Handles both immediate and scheduled emails
- Stores scheduled emails in database
- Enhanced error handling and validation
- Beautiful status page with processing summary

### 3. **sendemail3.php** - Email Processor
- Based on your existing `sendemails.php`
- Processes scheduled emails automatically
- Can be run via cron job or manually
- Batch processing with rate limiting
- Retry logic for failed emails
- Automatic cleanup of old emails

### 4. **setup_cron.php** - Cron Setup Helper
- Helps you set up automated email processing
- Provides cron job commands
- Windows Task Scheduler instructions
- Testing and troubleshooting guide

## 🗄️ Database Structure

The system automatically creates these tables:

### `scheduled_emails` Table
```sql
CREATE TABLE `scheduled_emails` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `subject` varchar(255) NOT NULL,
  `body` longtext NOT NULL,
  `attachment_path` varchar(500) DEFAULT NULL,
  `recipients` longtext NOT NULL,
  `scheduled_time` datetime NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `processing_started_at` datetime DEFAULT NULL,
  `processed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
);
```

### Enhanced `email_log` Table
```sql
CREATE TABLE `email_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `scheduled_email_id` int(11) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `date_sent` datetime NOT NULL,
  `content` text,
  `status` varchar(50) DEFAULT 'sent',
  `retry_count` int(11) DEFAULT 0,
  `error_message` text DEFAULT NULL,
  PRIMARY KEY (`id`)
);
```

## 🔧 Setup Instructions

### Step 1: File Placement
All files are already created in your project directory:
- `main1.html` - Your new scheduling interface
- `sm3.php` - Scheduling handler
- `sendemail3.php` - Email processor
- `setup_cron.php` - Setup helper

### Step 2: Database Setup
The database tables will be created automatically when you first use the system. No manual SQL execution needed!

### Step 3: Set Up Automated Processing (Cron Job)

#### For Linux/Mac:
```bash
# Run the setup helper
php setup_cron.php

# Or manually add to crontab:
crontab -e

# Add this line to process emails every 5 minutes:
*/5 * * * * /usr/bin/php /path/to/your/project/sendemail3.php >> /path/to/your/project/cron.log 2>&1
```

#### For Windows (XAMPP):
1. Open Task Scheduler
2. Create Basic Task
3. Set trigger: Repeat every 5 minutes
4. Action: Start program `php.exe`
5. Arguments: `C:\xampp\htdocs\mail\mail\sendemail3.php`
6. Start in: `C:\xampp\htdocs\mail\mail\`

### Step 4: Test the System
1. Visit `main1.html` in your browser
2. Compose an email
3. Select "Schedule for Later"
4. Choose a future time (1-2 minutes from now)
5. Submit the form
6. Check the database or run `sendemail3.php` manually

## 🎯 How to Use

### Immediate Sending
1. Open `main1.html`
2. Fill in email details
3. Select "Send Immediately"
4. Click "Send Emails"

### Scheduled Sending
1. Open `main1.html`
2. Fill in email details
3. Select "Schedule for Later"
4. Choose date and time
5. Click "Schedule Emails"

### Manual Processing
Visit `sendemail3.php` in your browser for a web interface to:
- Process pending emails
- Process specific email by ID
- Run system cleanup
- View processing statistics

## 📊 Features

### ✅ What's Working
- **Immediate Email Sending** - Send emails right away
- **Email Scheduling** - Schedule emails for future delivery
- **Batch Processing** - Handle multiple recipients efficiently
- **Retry Logic** - Automatically retry failed emails
- **Rate Limiting** - Prevent overwhelming email servers
- **Attachment Support** - Include file attachments
- **Rich Text Editor** - Format emails with HTML
- **CSV Upload** - Bulk recipient management
- **Status Tracking** - Monitor email delivery status
- **Automatic Cleanup** - Remove old processed emails

### 🔧 Configuration
Edit these settings in `sendemail3.php`:
```php
$config = [
    'processing' => [
        'batch_size' => 100,        // Emails per batch
        'delay_between_emails' => 1, // Seconds between emails
        'max_retries' => 2          // Retry attempts for failed emails
    ]
];
```

## 🚨 Troubleshooting

### Common Issues

1. **Emails not being processed automatically**
   - Check if cron job is set up correctly
   - Run `php setup_cron.php` for instructions
   - Test manually: `php sendemail3.php`

2. **Database connection errors**
   - Verify database settings in `sm3.php` and `sendemail3.php`
   - Ensure MySQL is running on port 4306
   - Check database name is 'sukdya'

3. **Emails stuck in 'pending' status**
   - Run `sendemail3.php` manually
   - Check scheduled time is in the past
   - Verify SMTP settings

4. **Attachment upload issues**
   - Check `uploads/` directory permissions
   - Verify file size limits
   - Ensure allowed file types

### Testing Commands
```bash
# Test database connection
php -r "require_once 'config.php'; echo 'Database OK';"

# Test email processor
php sendemail3.php

# Check cron setup
php setup_cron.php

# View scheduled emails
php -r "require_once 'config.php'; $stmt = \$pdo->query('SELECT * FROM scheduled_emails'); print_r(\$stmt->fetchAll());"
```

## 📈 Monitoring

### Log Files
- `cron.log` - Cron job execution log
- PHP error log - Check your PHP configuration
- Database `email_log` table - Individual email status

### Web Interface
Visit `sendemail3.php` for:
- Manual processing controls
- System statistics
- Cleanup tools

## 🔐 Security Notes

- File uploads are restricted to safe types
- SQL injection protection with prepared statements
- Input validation and sanitization
- Attachment cleanup after processing
- Rate limiting to prevent abuse

## 🎉 Success!

Your email scheduling system is now complete and ready to use! 

### Quick Start:
1. Visit `main1.html`
2. Schedule a test email for 2 minutes from now
3. Wait for automatic processing or run `sendemail3.php` manually
4. Check the results!

### Support:
- All files are well-documented with comments
- Error messages are logged for debugging
- Web interface provides real-time feedback

**Happy Scheduling! 📧⏰**

