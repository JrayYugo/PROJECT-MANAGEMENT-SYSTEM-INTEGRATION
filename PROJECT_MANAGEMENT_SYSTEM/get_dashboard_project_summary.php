<?php
require_once 'session_check.php';

header('Content-Type: application/json');

try {
    $conn = getDbConnection();
    $current_user = getCurrentUser();
    
    // Get all tasks created by current user (where they are the owner)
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
            t.updated_at,
            assigned.first_name as assigned_first_name,
            assigned.last_name as assigned_last_name,
            assigned.name as assigned_name,
            assigned.username as assigned_username
        FROM tasks t
        JOIN users assigned ON t.assigned_to_user_id = assigned.id
        WHERE t.created_by_user_id = ?
        ORDER BY t.created_at DESC
        LIMIT 10
    ");
    
    $stmt->bind_param("i", $current_user['id']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $tasks = [];
    $today = date('Y-m-d');
    
    while ($row = $result->fetch_assoc()) {
        // Determine assigned user display name
        $assigned_user_display = 'Unknown';
        if (!empty($row['assigned_first_name']) && !empty($row['assigned_last_name'])) {
            $assigned_user_display = $row['assigned_first_name'] . ' ' . $row['assigned_last_name'];
        } elseif (!empty($row['assigned_first_name'])) {
            $assigned_user_display = $row['assigned_first_name'];
        } elseif (!empty($row['assigned_name'])) {
            $assigned_user_display = $row['assigned_name'];
        }
        
        // Check if task is overdue
        $is_overdue = (strtotime($row['due_date']) < strtotime($today)) && $row['status'] !== 'completed';
        
        // Determine status for display
        $display_status = 'pending';
        if ($row['status'] === 'completed') {
            $display_status = 'completed';
        } elseif ($is_overdue) {
            $display_status = 'overdue';
        } else {
            $display_status = 'pending';
        }
        
        $tasks[] = [
            'id' => $row['id'],
            'title' => $row['title'],
            'description' => $row['description'],
            'priority' => $row['priority'],
            'due_date' => $row['due_date'],
            'status' => $row['status'],
            'display_status' => $display_status,
            'progress' => intval($row['progress']),
            'assigned_to' => $assigned_user_display,
            'assigned_username' => $row['assigned_username'],
            'is_overdue' => $is_overdue,
            'created_at' => $row['created_at'],
            'updated_at' => $row['updated_at']
        ];
    }
    
    $stmt->close();
    $conn->close();
    
    echo json_encode([
        'success' => true,
        'tasks' => $tasks,
        'total_count' => count($tasks)
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'tasks' => [],
        'total_count' => 0
    ]);
}
?>
