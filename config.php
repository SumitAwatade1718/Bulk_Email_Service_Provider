<?php
// Centralized database configuration using PDO
// Reuse the same DB settings as other parts of the app (e.g., email_dashboard.php)

// Database configuration
$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbCharset = 'utf8mb4';
$dbPort = 4306; // XAMPP custom MySQL port in this project
// Use database "s" for authentication (login/register)
$dbName = 's';

// Expose a shared PDO instance: $pdo
try {
	$dsn = "mysql:host=$dbHost;port=$dbPort;dbname=$dbName;charset=$dbCharset";
	$options = [
		PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
		PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
		PDO::ATTR_EMULATE_PREPARES => false,
	];
	$pdo = new PDO($dsn, $dbUser, $dbPass, $options);

	// Ensure users table exists (id, username unique, email unique, password hash)
	$pdo->exec(
		"CREATE TABLE IF NOT EXISTS `users` (
			`id` INT(11) NOT NULL AUTO_INCREMENT,
			`username` VARCHAR(100) NOT NULL,
			`email` VARCHAR(255) NOT NULL,
			`password_hash` VARCHAR(255) NOT NULL,
			`created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (`id`),
			UNIQUE KEY `uniq_username` (`username`),
			UNIQUE KEY `uniq_email` (`email`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
	);
} catch (PDOException $e) {
	die('Database connection failed: ' . $e->getMessage());
}
?>


