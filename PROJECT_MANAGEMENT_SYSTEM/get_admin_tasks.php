<?php
require_once 'admin_session_check.php';

header('Content-Type: application/json');

try {
    $conn = getDbConnection();
    $current_admin = getCurrentAdmin();
    
    // Get all tasks with user information for admin overview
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
            assigned_user.first_name as assigned_first_name,
            assigned_user.last_name as assigned_last_name,
            assigned_user.username as assigned_username,
            creator_user.first_name as creator_first_name,
            creator_user.last_name as creator_last_name,
            creator_user.username as creator_username
        FROM tasks t
        LEFT JOIN users assigned_user ON t.assigned_to_user_id = assigned_user.id
        LEFT JOIN users creator_user ON t.created_by_user_id = creator_user.id
        ORDER BY t.created_at DESC
    ");
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    $tasks = [];
    while ($row = $result->fetch_assoc()) {
        // Determine task status based on due date and current status
        $task_status = $row['status'];
        if ($task_status !== 'completed' && $row['due_date'] && strtotime($row['due_date']) < time()) {
            $task_status = 'overdue';
        } elseif ($task_status !== 'completed') {
            $task_status = 'pending';
        }
        
        // Format assigned user name
        $assigned_name = 'Unassigned';
        if ($row['assigned_first_name'] && $row['assigned_last_name']) {
            $assigned_name = trim($row['assigned_first_name'] . ' ' . $row['assigned_last_name']);
        } elseif ($row['assigned_username']) {
            $assigned_name = $row['assigned_username'];
        }
        
        // Format creator name
        $creator_name = 'Unknown';
        if ($row['creator_first_name'] && $row['creator_last_name']) {
            $creator_name = trim($row['creator_first_name'] . ' ' . $row['creator_last_name']);
        } elseif ($row['creator_username']) {
            $creator_name = $row['creator_username'];
        }
        
        $tasks[] = [
            'id' => $row['id'],
            'title' => $row['title'],
            'description' => $row['description'],
            'priority' => $row['priority'],
            'due_date' => $row['due_date'],
            'status' => $task_status,
            'progress' => $row['progress'] ?? 0,
            'created_at' => $row['created_at'],
            'updated_at' => $row['updated_at'],
            'assigned_to' => $assigned_name,
            'assigned_username' => $row['assigned_username'],
            'created_by' => $creator_name,
            'creator_username' => $row['creator_username']
        ];
    }
    
    $stmt->close();
    $conn->close();
    
    echo json_encode(['success' => true, 'tasks' => $tasks]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
