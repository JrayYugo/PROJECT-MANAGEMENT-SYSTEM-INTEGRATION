<?php
require_once 'session_check.php';

header('Content-Type: application/json');

try {
    $conn = getDbConnection();
    $current_user = getCurrentUser();
    
    // Get unread notifications count
    $stmt = $conn->prepare("
        SELECT COUNT(*) as unread_count 
        FROM notifications 
        WHERE user_id = ? AND is_read = 0
    ");
    $stmt->bind_param("i", $current_user['id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $notification_data = $result->fetch_assoc();
    $stmt->close();
    
    // Get completed tasks count (Project Last Update)
    // This represents total tasks completed by users that current user assigned
    $stmt = $conn->prepare("
        SELECT COUNT(*) as completed_count 
        FROM tasks 
        WHERE created_by_user_id = ? AND status = 'completed'
    ");
    $stmt->bind_param("i", $current_user['id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $completed_data = $result->fetch_assoc();
    $stmt->close();
    
    // Get clients waiting count
    // Count of unique users who have incomplete tasks assigned by current user
    $stmt = $conn->prepare("
        SELECT COUNT(DISTINCT assigned_to_user_id) as clients_waiting 
        FROM tasks 
        WHERE created_by_user_id = ? 
        AND status != 'completed'
    ");
    $stmt->bind_param("i", $current_user['id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $clients_data = $result->fetch_assoc();
    $stmt->close();
    
    $conn->close();
    
    echo json_encode([
        'success' => true,
        'unread_notifications' => (int)$notification_data['unread_count'],
        'completed_tasks' => (int)$completed_data['completed_count'],
        'clients_waiting' => (int)$clients_data['clients_waiting']
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'unread_notifications' => 0,
        'completed_tasks' => 0,
        'clients_waiting' => 0
    ]);
}
?>
