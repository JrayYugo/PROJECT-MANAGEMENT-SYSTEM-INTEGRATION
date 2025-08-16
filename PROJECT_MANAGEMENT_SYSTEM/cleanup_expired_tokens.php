<?php
/**
 * Cleanup script for expired remember me tokens
 * This script can be run periodically to clean up expired tokens
 * Can be called via cron job or manually
 */

// Set timezone to Manila consistently
date_default_timezone_set('Asia/Manila');

function cleanupExpiredTokens() {
    $conn = new mysqli('localhost', 'root', '', 'promanage');
    
    if ($conn->connect_error) {
        error_log("Cleanup script connection failed: " . $conn->connect_error);
        return false;
    }
    
    try {
        // Delete expired tokens
        $stmt = $conn->prepare("DELETE FROM remember_tokens WHERE expires_at <= NOW()");
        
        if ($stmt->execute()) {
            $deleted_count = $conn->affected_rows;
            error_log("Cleanup: Deleted $deleted_count expired remember me tokens");
            echo "Cleanup completed: Deleted $deleted_count expired tokens\n";
        } else {
            error_log("Cleanup failed: " . $stmt->error);
            echo "Cleanup failed: " . $stmt->error . "\n";
        }
        
        $stmt->close();
        
        // Also clean up tokens older than 60 days (safety measure)
        $stmt2 = $conn->prepare("DELETE FROM remember_tokens WHERE created_at < DATE_SUB(NOW(), INTERVAL 60 DAY)");
        
        if ($stmt2->execute()) {
            $deleted_count2 = $conn->affected_rows;
            error_log("Cleanup: Deleted $deleted_count2 old remember me tokens (60+ days)");
            echo "Cleanup completed: Deleted $deleted_count2 old tokens (60+ days)\n";
        }
        
        $stmt2->close();
        
    } catch (Exception $e) {
        error_log("Cleanup error: " . $e->getMessage());
        echo "Cleanup error: " . $e->getMessage() . "\n";
    }
    
    $conn->close();
    return true;
}

// Run cleanup if called directly
if (php_sapi_name() === 'cli' || basename($_SERVER['PHP_SELF']) === 'cleanup_expired_tokens.php') {
    cleanupExpiredTokens();
}
?>
