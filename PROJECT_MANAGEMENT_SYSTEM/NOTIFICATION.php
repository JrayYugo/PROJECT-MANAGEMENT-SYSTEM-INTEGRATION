<?php
require_once 'session_check.php';
$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Notifications</title>

  <!-- Google Font: Poppins -->
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet" />

  <!-- Font Awesome Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />

  <style>
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
      font-family: 'Poppins', sans-serif;
    }

    body {
      display: flex;
      min-height: 100vh;
      background: #f9f9f9;
      color: #1E1E1E;
      overflow-x: hidden;
    }

    .container {
      display: flex;
      width: 100%;
      height: 100vh;
    }

    aside.sidebar {
      width: 260px;
      background-color: #06342d;
      color: white;
      padding: 2rem 1rem;
      display: flex;
      flex-direction: column;
      align-items: center;
      flex-shrink: 0;
    }

    aside.sidebar .logo {
      display: flex;
      align-items: center;
      gap: 0.75rem;
      font-size: 1.5rem;
      font-weight: 600;
      margin-bottom: 3rem;
      cursor: default;
      user-select: none;
    }

    aside.sidebar .logo i {
      font-size: 2rem;
      color: #1dd89c;
    }

    aside.sidebar .menu {
      width: 100%;
      display: flex;
      flex-direction: column;
      gap: 1rem;
    }

    aside.sidebar .menu a {
      background-color: #ffffff11;
      color: white;
      text-decoration: none;
      padding: 0.75rem 1rem;
      text-align: left;
      border-radius: 12px;
      font-size: 1rem;
      display: flex;
      align-items: center;
      gap: 0.75rem;
      transition: background-color 0.3s;
      user-select: none;
      width: 100%;
    }

    aside.sidebar .menu a i {
      font-size: 1.2rem;
      width: 20px;
      text-align: center;
    }

    aside.sidebar .menu a.active,
    aside.sidebar .menu a:hover {
      background-color: #1dd89c;
      color: #06342d;
    }

    main.main-content {
      flex: 1;
      padding: 3rem;
      background-color: #fff;
      overflow-y: auto;
      color: #000;
      user-select: none;
    }

    h1 {
      font-size: 2.4rem;
      margin-bottom: 2.5rem;
      color: #06342d;
      font-weight: 600;
    }

    .notification-group {
      margin-bottom: 3rem;
    }

    .notification-group h2 {
      font-size: 1.4rem;
      color: #06342d;
      margin-bottom: 1.25rem;
      font-weight: 600;
      border-bottom: 2px solid #1dd89c;
      padding-bottom: 0.3rem;
      user-select: none;
    }

    .notification {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 1rem 0.75rem;
      border-bottom: 1px solid #eee;
      transition: all 0.3s ease;
      cursor: default;
      border-radius: 8px;
      margin-bottom: 0.5rem;
      background-color: #fff;
    }

    /* Unread notifications get green styling */
    .notification:not(.accepted) {
      background-color: #e6f7f1;
      border-left: 4px solid #1dd89c;
    }

    .notification:not(.accepted):hover {
      background-color: #d4f4e8;
      transform: translateX(5px);
      box-shadow: 0 2px 8px rgba(29, 216, 156, 0.2);
    }

    /* Read notifications get neutral styling */
    .notification.accepted {
      background-color: #fff;
      border-left: none;
    }

    .notification.accepted:hover {
      background-color: #f8f9fa;
      transform: translateX(5px);
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    .notification-content {
      display: flex;
      align-items: center;
      flex-grow: 1;
      gap: 1rem;
    }

    .notification p {
      margin: 0;
      font-size: 1.05rem;
      color: #333;
      flex-grow: 1;
    }

    /* Unread notification text styling */
    .notification:not(.accepted) p {
      color: #06342d;
      font-weight: 500;
    }

    /* Read notification text styling */
    .notification.accepted p {
      color: #666;
      font-weight: 400;
    }

    .notification-actions {
      display: flex;
      align-items: center;
      gap: 1rem;
      margin-left: 1rem;
    }

    .custom-checkbox {
      position: relative;
      display: inline-block;
      width: 24px;
      height: 24px;
      cursor: pointer;
    }

    .custom-checkbox input[type="checkbox"] {
      opacity: 0;
      position: absolute;
      width: 100%;
      height: 100%;
      margin: 0;
      cursor: pointer;
    }

    .checkmark {
      position: absolute;
      top: 0;
      left: 0;
      width: 24px;
      height: 24px;
      background-color: #fff;
      border: 2px solid #ddd;
      border-radius: 4px;
      transition: all 0.3s ease;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    /* Unread notification checkbox styling */
    .notification:not(.accepted) .checkmark {
      border: 2px solid #1dd89c;
    }

    .notification:not(.accepted) .custom-checkbox:hover .checkmark {
      background-color: #e6f7f1;
      transform: scale(1.1);
    }

    /* Read notification checkbox styling */
    .notification.accepted .checkmark {
      border: 2px solid #ddd;
    }

    .notification.accepted .custom-checkbox:hover .checkmark {
      background-color: #f8f9fa;
      transform: scale(1.1);
    }

    .custom-checkbox input[type="checkbox"]:checked + .checkmark {
      background-color: #1dd89c;
      border-color: #1dd89c;
    }

    .custom-checkbox input[type="checkbox"]:checked + .checkmark::after {
      content: "\f00c";
      font-family: "Font Awesome 6 Free";
      font-weight: 900;
      color: white;
      font-size: 14px;
    }

    .custom-checkbox input[type="checkbox"]:disabled + .checkmark {
      background-color: #1dd89c;
      border-color: #1dd89c;
      cursor: not-allowed;
      opacity: 0.8;
    }

    .custom-checkbox input[type="checkbox"]:disabled:hover + .checkmark {
      transform: none;
      background-color: #1dd89c;
    }

    .trash-btn {
      background: none;
      border: none;
      color: #ff4757;
      font-size: 1.2rem;
      cursor: pointer;
      padding: 0.5rem;
      border-radius: 50%;
      transition: all 0.3s ease;
      display: flex;
      align-items: center;
      justify-content: center;
      width: 36px;
      height: 36px;
    }

    .trash-btn:hover {
      background-color: #ff475711;
      transform: scale(1.1);
      color: #ff3742;
    }

    .trash-btn:disabled {
      opacity: 0.5;
      cursor: not-allowed;
      color: #ccc;
    }

    .trash-btn:disabled:hover {
      background-color: transparent;
      transform: none;
      color: #ccc;
    }

    .avatar {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      object-fit: cover;
      flex-shrink: 0;
      border: 2px solid #ddd;
      transition: all 0.3s ease;
    }

    /* Unread notification avatar styling */
    .notification:not(.accepted) .avatar {
      border: 2px solid #1dd89c;
    }

    .notification:not(.accepted):hover .avatar {
      border-color: #06342d;
      transform: scale(1.05);
    }

    /* Read notification avatar styling */
    .notification.accepted .avatar {
      border: 2px solid #ddd;
    }

    .notification.accepted:hover .avatar {
      border-color: #999;
      transform: scale(1.05);
    }



    main.main-content::-webkit-scrollbar {
      width: 8px;
    }

    main.main-content::-webkit-scrollbar-track {
      background: #f1f1f1;
    }

    main.main-content::-webkit-scrollbar-thumb {
      background: #1dd89c;
      border-radius: 4px;
    }

    .notification-stats {
      display: flex;
      gap: 2rem;
      margin-bottom: 2rem;
      padding: 1.5rem;
      background: linear-gradient(135deg, #06342d 0%, #1dd89c 100%);
      border-radius: 12px;
      color: white;
    }

    .stat-item {
      text-align: center;
    }

    .stat-number {
      font-size: 2rem;
      font-weight: 600;
      display: block;
    }

    .stat-label {
      font-size: 0.9rem;
      opacity: 0.9;
    }

    @keyframes fadeIn {
      from {
        opacity: 0;
        transform: translateY(10px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .notification {
      animation: fadeIn 0.3s ease;
    }

    .notification.removing {
      animation: fadeOut 0.3s ease forwards;
    }

    @keyframes fadeOut {
      to {
        opacity: 0;
        transform: translateX(-20px);
        height: 0;
        padding: 0;
        margin: 0;
      }
    }

    .notification-badge {
      background: #dc3545;
      color: white;
      border-radius: 50%;
      padding: 2px 6px;
      font-size: 0.75rem;
      font-weight: bold;
      margin-left: 0.5rem;
      min-width: 18px;
      height: 18px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      animation: pulse 2s infinite;
    }

    @keyframes pulse {
      0% { transform: scale(1); }
      50% { transform: scale(1.1); }
      100% { transform: scale(1); }
    }
  </style>
</head>
<body>
  <div class="container">
    <aside class="sidebar">
      <div class="logo">
        <i class="fas fa-dragon"></i>
        PRO MANAGE
      </div>
      <div class="menu">
        <a href="dash.php"><i class="fas fa-home"></i> Dashboard</a>
        <a href="PROJECT.php"><i class="fas fa-folder-open"></i> Projects</a>
        <a href="BOARDS.php"><i class="fas fa-clipboard-list"></i> Board</a>
        <a href="NOTIFICATION.php" class="active"><i class="fas fa-bell"></i> Notification <span class="notification-badge" style="display: none;"></span></a>
        <a href="PROFILE.php"><i class="fas fa-user"></i> Profile</a>
        <a href="Settings.php"><i class="fas fa-cog"></i> Setting</a>
        <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
      </div>
    </aside>

    <main class="main-content">
      <h1>Notifications</h1>

      <div class="notification-stats">
        <div class="stat-item">
          <span class="stat-number" id="totalCount">0</span>
          <span class="stat-label">Total</span>
        </div>
        <div class="stat-item">
          <span class="stat-number" id="acceptedCount">0</span>
          <span class="stat-label">Read</span>
        </div>
        <div class="stat-item">
          <span class="stat-number" id="unreadCount">0</span>
          <span class="stat-label">Unread</span>
        </div>
      </div>

      <section class="notification-group">
        <h2>All Notifications</h2>
        <div id="allNotifications">
          <!-- All notifications will be loaded here -->
        </div>
      </section>

      <section class="notification-group">
        <h2>Unread Messages</h2>
        <div id="unreadNotifications">
          <!-- Unread notifications will be loaded here -->
        </div>
      </section>
    </main>
  </div>

  <script>
    let notifications = [];

    // Initialize
    document.addEventListener('DOMContentLoaded', () => {
      loadNotifications();

      // Set up refresh function for event-driven system
      window.refreshNotifications = loadNotifications;

      // Refresh notifications every 60 seconds to update time displays
      setInterval(() => {
        loadNotifications();
      }, 60000);

      // Note: Statistics are updated automatically by displayNotifications()
      // No separate statistics refresh needed
    });

    // Load notifications from backend
    function loadNotifications() {
      // Add cache-busting parameter to ensure fresh data
      const cacheBuster = new Date().getTime();
      fetch(`get_notifications.php?t=${cacheBuster}`)
        .then(response => {
          if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
          }
          return response.text().then(text => {
            try {
              return JSON.parse(text);
            } catch (e) {
              console.error('Invalid JSON response:', text);
              throw new Error('Server returned invalid JSON: ' + text.substring(0, 100));
            }
          });
        })
        .then(data => {
          if (data.success) {
            notifications = data.notifications;
            displayNotifications();
            console.log('Notifications loaded:', notifications.length, 'notifications');

            // Trigger timestamp updater with new data
            if (window.timestampUpdater) {
              window.timestampUpdater.updateNotificationData(notifications);
            }

            // Dispatch event for timestamp updater
            document.dispatchEvent(new CustomEvent('notificationsRefreshed', {
              detail: { notifications: notifications }
            }));
          } else {
            console.error('Failed to load notifications:', data.error);
            showEmptyState();
          }
        })
        .catch(error => {
          console.error('Error loading notifications:', error);
          showEmptyState();
        });
    }

    // Display notifications in the UI
    function displayNotifications() {
      const allContainer = document.getElementById('allNotifications');
      const unreadContainer = document.getElementById('unreadNotifications');

      allContainer.innerHTML = '';
      unreadContainer.innerHTML = '';

      if (notifications.length === 0) {
        showEmptyState();
        updateStats(0, 0, 0);
        if (window.notificationBadge) {
          window.notificationBadge.displayBadge(0);
        }
        return;
      }

      // Calculate statistics from loaded notifications
      const totalCount = notifications.length;
      const readCount = notifications.filter(n => n.is_read).length;
      const unreadCount = notifications.filter(n => !n.is_read).length;
      updateStats(totalCount, readCount, unreadCount);

      // Display all notifications
      notifications.forEach(notification => {
        const notificationElement = createNotificationElement(notification, 'all');
        allContainer.appendChild(notificationElement);
      });

      // Display unread notifications
      const unreadNotifications = notifications.filter(n => !n.is_read);
      if (unreadNotifications.length === 0) {
        unreadContainer.innerHTML = '<p style="text-align: center; color: #666; padding: 1rem;">No unread notifications</p>';
      } else {
        unreadNotifications.forEach(notification => {
          const notificationElement = createNotificationElement(notification, 'unread');
          unreadContainer.appendChild(notificationElement);
        });
      }

      // Update notification badge using shared system
      if (window.notificationBadge) {
        window.notificationBadge.displayBadge(unreadCount);
      }
    }

    // Update statistics display
    function updateStats(total, read, unread) {
      // Validate input values
      if (total === undefined || read === undefined || unread === undefined) {
        console.error('Invalid stats values received - updateStats requires 3 parameters:', { total, read, unread });
        return; // Don't update with undefined values
      }

      document.getElementById('totalCount').textContent = total;
      document.getElementById('acceptedCount').textContent = read;
      document.getElementById('unreadCount').textContent = unread;
    }

    // Note: Statistics are now updated automatically by displayNotifications()
    // No separate server statistics function needed - removed to prevent conflicts

    // Create notification element
    function createNotificationElement(notification, section = 'all') {
      const div = document.createElement('div');
      div.className = 'notification';
      div.dataset.notificationId = notification.id;

      // Add read/accepted styling
      if (notification.is_read) {
        div.classList.add('accepted');
      }

      // Determine profile image source
      let profileImageSrc = 'uploads/default-avatar.svg'; // Default avatar
      if (notification.creator_profile_image && notification.creator_profile_image.trim() !== '') {
        // Check if it's already a full path or just filename
        if (notification.creator_profile_image.startsWith('uploads/')) {
          profileImageSrc = notification.creator_profile_image;
        } else {
          profileImageSrc = 'uploads/' + notification.creator_profile_image;
        }
      }

      div.innerHTML = `
        <div class="notification-content">
          <img src="${profileImageSrc}" alt="${notification.creator_display_name}" class="avatar"
               onerror="this.src='uploads/default-avatar.svg'; this.onerror=null;"
               title="${notification.creator_display_name}" />
          <div style="flex-grow: 1;">
            <p>${notification.message}</p>
            <small style="color: #888; font-size: 0.85rem;">
              <i class="fas fa-clock"></i> ${notification.time_ago}
              ${!notification.is_read ? '<span style="color: #1dd89c; font-weight: bold; margin-left: 0.5rem;"><i class="fas fa-circle" style="font-size: 0.5rem;"></i> New</span>' : ''}
            </small>
          </div>
        </div>
        <div class="notification-actions">
          <label class="custom-checkbox" title="${notification.is_read ? 'Read (cannot be unmarked)' : 'Mark as read'}">
            <input type="checkbox" ${notification.is_read ? 'checked disabled' : ''}
                   onchange="toggleReadStatus(${notification.id}, this.checked)">
            <span class="checkmark"></span>
          </label>
          <button class="trash-btn" onclick="deleteNotification(${notification.id})"
                  title="${notification.is_read ? 'Delete notification' : 'Mark as read first to delete'}"
                  ${notification.is_read ? '' : 'disabled style="opacity: 0.5; cursor: not-allowed;"'}>
            <i class="fas fa-trash"></i>
          </button>
        </div>
      `;

      // Add fade-in animation for new notifications
      addFadeInAnimation(div);

      return div;
    }

    // Toggle read status of notification (only allow marking as read, not unmarking)
    function toggleReadStatus(notificationId, isRead) {
      // Find the notification to check current status
      const notification = notifications.find(n => n.id == notificationId);

      // If notification is already read and user tries to unmark, prevent it
      if (notification && notification.is_read && !isRead) {
        const checkbox = document.querySelector(`[data-notification-id="${notificationId}"] input[type="checkbox"]`);
        if (checkbox) {
          checkbox.checked = true; // Keep it checked
        }
        alert('Cannot unmark a read notification. Once marked as read, it cannot be changed.');
        return;
      }

      // Only allow marking as read (isRead = true)
      if (!isRead) {
        const checkbox = document.querySelector(`[data-notification-id="${notificationId}"] input[type="checkbox"]`);
        if (checkbox) {
          checkbox.checked = false; // Keep it unchecked
        }
        return;
      }

      const formData = new FormData();
      formData.append('notification_id', notificationId);
      formData.append('is_read', '1'); // Always mark as read

      fetch('toggle_notification_read.php', {
        method: 'POST',
        body: formData
      })
      .then(response => {
        if (!response.ok) {
          throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.text().then(text => {
          try {
            return JSON.parse(text);
          } catch (e) {
            console.error('Invalid JSON response:', text);
            throw new Error('Server returned invalid JSON: ' + text.substring(0, 100));
          }
        });
      })
      .then(data => {
        if (data.success) {
          // Update local notification data
          const notification = notifications.find(n => n.id == notificationId);
          if (notification) {
            notification.is_read = true;
          }
          // Refresh display (this will update statistics from loaded notifications)
          displayNotifications();

          // Update shared notification badge and clear shown toasts
          if (window.notificationBadge) {
            window.notificationBadge.updateBadge();
            // Remove this notification from shown toasts since it's now read
            window.notificationBadge.shownToastIds.delete(parseInt(notificationId));
            sessionStorage.setItem('shownToastIds', JSON.stringify([...window.notificationBadge.shownToastIds]));
          }

          // Show success message if task was also completed (only for task assignment notifications)
          // Do NOT show this message for task_completed or task_cancelled notifications
          if (data.task_updated && data.notification_type === 'task_assigned') {
            showTaskCompletionMessage(data.creator_notified);
          }
        } else {
          console.error('Failed to mark notification as read:', data.error);
          // Revert checkbox state on error
          const checkbox = document.querySelector(`[data-notification-id="${notificationId}"] input[type="checkbox"]`);
          if (checkbox) {
            checkbox.checked = false;
          }
        }
      })
      .catch(error => {
        console.error('Error marking notification as read:', error);
        // Revert checkbox state on error
        const checkbox = document.querySelector(`[data-notification-id="${notificationId}"] input[type="checkbox"]`);
        if (checkbox) {
          checkbox.checked = false;
        }
      });
    }

    // Delete notification (only if it's marked as read)
    function deleteNotification(notificationId) {
      // Find the notification to check if it's read
      const notification = notifications.find(n => n.id == notificationId);

      if (!notification) {
        console.error('Notification not found');
        return;
      }

      // Check if notification is read before allowing deletion
      if (!notification.is_read) {
        alert('You can only delete notifications that have been marked as read. Please mark this notification as read first.');
        return;
      }

      if (!confirm('Are you sure you want to delete this notification?')) {
        return;
      }

      const notificationElement = document.querySelector(`[data-notification-id="${notificationId}"]`);
      if (notificationElement) {
        notificationElement.classList.add('removing');
      }

      const formData = new FormData();
      formData.append('notification_id', notificationId);

      fetch('delete_notification.php', {
        method: 'POST',
        body: formData
      })
      .then(response => {
        if (!response.ok) {
          throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.text().then(text => {
          try {
            return JSON.parse(text);
          } catch (e) {
            console.error('Invalid JSON response:', text);
            throw new Error('Server returned invalid JSON: ' + text.substring(0, 100));
          }
        });
      })
      .then(data => {
        if (data.success) {
          // Remove from local notifications array
          notifications = notifications.filter(n => n.id != notificationId);

          // Refresh display (this will update statistics from loaded notifications)
          displayNotifications();

          // Update shared notification badge
          if (window.notificationBadge) {
            window.notificationBadge.updateBadge();
            // Remove from shown toasts
            window.notificationBadge.shownToastIds.delete(parseInt(notificationId));
            sessionStorage.setItem('shownToastIds', JSON.stringify([...window.notificationBadge.shownToastIds]));
          }
        } else {
          console.error('Failed to delete notification:', data.error);
          // Remove removing class on error
          if (notificationElement) {
            notificationElement.classList.remove('removing');
          }
        }
      })
      .catch(error => {
        console.error('Error deleting notification:', error);
        // Remove removing class on error
        if (notificationElement) {
          notificationElement.classList.remove('removing');
        }
      });
    }



    // Show empty state
    function showEmptyState() {
      const allContainer = document.getElementById('allNotifications');
      const unreadContainer = document.getElementById('unreadNotifications');

      allContainer.innerHTML = '<p style="text-align: center; color: #666; padding: 2rem;">No notifications yet</p>';
      unreadContainer.innerHTML = '<p style="text-align: center; color: #666; padding: 1rem;">No unread notifications</p>';
    }

    // Add smooth fade-in animation for new notifications
    function addFadeInAnimation(element) {
      element.style.opacity = '0';
      element.style.transform = 'translateY(-10px)';
      element.style.transition = 'all 0.3s ease';

      setTimeout(() => {
        element.style.opacity = '1';
        element.style.transform = 'translateY(0)';
      }, 100);
    }

    // Show task completion message (only for task assignment notifications)
    function showTaskCompletionMessage(creatorNotified = false) {
      // Remove any existing completion message
      const existingMessage = document.querySelector('.task-completion-message');
      if (existingMessage) {
        existingMessage.remove();
      }

      // Create completion message
      const message = document.createElement('div');
      message.className = 'task-completion-message';

      const notificationText = creatorNotified
        ? 'The related task has been marked as completed and the task creator has been notified.'
        : 'The related task has been automatically marked as completed.';

      message.innerHTML = `
        <div class="completion-content">
          <div class="completion-icon">
            <i class="fas fa-check-circle"></i>
          </div>
          <div class="completion-text">
            <strong>Task Completed!</strong>
            <p>${notificationText}</p>
            ${creatorNotified ? '<small style="opacity: 0.8; margin-top: 4px; display: block;"><i class="fas fa-bell" style="margin-right: 4px;"></i>Creator notification sent</small>' : ''}
          </div>
          <button class="completion-close" onclick="this.closest('.task-completion-message').remove()">
            <i class="fas fa-times"></i>
          </button>
        </div>
      `;

      // Add styles if not already present
      if (!document.querySelector('#task-completion-styles')) {
        const styles = document.createElement('style');
        styles.id = 'task-completion-styles';
        styles.textContent = `
          .task-completion-message {
            position: fixed;
            top: 20px;
            right: 20px;
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            border-radius: 12px;
            box-shadow: 0 6px 20px rgba(40, 167, 69, 0.3);
            z-index: 10000;
            min-width: 350px;
            max-width: 450px;
            animation: slideInRight 0.4s ease-out;
          }
          .completion-content {
            display: flex;
            align-items: flex-start;
            padding: 20px;
            gap: 15px;
          }
          .completion-icon {
            color: white;
            font-size: 24px;
            margin-top: 2px;
          }
          .completion-text {
            flex: 1;
          }
          .completion-text strong {
            display: block;
            margin-bottom: 6px;
            font-size: 16px;
          }
          .completion-text p {
            margin: 0;
            font-size: 14px;
            line-height: 1.4;
            opacity: 0.9;
          }
          .completion-close {
            background: none;
            border: none;
            color: white;
            cursor: pointer;
            font-size: 16px;
            padding: 0;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: background 0.3s;
          }
          .completion-close:hover {
            background: rgba(255, 255, 255, 0.2);
          }
        `;
        document.head.appendChild(styles);
      }

      // Add to page
      document.body.appendChild(message);

      // Auto-remove after 6 seconds
      setTimeout(() => {
        if (message.parentNode) {
          message.remove();
        }
      }, 6000);
    }
  </script>

  <!-- Event-Driven Notification System -->
  <script src="notification_event_driven.js"></script>

  <!-- Notification Timestamp Updater -->
  <script src="notification_timestamp_updater.js"></script>

  <!-- Event-Driven Task System -->
  <script src="task_event_driven.js"></script>

  <!-- Logout Protection Script -->
  <script src="logout_protection.js"></script>
</body>
</html>
