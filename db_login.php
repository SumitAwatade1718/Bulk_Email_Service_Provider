<?php
require_once 'db_auth_config.php';

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailOrUsername = trim($_POST['email_or_username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($emailOrUsername)) {
        $errors[] = 'Email or username is required';
    }
    
    if (empty($password)) {
        $errors[] = 'Password is required';
    }
    
    if (empty($errors)) {
        $result = $dbAuth->loginUser($emailOrUsername, $password);
        
        if ($result['success']) {
            $user = $result['user'];
            $token = $result['token'];
            
            // Store token in cookie (instead of session)
            setcookie('auth_token', $token, time() + (86400 * 7), '/'); // 7 days
            
            // Redirect with localStorage script and token
            echo '<!DOCTYPE html>
            <html>
            <head>
                <meta charset="utf-8">
                <title>Login Successful</title>
                <style>
                    body { 
                        font-family: Arial, sans-serif; 
                        display: flex; 
                        justify-content: center; 
                        align-items: center; 
                        height: 100vh; 
                        margin: 0;
                        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                        color: white;
                    }
                    .success-container {
                        text-align: center;
                        background: rgba(255,255,255,0.1);
                        padding: 40px;
                        border-radius: 20px;
                        backdrop-filter: blur(20px);
                    }
                    .spinner {
                        border: 4px solid rgba(255,255,255,0.3);
                        border-radius: 50%;
                        border-top: 4px solid white;
                        width: 40px;
                        height: 40px;
                        animation: spin 1s linear infinite;
                        margin: 20px auto;
                    }
                    @keyframes spin {
                        0% { transform: rotate(0deg); }
                        100% { transform: rotate(360deg); }
                    }
                    .db-badge {
                        background: #28a745;
                        color: white;
                        padding: 5px 15px;
                        border-radius: 15px;
                        font-size: 12px;
                        margin-bottom: 20px;
                        display: inline-block;
                    }
                </style>
            </head>
            <body>
                <div class="success-container">
                    <div class="db-badge">
                        <i class="fas fa-database"></i> Database Auth
                    </div>
                    <h2>✅ Login Successful!</h2>
                    <p>Welcome back, ' . htmlspecialchars($user['first_name']) . '!</p>
                    <div class="spinner"></div>
                    <p>Redirecting to dashboard...</p>
                    <small>Token stored in database & cookie</small>
                </div>
                <script>
                    try {
                        // Store user data in localStorage
                        localStorage.setItem("loggedInUserEmail", ' . json_encode($user['email']) . ');
                        localStorage.setItem("loggedInUserName", ' . json_encode($user['first_name'] . ' ' . $user['last_name']) . ');
                        localStorage.setItem("loggedInUsername", ' . json_encode($user['username']) . ');
                        localStorage.setItem("authToken", ' . json_encode($token) . ');
                        localStorage.setItem("userId", ' . json_encode($user['id']) . ');
                        
                        // Store auth method
                        localStorage.setItem("authMethod", "database");
                    } catch (e) {
                        console.log("LocalStorage not available");
                    }
                    
                    setTimeout(function() {
                        window.location.href = "main.html";
                    }, 2000);
                </script>
            </body>
            </html>';
            exit;
        } else {
            $errors[] = $result['message'];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="https://cdn-icons-png.flaticon.com/512/281/281769.png" type="image/x-icon">
    <title>Login - Database Auth</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .auth-container {
            max-width: 450px;
            margin: 80px auto;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            backdrop-filter: blur(20px);
            overflow: hidden;
        }
        
        .auth-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 30px;
            text-align: center;
        }
        
        .auth-header h2 {
            margin: 0;
            font-weight: 600;
            font-size: 2rem;
        }
        
        .auth-body {
            padding: 40px;
        }
        
        .form-control {
            border-radius: 12px;
            border: 2px solid #e1e5e9;
            padding: 15px 20px;
            font-size: 16px;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 12px;
            padding: 15px 30px;
            font-weight: 600;
            font-size: 16px;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
        }
        
        .alert {
            border-radius: 12px;
            border: none;
            padding: 15px 20px;
        }
        
        .alert-danger {
            background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
            color: #721c24;
        }
        
        .auth-footer {
            text-align: center;
            padding: 30px;
            background: #f8f9fa;
            border-top: 1px solid #e9ecef;
        }
        
        .db-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: #28a745;
            color: white;
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .auth-features {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
        }
        
        .feature-item {
            display: flex;
            align-items: center;
            margin: 10px 0;
            font-size: 14px;
            color: #6c757d;
        }
        
        .feature-item i {
            margin-right: 10px;
            width: 20px;
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-header">
            <div class="db-badge">
                <i class="fas fa-database"></i> DB Only
            </div>
            <h2><i class="fas fa-sign-in-alt me-2"></i>Welcome Back</h2>
            <p class="mb-0">Database-based authentication</p>
        </div>
        
        <div class="auth-body">
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <div class="auth-features">
                <div class="feature-item">
                    <i class="fas fa-database text-success"></i>
                    <span>Pure database authentication</span>
                </div>
                <div class="feature-item">
                    <i class="fas fa-key text-info"></i>
                    <span>Token-based login state</span>
                </div>
                <div class="feature-item">
                    <i class="fas fa-shield-alt text-warning"></i>
                    <span>No PHP sessions required</span>
                </div>
            </div>
            
            <form method="POST" action="">
                <div class="mb-3">
                    <label for="email_or_username" class="form-label">Email or Username</label>
                    <input type="text" class="form-control" id="email_or_username" name="email_or_username" 
                           value="<?php echo htmlspecialchars($_POST['email_or_username'] ?? ''); ?>" 
                           placeholder="Enter your email or username" required>
                </div>
                
                <div class="mb-4">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="password" name="password" 
                           placeholder="Enter your password" required>
                </div>
                
                <button type="submit" class="btn btn-primary w-100 mb-3">
                    <i class="fas fa-sign-in-alt me-2"></i>Sign In
                </button>
            </form>
            
            <div class="text-center">
                <a href="db_register.php" class="btn btn-outline-primary w-100">
                    <i class="fas fa-user-plus me-2"></i>Create New Account
                </a>
            </div>
        </div>
        
        <div class="auth-footer">
            <p class="mb-0 text-muted">
                <small>&copy; 2025 Database Authentication System</small>
            </p>
        </div>
    </div>
</body>
</html>

