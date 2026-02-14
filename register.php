<?php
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

// Define variables and initialize with empty values
$username = $email = $password = '';
$username_err = $email_err = $password_err = '';

// Process form data when form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
	// Validate username
	if (empty(trim($_POST['username']))) {
		$username_err = 'Please enter a username.';
	} else {
		// Check if username exists in the users table
		$sql = 'SELECT id FROM users WHERE username = :username';
		$stmt = $pdo->prepare($sql);
		$stmt->bindParam(':username', $param_username, PDO::PARAM_STR);
		$param_username = trim($_POST['username']);

		if ($stmt->execute()) {
			if ($stmt->rowCount() == 1) {
				$username_err = 'This username is already taken.';
			} else {
				$username = trim($_POST['username']);
			}
		} else {
			echo 'Oops! Something went wrong. Please try again later.';
		}
		unset($stmt); // Close statement
	}

	// Validate email
	if (empty(trim($_POST['email']))) {
		$email_err = 'Please enter an email address.';
	} else {
		// Check if email exists in the users table
		$sql = 'SELECT id FROM users WHERE email = :email';
		$stmt = $pdo->prepare($sql);
		$stmt->bindParam(':email', $param_email, PDO::PARAM_STR);
		$param_email = trim($_POST['email']);

		if ($stmt->execute()) {
			if ($stmt->rowCount() == 1) {
				$email_err = 'This email is already registered.';
			} else {
				$email = trim($_POST['email']);
			}
		} else {
			echo 'Oops! Something went wrong. Please try again later.';
		}
		unset($stmt); // Close statement
	}

	// Validate password
	if (empty(trim($_POST['password']))) {
		$password_err = 'Please enter a password.';
	} elseif (strlen(trim($_POST['password'])) < 6) {
		$password_err = 'Password must have at least 6 characters.';
	} else {
		$password = trim($_POST['password']);
	}

	// Check input errors before inserting into database
	if (empty($username_err) && empty($email_err) && empty($password_err)) {
		try {
			// Insert into users table with password_hash column
			$sql = 'INSERT INTO users (username, email, password_hash) VALUES (:username, :email, :password_hash)';
			$stmt = $pdo->prepare($sql);

			// Bind variables to the prepared statement as parameters
			$stmt->bindParam(':username', $param_username, PDO::PARAM_STR);
			$stmt->bindParam(':email', $param_email, PDO::PARAM_STR);
			$stmt->bindParam(':password_hash', $param_password_hash, PDO::PARAM_STR);

			// Set parameters
			$param_username = $username;
			$param_email = $email;
			$param_password_hash = password_hash($password, PASSWORD_DEFAULT);

			// Attempt to execute the prepared statement
			$stmt->execute();

			// Redirect to login page upon success
			header('location: login.php');
			exit;
		} catch (PDOException $e) {
			// Show clear DB error so you can see why insert failed (e.g. duplicate email)
			echo 'Database insert error: ' . htmlspecialchars($e->getMessage());
		}
		unset($stmt); // Close statement
	}
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Sign Up</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        body { font: 14px sans-serif; }
        .wrapper { width: 360px; padding: 20px; margin: auto; }
    </style>
</head>
<body>
    <div class="wrapper">
        <h2>Sign Up</h2>
        <p>Please fill this form to create an account.</p>
        <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="post">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" class="form-control <?php echo !empty($username_err) ? 'is-invalid' : ''; ?>" value="<?php echo $username; ?>">
                <span class="invalid-feedback"><?php echo $username_err; ?></span>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" class="form-control <?php echo !empty($email_err) ? 'is-invalid' : ''; ?>" value="<?php echo $email; ?>">
                <span class="invalid-feedback"><?php echo $email_err; ?></span>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" class="form-control <?php echo !empty($password_err) ? 'is-invalid' : ''; ?>" value="<?php echo $password; ?>">
                <span class="invalid-feedback"><?php echo $password_err; ?></span>
            </div>
            <div class="form-group">
                <input type="submit" class="btn btn-primary" value="Submit">
                <input type="reset" class="btn btn-secondary ml-2" value="Reset">
            </div>
            <p>Already have an account? <a href="login.php">Login here</a>.</p>
        </form>
    </div>
</body>
</html>