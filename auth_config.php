<?php
// Enhanced Authentication Configuration
// Database connection for authentication system

// Database configuration
$authHost = 'localhost';
$authUser = 'root';
$authPass = '';
$authCharset = 'utf8mb4';
$authPort = 4306;
$authDbName = 'email_auth_system';

// Create PDO connection
try {
    // First connect without database to create it if needed
    $dsn = "mysql:host=$authHost;port=$authPort;charset=$authCharset";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    
    $authPdo = new PDO($dsn, $authUser, $authPass, $options);
    
    // Create database if it doesn't exist
    $authPdo->exec("CREATE DATABASE IF NOT EXISTS `$authDbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    
    // Connect to the specific database
    $dsn = "mysql:host=$authHost;dbname=$authDbName;port=$authPort;charset=$authCharset";
    $authPdo = new PDO($dsn, $authUser, $authPass, $options);
    
    // Create enhanced users table
    $authPdo->exec("CREATE TABLE IF NOT EXISTS `auth_users` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `username` VARCHAR(50) NOT NULL UNIQUE,
        `email` VARCHAR(255) NOT NULL UNIQUE,
        `password_hash` VARCHAR(255) NOT NULL,
        `first_name` VARCHAR(100) DEFAULT NULL,
        `last_name` VARCHAR(100) DEFAULT NULL,
        `phone` VARCHAR(20) DEFAULT NULL,
        `profile_image` VARCHAR(255) DEFAULT NULL,
        `email_verified` TINYINT(1) DEFAULT 0,
        `is_active` TINYINT(1) DEFAULT 1,
        `last_login` DATETIME DEFAULT NULL,
        `login_attempts` INT(3) DEFAULT 0,
        `locked_until` DATETIME DEFAULT NULL,
        `reset_token` VARCHAR(100) DEFAULT NULL,
        `reset_expires` DATETIME DEFAULT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        INDEX `idx_email` (`email`),
        INDEX `idx_username` (`username`),
        INDEX `idx_reset_token` (`reset_token`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    
    // Create user sessions table
    $authPdo->exec("CREATE TABLE IF NOT EXISTS `user_sessions` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `user_id` INT(11) NOT NULL,
        `session_token` VARCHAR(128) NOT NULL,
        `ip_address` VARCHAR(45) NOT NULL,
        `user_agent` TEXT,
        `expires_at` DATETIME NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        FOREIGN KEY (`user_id`) REFERENCES `auth_users`(`id`) ON DELETE CASCADE,
        INDEX `idx_session_token` (`session_token`),
        INDEX `idx_user_id` (`user_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    
    // Create login logs table
    $authPdo->exec("CREATE TABLE IF NOT EXISTS `login_logs` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `user_id` INT(11) DEFAULT NULL,
        `email` VARCHAR(255) NOT NULL,
        `ip_address` VARCHAR(45) NOT NULL,
        `user_agent` TEXT,
        `login_status` ENUM('success', 'failed', 'blocked') NOT NULL,
        `failure_reason` VARCHAR(255) DEFAULT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        FOREIGN KEY (`user_id`) REFERENCES `auth_users`(`id`) ON DELETE SET NULL,
        INDEX `idx_user_id` (`user_id`),
        INDEX `idx_email` (`email`),
        INDEX `idx_created_at` (`created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    
} catch (PDOException $e) {
    die('Database connection failed: ' . $e->getMessage());
}

// Authentication helper functions
class AuthHelper {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    // Generate secure random token
    public function generateToken($length = 32) {
        return bin2hex(random_bytes($length));
    }
    
    // Hash password securely
    public function hashPassword($password) {
        return password_hash($password, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536,
            'time_cost' => 4,
            'threads' => 3
        ]);
    }
    
    // Verify password
    public function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    // Check if user is locked
    public function isUserLocked($userId) {
        $stmt = $this->pdo->prepare("SELECT locked_until FROM auth_users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if ($user && $user['locked_until']) {
            return new DateTime() < new DateTime($user['locked_until']);
        }
        return false;
    }
    
    // Lock user account
    public function lockUser($userId, $minutes = 30) {
        $lockUntil = (new DateTime())->add(new DateInterval("PT{$minutes}M"))->format('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare("UPDATE auth_users SET locked_until = ?, login_attempts = login_attempts + 1 WHERE id = ?");
        $stmt->execute([$lockUntil, $userId]);
    }
    
    // Reset login attempts
    public function resetLoginAttempts($userId) {
        $stmt = $this->pdo->prepare("UPDATE auth_users SET login_attempts = 0, locked_until = NULL WHERE id = ?");
        $stmt->execute([$userId]);
    }
    
    // Log login attempt
    public function logLoginAttempt($userId, $email, $status, $reason = null) {
        $stmt = $this->pdo->prepare("INSERT INTO login_logs (user_id, email, ip_address, user_agent, login_status, failure_reason) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $userId,
            $email,
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            $status,
            $reason
        ]);
    }
    
    // Create user session
    public function createSession($userId) {
        $token = $this->generateToken(64);
        $expiresAt = (new DateTime())->add(new DateInterval('P7D'))->format('Y-m-d H:i:s'); // 7 days
        
        $stmt = $this->pdo->prepare("INSERT INTO user_sessions (user_id, session_token, ip_address, user_agent, expires_at) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([
            $userId,
            $token,
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            $expiresAt
        ]);
        
        return $token;
    }
    
    // Validate session
    public function validateSession($token) {
        $stmt = $this->pdo->prepare("
            SELECT s.*, u.* FROM user_sessions s 
            JOIN auth_users u ON s.user_id = u.id 
            WHERE s.session_token = ? AND s.expires_at > NOW() AND u.is_active = 1
        ");
        $stmt->execute([$token]);
        return $stmt->fetch();
    }
    
    // Clean expired sessions
    public function cleanExpiredSessions() {
        $stmt = $this->pdo->prepare("DELETE FROM user_sessions WHERE expires_at < NOW()");
        $stmt->execute();
    }
}

// Initialize auth helper
$authHelper = new AuthHelper($authPdo);

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
