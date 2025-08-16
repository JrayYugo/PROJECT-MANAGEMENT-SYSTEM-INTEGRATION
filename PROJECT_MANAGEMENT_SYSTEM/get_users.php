<?php
require_once 'session_check.php';

header('Content-Type: application/json');

try {
    $conn = getDbConnection();
    $current_user = getCurrentUser();
    
    // Get all users except the current user for assignment dropdown
    // Only include users who have both first_name and last_name filled in
    $stmt = $conn->prepare("SELECT id, first_name, last_name, username FROM users WHERE id != ? AND first_name IS NOT NULL AND first_name != '' AND last_name IS NOT NULL AND last_name != '' ORDER BY first_name, last_name");
    $stmt->bind_param("i", $current_user['id']);
    $stmt->execute();
    $result = $stmt->get_result();

    $users = [];
    while ($row = $result->fetch_assoc()) {
        // Create display name using first_name + last_name (both are guaranteed to exist)
        $display_name = trim($row['first_name'] . ' ' . $row['last_name']);

        $users[] = [
            'id' => $row['id'],
            'display_name' => $display_name,
            'username' => $row['username']
        ];
    }
    
    $stmt->close();
    $conn->close();
    
    echo json_encode(['success' => true, 'users' => $users]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
