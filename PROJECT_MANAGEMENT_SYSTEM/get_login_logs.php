<?php
require_once 'session_check.php';
require_once 'login_logger.php';

header('Content-Type: application/json');

try {
    $current_user = getCurrentUser();
    $limit = intval($_GET['limit'] ?? 10);
    $limit = min(max($limit, 1), 50); // Ensure limit is between 1 and 50
    
    // Get recent login logs for current user
    $logs = getRecentLoginLogs($current_user['id'], $limit);
    
    // Format the logs for display
    $formatted_logs = [];
    foreach ($logs as $log) {
        $login_time = new DateTime($log['login_time']);
        $logout_time = $log['logout_time'] ? new DateTime($log['logout_time']) : null;
        
        // Calculate session duration display
        $duration_display = 'Active';
        if ($log['session_duration']) {
            $duration_display = formatSessionDuration($log['session_duration']);
        } elseif ($logout_time) {
            $duration_display = 'Completed';
        }
        
        // Format login time for display
        $login_display = $login_time->format('M j, Y — g:i A');
        $login_relative = getRelativeTime($login_time);
        
        $formatted_logs[] = [
            'id' => $log['id'],
            'login_time' => $log['login_time'],
            'login_display' => $login_display,
            'login_relative' => $login_relative,
            'logout_time' => $log['logout_time'],
            'ip_address' => $log['ip_address'],
            'browser_info' => $log['browser_info'],
            'device_type' => ucfirst($log['device_type']),
            'session_status' => $log['session_status'],
            'session_duration' => $log['session_duration'],
            'duration_display' => $duration_display
        ];
    }
    
    // Get summary statistics
    $conn = getDbConnection();
    
    // Total logins
    $stmt = $conn->prepare("SELECT COUNT(*) as total_logins FROM login_logs WHERE user_id = ?");
    $stmt->bind_param("i", $current_user['id']);
    $stmt->execute();
    $total_result = $stmt->get_result();
    $total_logins = $total_result->fetch_assoc()['total_logins'];
    $stmt->close();
    
    // Logins today
    $stmt = $conn->prepare("SELECT COUNT(*) as today_logins FROM login_logs WHERE user_id = ? AND DATE(login_time) = CURDATE()");
    $stmt->bind_param("i", $current_user['id']);
    $stmt->execute();
    $today_result = $stmt->get_result();
    $today_logins = $today_result->fetch_assoc()['today_logins'];
    $stmt->close();
    
    // Logins this week
    $stmt = $conn->prepare("SELECT COUNT(*) as week_logins FROM login_logs WHERE user_id = ? AND login_time >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
    $stmt->bind_param("i", $current_user['id']);
    $stmt->execute();
    $week_result = $stmt->get_result();
    $week_logins = $week_result->fetch_assoc()['week_logins'];
    $stmt->close();
    
    // Current session info (most recent login without logout)
    $stmt = $conn->prepare("SELECT login_time, ip_address, browser_info, device_type FROM login_logs WHERE user_id = ? AND logout_time IS NULL ORDER BY login_time DESC LIMIT 1");
    $stmt->bind_param("i", $current_user['id']);
    $stmt->execute();
    $current_result = $stmt->get_result();
    $current_session = $current_result->fetch_assoc();
    $stmt->close();
    
    $conn->close();
    
    // Format current session
    $current_session_display = null;
    if ($current_session) {
        $current_login = new DateTime($current_session['login_time']);
        $current_session_display = [
            'login_time' => $current_login->format('M j, Y — g:i A'),
            'login_relative' => getRelativeTime($current_login),
            'ip_address' => $current_session['ip_address'],
            'browser_info' => $current_session['browser_info'],
            'device_type' => ucfirst($current_session['device_type'])
        ];
    }
    
    echo json_encode([
        'success' => true,
        'logs' => $formatted_logs,
        'statistics' => [
            'total_logins' => intval($total_logins),
            'today_logins' => intval($today_logins),
            'week_logins' => intval($week_logins)
        ],
        'current_session' => $current_session_display,
        'count' => count($formatted_logs)
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'logs' => [],
        'statistics' => [
            'total_logins' => 0,
            'today_logins' => 0,
            'week_logins' => 0
        ],
        'current_session' => null,
        'count' => 0
    ]);
}

function formatSessionDuration($seconds) {
    if ($seconds < 60) {
        return $seconds . 's';
    } elseif ($seconds < 3600) {
        return floor($seconds / 60) . 'm';
    } else {
        $hours = floor($seconds / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        return $hours . 'h' . ($minutes > 0 ? ' ' . $minutes . 'm' : '');
    }
}

function getRelativeTime($datetime) {
    $now = new DateTime();
    $diff = $now->diff($datetime);
    
    if ($diff->days > 0) {
        return $diff->days . ' day' . ($diff->days > 1 ? 's' : '') . ' ago';
    } elseif ($diff->h > 0) {
        return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
    } elseif ($diff->i > 0) {
        return $diff->i . ' minute' . ($diff->i > 1 ? 's' : '') . ' ago';
    } else {
        return 'Just now';
    }
}
?>
