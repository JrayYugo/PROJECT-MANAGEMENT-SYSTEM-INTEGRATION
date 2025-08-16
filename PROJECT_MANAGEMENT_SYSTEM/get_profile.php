<?php
require_once 'session_check.php';

header('Content-Type: application/json');

$conn = getDbConnection();
$user = getCurrentUser();
$user_id = $user['id'];

try {
    $query = "SELECT name, username, email, first_name, last_name, phone, bio, profile_image FROM users WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($user_data = $result->fetch_assoc()) {
        // Set default values for empty fields
        $profile_data = [
            'name' => $user_data['name'],
            'username' => $user_data['username'],
            'email' => !empty($user_data['email']) ? $user_data['email'] : '',
            'first_name' => !empty($user_data['first_name']) ? $user_data['first_name'] : '',
            'last_name' => !empty($user_data['last_name']) ? $user_data['last_name'] : '',
            'phone' => !empty($user_data['phone']) ? $user_data['phone'] : '',
            'bio' => !empty($user_data['bio']) ? $user_data['bio'] : '',
            'profile_image' => !empty($user_data['profile_image']) ? $user_data['profile_image'] : 'uploads/default-avatar.svg'
        ];
        
        echo json_encode(['success' => true, 'data' => $profile_data]);
    } else {
        echo json_encode(['success' => false, 'message' => 'User not found.']);
    }
    
    $stmt->close();
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
}

$conn->close();
?>
