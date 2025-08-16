<?php
session_start();

// Set timezone to Manila consistently
date_default_timezone_set('Asia/Manila');

// Prevent caching of authenticated pages
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// Check if user is logged in via session or remember me token
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    // Try to auto-login with remember me token
    if (checkRememberMeToken()) {
        // User was auto-logged in, continue with admin role check
    } else {
        header("Location: LOGIN.php");
        exit();
    }
}

// Check if user has admin role
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: dash.php"); // Redirect regular users to dashboard
    exit();
}

function getDbConnection() {
    $conn = new mysqli('localhost', 'root', '', 'promanage');
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    return $conn;
}

function getCurrentAdmin() {
    return [
        'id' => $_SESSION['user_id'],
        'name' => $_SESSION['name'],
        'username' => $_SESSION['username'],
        'email' => $_SESSION['email'] ?? null,
        'role' => $_SESSION['role']
    ];
}

/**
 * Check if remember me token is valid and auto-login user
 */
function checkRememberMeToken() {
    if (!isset($_COOKIE['remember_token'])) {
        return false;
    }
    
    $token = $_COOKIE['remember_token'];
    $conn = new mysqli('localhost', 'root', '', 'promanage');
    
    if ($conn->connect_error) {
        return false;
    }
    
    try {
        // Get all valid tokens for verification
        $stmt = $conn->prepare("
            SELECT rt.user_id, rt.token_hash, u.name, u.username, u.email, u.role 
            FROM remember_tokens rt 
            JOIN users u ON rt.user_id = u.id 
            WHERE rt.expires_at > NOW()
        ");
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            if (password_verify($token, $row['token_hash'])) {
                // Valid token found, auto-login user
                $_SESSION['user_id'] = $row['user_id'];
                $_SESSION['name'] = $row['name'];
                $_SESSION['username'] = $row['username'];
                $_SESSION['email'] = $row['email'];
                $_SESSION['role'] = $row['role'] ?? 'user';
                $_SESSION['logged_in'] = true;
                
                // Log the auto-login
                require_once 'login_logger.php';
                logUserLogin($row['user_id'], $conn);
                
                $stmt->close();
                $conn->close();
                return true;
            }
        }
        
        $stmt->close();
        
        // Clean up expired tokens
        $cleanup_stmt = $conn->prepare("DELETE FROM remember_tokens WHERE expires_at <= NOW()");
        $cleanup_stmt->execute();
        $cleanup_stmt->close();
        
    } catch (Exception $e) {
        error_log("Remember me check error: " . $e->getMessage());
    }
    
    $conn->close();
    return false;
}
?>
