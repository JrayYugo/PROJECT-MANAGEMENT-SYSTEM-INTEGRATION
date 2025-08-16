<?php
require_once 'session_check.php';

header('Content-Type: application/json');

try {
    $conn = getDbConnection();
    $current_user = getCurrentUser();
    
    // Get current date and week boundaries
    $today = date('Y-m-d');
    $week_start = date('Y-m-d'); // Start from today
    $week_end = date('Y-m-d', strtotime('next Sunday')); // End of current week
    
    // Query for tasks assigned TO the current user (tasks they need to work on)
    $assigned_to_me_query = "
        SELECT 
            t.id,
            t.title,
            t.description,
            t.priority,
            t.due_date,
            t.status,
            t.progress,
            t.created_at,
            creator.first_name as creator_first_name,
            creator.last_name as creator_last_name,
            creator.name as creator_name,
            creator.username as creator_username,
            'assigned_to_me' as task_type
        FROM tasks t
        JOIN users creator ON t.created_by_user_id = creator.id
        WHERE t.assigned_to_user_id = ?
        AND t.due_date >= ?
        ORDER BY t.due_date ASC, t.created_at DESC
    ";
    
    $all_tasks = [];

    // Get tasks assigned to current user ONLY
    $stmt = $conn->prepare($assigned_to_me_query);
    $stmt->bind_param("is", $current_user['id'], $today);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        // Determine creator display name
        $creator_display = 'Unknown';
        if (!empty($row['creator_first_name']) && !empty($row['creator_last_name'])) {
            $creator_display = $row['creator_first_name'] . ' ' . $row['creator_last_name'];
        } elseif (!empty($row['creator_first_name'])) {
            $creator_display = $row['creator_first_name'];
        } elseif (!empty($row['creator_name'])) {
            $creator_display = $row['creator_name'];
        }

        $is_overdue = (strtotime($row['due_date']) < strtotime($today)) && $row['status'] !== 'completed';

        $all_tasks[] = [
            'id' => $row['id'],
            'title' => $row['title'],
            'description' => $row['description'],
            'priority' => $row['priority'],
            'due_date' => $row['due_date'],
            'status' => $row['status'],
            'progress' => intval($row['progress']),
            'task_type' => $row['task_type'],
            'creator_name' => $creator_display,
            'creator_username' => $row['creator_username'],
            'is_overdue' => $is_overdue,
            'created_at' => $row['created_at']
        ];
    }
    $stmt->close();
    
    // Filter tasks by today and this week
    $today_tasks = [];
    $week_tasks = [];
    
    foreach ($all_tasks as $task) {
        $task_date = $task['due_date'];
        
        // Tasks due today
        if ($task_date === $today) {
            $today_tasks[] = $task;
        }
        
        // Tasks due this week (including today)
        if ($task_date >= $week_start && $task_date <= $week_end) {
            $week_tasks[] = $task;
        }
    }
    
    $conn->close();
    
    echo json_encode([
        'success' => true, 
        'today_tasks' => $today_tasks,
        'week_tasks' => $week_tasks,
        'debug' => [
            'today' => $today,
            'week_start' => $week_start,
            'week_end' => $week_end,
            'total_tasks' => count($all_tasks)
        ]
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
