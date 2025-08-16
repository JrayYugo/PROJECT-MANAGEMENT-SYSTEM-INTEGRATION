<?php
require_once 'session_check.php';

header('Content-Type: application/json');

try {
    $conn = getDbConnection();
    $current_user = getCurrentUser();
    
    // Get all notification statistics for the current user in one query
    $stmt = $conn->prepare("
        SELECT
            COUNT(*) as total_count,
            SUM(CASE WHEN is_read = 0 THEN 1 ELSE 0 END) as unread_count,
            SUM(CASE WHEN is_read = 1 THEN 1 ELSE 0 END) as read_count
        FROM notifications
        WHERE user_id = ?
    ");
    $stmt->bind_param("i", $current_user['id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $data = $result->fetch_assoc();
    $stmt->close();

    $conn->close();

    echo json_encode([
        'success' => true,
        'total_count' => (int)$data['total_count'],
        'unread_count' => (int)$data['unread_count'],
        'read_count' => (int)$data['read_count']
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
