<?php
require_once 'session_check.php';

header('Content-Type: application/json');

try {
    $conn = getDbConnection();
    $current_user = getCurrentUser();
    
    // Check if current user has first_name and last_name
    $stmt = $conn->prepare("SELECT first_name, last_name FROM users WHERE id = ?");
    $stmt->bind_param("i", $current_user['id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $user_data = $result->fetch_assoc();
    $stmt->close();
    $conn->close();
    
    $has_complete_profile = !empty($user_data['first_name']) && !empty($user_data['last_name']);
    
    echo json_encode([
        'success' => true, 
        'has_complete_profile' => $has_complete_profile,
        'first_name' => $user_data['first_name'] ?? '',
        'last_name' => $user_data['last_name'] ?? ''
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
