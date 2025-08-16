<?php
// Prevent any HTML output and ensure only JSON is returned
error_reporting(0);
ini_set('display_errors', 0);
ob_start();

require_once 'session_check.php';

// Clear any output that might have been generated
ob_clean();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

try {
    $conn = getDbConnection();
    $current_user = getCurrentUser();
    
    $notification_id = intval($_POST['notification_id'] ?? 0);
    
    if ($notification_id <= 0) {
        echo json_encode(['success' => false, 'error' => 'Invalid notification ID']);
        exit;
    }
    
    // Verify the notification belongs to the current user and is read
    $stmt = $conn->prepare("SELECT id, is_read FROM notifications WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $notification_id, $current_user['id']);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        $stmt->close();
        $conn->close();
        echo json_encode(['success' => false, 'error' => 'Notification not found or access denied']);
        exit;
    }

    $notification_data = $result->fetch_assoc();
    $stmt->close();

    // Only allow deletion of read notifications
    if ($notification_data['is_read'] != 1) {
        $conn->close();
        echo json_encode(['success' => false, 'error' => 'Can only delete notifications that have been marked as read']);
        exit;
    }
    
    // Delete the notification
    $stmt = $conn->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $notification_id, $current_user['id']);
    
    if ($stmt->execute()) {
        $affected_rows = $stmt->affected_rows;
        $stmt->close();
        $conn->close();
        
        if ($affected_rows > 0) {
            echo json_encode([
                'success' => true, 
                'message' => 'Notification deleted successfully'
            ]);
        } else {
            echo json_encode(['success' => false, 'error' => 'No notification was deleted']);
        }
    } else {
        $stmt->close();
        $conn->close();
        echo json_encode(['success' => false, 'error' => 'Failed to delete notification']);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

// Ensure clean output
ob_end_flush();
?>
