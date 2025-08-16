<?php
// Prevent any HTML output and ensure only JSON is returned
error_reporting(0);
ini_set('display_errors', 0);
ob_start();

require_once 'session_check.php';

// Clear any output that might have been generated
ob_clean();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

try {
    $conn = getDbConnection();
    $current_user = getCurrentUser();
    
    $notification_id = intval($_POST['notification_id'] ?? 0);
    $is_read = intval($_POST['is_read'] ?? 0);
    
    if ($notification_id <= 0) {
        echo json_encode(['success' => false, 'error' => 'Invalid notification ID']);
        exit;
    }
    
    // Verify the notification belongs to the current user and get current status with related task info
    $stmt = $conn->prepare("SELECT id, is_read, related_id, related_type, type FROM notifications WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $notification_id, $current_user['id']);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        $stmt->close();
        $conn->close();
        echo json_encode(['success' => false, 'error' => 'Notification not found or access denied']);
        exit;
    }

    $notification_data = $result->fetch_assoc();
    $stmt->close();

    // Prevent unmarking read notifications
    if ($notification_data['is_read'] == 1 && $is_read == 0) {
        $conn->close();
        echo json_encode(['success' => false, 'error' => 'Cannot unmark a read notification']);
        exit;
    }

    // Only allow marking as read (is_read = 1)
    if ($is_read == 0) {
        $conn->close();
        echo json_encode(['success' => false, 'error' => 'Only marking as read is allowed']);
        exit;
    }
    
    // Start transaction for atomic operation
    $conn->begin_transaction();

    try {
        // Update the notification read status
        $stmt = $conn->prepare("UPDATE notifications SET is_read = ? WHERE id = ? AND user_id = ?");
        $stmt->bind_param("iii", $is_read, $notification_id, $current_user['id']);

        if (!$stmt->execute()) {
            throw new Exception('Failed to update notification status');
        }
        $stmt->close();

        // If this is a task assignment notification and it's being marked as read, mark the task as completed
        // Only process task completion for 'task_assigned' notifications, not 'task_completed' notifications
        if ($is_read && $notification_data['related_type'] === 'task' && $notification_data['related_id'] && $notification_data['type'] === 'task_assigned') {
            $task_id = $notification_data['related_id'];

            // Get full task information including creator details and completion info
            $task_stmt = $conn->prepare("
                SELECT
                    t.assigned_to_user_id,
                    t.status,
                    t.title,
                    t.created_by_user_id,
                    t.accepted_at,
                    t.updated_at,
                    t.created_at,
                    assigned_user.first_name as assigned_first_name,
                    assigned_user.last_name as assigned_last_name,
                    assigned_user.name as assigned_name
                FROM tasks t
                LEFT JOIN users assigned_user ON t.assigned_to_user_id = assigned_user.id
                WHERE t.id = ?
            ");
            $task_stmt->bind_param("i", $task_id);
            $task_stmt->execute();
            $task_result = $task_stmt->get_result();

            if ($task_result->num_rows > 0) {
                $task_data = $task_result->fetch_assoc();

                // Check if there's already a task_completed notification for this user from the creator
                // This would indicate the creator already completed the task
                $completion_check_stmt = $conn->prepare("
                    SELECT id FROM notifications
                    WHERE user_id = ?
                    AND related_id = ?
                    AND related_type = 'task'
                    AND type = 'task_completed'
                ");
                $completion_check_stmt->bind_param("ii", $current_user['id'], $task_id);
                $completion_check_stmt->execute();
                $completion_check_result = $completion_check_stmt->get_result();
                $creator_already_completed = ($completion_check_result->num_rows > 0);
                $completion_check_stmt->close();

                // Only update if the current user is the assigned user, task is not already completed,
                // AND the creator hasn't already completed the task (no task_completed notification exists)
                if ($task_data['assigned_to_user_id'] == $current_user['id'] &&
                    $task_data['status'] !== 'completed' &&
                    !$creator_already_completed) {
                    $update_task_stmt = $conn->prepare("UPDATE tasks SET status = 'completed', progress = 100, accepted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                    $update_task_stmt->bind_param("i", $task_id);

                    if (!$update_task_stmt->execute()) {
                        throw new Exception('Failed to update task status');
                    }
                    $update_task_stmt->close();

                    // Create completion notification for the task creator
                    $creator_user_id = $task_data['created_by_user_id'];

                    // Build assigned user display name
                    $assigned_user_display = '';
                    if (!empty($task_data['assigned_first_name']) && !empty($task_data['assigned_last_name'])) {
                        $assigned_user_display = trim($task_data['assigned_first_name'] . ' ' . $task_data['assigned_last_name']);
                    } else {
                        $assigned_user_display = $task_data['assigned_name'];
                    }

                    // Create notification for task creator
                    $completion_title = "Task Completed";
                    $completion_message = "{$assigned_user_display} has completed the task: \"{$task_data['title']}\"";

                    $completion_notification_stmt = $conn->prepare("
                        INSERT INTO notifications (user_id, type, title, message, related_id, related_type)
                        VALUES (?, 'task_completed', ?, ?, ?, 'task')
                    ");
                    $completion_notification_stmt->bind_param("issi", $creator_user_id, $completion_title, $completion_message, $task_id);

                    if (!$completion_notification_stmt->execute()) {
                        // Log error but don't fail the main operation
                        error_log("Failed to create completion notification: " . $completion_notification_stmt->error);
                    }
                    $completion_notification_stmt->close();
                }
            }
            $task_stmt->close();
        }

        // Check if task was actually completed by the assignee (not by creator)
        // Only check for task completion if this was a task assignment notification
        $task_was_completed = false;
        if ($is_read && $notification_data['related_type'] === 'task' && $notification_data['related_id'] && $notification_data['type'] === 'task_assigned') {
            // Check if there's a task_completed notification for this user (indicating creator completed it)
            $completion_check_stmt = $conn->prepare("
                SELECT id FROM notifications
                WHERE user_id = ?
                AND related_id = ?
                AND related_type = 'task'
                AND type = 'task_completed'
            ");
            $completion_check_stmt->bind_param("ii", $current_user['id'], $notification_data['related_id']);
            $completion_check_stmt->execute();
            $completion_check_result = $completion_check_stmt->get_result();
            $creator_already_completed = ($completion_check_result->num_rows > 0);
            $completion_check_stmt->close();

            // Only consider it completed by assignee if no creator completion notification exists
            if (!$creator_already_completed) {
                $check_stmt = $conn->prepare("SELECT status FROM tasks WHERE id = ?");
                $check_stmt->bind_param("i", $notification_data['related_id']);
                $check_stmt->execute();
                $check_result = $check_stmt->get_result();
                if ($check_result->num_rows > 0) {
                    $check_data = $check_result->fetch_assoc();
                    $task_was_completed = ($check_data['status'] === 'completed');
                }
                $check_stmt->close();
            }
        }

        // Commit transaction
        $conn->commit();
        $conn->close();

        echo json_encode([
            'success' => true,
            'message' => $task_was_completed ? 'Notification marked as read, task completed, and creator notified' : 'Notification marked as read',
            'task_updated' => $task_was_completed,
            'creator_notified' => $task_was_completed,
            'notification_type' => $notification_data['type']
        ]);

    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        $conn->close();
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

// Ensure clean output
ob_end_flush();
?>
