<?php
require_once 'session_check.php';

header('Content-Type: application/json');

try {
    $conn = getDbConnection();
    $current_user = getCurrentUser();
    
    $last_event_id = intval($_GET['last_event_id'] ?? 0);
    
    // Get new notification events for this user
    $stmt = $conn->prepare("
        SELECT 
            id,
            event_type,
            notification_id,
            event_data,
            created_at
        FROM notification_events 
        WHERE user_id = ? AND id > ? AND is_consumed = 0
        ORDER BY id ASC
        LIMIT 50
    ");
    $stmt->bind_param("ii", $current_user['id'], $last_event_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $events = [];
    $event_ids_to_mark = [];
    
    while ($row = $result->fetch_assoc()) {
        $events[] = [
            'id' => (int)$row['id'],
            'event_type' => $row['event_type'],
            'notification_id' => $row['notification_id'],
            'event_data' => $row['event_data'],
            'created_at' => $row['created_at']
        ];
        $event_ids_to_mark[] = (int)$row['id'];
    }
    $stmt->close();
    
    // Mark these events as consumed
    if (!empty($event_ids_to_mark)) {
        $placeholders = str_repeat('?,', count($event_ids_to_mark) - 1) . '?';
        $update_stmt = $conn->prepare("UPDATE notification_events SET is_consumed = 1 WHERE id IN ($placeholders)");
        $update_stmt->bind_param(str_repeat('i', count($event_ids_to_mark)), ...$event_ids_to_mark);
        $update_stmt->execute();
        $update_stmt->close();
    }
    
    $conn->close();
    
    echo json_encode([
        'success' => true,
        'events' => $events,
        'count' => count($events)
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
