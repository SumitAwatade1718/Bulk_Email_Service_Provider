<?php
session_start();

// Direct database connection using same settings as sm.php, but database name "s"
$host = 'localhost';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';
$port = 4306;
$dbName = 's';

try {
	// First connect to MySQL server without selecting a database
	$dsn = "mysql:host=$host;port=$port;charset=$charset";
	$options = [
		PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
		PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
		PDO::ATTR_EMULATE_PREPARES => false,
	];

	$pdo = new PDO($dsn, $user, $pass, $options);

	// Create database if it doesn't exist
	$stmt = $pdo->query("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = " . $pdo->quote($dbName));
	if ($stmt->rowCount() === 0) {
		$pdo->exec("CREATE DATABASE `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
	}

	// Now connect to the specific database
	$dsn = "mysql:host=$host;dbname=$dbName;port=$port;charset=$charset";
	$pdo = new PDO($dsn, $user, $pass, $options);

	// Ensure users table exists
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

$login_err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$email_or_username = trim($_POST['email_or_username'] ?? '');
	$password = trim($_POST['password'] ?? '');

	if ($email_or_username === '' || $password === '') {
		$login_err = 'Please fill in both fields.';
	} else {
		// Lookup by email or username
		$sql = 'SELECT id, username, email, password_hash 
				FROM users 
				WHERE email = :email OR username = :username 
				LIMIT 1';
		$stmt = $pdo->prepare($sql);
		$stmt->bindParam(':email', $email_or_username, PDO::PARAM_STR);
		$stmt->bindParam(':username', $email_or_username, PDO::PARAM_STR);
		$stmt->execute();
		$user = $stmt->fetch();

		if ($user && password_verify($password, $user['password_hash'])) {
			// Success: start session and redirect
			$_SESSION['user_id'] = $user['id'];
			$_SESSION['username'] = $user['username'];
			$_SESSION['email'] = $user['email'];

			// Set localStorage email via a lightweight bridge page
			echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Redirecting...</title></head><body>';
			echo '<script>
				try { localStorage.setItem("loggedInUserEmail", ' . json_encode($user['email']) . '); } catch (e) {}
				window.location.href = "main.html";
			</script>';
			echo '</body></html>';
			exit;
		}

		$login_err = 'Invalid credentials.';
	}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="icon" href="https://cdn-icons-png.flaticon.com/512/281/281769.png" type="image/x-icon">
	<title>Login</title>
	<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
	<style>
		body { background-color: #f5f6fa; }
		.wrapper { max-width: 380px; margin: 60px auto; background: #fff; padding: 24px; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
		h2 { margin-bottom: 10px; }
	</style>
</head>
<body>
	<div class="wrapper">
		<h2>Login</h2>
		<p class="text-muted">Sign in with your email or username</p>
		<?php if (!empty($login_err)): ?>
			<div class="alert alert-danger"><?php echo htmlspecialchars($login_err); ?></div>
		<?php endif; ?>
		<form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="post">
			<div class="form-group">
				<label>Email or Username</label>
				<input type="text" name="email_or_username" class="form-control" required>
			</div>
			<div class="form-group">
				<label>Password</label>
				<input type="password" name="password" class="form-control" required>
			</div>
			<div class="form-group d-flex justify-content-between align-items-center">
				<button type="submit" class="btn btn-primary">Login</button>
				<a href="register.php">Create account</a>
			</div>
		</form>
	</div>
</body>
</html>


