<?php
/**
 * Login Logger Functions
 * Handles logging of user login/logout activities
 */

function logUserLogin($user_id, $conn = null) {
    $should_close_conn = false;
    
    if ($conn === null) {
        $conn = new mysqli('localhost', 'root', '', 'promanage');
        if ($conn->connect_error) {
            error_log("Login logger connection failed: " . $conn->connect_error);
            return false;
        }
        $should_close_conn = true;
    }
    
    try {
        // Get client information
        $ip_address = getUserIpAddress();
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        $session_id = session_id();
        $browser_info = getBrowserInfo($user_agent);
        $device_type = getDeviceType($user_agent);
        
        // Insert login log
        $stmt = $conn->prepare("
            INSERT INTO login_logs 
            (user_id, login_time, ip_address, user_agent, session_id, browser_info, device_type, login_status) 
            VALUES (?, NOW(), ?, ?, ?, ?, ?, 'success')
        ");
        
        $stmt->bind_param("isssss", $user_id, $ip_address, $user_agent, $session_id, $browser_info, $device_type);
        
        if ($stmt->execute()) {
            $login_log_id = $conn->insert_id;
            $_SESSION['login_log_id'] = $login_log_id; // Store for logout tracking
            error_log("Login logged successfully for user_id: $user_id, log_id: $login_log_id");
            $stmt->close();
            
            if ($should_close_conn) {
                $conn->close();
            }
            return $login_log_id;
        } else {
            error_log("Failed to log login for user_id: $user_id - " . $stmt->error);
            $stmt->close();
        }
        
    } catch (Exception $e) {
        error_log("Login logging error: " . $e->getMessage());
    }
    
    if ($should_close_conn) {
        $conn->close();
    }
    return false;
}

function logUserLogout($user_id, $login_log_id = null) {
    $conn = new mysqli('localhost', 'root', '', 'promanage');
    if ($conn->connect_error) {
        error_log("Logout logger connection failed: " . $conn->connect_error);
        return false;
    }
    
    try {
        // If no specific login_log_id provided, get the most recent one for this user
        if ($login_log_id === null) {
            $login_log_id = $_SESSION['login_log_id'] ?? null;
        }
        
        if ($login_log_id) {
            // Update the login log with logout time and calculate session duration
            $stmt = $conn->prepare("
                UPDATE login_logs 
                SET logout_time = NOW(), 
                    session_duration = TIMESTAMPDIFF(SECOND, login_time, NOW())
                WHERE id = ? AND user_id = ? AND logout_time IS NULL
            ");
            
            $stmt->bind_param("ii", $login_log_id, $user_id);
            
            if ($stmt->execute()) {
                error_log("Logout logged successfully for user_id: $user_id, log_id: $login_log_id");
                $stmt->close();
                $conn->close();
                return true;
            } else {
                error_log("Failed to log logout for user_id: $user_id - " . $stmt->error);
            }
            $stmt->close();
        } else {
            error_log("No login_log_id found for logout tracking for user_id: $user_id");
        }
        
    } catch (Exception $e) {
        error_log("Logout logging error: " . $e->getMessage());
    }
    
    $conn->close();
    return false;
}

function getUserIpAddress() {
    // Check for various IP address headers
    $ip_keys = ['HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_CLIENT_IP', 'REMOTE_ADDR'];
    
    foreach ($ip_keys as $key) {
        if (!empty($_SERVER[$key])) {
            $ip = $_SERVER[$key];
            // Handle comma-separated IPs (from proxies)
            if (strpos($ip, ',') !== false) {
                $ip = trim(explode(',', $ip)[0]);
            }
            // Validate IP address
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return $ip;
            }
        }
    }
    
    // Fallback to REMOTE_ADDR (might be local IP)
    return $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
}

function getBrowserInfo($user_agent) {
    // Simple browser detection
    $browsers = [
        'Chrome' => '/Chrome\/([0-9.]+)/',
        'Firefox' => '/Firefox\/([0-9.]+)/',
        'Safari' => '/Safari\/([0-9.]+)/',
        'Edge' => '/Edg\/([0-9.]+)/',
        'Opera' => '/Opera\/([0-9.]+)/',
        'Internet Explorer' => '/MSIE ([0-9.]+)/'
    ];
    
    foreach ($browsers as $browser => $pattern) {
        if (preg_match($pattern, $user_agent, $matches)) {
            return $browser . ' ' . $matches[1];
        }
    }
    
    return 'Unknown Browser';
}

function getDeviceType($user_agent) {
    $mobile_keywords = ['Mobile', 'Android', 'iPhone', 'iPad', 'Windows Phone', 'BlackBerry'];
    $tablet_keywords = ['iPad', 'Tablet', 'Android.*Tablet'];
    
    foreach ($tablet_keywords as $keyword) {
        if (preg_match('/' . $keyword . '/i', $user_agent)) {
            return 'tablet';
        }
    }
    
    foreach ($mobile_keywords as $keyword) {
        if (preg_match('/' . $keyword . '/i', $user_agent)) {
            return 'mobile';
        }
    }
    
    return 'desktop';
}

function getRecentLoginLogs($user_id, $limit = 10) {
    $conn = new mysqli('localhost', 'root', '', 'promanage');
    if ($conn->connect_error) {
        return [];
    }
    
    $stmt = $conn->prepare("
        SELECT 
            id,
            login_time,
            logout_time,
            ip_address,
            browser_info,
            device_type,
            session_duration,
            CASE 
                WHEN logout_time IS NULL THEN 'Active'
                ELSE 'Completed'
            END as session_status
        FROM login_logs 
        WHERE user_id = ? 
        ORDER BY login_time DESC 
        LIMIT ?
    ");
    
    $stmt->bind_param("ii", $user_id, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $logs = [];
    while ($row = $result->fetch_assoc()) {
        $logs[] = $row;
    }
    
    $stmt->close();
    $conn->close();
    
    return $logs;
}
?>
