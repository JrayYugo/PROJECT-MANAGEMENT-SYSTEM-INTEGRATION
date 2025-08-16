<?php
require_once 'session_check.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$conn = getDbConnection();
$user = getCurrentUser();
$user_id = $user['id'];

try {
    // Get current user data to check what fields were previously filled
    $current_query = "SELECT first_name, last_name, email, phone, bio, profile_image FROM users WHERE id = ?";
    $current_stmt = $conn->prepare($current_query);
    $current_stmt->bind_param("i", $user_id);
    $current_stmt->execute();
    $current_result = $current_stmt->get_result();
    $current_user_data = $current_result->fetch_assoc();
    $current_stmt->close();

    // Handle profile photo upload
    $profile_image_path = null;
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/profile_images/';
        
        // Create directory if it doesn't exist
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_extension = strtolower(pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (!in_array($file_extension, $allowed_extensions)) {
            echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPG, JPEG, PNG, and GIF are allowed.']);
            exit();
        }
        
        // Check file size (max 5MB)
        if ($_FILES['profile_image']['size'] > 5 * 1024 * 1024) {
            echo json_encode(['success' => false, 'message' => 'File size too large. Maximum 5MB allowed.']);
            exit();
        }
        
        $new_filename = 'profile_' . $user_id . '_' . time() . '.' . $file_extension;
        $upload_path = $upload_dir . $new_filename;
        
        if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $upload_path)) {
            $profile_image_path = $upload_path;
            
            // Delete old profile image if exists
            $old_image_query = "SELECT profile_image FROM users WHERE id = ?";
            $old_image_stmt = $conn->prepare($old_image_query);
            $old_image_stmt->bind_param("i", $user_id);
            $old_image_stmt->execute();
            $old_image_result = $old_image_stmt->get_result();
            
            if ($old_image_row = $old_image_result->fetch_assoc()) {
                $old_image = $old_image_row['profile_image'];
                if ($old_image && file_exists($old_image) && $old_image !== $upload_path) {
                    unlink($old_image);
                }
            }
            $old_image_stmt->close();
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to upload profile image.']);
            exit();
        }
    }
    
    // Get form data
    $first_name = isset($_POST['first_name']) ? trim($_POST['first_name']) : null;
    $last_name = isset($_POST['last_name']) ? trim($_POST['last_name']) : null;
    $email = isset($_POST['email']) ? trim($_POST['email']) : null;
    $phone = isset($_POST['phone']) ? trim($_POST['phone']) : null;
    $bio = isset($_POST['bio']) ? trim($_POST['bio']) : null;

    // Convert empty strings to null for proper database handling
    if ($first_name === '') $first_name = null;
    if ($last_name === '') $last_name = null;
    if ($email === '') $email = null;
    if ($phone === '') $phone = null;
    if ($bio === '') $bio = null;

    // Validate first name (letters and spaces only)
    if ($first_name && !preg_match('/^[A-Za-z\s]*$/', $first_name)) {
        echo json_encode(['success' => false, 'message' => 'First name can only contain letters and spaces.']);
        exit();
    }

    // Validate last name (letters and spaces only)
    if ($last_name && !preg_match('/^[A-Za-z\s]*$/', $last_name)) {
        echo json_encode(['success' => false, 'message' => 'Last name can only contain letters and spaces.']);
        exit();
    }
    
    // Validate email if provided (not null and not empty)
    if ($email !== null && $email !== '') {
        // Check length first
        if (strlen($email) > 50) {
            echo json_encode(['success' => false, 'message' => 'Email must be 50 characters or less.']);
            exit();
        }

        // Use PHP's built-in email validation
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
            exit();
        }

        // Additional regex pattern for common email formats
        if (!preg_match('/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,4}$/', $email)) {
            echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
            exit();
        }

        // Check for valid domain patterns (no consecutive dots, etc.)
        if (strpos($email, '..') !== false || strpos($email, '.@') !== false || strpos($email, '@.') !== false) {
            echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
            exit();
        }
    }

    // Validate phone (numbers only)
    if ($phone !== null && $phone !== '' && !preg_match('/^[0-9]*$/', $phone)) {
        echo json_encode(['success' => false, 'message' => 'Phone number can only contain numbers.']);
        exit();
    }

    // Validate bio length (max 50 characters)
    if ($bio !== null && $bio !== '' && strlen($bio) > 50) {
        echo json_encode(['success' => false, 'message' => 'Bio must be 50 characters or less.']);
        exit();
    }
    
    // Check if email already exists for another user (only if email is not null/empty)
    if ($email !== null && $email !== '') {
        $email_check_query = "SELECT id FROM users WHERE email = ? AND id != ?";
        $email_check_stmt = $conn->prepare($email_check_query);
        $email_check_stmt->bind_param("si", $email, $user_id);
        $email_check_stmt->execute();
        $email_check_result = $email_check_stmt->get_result();

        if ($email_check_result->num_rows > 0) {
            echo json_encode(['success' => false, 'message' => 'Email already exists for another user.']);
            exit();
        }
        $email_check_stmt->close();
    }

    // Validate that previously filled fields cannot be left empty
    // Once a field has been populated, it cannot be made empty in subsequent updates

    // Check first_name
    if (!empty($current_user_data['first_name']) && ($first_name === null || $first_name === '')) {
        echo json_encode(['success' => false, 'message' => 'First name cannot be left empty once it has been filled.']);
        exit();
    }

    // Check last_name
    if (!empty($current_user_data['last_name']) && ($last_name === null || $last_name === '')) {
        echo json_encode(['success' => false, 'message' => 'Last name cannot be left empty once it has been filled.']);
        exit();
    }

    // Check email
    if (!empty($current_user_data['email']) && ($email === null || $email === '')) {
        echo json_encode(['success' => false, 'message' => 'Email cannot be left empty once it has been filled.']);
        exit();
    }

    // Check phone
    if (!empty($current_user_data['phone']) && ($phone === null || $phone === '')) {
        echo json_encode(['success' => false, 'message' => 'Phone cannot be left empty once it has been filled.']);
        exit();
    }

    // Check bio
    if (!empty($current_user_data['bio']) && ($bio === null || $bio === '')) {
        echo json_encode(['success' => false, 'message' => 'Bio cannot be left empty once it has been filled.']);
        exit();
    }
    
    // Build update query
    $update_fields = [];
    $update_values = [];
    $update_types = "";
    
    if ($first_name !== null) {
        $update_fields[] = "first_name = ?";
        $update_values[] = $first_name;
        $update_types .= "s";
    }
    
    if ($last_name !== null) {
        $update_fields[] = "last_name = ?";
        $update_values[] = $last_name;
        $update_types .= "s";
    }
    
    if ($email !== null) {
        $update_fields[] = "email = ?";
        $update_values[] = $email;
        $update_types .= "s";
    }
    
    if ($phone !== null) {
        $update_fields[] = "phone = ?";
        $update_values[] = $phone;
        $update_types .= "s";
    }
    
    if ($bio !== null) {
        $update_fields[] = "bio = ?";
        $update_values[] = $bio;
        $update_types .= "s";
    }
    
    if ($profile_image_path !== null) {
        $update_fields[] = "profile_image = ?";
        $update_values[] = $profile_image_path;
        $update_types .= "s";
    }
    
    if (empty($update_fields)) {
        echo json_encode(['success' => false, 'message' => 'No data to update.']);
        exit();
    }
    
    // Add user_id to the end
    $update_values[] = $user_id;
    $update_types .= "i";
    
    $update_query = "UPDATE users SET " . implode(", ", $update_fields) . " WHERE id = ?";
    $update_stmt = $conn->prepare($update_query);
    $update_stmt->bind_param($update_types, ...$update_values);
    
    if ($update_stmt->execute()) {
        // Get user data before and after update for event tracking
        $select_query = "SELECT first_name, last_name, email, phone, bio, profile_image FROM users WHERE id = ?";
        $select_stmt = $conn->prepare($select_query);
        $select_stmt->bind_param("i", $user_id);
        $select_stmt->execute();
        $result = $select_stmt->get_result();
        $updated_user = $result->fetch_assoc();
        $select_stmt->close();

        // Check if user became eligible for task assignment and create events
        // We do this manually to ensure reliability regardless of database trigger status
        $was_eligible_before = !empty($current_user_data['first_name']) && !empty($current_user_data['last_name']);
        $is_eligible_now = !empty($updated_user['first_name']) && !empty($updated_user['last_name']);

        // Create user events for real-time updates
        if (!$was_eligible_before && $is_eligible_now) {
            // User became eligible for task assignment
            $event_data = [
                'user_id' => $user_id,
                'display_name' => trim($updated_user['first_name'] . ' ' . $updated_user['last_name']),
                'first_name' => $updated_user['first_name'],
                'last_name' => $updated_user['last_name'],
                'username' => $_SESSION['username'],
                'was_eligible_before' => false
            ];

            $event_stmt = $conn->prepare("INSERT INTO user_events (event_type, event_data, created_at) VALUES (?, ?, NOW())");
            $event_type = 'user_eligible_for_tasks';
            $event_data_json = json_encode($event_data);
            $event_stmt->bind_param("ss", $event_type, $event_data_json);
            $event_stmt->execute();
            $event_stmt->close();
        }

        // Always create a general profile update event for any profile change
        $updated_field_names = [];
        if ($first_name !== null) $updated_field_names[] = 'first_name';
        if ($last_name !== null) $updated_field_names[] = 'last_name';
        if ($email !== null) $updated_field_names[] = 'email';
        if ($phone !== null) $updated_field_names[] = 'phone';
        if ($bio !== null) $updated_field_names[] = 'bio';
        if ($profile_image_path !== null) $updated_field_names[] = 'profile_image';

        $profile_event_data = [
            'user_id' => $user_id,
            'updated_fields' => $updated_field_names,
            'display_name' => !empty($updated_user['first_name']) && !empty($updated_user['last_name'])
                ? trim($updated_user['first_name'] . ' ' . $updated_user['last_name'])
                : null,
            'username' => $_SESSION['username']
        ];

        $profile_event_stmt = $conn->prepare("INSERT INTO user_events (event_type, event_data, created_at) VALUES (?, ?, NOW())");
        $profile_event_type = 'user_profile_updated';
        $profile_event_data_json = json_encode($profile_event_data);
        $profile_event_stmt->bind_param("ss", $profile_event_type, $profile_event_data_json);
        $profile_event_stmt->execute();
        $profile_event_stmt->close();

        echo json_encode([
            'success' => true,
            'message' => 'Profile updated successfully!',
            'data' => $updated_user
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update profile.']);
    }
    
    $update_stmt->close();
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
}

$conn->close();
?>
