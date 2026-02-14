<?php
/**
 * SMTP Configuration File
 * Update these settings with your own domain and SMTP details
 */

return [
    // Your Domain Settings
    'domain' => [
        'name' => 'yourdomain.com', // Replace with your actual domain
        'display_name' => 'Your Company Name', // Replace with your company name
    ],
    
    // SMTP Configuration for your own email server/domain
    'smtp' => [
        // Option 1: Using your domain's email hosting (most common)
        'host' => 'mail.yourdomain.com', // Replace with your domain's mail server
        'username' => 'noreply@yourdomain.com', // Your email address
        'password' => 'your-email-password', // Your email password
        
        // Option 2: If using services like cPanel, Godaddy, etc.
        // 'host' => 'smtp.yourdomain.com',
        // 'username' => 'your-email@yourdomain.com',
        
        // Option 3: For popular hosting providers
        // Godaddy: 'host' => 'smtpout.secureserver.net'
        // Namecheap: 'host' => 'mail.yourdomain.com'
        // Bluehost: 'host' => 'mail.yourdomain.com'
        
        'port' => 587, // Usually 587 for TLS or 465 for SSL
        'encryption' => 'tls', // 'tls' or 'ssl'
        'timeout' => 30,
        'debug' => false, // Set to true for debugging
    ],
    
    // Email Settings
    'email' => [
        'from_name' => 'Your Company Name',
        'from_email' => 'noreply@yourdomain.com',
        'reply_to' => 'support@yourdomain.com',
    ],
    
    // Alternative SMTP configurations for different providers
    'alternatives' => [
        'gmail' => [
            'host' => 'smtp.gmail.com',
            'port' => 587,
            'encryption' => 'tls',
            'note' => 'Requires app password, not regular password'
        ],
        'outlook' => [
            'host' => 'smtp-mail.outlook.com',
            'port' => 587,
            'encryption' => 'tls',
        ],
        'office365' => [
            'host' => 'smtp.office365.com',
            'port' => 587,
            'encryption' => 'tls',
        ],
    ]
];
?>

