# 🌐 Domain & SMTP Setup Guide

## Step-by-Step Instructions for Setting Up Your Own Domain and SMTP

### Prerequisites
- A domain name (purchased from any domain registrar)
- Web hosting with email support OR email hosting service

---

## Part 1: Domain Setup

### 1.1 Purchase Domain (if not done already)
**Popular Domain Registrars:**
- GoDaddy
- Namecheap
- Domain.com
- Cloudflare Registrar
- Google Domains

### 1.2 Web Hosting Setup
You need hosting that supports:
- PHP 7.4+
- MySQL database
- Email hosting/SMTP
- cPanel or similar control panel

**Recommended Hosting Providers:**
- Bluehost
- SiteGround
- Hostinger
- A2 Hosting
- DigitalOcean (for advanced users)

---

## Part 2: Email Configuration

### 2.1 Create Email Accounts
In your hosting control panel (usually cPanel):

1. **Navigate to Email Accounts**
   - Log into your hosting control panel
   - Find "Email Accounts" or "Email" section

2. **Create Email Addresses:**
   ```
   noreply@yourdomain.com    (for automated emails)
   support@yourdomain.com    (for customer support)
   admin@yourdomain.com      (for admin notifications)
   ```

3. **Record settings for each email:**
   - Username: full email address
   - Password: (set a strong password)
   - Mail server details (usually provided by hosting)

### 2.2 Find Your SMTP Settings
**Common SMTP Settings by Provider:**

| Hosting Provider | SMTP Server | Port | Encryption |
|------------------|-------------|------|------------|
| **Most Hosting** | `mail.yourdomain.com` | 587 | TLS |
| **GoDaddy** | `smtpout.secureserver.net` | 587 | TLS |
| **Namecheap** | `mail.privateemail.com` | 587 | TLS |
| **Bluehost** | `mail.yourdomain.com` | 587 | TLS |
| **SiteGround** | `mail.yourdomain.com` | 587 | TLS |

---

## Part 3: Update Your Application

### 3.1 Update SMTP Configuration
Edit `smtp_config.php` with your settings:

```php
return [
    'domain' => [
        'name' => 'yourdomain.com', // Your actual domain
        'display_name' => 'Your Company Name',
    ],
    
    'smtp' => [
        'host' => 'mail.yourdomain.com', // Your SMTP server
        'username' => 'noreply@yourdomain.com', // Your email
        'password' => 'your-email-password', // Your email password
        'port' => 587,
        'encryption' => 'tls',
        'timeout' => 30,
        'debug' => false,
    ],
    
    'email' => [
        'from_name' => 'Your Company Name',
        'from_email' => 'noreply@yourdomain.com',
        'reply_to' => 'support@yourdomain.com',
    ],
];
```

### 3.2 Test Configuration
Run the test script to verify your SMTP settings work.

---

## Part 4: DNS Configuration (Important for Deliverability)

### 4.1 Essential DNS Records
Add these DNS records in your domain registrar's DNS settings:

#### A. SPF Record (Prevent spam marking)
```
Type: TXT
Name: @ (or blank)
Value: v=spf1 include:_spf.google.com ~all
```
*Or for your hosting provider:*
```
Value: v=spf1 include:mail.yourdomain.com ~all
```

#### B. DKIM Record (Email authentication)
Get DKIM settings from your hosting provider's email section and add the TXT record.

#### C. DMARC Record (Anti-spoofing)
```
Type: TXT
Name: _dmarc
Value: v=DMARC1; p=quarantine; rua=mailto:admin@yourdomain.com
```

#### D. MX Records (Email routing)
```
Type: MX
Name: @
Value: mail.yourdomain.com (Priority: 10)
```

### 4.2 Verify DNS Propagation
- Use tools like: https://mxtoolbox.com/
- Check: https://www.whatsmydns.net/

---

## Part 5: Code Updates

### 5.1 Files to Update
The following files need to be updated with your new domain settings:

1. `process_scheduled_emails.php` - Main email processor
2. `sm.php`, `sm1.php`, `sm3.php` - Email sending scripts
3. `sendemails.php`, `sendemail1.php`, `sendemail3.php` - Email utilities
4. `send_otp.php` - OTP functionality
5. `a.php` - Email viewer (if needed)

### 5.2 Search and Replace
Find and replace in all files:
- `bulkemailservice1@gmail.com` → `noreply@yourdomain.com`
- `smtp.gmail.com` → `mail.yourdomain.com`
- `Bulk Email Service` → `Your Company Name`

---

## Part 6: Testing & Verification

### 6.1 Email Delivery Test
1. Send a test email to yourself
2. Check spam folder initially
3. Verify sender name appears correctly

### 6.2 Bulk Email Testing
1. Start with small batches (5-10 emails)
2. Monitor delivery rates
3. Check bounce handling

### 6.3 Deliverability Monitoring
- Monitor bounce rates
- Check spam complaints
- Use email analytics tools

---

## Part 7: Advanced Configuration (Optional)

### 7.1 Email Authentication
```php
// In your SMTP configuration, enable:
'SMTPAuth' => true,
'SMTPKeepAlive' => true,
'SMTPDebug' => 0, // Set to 2 for debugging
```

### 7.2 Rate Limiting
Update processing settings in configuration:
```php
'processing' => [
    'batch_size' => 100, // Reduce if needed
    'delay_between_emails' => 2, // Increase for better deliverability
    'max_retries' => 3
]
```

### 7.3 Blacklist Monitoring
Monitor your domain's reputation:
- https://mxtoolbox.com/blacklists.aspx
- https://www.uribl.com/

---

## Troubleshooting

### Common Issues:

1. **"Authentication failed"**
   - Check username/password
   - Verify SMTP server settings
   - Ensure SSL/TLS settings are correct

2. **"Connection refused"**
   - Check if port 587 is open
   - Verify SMTP server address
   - Contact hosting provider for correct settings

3. **Emails going to spam**
   - Set up SPF, DKIM, DMARC records
   - Warm up your domain gradually
   - Use proper email content

4. **High bounce rates**
   - Clean your email lists
   - Implement proper bounce handling
   - Use double opt-in

### Support Resources:
- Hosting provider support
- Domain registrar support
- Email deliverability guides

---

## Security Best Practices

1. **Never commit credentials to version control**
2. **Use environment variables for sensitive data**
3. **Regularly rotate email passwords**
4. **Monitor email sending patterns**
5. **Implement proper rate limiting**

---

Your domain and SMTP setup should now be complete! Test thoroughly before using in production.

