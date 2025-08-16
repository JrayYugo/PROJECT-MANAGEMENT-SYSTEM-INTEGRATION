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
    
    $task_id = intval($_POST['task_id'] ?? 0);
    
    if ($task_id <= 0) {
        throw new Exception('Invalid task ID');
    }
    
    // Verify task exists and get task details for notification
    $check_stmt = $conn->prepare("
        SELECT
            t.created_by_user_id,
            t.assigned_to_user_id,
            t.title,
            t.status,
            u_creator.first_name as creator_first_name,
            u_creator.last_name as creator_last_name,
            u_assigned.first_name as assigned_first_name,
            u_assigned.last_name as assigned_last_name
        FROM tasks t
        LEFT JOIN users u_creator ON t.created_by_user_id = u_creator.id
        LEFT JOIN users u_assigned ON t.assigned_to_user_id = u_assigned.id
        WHERE t.id = ?
    ");
    $check_stmt->bind_param("i", $task_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();

    if ($check_result->num_rows === 0) {
        throw new Exception('Task not found');
    }

    $task_data = $check_result->fetch_assoc();
    $check_stmt->close();
    
    // Only the task creator can delete the task
    if ($task_data['created_by_user_id'] != $current_user['id']) {
        throw new Exception('You do not have permission to delete this task');
    }

    // Check if we should send cancellation notification
    $should_notify = false;
    if ($task_data['status'] === 'pending' && $task_data['assigned_to_user_id'] != $current_user['id']) {
        // Check if the assigned user hasn't read the original task notification yet
        $notification_check_stmt = $conn->prepare("
            SELECT id FROM notifications
            WHERE user_id = ?
            AND related_id = ?
            AND related_type = 'task'
            AND type = 'task_assigned'
            AND is_read = 0
        ");
        $notification_check_stmt->bind_param("ii", $task_data['assigned_to_user_id'], $task_id);
        $notification_check_stmt->execute();
        $notification_check_result = $notification_check_stmt->get_result();

        if ($notification_check_result->num_rows > 0) {
            $should_notify = true;
        }
        $notification_check_stmt->close();
    }

    // Create cancellation notification before deleting task
    if ($should_notify) {
        $creator_display_name = trim($task_data['creator_first_name'] . ' ' . $task_data['creator_last_name']);
        $notification_title = "Task Cancelled";
        $notification_message = "{$creator_display_name} cancelled the task: \"{$task_data['title']}\"";

        // Explicitly set is_read to FALSE to ensure notification appears as unread
        $notification_stmt = $conn->prepare("INSERT INTO notifications (user_id, type, title, message, related_id, related_type, is_read) VALUES (?, 'task_cancelled', ?, ?, ?, 'task', FALSE)");
        $notification_stmt->bind_param("issi", $task_data['assigned_to_user_id'], $notification_title, $notification_message, $task_id);

        if ($notification_stmt->execute()) {
            $notification_id = $conn->insert_id;
            error_log("Task cancellation notification created as UNREAD for user_id: " . $task_data['assigned_to_user_id'] . ", notification_id: " . $notification_id);
        } else {
            error_log("Failed to create task cancellation notification: " . $notification_stmt->error);
        }
        $notification_stmt->close();
    }

    // Delete the task
    $stmt = $conn->prepare("DELETE FROM tasks WHERE id = ?");
    $stmt->bind_param("i", $task_id);

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Task deleted successfully']);
    } else {
        throw new Exception('Failed to delete task: ' . $stmt->error);
    }

    $stmt->close();
    $conn->close();
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
