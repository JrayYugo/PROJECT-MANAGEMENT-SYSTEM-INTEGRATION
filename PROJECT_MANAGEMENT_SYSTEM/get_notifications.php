<?php
// Prevent any HTML output and ensure only JSON is returned
error_reporting(0);
ini_set('display_errors', 0);
ob_start();

require_once 'session_check.php';

// Clear any output that might have been generated
ob_clean();
header('Content-Type: application/json');

try {
    $conn = getDbConnection();
    $current_user = getCurrentUser();
    
    // Get notifications for the current user with creator information
    $stmt = $conn->prepare("
        SELECT
            n.id,
            n.type,
            n.title,
            n.message,
            n.related_id,
            n.related_type,
            n.is_read,
            n.created_at,
            t.created_by_user_id,
            u.first_name as creator_first_name,
            u.last_name as creator_last_name,
            u.name as creator_name,
            u.profile_image as creator_profile_image,
            u.username as creator_username
        FROM notifications n
        LEFT JOIN tasks t ON n.related_id = t.id AND n.related_type = 'task'
        LEFT JOIN users u ON t.created_by_user_id = u.id
        WHERE n.user_id = ?
        ORDER BY n.created_at DESC
    ");
    $stmt->bind_param("i", $current_user['id']);
    $stmt->execute();
    $result = $stmt->get_result();

    $notifications = [];
    while ($row = $result->fetch_assoc()) {
        // Determine creator display name and profile image
        $creator_display_name = 'Unknown User';
        $creator_profile_image = null;

        // Build creator display name with fallbacks
        if ($row['creator_first_name'] && $row['creator_last_name']) {
            $creator_display_name = trim($row['creator_first_name'] . ' ' . $row['creator_last_name']);
        } elseif ($row['creator_name']) {
            $creator_display_name = $row['creator_name'];
        } elseif ($row['creator_username']) {
            $creator_display_name = '@' . $row['creator_username'];
        }

        // Handle profile image with proper validation
        if (!empty($row['creator_profile_image']) && trim($row['creator_profile_image']) !== '') {
            $creator_profile_image = trim($row['creator_profile_image']);
        }

        $notifications[] = [
            'id' => $row['id'],
            'type' => $row['type'],
            'title' => $row['title'],
            'message' => $row['message'],
            'related_id' => $row['related_id'],
            'related_type' => $row['related_type'],
            'is_read' => (bool)$row['is_read'],
            'created_at' => $row['created_at'],
            'creator_display_name' => $creator_display_name,
            'creator_profile_image' => $creator_profile_image,
            'creator_user_id' => $row['created_by_user_id'],
            'time_ago' => getTimeAgo($row['created_at'])
        ];
    }
    
    $stmt->close();
    $conn->close();
    
    echo json_encode(['success' => true, 'notifications' => $notifications]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

// Ensure clean output
ob_end_flush();

function getTimeAgo($datetime) {
    // Force set timezone to Manila for consistent calculations
    date_default_timezone_set('Asia/Manila');

    try {
        // Use simple and reliable strtotime calculation
        $timestamp = strtotime($datetime);
        $currentTime = time();
        $diff = $currentTime - $timestamp;

        // Debug: Log the calculation for troubleshooting
        error_log("getTimeAgo Debug - Input: $datetime, Timestamp: $timestamp, Current: $currentTime, Diff: $diff seconds");

        // Handle negative differences (future dates or timezone issues)
        if ($diff < 0) {
            error_log("getTimeAgo: Negative difference detected, returning 'just now'");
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
        error_log("getTimeAgo Exception: " . $e->getMessage());

        // Final fallback - try DateTime method
        try {
            $now = new DateTime();
            $past = new DateTime($datetime);
            $interval = $now->diff($past);

            if ($interval->invert == 0) {
                return 'just now';
            }

            $totalSeconds = $interval->days * 86400 + $interval->h * 3600 + $interval->i * 60 + $interval->s;

            if ($totalSeconds < 60) {
                return 'just now';
            } elseif ($totalSeconds < 3600) {
                $minutes = floor($totalSeconds / 60);
                return $minutes . ($minutes == 1 ? ' minute ago' : ' minutes ago');
            } elseif ($totalSeconds < 86400) {
                $hours = floor($totalSeconds / 3600);
                return $hours . ($hours == 1 ? ' hour ago' : ' hours ago');
            } elseif ($interval->days < 30) {
                return $interval->days . ($interval->days == 1 ? ' day ago' : ' days ago');
            } elseif ($interval->days < 365) {
                $months = floor($interval->days / 30);
                return $months . ($months == 1 ? ' month ago' : ' months ago');
            } else {
                $years = floor($interval->days / 365);
                return $years . ($years == 1 ? ' year ago' : ' years ago');
            }
        } catch (Exception $e2) {
            error_log("getTimeAgo Final Exception: " . $e2->getMessage());
            return 'just now';
        }
    }
}
?>
