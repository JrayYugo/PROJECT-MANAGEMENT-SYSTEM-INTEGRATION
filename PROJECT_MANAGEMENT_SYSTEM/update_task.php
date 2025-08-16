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
    $action = $_POST['action'] ?? '';
    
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
            t.progress,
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
    
    // Only the task creator can modify the task
    if ($task_data['created_by_user_id'] != $current_user['id']) {
        throw new Exception('You do not have permission to modify this task');
    }

    // Track if task will be completed for notification
    $will_be_completed = false;
    $was_already_completed = ($task_data['status'] === 'completed');
    
    switch ($action) {
        case 'mark_done':
            $stmt = $conn->prepare("UPDATE tasks SET status = 'completed', progress = 100, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->bind_param("i", $task_id);
            $will_be_completed = !$was_already_completed; // Only notify if not already completed
            break;

        case 'undo_complete':
            $stmt = $conn->prepare("UPDATE tasks SET status = 'pending', progress = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $previous_progress = max(0, intval($task_data['progress']) - 100); // Reset to previous progress
            $stmt->bind_param("ii", $previous_progress, $task_id);
            break;

        case 'update_progress':
            $progress = intval($_POST['progress'] ?? 0);
            $progress = max(0, min(100, $progress)); // Ensure progress is between 0-100

            $new_status = 'pending';
            if ($progress == 100) {
                $new_status = 'completed';
                $will_be_completed = !$was_already_completed; // Only notify if not already completed
            } elseif ($progress > 0) {
                $new_status = 'in_progress';
            }

            $stmt = $conn->prepare("UPDATE tasks SET progress = ?, status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->bind_param("isi", $progress, $new_status, $task_id);
            break;

        default:
            throw new Exception('Invalid action');
    }
    
    if ($stmt->execute()) {
        // Create completion notification if task was just completed
        if ($will_be_completed && $task_data['assigned_to_user_id'] != $current_user['id']) {
            $creator_display_name = trim($task_data['creator_first_name'] . ' ' . $task_data['creator_last_name']);
            $notification_title = "Task Completed";
            $notification_message = "{$creator_display_name} marked your task as completed: \"{$task_data['title']}\"";

            // Explicitly set is_read to FALSE to ensure notification appears as unread
            $notification_stmt = $conn->prepare("INSERT INTO notifications (user_id, type, title, message, related_id, related_type, is_read) VALUES (?, 'task_completed', ?, ?, ?, 'task', FALSE)");
            $notification_stmt->bind_param("issi", $task_data['assigned_to_user_id'], $notification_title, $notification_message, $task_id);

            if ($notification_stmt->execute()) {
                $notification_id = $conn->insert_id;
                error_log("Task completion notification created as UNREAD for user_id: " . $task_data['assigned_to_user_id'] . ", notification_id: " . $notification_id);
            } else {
                error_log("Failed to create task completion notification: " . $notification_stmt->error);
            }
            $notification_stmt->close();
        }

        echo json_encode(['success' => true, 'message' => 'Task updated successfully']);
    } else {
        throw new Exception('Failed to update task: ' . $stmt->error);
    }

    $stmt->close();
    $conn->close();
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
