<?php
// Prevent any HTML output and ensure only JSON is returned
error_reporting(0);
ini_set('display_errors', 0);
ob_start();

require_once 'admin_session_check.php';

// Clear any output that might have been generated
ob_clean();
header('Content-Type: application/json');

try {
    $conn = getDbConnection();
    $current_admin = getCurrentAdmin();
    
    // Get last event ID from query parameter
    $last_event_id = intval($_GET['last_event_id'] ?? 0);
    
    // Get all task events for admin overview (not user-specific)
    $stmt = $conn->prepare("
        SELECT 
            id,
            task_id,
            event_type,
            event_data,
            created_at
        FROM task_events 
        WHERE id > ? 
        AND is_consumed = FALSE
        ORDER BY id ASC
        LIMIT 50
    ");
    
    $stmt->bind_param("i", $last_event_id);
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
    
    // Don't mark events as consumed for admin - let them stay for user notifications
    // Admin just reads them for dashboard updates
    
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
