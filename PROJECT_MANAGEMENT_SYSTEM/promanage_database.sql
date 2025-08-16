CREATE DATABASE IF NOT EXISTS promanage;
USE promanage;

DROP TABLE IF EXISTS remember_tokens;
DROP TABLE IF EXISTS login_logs;
DROP TABLE IF EXISTS user_events;
DROP TABLE IF EXISTS task_events;
DROP TABLE IF EXISTS notification_events;
DROP TABLE IF EXISTS notification_queue;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS tasks;
DROP TABLE IF EXISTS projects;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') DEFAULT 'user',
    first_name VARCHAR(50) DEFAULT NULL,
    last_name VARCHAR(50) DEFAULT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    bio TEXT DEFAULT NULL,
    profile_image VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    status ENUM('ongoing', 'completed', 'delayed', 'at_risk') DEFAULT 'ongoing',
    priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
    start_date DATE,
    due_date DATE,
    progress INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    created_by_user_id INT NOT NULL,
    assigned_to_user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    status ENUM('pending', 'accepted', 'in_progress', 'completed') DEFAULT 'pending',
    priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
    due_date DATE,
    progress INT DEFAULT 0,
    accepted_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by_user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_to_user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type ENUM('task_assigned', 'task_completed', 'project_update', 'deadline_reminder', 'general') DEFAULT 'general',
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    related_id INT DEFAULT NULL,
    related_type ENUM('project', 'task') DEFAULT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Notification queue table for event-driven notifications
CREATE TABLE notification_queue (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    notification_id INT NOT NULL,
    is_processed BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (notification_id) REFERENCES notifications(id) ON DELETE CASCADE,
    INDEX idx_user_processed (user_id, is_processed),
    INDEX idx_created_at (created_at)
);

-- Notification events table for real-time updates
CREATE TABLE notification_events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    event_type ENUM('new_notification', 'notification_read', 'notification_deleted') DEFAULT 'new_notification',
    notification_id INT,
    event_data JSON,
    is_consumed BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_consumed (user_id, is_consumed),
    INDEX idx_created_at (created_at)
);

-- Task events table for real-time task updates
CREATE TABLE task_events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    task_id INT NOT NULL,
    event_type ENUM('task_created', 'task_updated', 'task_completed', 'task_deleted') DEFAULT 'task_updated',
    event_data JSON,
    is_consumed BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
    INDEX idx_user_consumed (user_id, is_consumed),
    INDEX idx_task_id (task_id),
    INDEX idx_created_at (created_at)
);

-- User events table for real-time user updates (profile completion, etc.)
CREATE TABLE user_events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_type ENUM('user_profile_updated', 'user_eligible_for_tasks') DEFAULT 'user_profile_updated',
    event_data JSON,
    is_consumed BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_consumed (is_consumed),
    INDEX idx_created_at (created_at)
);

-- Database triggers for event-driven notifications and tasks
DELIMITER $$

-- Trigger to automatically add to notification queue when new notification is created
CREATE TRIGGER after_notification_insert
AFTER INSERT ON notifications
FOR EACH ROW
BEGIN
    -- Add to notification queue
    INSERT INTO notification_queue (user_id, notification_id, is_processed)
    VALUES (NEW.user_id, NEW.id, FALSE);

    -- Add to notification events for real-time updates
    INSERT INTO notification_events (user_id, event_type, notification_id, event_data, is_consumed)
    VALUES (NEW.user_id, 'new_notification', NEW.id,
            JSON_OBJECT(
                'notification_id', NEW.id,
                'type', NEW.type,
                'title', NEW.title,
                'message', NEW.message,
                'created_at', NEW.created_at
            ), FALSE);
END$$

-- Trigger to add event when notification is marked as read
CREATE TRIGGER after_notification_update
AFTER UPDATE ON notifications
FOR EACH ROW
BEGIN
    -- Only trigger if is_read status changed from FALSE to TRUE
    IF OLD.is_read = FALSE AND NEW.is_read = TRUE THEN
        INSERT INTO notification_events (user_id, event_type, notification_id, event_data, is_consumed)
        VALUES (NEW.user_id, 'notification_read', NEW.id,
                JSON_OBJECT(
                    'notification_id', NEW.id,
                    'read_at', NOW()
                ), FALSE);
    END IF;
END$$

-- Trigger to automatically create task events when task is updated
CREATE TRIGGER after_task_update
AFTER UPDATE ON tasks
FOR EACH ROW
BEGIN
    -- Create event for task creator when status changes
    IF OLD.status != NEW.status THEN
        INSERT INTO task_events (user_id, task_id, event_type, event_data, is_consumed)
        VALUES (NEW.created_by_user_id, NEW.id, 'task_updated',
                JSON_OBJECT(
                    'task_id', NEW.id,
                    'old_status', OLD.status,
                    'new_status', NEW.status,
                    'old_progress', OLD.progress,
                    'new_progress', NEW.progress,
                    'title', NEW.title,
                    'updated_at', NEW.updated_at
                ), FALSE);
    END IF;

    -- Create event for assigned user when status changes (if different from creator)
    IF OLD.status != NEW.status AND NEW.assigned_to_user_id != NEW.created_by_user_id THEN
        INSERT INTO task_events (user_id, task_id, event_type, event_data, is_consumed)
        VALUES (NEW.assigned_to_user_id, NEW.id, 'task_updated',
                JSON_OBJECT(
                    'task_id', NEW.id,
                    'old_status', OLD.status,
                    'new_status', NEW.status,
                    'old_progress', OLD.progress,
                    'new_progress', NEW.progress,
                    'title', NEW.title,
                    'updated_at', NEW.updated_at
                ), FALSE);
    END IF;
END$$

-- Trigger to automatically create task events when new task is created
CREATE TRIGGER after_task_insert
AFTER INSERT ON tasks
FOR EACH ROW
BEGIN
    -- Create event for task creator
    INSERT INTO task_events (user_id, task_id, event_type, event_data, is_consumed)
    VALUES (NEW.created_by_user_id, NEW.id, 'task_created',
            JSON_OBJECT(
                'task_id', NEW.id,
                'status', NEW.status,
                'progress', NEW.progress,
                'title', NEW.title,
                'created_at', NEW.created_at
            ), FALSE);

    -- Create event for assigned user (if different from creator)
    IF NEW.assigned_to_user_id != NEW.created_by_user_id THEN
        INSERT INTO task_events (user_id, task_id, event_type, event_data, is_consumed)
        VALUES (NEW.assigned_to_user_id, NEW.id, 'task_created',
                JSON_OBJECT(
                    'task_id', NEW.id,
                    'status', NEW.status,
                    'progress', NEW.progress,
                    'title', NEW.title,
                    'created_at', NEW.created_at
                ), FALSE);
    END IF;
END$$

-- Trigger to automatically create user events when user profile is updated
CREATE TRIGGER after_user_update
AFTER UPDATE ON users
FOR EACH ROW
BEGIN
    -- Check if first_name or last_name changed and both are now populated
    IF (OLD.first_name != NEW.first_name OR OLD.last_name != NEW.last_name)
       AND NEW.first_name IS NOT NULL AND NEW.first_name != ''
       AND NEW.last_name IS NOT NULL AND NEW.last_name != '' THEN

        -- Create event for user becoming eligible for task assignment
        INSERT INTO user_events (event_type, event_data, is_consumed)
        VALUES ('user_eligible_for_tasks',
                JSON_OBJECT(
                    'user_id', NEW.id,
                    'first_name', NEW.first_name,
                    'last_name', NEW.last_name,
                    'username', NEW.username,
                    'display_name', CONCAT(NEW.first_name, ' ', NEW.last_name),
                    'updated_at', NOW()
                ), FALSE);
    END IF;
END$$

DELIMITER ;

-- Login logs table for tracking user sessions
CREATE TABLE login_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    logout_time TIMESTAMP NULL,
    ip_address VARCHAR(45) NOT NULL,
    user_agent TEXT,
    session_id VARCHAR(255),
    browser_info VARCHAR(255),
    device_type ENUM('desktop', 'mobile', 'tablet') DEFAULT 'desktop',
    login_status ENUM('success', 'failed') DEFAULT 'success',
    session_duration INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_login_time (user_id, login_time),
    INDEX idx_login_time (login_time),
    INDEX idx_session_status (logout_time)
);

-- Remember tokens table for "Remember Me" functionality
CREATE TABLE remember_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token_hash VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_expires_at (expires_at),
    INDEX idx_user_expires (user_id, expires_at)
);

INSERT INTO users (name, username, email, password, role) VALUES
('Admin User', 'admin', 'admin@promanage.com', '$2y$10$LXrVyEc47uag5O2xrpQWz.4w8y55/fAsZ3B7jRl2CoHB.WaGWSaOK', 'admin');
