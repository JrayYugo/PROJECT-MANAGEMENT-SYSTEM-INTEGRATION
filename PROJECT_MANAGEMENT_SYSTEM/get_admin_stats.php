<?php
require_once 'admin_session_check.php';

header('Content-Type: application/json');

try {
    $conn = getDbConnection();
    $current_admin = getCurrentAdmin();
    
    // Get total users count
    $users_stmt = $conn->prepare("SELECT COUNT(*) as total_users FROM users WHERE role = 'user'");
    $users_stmt->execute();
    $users_result = $users_stmt->get_result();
    $total_users = $users_result->fetch_assoc()['total_users'];
    $users_stmt->close();
    
    // Get total tasks count
    $tasks_stmt = $conn->prepare("SELECT COUNT(*) as total_tasks FROM tasks");
    $tasks_stmt->execute();
    $tasks_result = $tasks_stmt->get_result();
    $total_tasks = $tasks_result->fetch_assoc()['total_tasks'];
    $tasks_stmt->close();
    
    // Get completed tasks count
    $completed_stmt = $conn->prepare("SELECT COUNT(*) as completed_tasks FROM tasks WHERE status = 'completed'");
    $completed_stmt->execute();
    $completed_result = $completed_stmt->get_result();
    $completed_tasks = $completed_result->fetch_assoc()['completed_tasks'];
    $completed_stmt->close();
    
    // Get overdue tasks count
    $overdue_stmt = $conn->prepare("SELECT COUNT(*) as overdue_tasks FROM tasks WHERE due_date < NOW() AND status != 'completed'");
    $overdue_stmt->execute();
    $overdue_result = $overdue_stmt->get_result();
    $overdue_tasks = $overdue_result->fetch_assoc()['overdue_tasks'];
    $overdue_stmt->close();
    
    // Get pending tasks count
    $pending_tasks = $total_tasks - $completed_tasks;
    
    $conn->close();
    
    echo json_encode([
        'success' => true,
        'stats' => [
            'total_users' => $total_users,
            'total_tasks' => $total_tasks,
            'completed_tasks' => $completed_tasks,
            'pending_tasks' => $pending_tasks,
            'overdue_tasks' => $overdue_tasks
        ]
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
