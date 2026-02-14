<?php
// Database-Only Authentication System (No Sessions)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database configuration
$host = 'localhost';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';
$port = 4306;
$dbName = 'email_auth_db';

try {
    // Connect to MySQL server
    $dsn = "mysql:host=$host;port=$port;charset=$charset";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    
    $pdo = new PDO($dsn, $user, $pass, $options);
    
    // Create database if it doesn't exist
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    
    // Connect to specific database
    $dsn = "mysql:host=$host;dbname=$dbName;port=$port;charset=$charset";
    $pdo = new PDO($dsn, $user, $pass, $options);
    
    // Create users table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `users` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `username` VARCHAR(50) NOT NULL UNIQUE,
        `email` VARCHAR(255) NOT NULL UNIQUE,
        `password_hash` VARCHAR(255) NOT NULL,
        `first_name` VARCHAR(100) NOT NULL,
        `last_name` VARCHAR(100) NOT NULL,
        `phone` VARCHAR(20) DEFAULT NULL,
        `is_active` TINYINT(1) DEFAULT 1,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    
    // Create login tokens table (instead of sessions)
    $pdo->exec("CREATE TABLE IF NOT EXISTS `login_tokens` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `user_id` INT(11) NOT NULL,
        `token` VARCHAR(128) NOT NULL UNIQUE,
        `ip_address` VARCHAR(45) NOT NULL,
        `user_agent` TEXT,
        `expires_at` DATETIME NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
        INDEX `idx_token` (`token`),
        INDEX `idx_user_id` (`user_id`),
        INDEX `idx_expires_at` (`expires_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    
    // Create login history table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `login_history` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `user_id` INT(11) DEFAULT NULL,
        `email` VARCHAR(255) NOT NULL,
        `ip_address` VARCHAR(45) NOT NULL,
        `user_agent` TEXT,
        `login_status` ENUM('success', 'failed') NOT NULL,
        `failure_reason` VARCHAR(255) DEFAULT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
        INDEX `idx_user_id` (`user_id`),
        INDEX `idx_created_at` (`created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    
} catch (PDOException $e) {
    die('Database connection failed: ' . $e->getMessage());
}

// Database Authentication Helper Class
class DatabaseAuth {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    // Generate secure random token
    public function generateToken($length = 64) {
        return bin2hex(random_bytes($length));
    }
    
    // Hash password
    public function hashPassword($password) {
        return password_hash($password, PASSWORD_DEFAULT);
    }
    
    // Verify password
    public function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    // Register new user
    public function registerUser($username, $email, $password, $firstName, $lastName, $phone = null) {
        try {
            // Check if user exists
            $stmt = $this->pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            if ($stmt->fetch()) {
                return ['success' => false, 'message' => 'Username or email already exists'];
            }
            
            // Insert new user
            $passwordHash = $this->hashPassword($password);
            $stmt = $this->pdo->prepare("
                INSERT INTO users (username, email, password_hash, first_name, last_name, phone) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            if ($stmt->execute([$username, $email, $passwordHash, $firstName, $lastName, $phone])) {
                $userId = $this->pdo->lastInsertId();
                return ['success' => true, 'message' => 'Registration successful', 'user_id' => $userId];
            } else {
                return ['success' => false, 'message' => 'Registration failed'];
            }
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    // Login user and create token
    public function loginUser($emailOrUsername, $password) {
        try {
            // Find user
            $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = ? OR username = ? AND is_active = 1 LIMIT 1");
            $stmt->execute([$emailOrUsername, $emailOrUsername]);
            $user = $stmt->fetch();
            
            if (!$user) {
                $this->logLoginAttempt(null, $emailOrUsername, 'failed', 'User not found');
                return ['success' => false, 'message' => 'Invalid credentials'];
            }
            
            if (!$this->verifyPassword($password, $user['password_hash'])) {
                $this->logLoginAttempt($user['id'], $user['email'], 'failed', 'Invalid password');
                return ['success' => false, 'message' => 'Invalid credentials'];
            }
            
            // Create login token
            $token = $this->generateToken();
            $expiresAt = date('Y-m-d H:i:s', strtotime('+7 days')); // Token valid for 7 days
            
            $stmt = $this->pdo->prepare("
                INSERT INTO login_tokens (user_id, token, ip_address, user_agent, expires_at) 
                VALUES (?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $user['id'],
                $token,
                $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
                $expiresAt
            ]);
            
            // Log successful login
            $this->logLoginAttempt($user['id'], $user['email'], 'success', 'Login successful');
            
            return [
                'success' => true,
                'message' => 'Login successful',
                'token' => $token,
                'user' => [
                    'id' => $user['id'],
                    'username' => $user['username'],
                    'email' => $user['email'],
                    'first_name' => $user['first_name'],
                    'last_name' => $user['last_name'],
                    'phone' => $user['phone']
                ]
            ];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    // Validate token and get user
    public function validateToken($token) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT lt.*, u.* 
                FROM login_tokens lt 
                JOIN users u ON lt.user_id = u.id 
                WHERE lt.token = ? AND lt.expires_at > NOW() AND u.is_active = 1
            ");
            $stmt->execute([$token]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            return false;
        }
    }
    
    // Logout user (delete token)
    public function logoutUser($token) {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM login_tokens WHERE token = ?");
            return $stmt->execute([$token]);
        } catch (PDOException $e) {
            return false;
        }
    }
    
    // Clean expired tokens
    public function cleanExpiredTokens() {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM login_tokens WHERE expires_at < NOW()");
            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }
    
    // Log login attempt
    private function logLoginAttempt($userId, $email, $status, $reason = null) {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO login_history (user_id, email, ip_address, user_agent, login_status, failure_reason) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $userId,
                $email,
                $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
                $status,
                $reason
            ]);
        } catch (PDOException $e) {
            // Log error but don't fail the main operation
            error_log('Failed to log login attempt: ' . $e->getMessage());
        }
    }
    
    // Get user by token
    public function getUserByToken($token) {
        $tokenData = $this->validateToken($token);
        if ($tokenData) {
            return [
                'id' => $tokenData['user_id'],
                'username' => $tokenData['username'],
                'email' => $tokenData['email'],
                'first_name' => $tokenData['first_name'],
                'last_name' => $tokenData['last_name'],
                'phone' => $tokenData['phone']
            ];
        }
        return false;
    }
}

// Initialize database auth
$dbAuth = new DatabaseAuth($pdo);

// Clean expired tokens
$dbAuth->cleanExpiredTokens();
?>
