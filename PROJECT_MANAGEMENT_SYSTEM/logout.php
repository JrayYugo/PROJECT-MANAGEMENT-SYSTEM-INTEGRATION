<?php
session_start();
require_once 'login_logger.php';

// Log the logout before clearing session
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    $user_id = $_SESSION['user_id'] ?? null;
    $login_log_id = $_SESSION['login_log_id'] ?? null;

    if ($user_id) {
        logUserLogout($user_id, $login_log_id);

        // Clear remember me tokens from database
        clearRememberMeTokens($user_id);
    }
}

// Clear remember me cookie
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/', '', false, true);
}

// Clear all session variables
$_SESSION = array();

// Delete the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy the session
session_destroy();

// Prevent caching of this page
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

/**
 * Clear all remember me tokens for a user
 */
function clearRememberMeTokens($user_id) {
    $conn = new mysqli('localhost', 'root', '', 'promanage');
    if ($conn->connect_error) {
        error_log("Failed to connect to database for clearing remember tokens: " . $conn->connect_error);
        return false;
    }

    try {
        $stmt = $conn->prepare("DELETE FROM remember_tokens WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);

        if ($stmt->execute()) {
            error_log("Remember me tokens cleared for user_id: $user_id");
        } else {
            error_log("Failed to clear remember me tokens for user_id: $user_id - " . $stmt->error);
        }

        $stmt->close();
    } catch (Exception $e) {
        error_log("Error clearing remember me tokens: " . $e->getMessage());
    }

    $conn->close();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Logging out...</title>
</head>
<body>
    <script>
        // Clear the logged in flag from sessionStorage
        sessionStorage.removeItem('userLoggedIn');

        // Clear browser history to prevent back button access
        if (window.history.replaceState) {
            window.history.replaceState(null, null, window.location.href);
        }

        // Redirect to login page
        window.location.replace("LOGIN.php");
    </script>
</body>
</html>
