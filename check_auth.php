<?php
// Authentication Check (Database Only - No Sessions)
require_once 'db_auth_config.php';

function checkAuthentication() {
    global $dbAuth;
    
    // Check for auth token in cookie
    $token = $_COOKIE['auth_token'] ?? null;
    
    if (!$token) {
        return false;
    }
    
    // Validate token in database
    $user = $dbAuth->getUserByToken($token);
    
    if (!$user) {
        // Invalid token, clear cookie
        setcookie('auth_token', '', time() - 3600, '/');
        return false;
    }
    
    return $user;
}

function requireAuth() {
    $user = checkAuthentication();
    
    if (!$user) {
        // Redirect to login if not authenticated
        header('Location: db_login.php');
        exit;
    }
    
    return $user;
}

function logout() {
    global $dbAuth;
    
    $token = $_COOKIE['auth_token'] ?? null;
    
    if ($token) {
        // Remove token from database
        $dbAuth->logoutUser($token);
        
        // Clear cookie
        setcookie('auth_token', '', time() - 3600, '/');
    }
    
    // Redirect to login
    header('Location: db_login.php');
    exit;
}

// Handle logout request
if (isset($_GET['logout'])) {
    logout();
}
?>

