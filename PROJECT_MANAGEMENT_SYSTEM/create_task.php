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

    // Check if current user has first_name and last_name before allowing task creation
    $user_check_stmt = $conn->prepare("SELECT first_name, last_name FROM users WHERE id = ?");
    $user_check_stmt->bind_param("i", $current_user['id']);
    $user_check_stmt->execute();
    $user_result = $user_check_stmt->get_result();
    $current_user_data = $user_result->fetch_assoc();
    $user_check_stmt->close();

    if (empty($current_user_data['first_name']) || empty($current_user_data['last_name'])) {
        throw new Exception('You must complete your profile (first name and last name) before creating tasks. Please update your profile first.');
    }

    // Get and validate input data
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $assigned_to_user_id = intval($_POST['assigned_to_user_id'] ?? 0);
    $due_date = $_POST['due_date'] ?? '';
    $priority = $_POST['priority'] ?? 'medium';
    
    // Validation
    if (empty($title)) {
        throw new Exception('Task title is required');
    }
    
    if (empty($description)) {
        throw new Exception('Task description is required');
    }
    
    if ($assigned_to_user_id <= 0) {
        throw new Exception('Please select a user to assign the task to');
    }
    
    if (empty($due_date)) {
        throw new Exception('Due date is required');
    }

    // Validate due date is not in the past
    $selected_date = new DateTime($due_date);
    $today = new DateTime();
    $today->setTime(0, 0, 0); // Set to start of day for comparison

    if ($selected_date < $today) {
        throw new Exception('Due date cannot be in the past. Please select today or a future date.');
    }

    if (!in_array($priority, ['low', 'medium', 'high'])) {
        $priority = 'medium';
    }
    
    // Verify assigned user exists and is not the current user
    $assigned_user_check_stmt = $conn->prepare("SELECT id, first_name, last_name, name, profile_image FROM users WHERE id = ? AND id != ?");
    $assigned_user_check_stmt->bind_param("ii", $assigned_to_user_id, $current_user['id']);
    $assigned_user_check_stmt->execute();
    $assigned_user_result = $assigned_user_check_stmt->get_result();

    if ($assigned_user_result->num_rows === 0) {
        throw new Exception('Invalid user selected for assignment');
    }

    $assigned_user = $assigned_user_result->fetch_assoc();
    $assigned_user_check_stmt->close();
    
    // Insert task into database
    $stmt = $conn->prepare("INSERT INTO tasks (created_by_user_id, assigned_to_user_id, title, description, priority, due_date, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
    $stmt->bind_param("iissss", $current_user['id'], $assigned_to_user_id, $title, $description, $priority, $due_date);
    
    if ($stmt->execute()) {
        $task_id = $conn->insert_id;
        
        // Create display name for assigned user
        $assigned_user_display = '';
        if (!empty($assigned_user['first_name']) && !empty($assigned_user['last_name'])) {
            $assigned_user_display = trim($assigned_user['first_name'] . ' ' . $assigned_user['last_name']);
        } else {
            $assigned_user_display = $assigned_user['name'];
        }
        
        // Create notification for assigned user
        $creator_display_name = trim($current_user_data['first_name'] . ' ' . $current_user_data['last_name']);
        $notification_title = "New Task Assigned";
        $notification_message = "{$creator_display_name} assigned you a task: \"{$title}\"";

        // Debug: Log notification creation attempt
        error_log("Attempting to create notification for user_id: $assigned_to_user_id, creator: $creator_display_name, task_id: $task_id");

        $notification_stmt = $conn->prepare("INSERT INTO notifications (user_id, type, title, message, related_id, related_type) VALUES (?, 'task_assigned', ?, ?, ?, 'task')");
        $notification_stmt->bind_param("issi", $assigned_to_user_id, $notification_title, $notification_message, $task_id);

        if ($notification_stmt->execute()) {
            $notification_id = $conn->insert_id;
            error_log("Notification created successfully with ID: $notification_id");
        } else {
            // Log notification creation error but don't fail the task creation
            error_log("Failed to create notification: " . $notification_stmt->error);
        }
        $notification_stmt->close();

        // Return success with task data
        echo json_encode([
            'success' => true,
            'task' => [
                'id' => $task_id,
                'title' => $title,
                'description' => $description,
                'priority' => $priority,
                'due_date' => $due_date,
                'assigned_to' => $assigned_user_display,
                'status' => 'pending',
                'progress' => 0
            ]
        ]);
        
    } else {
        throw new Exception('Failed to create task: ' . $stmt->error);
    }
    
    $stmt->close();
    $conn->close();
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
