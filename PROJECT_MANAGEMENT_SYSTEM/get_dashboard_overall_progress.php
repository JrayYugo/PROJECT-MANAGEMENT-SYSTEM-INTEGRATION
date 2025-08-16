<?php
require_once 'session_check.php';

header('Content-Type: application/json');

try {
    $conn = getDbConnection();
    $current_user = getCurrentUser();
    $today = date('Y-m-d');
    
    // Get overall statistics for tasks created by current user
    $stmt = $conn->prepare("
        SELECT 
            COUNT(*) as total_tasks,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_tasks,
            SUM(CASE WHEN due_date < ? AND status != 'completed' THEN 1 ELSE 0 END) as overdue_tasks,
            SUM(CASE WHEN status != 'completed' AND due_date >= ? THEN 1 ELSE 0 END) as pending_tasks,
            AVG(CASE WHEN status = 'completed' THEN 100 ELSE progress END) as avg_progress
        FROM tasks 
        WHERE created_by_user_id = ?
    ");
    
    $stmt->bind_param("ssi", $today, $today, $current_user['id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats = $result->fetch_assoc();
    $stmt->close();
    
    // Calculate completion percentage
    $total_tasks = intval($stats['total_tasks']);
    $completed_tasks = intval($stats['completed_tasks']);
    $overdue_tasks = intval($stats['overdue_tasks']);
    $pending_tasks = intval($stats['pending_tasks']);
    
    // Calculate overall completion percentage
    $completion_percentage = 0;
    if ($total_tasks > 0) {
        $completion_percentage = round(($completed_tasks / $total_tasks) * 100);
    }
    
    // Alternative calculation using average progress
    $avg_progress = floatval($stats['avg_progress'] ?? 0);
    $progress_percentage = round($avg_progress);
    
    // Use the higher of the two calculations for a more optimistic view
    $overall_percentage = max($completion_percentage, $progress_percentage);
    
    // Get recent activity (tasks updated in last 7 days)
    $stmt = $conn->prepare("
        SELECT COUNT(*) as recent_activity
        FROM tasks 
        WHERE created_by_user_id = ? 
        AND updated_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    ");
    $stmt->bind_param("i", $current_user['id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $activity_data = $result->fetch_assoc();
    $stmt->close();
    
    $recent_activity = intval($activity_data['recent_activity']);
    
    // Get current time for "TIME IN" display
    $current_time = date('M j, Y — g:i A');
    
    $conn->close();
    
    echo json_encode([
        'success' => true,
        'overall_progress' => [
            'completion_percentage' => $overall_percentage,
            'total_tasks' => $total_tasks,
            'completed_tasks' => $completed_tasks,
            'overdue_tasks' => $overdue_tasks,
            'pending_tasks' => $pending_tasks,
            'recent_activity' => $recent_activity,
            'current_time' => $current_time
        ]
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'overall_progress' => [
            'completion_percentage' => 0,
            'total_tasks' => 0,
            'completed_tasks' => 0,
            'overdue_tasks' => 0,
            'pending_tasks' => 0,
            'recent_activity' => 0,
            'current_time' => date('M j, Y — g:i A')
        ]
    ]);
}
?>
