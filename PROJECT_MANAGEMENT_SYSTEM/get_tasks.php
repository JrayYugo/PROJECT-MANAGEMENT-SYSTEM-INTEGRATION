<?php
require_once 'session_check.php';

header('Content-Type: application/json');

try {
    $conn = getDbConnection();
    $current_user = getCurrentUser();
    
    // Get tasks created by current user that are not yet accepted by assigned users
    $stmt = $conn->prepare("
        SELECT 
            t.id,
            t.title,
            t.description,
            t.priority,
            t.due_date,
            t.status,
            t.progress,
            t.created_at,
            u.first_name,
            u.last_name,
            u.name as user_name,
            u.username
        FROM tasks t
        JOIN users u ON t.assigned_to_user_id = u.id
        WHERE t.created_by_user_id = ?
        ORDER BY t.created_at DESC
    ");
    
    $stmt->bind_param("i", $current_user['id']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $tasks = [];
    while ($row = $result->fetch_assoc()) {
        // Create display name for assigned user
        $assigned_user_display = '';
        if (!empty($row['first_name']) && !empty($row['last_name'])) {
            $assigned_user_display = trim($row['first_name'] . ' ' . $row['last_name']);
        } else {
            $assigned_user_display = $row['user_name'];
        }
        
        // Determine if task is overdue
        $is_overdue = false;
        if ($row['status'] !== 'completed' && !empty($row['due_date'])) {
            $due_date = new DateTime($row['due_date']);
            $today = new DateTime();
            $today->setTime(0, 0, 0);
            $is_overdue = $due_date < $today;
        }
        
        $tasks[] = [
            'id' => $row['id'],
            'title' => $row['title'],
            'description' => $row['description'],
            'priority' => $row['priority'],
            'due_date' => $row['due_date'],
            'status' => $row['status'],
            'progress' => intval($row['progress']),
            'assigned_to' => $assigned_user_display,
            'assigned_username' => $row['username'],
            'is_overdue' => $is_overdue,
            'created_at' => $row['created_at']
        ];
    }
    
    $stmt->close();
    $conn->close();
    
    echo json_encode(['success' => true, 'tasks' => $tasks]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
