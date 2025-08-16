// Notification Badge System - Real-time notification updates across all pages
class NotificationBadge {
    constructor() {
        this.updateInterval = null;
        this.lastNotificationCount = 0;
        this.shownToastIds = new Set(); // Track which notifications we've shown toasts for
        this.init();
    }

    init() {
        // Load previously shown toast IDs
        this.loadShownToastIds();

        // Update badge immediately
        this.updateBadge();

        // Set up auto-refresh every 15 seconds
        this.updateInterval = setInterval(() => {
            this.updateBadge();
        }, 15000);

        // Update when window gains focus
        window.addEventListener('focus', () => {
            this.updateBadge();
        });

        // Update when page becomes visible (tab switching)
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) {
                this.updateBadge();
            }
        });
    }

    async updateBadge() {
        try {
            const response = await fetch('get_notification_count.php');
            const data = await response.json();

            if (data.success) {
                this.displayBadge(data.unread_count);

                // Show notification if count increased and we haven't shown it yet
                if (data.unread_count > this.lastNotificationCount) {
                    this.checkForNewNotifications(data.unread_count);
                }

                this.lastNotificationCount = data.unread_count;
            }
        } catch (error) {
            console.error('Error updating notification badge:', error);
        }
    }

    displayBadge(count) {
        const badges = document.querySelectorAll('.notification-badge');
        
        badges.forEach(badge => {
            if (count > 0) {
                badge.textContent = count > 99 ? '99+' : count;
                badge.style.display = 'inline-flex';
                
                // Add pulse animation for new notifications
                if (count > this.lastNotificationCount) {
                    badge.classList.add('pulse-animation');
                    setTimeout(() => {
                        badge.classList.remove('pulse-animation');
                    }, 2000);
                }
            } else {
                badge.style.display = 'none';
            }
        });
    }

    async checkForNewNotifications(currentCount) {
        try {
            // Get the latest notifications to check for new ones
            const response = await fetch('get_notifications.php');
            const data = await response.json();

            if (data.success && data.notifications.length > 0) {
                // Check for notifications we haven't shown toasts for
                const newNotifications = data.notifications.filter(notification =>
                    !notification.is_read && !this.shownToastIds.has(notification.id)
                );

                if (newNotifications.length > 0) {
                    // Mark these notifications as shown
                    newNotifications.forEach(notification => {
                        this.shownToastIds.add(notification.id);
                    });

                    // Store in sessionStorage to persist across page navigation
                    sessionStorage.setItem('shownToastIds', JSON.stringify([...this.shownToastIds]));

                    // Only show alert if not on notification page
                    if (!window.location.pathname.includes('NOTIFICATION.php')) {
                        this.createToastNotification(`You have ${newNotifications.length} new notification${newNotifications.length > 1 ? 's' : ''}!`);
                    }
                }
            }
        } catch (error) {
            console.error('Error checking for new notifications:', error);
        }
    }

    loadShownToastIds() {
        // Load previously shown toast IDs from sessionStorage
        const stored = sessionStorage.getItem('shownToastIds');
        if (stored) {
            this.shownToastIds = new Set(JSON.parse(stored));
        }
    }

    createToastNotification(message) {
        // Remove existing toast if any
        const existingToast = document.querySelector('.notification-toast');
        if (existingToast) {
            existingToast.remove();
        }

        // Create toast element
        const toast = document.createElement('div');
        toast.className = 'notification-toast';
        toast.innerHTML = `
            <div class="toast-content">
                <i class="fas fa-bell" style="color: #1dd89c; margin-right: 0.5rem;"></i>
                <span>${message}</span>
                <button class="toast-dismiss" onclick="window.notificationBadge.dismissToast(this)" title="Don't show again this session">
                    <i class="fas fa-eye-slash"></i>
                </button>
                <button class="toast-close" onclick="this.parentElement.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;

        // Add styles
        toast.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: white;
            border: 1px solid #1dd89c;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            z-index: 10000;
            animation: slideInRight 0.3s ease;
            max-width: 300px;
        `;

        const toastContent = toast.querySelector('.toast-content');
        toastContent.style.cssText = `
            display: flex;
            align-items: center;
            padding: 12px 16px;
            font-family: 'Poppins', sans-serif;
            font-size: 14px;
            color: #333;
        `;

        const closeButton = toast.querySelector('.toast-close');
        closeButton.style.cssText = `
            background: none;
            border: none;
            color: #999;
            cursor: pointer;
            margin-left: 4px;
            padding: 0;
        `;

        const dismissButton = toast.querySelector('.toast-dismiss');
        dismissButton.style.cssText = `
            background: none;
            border: none;
            color: #999;
            cursor: pointer;
            margin-left: 4px;
            padding: 0;
        `;

        // Add animation styles if not already present
        if (!document.querySelector('#toast-animations')) {
            const style = document.createElement('style');
            style.id = 'toast-animations';
            style.textContent = `
                @keyframes slideInRight {
                    from { transform: translateX(100%); opacity: 0; }
                    to { transform: translateX(0); opacity: 1; }
                }
                .pulse-animation {
                    animation: pulse 1s ease-in-out 2 !important;
                }
            `;
            document.head.appendChild(style);
        }

        // Add to page
        document.body.appendChild(toast);

        // Auto-remove after 5 seconds
        setTimeout(() => {
            if (toast.parentElement) {
                toast.style.animation = 'slideInRight 0.3s ease reverse';
                setTimeout(() => toast.remove(), 300);
            }
        }, 5000);

        // Make toast clickable to go to notifications
        toast.addEventListener('click', (e) => {
            if (!e.target.closest('.toast-close')) {
                window.location.href = 'NOTIFICATION.php';
            }
        });
        toast.style.cursor = 'pointer';
    }

    dismissToast(button) {
        // Mark all current unread notifications as "toast-shown" so they won't show again
        fetch('get_notifications.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    data.notifications.forEach(notification => {
                        if (!notification.is_read) {
                            this.shownToastIds.add(notification.id);
                        }
                    });
                    sessionStorage.setItem('shownToastIds', JSON.stringify([...this.shownToastIds]));
                }
            });

        // Remove the toast
        button.closest('.notification-toast').remove();
    }

    clearShownToasts() {
        // Clear the shown toast IDs (useful when notifications are read)
        this.shownToastIds.clear();
        sessionStorage.removeItem('shownToastIds');
    }

    destroy() {
        if (this.updateInterval) {
            clearInterval(this.updateInterval);
        }
    }
}

// Initialize notification badge system when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.notificationBadge = new NotificationBadge();
});

// Clean up when page unloads
window.addEventListener('beforeunload', () => {
    if (window.notificationBadge) {
        window.notificationBadge.destroy();
    }
});
