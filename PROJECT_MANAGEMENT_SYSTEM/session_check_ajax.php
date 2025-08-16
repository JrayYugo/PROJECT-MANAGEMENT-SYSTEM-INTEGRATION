<?php
// AJAX Session Check for ProManage
// Returns JSON response about current session status

// Prevent any HTML output and ensure only JSON is returned
error_reporting(0);
ini_set('display_errors', 0);
ob_start();

session_start();

// Clear any output that might have been generated
ob_clean();
header('Content-Type: application/json');

// Set timezone to Manila consistently
date_default_timezone_set('Asia/Manila');

try {
    // Check if user is logged in
    $logged_in = isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;

    if (!$logged_in) {
        // Try to auto-login with remember me token
        $logged_in = checkRememberMeToken();
    }

    if ($logged_in) {
        // Additional validation - check if session data is complete
        $valid_session = isset($_SESSION['user_id']) &&
                        isset($_SESSION['username']) &&
                        isset($_SESSION['role']);

        if (!$valid_session) {
            $logged_in = false;
        }
    }
    
    echo json_encode([
        'success' => true,
        'logged_in' => $logged_in,
        'user_id' => $logged_in ? $_SESSION['user_id'] : null,
        'username' => $logged_in ? $_SESSION['username'] : null,
        'role' => $logged_in ? $_SESSION['role'] : null,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'logged_in' => false,
        'error' => 'Session check failed',
        'timestamp' => date('Y-m-d H:i:s')
    ]);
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

// Ensure clean output
ob_end_flush();
?>
