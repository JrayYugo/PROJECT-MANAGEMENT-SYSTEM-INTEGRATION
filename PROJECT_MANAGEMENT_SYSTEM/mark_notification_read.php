<?php
require_once 'session_check.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit();
}

try {
    $conn = getDbConnection();
    $current_user = getCurrentUser();
    
    $notification_id = intval($_POST['notification_id'] ?? 0);
    
    if ($notification_id <= 0) {
        throw new Exception('Invalid notification ID');
    }
    
    // Mark notification as read (only if it belongs to the current user)
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $notification_id, $current_user['id']);
    
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            echo json_encode(['success' => true, 'message' => 'Notification marked as read']);
        } else {
            echo json_encode(['success' => false, 'error' => 'Notification not found or already read']);
        }
    } else {
        throw new Exception('Failed to update notification: ' . $stmt->error);
    }
    
    $stmt->close();
    $conn->close();
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
