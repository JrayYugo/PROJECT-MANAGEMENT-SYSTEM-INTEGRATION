<?php
// API endpoint to get fresh timestamp calculations for notifications
error_reporting(0);
ini_set('display_errors', 0);
ob_start();

require_once 'session_check.php';

// Clear any output that might have been generated
ob_clean();
header('Content-Type: application/json');

// Set consistent timezone
$defaultTimezone = date_default_timezone_get();
if (empty($defaultTimezone) || $defaultTimezone === 'UTC') {
    date_default_timezone_set('Asia/Manila'); // Set to Philippines timezone or adjust as needed
}

function getTimeAgo($datetime) {
    try {
        // Use simple and reliable strtotime calculation
        $timestamp = strtotime($datetime);
        $currentTime = time();
        $diff = $currentTime - $timestamp;
        
        // Handle negative differences (future dates or timezone issues)
        if ($diff < 0) {
            return 'just now';
        }
        
        // Return appropriate time string based on difference in seconds
        if ($diff < 60) {
            return 'just now';
        } elseif ($diff < 3600) {
            $minutes = floor($diff / 60);
            return $minutes . ($minutes == 1 ? ' minute ago' : ' minutes ago');
        } elseif ($diff < 86400) {
            $hours = floor($diff / 3600);
            return $hours . ($hours == 1 ? ' hour ago' : ' hours ago');
        } elseif ($diff < 2592000) { // 30 days
            $days = floor($diff / 86400);
            return $days . ($days == 1 ? ' day ago' : ' days ago');
        } elseif ($diff < 31536000) { // 365 days
            $months = floor($diff / 2592000);
            return $months . ($months == 1 ? ' month ago' : ' months ago');
        } else {
            $years = floor($diff / 31536000);
            return $years . ($years == 1 ? ' year ago' : ' years ago');
        }
        
    } catch (Exception $e) {
        return 'just now';
    }
}

try {
    $conn = getDbConnection();
    $current_user = getCurrentUser();
    
    // Get notification IDs to update (optional parameter)
    $notification_ids = isset($_GET['ids']) ? explode(',', $_GET['ids']) : [];
    
    $timestamps = [];
    
    if (empty($notification_ids)) {
        // Get all notifications for the current user
        $stmt = $conn->prepare("
            SELECT id, created_at 
            FROM notifications 
            WHERE user_id = ? 
            ORDER BY created_at DESC
        ");
        $stmt->bind_param("i", $current_user['id']);
    } else {
        // Get specific notifications
        $placeholders = str_repeat('?,', count($notification_ids) - 1) . '?';
        $stmt = $conn->prepare("
            SELECT id, created_at 
            FROM notifications 
            WHERE user_id = ? AND id IN ($placeholders)
        ");
        $params = array_merge([$current_user['id']], $notification_ids);
        $types = str_repeat('i', count($params));
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $timestamps[$row['id']] = [
            'id' => $row['id'],
            'created_at' => $row['created_at'],
            'time_ago' => getTimeAgo($row['created_at']),
            'timestamp' => strtotime($row['created_at']),
            'current_time' => time(),
            'diff_seconds' => time() - strtotime($row['created_at'])
        ];
    }
    
    $stmt->close();
    $conn->close();
    
    echo json_encode([
        'success' => true, 
        'timestamps' => $timestamps,
        'server_time' => date('Y-m-d H:i:s'),
        'server_timezone' => date_default_timezone_get(),
        'server_timestamp' => time()
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

// Ensure clean output
ob_end_flush();
?>
