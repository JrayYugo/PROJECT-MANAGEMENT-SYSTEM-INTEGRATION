<?php
// Prevent any HTML output and ensure only JSON is returned
error_reporting(0);
ini_set('display_errors', 0);
ob_start();

require_once 'session_check.php';

// Clear any output that might have been generated
ob_clean();
header('Content-Type: application/json');

try {
    $conn = getDbConnection();
    $current_user = getCurrentUser();
    
    // Get last event ID from query parameter
    $last_event_id = intval($_GET['last_event_id'] ?? 0);
    
    // Get task events for the current user that are newer than last_event_id
    $stmt = $conn->prepare("
        SELECT 
            id,
            task_id,
            event_type,
            event_data,
            created_at
        FROM task_events 
        WHERE user_id = ? 
        AND id > ? 
        AND is_consumed = FALSE
        ORDER BY id ASC
        LIMIT 50
    ");
    
    $stmt->bind_param("ii", $current_user['id'], $last_event_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $events = [];
    $event_ids = [];
    
    while ($row = $result->fetch_assoc()) {
        $events[] = [
            'id' => intval($row['id']),
            'task_id' => intval($row['task_id']),
            'event_type' => $row['event_type'],
            'event_data' => json_decode($row['event_data'], true),
            'created_at' => $row['created_at']
        ];
        $event_ids[] = intval($row['id']);
    }
    
    $stmt->close();
    
    // Mark events as consumed if we found any
    if (!empty($event_ids)) {
        $placeholders = str_repeat('?,', count($event_ids) - 1) . '?';
        $update_stmt = $conn->prepare("UPDATE task_events SET is_consumed = TRUE WHERE id IN ($placeholders)");
        $update_stmt->bind_param(str_repeat('i', count($event_ids)), ...$event_ids);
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
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'events' => [],
        'count' => 0
    ]);
}

// Ensure clean output
ob_end_flush();
?>
