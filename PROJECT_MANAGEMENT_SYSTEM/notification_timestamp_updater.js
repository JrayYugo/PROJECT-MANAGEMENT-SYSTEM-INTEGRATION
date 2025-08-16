/**
 * Notification Timestamp Updater
 * Automatically updates "time ago" displays for notifications without requiring page refresh
 * Integrates with the existing event-driven notification system
 */

class NotificationTimestampUpdater {
    constructor() {
        this.updateInterval = 15000; // Update every 15 seconds for more responsive updates
        this.intervalId = null;
        this.isActive = false;
        this.notifications = [];
        this.lastUpdateTime = 0;
        
        // Bind methods
        this.updateTimestamps = this.updateTimestamps.bind(this);
        this.calculateTimeAgo = this.calculateTimeAgo.bind(this);
        this.formatTimeAgo = this.formatTimeAgo.bind(this);
        this.handleNotificationUpdate = this.handleNotificationUpdate.bind(this);
    }

    init() {
        if (this.isActive) return;
        
        this.isActive = true;
        this.startUpdating();
        
        // Listen for notification updates from the main system
        document.addEventListener('notificationsUpdated', this.handleNotificationUpdate);
        
        // Listen for notification refresh events
        document.addEventListener('notificationsRefreshed', this.handleNotificationUpdate);
        
        // Update when page becomes visible (tab switching)
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden && this.isActive) {
                this.updateTimestamps();
            }
        });
        
        console.log('Enhanced Notification Timestamp Updater initialized');
    }

    handleNotificationUpdate(event) {
        if (event.detail && event.detail.notifications) {
            this.notifications = event.detail.notifications;
            this.updateTimestamps();
        } else {
            // If no detail provided, fetch notifications from global variable
            if (window.notifications && Array.isArray(window.notifications)) {
                this.notifications = window.notifications;
                this.updateTimestamps();
            }
        }
    }

    startUpdating() {
        if (this.intervalId) {
            clearInterval(this.intervalId);
        }
        
        // Update immediately with server timestamps
        this.updateTimestampsWithServer();
        
        this.intervalId = setInterval(() => {
            // Use server-based updates for more accuracy
            this.updateTimestampsWithServer();
        }, this.updateInterval);
    }

    updateTimestamps() {
        if (!this.isActive) return;

        const currentTime = Date.now();
        
        // Throttle updates to prevent excessive DOM manipulation
        if (currentTime - this.lastUpdateTime < 5000) {
            return;
        }
        
        this.lastUpdateTime = currentTime;

        // Update timestamps in notification elements
        const notificationElements = document.querySelectorAll('[data-notification-id]');
        let updatedCount = 0;
        
        notificationElements.forEach(element => {
            const notificationId = element.dataset.notificationId;
            const timeElement = element.querySelector('.notification-time, small');
            
            if (timeElement && notificationId) {
                // Find the notification data
                const notification = this.notifications.find(n => n.id == notificationId);
                
                if (notification && notification.created_at) {
                    const newTimeAgo = this.calculateTimeAgo(notification.created_at);
                    
                    // Only update if the time display has changed
                    const currentTimeText = timeElement.textContent || timeElement.innerText;
                    if (!currentTimeText.includes(newTimeAgo)) {
                        // Update the time display while preserving other content
                        const clockIcon = '<i class="fas fa-clock"></i>';
                        const newBadge = notification.is_read ? '' : '<span style="color: #1dd89c; font-weight: bold; margin-left: 0.5rem;"><i class="fas fa-circle" style="font-size: 0.5rem;"></i> New</span>';
                        
                        timeElement.innerHTML = `${clockIcon} ${newTimeAgo}${newBadge}`;
                        updatedCount++;
                    }
                }
            }
        });
        
        if (updatedCount > 0) {
            console.log(`Updated ${updatedCount} notification timestamps`);
        }
    }

    calculateTimeAgo(datetimeString) {
        try {
            // Parse the datetime string - handle both formats with timezone consideration
            let pastDate;
            
            if (datetimeString.includes('T')) {
                // ISO format: 2024-01-15T10:30:00
                pastDate = new Date(datetimeString);
            } else {
                // MySQL format: 2024-01-15 10:30:00
                // Assume server timezone (Philippines/Manila)
                pastDate = new Date(datetimeString.replace(' ', 'T'));
            }
            
            const now = new Date();
            
            // Calculate difference in milliseconds
            const diffMs = now.getTime() - pastDate.getTime();
            
            // Handle future dates (shouldn't happen)
            if (diffMs < 0) {
                console.warn('Future date detected:', datetimeString);
                return 'just now';
            }
            
            // Convert to seconds
            const diffSeconds = Math.floor(diffMs / 1000);
            
            return this.formatTimeAgo(diffSeconds);
            
        } catch (error) {
            console.error('Error calculating time ago:', error, 'Input:', datetimeString);
            return 'just now';
        }
    }

    formatTimeAgo(seconds) {
        if (seconds < 60) {
            return 'just now';
        } else if (seconds < 3600) {
            const minutes = Math.floor(seconds / 60);
            return minutes + (minutes === 1 ? ' minute ago' : ' minutes ago');
        } else if (seconds < 86400) {
            const hours = Math.floor(seconds / 3600);
            return hours + (hours === 1 ? ' hour ago' : ' hours ago');
        } else if (seconds < 2592000) { // 30 days
            const days = Math.floor(seconds / 86400);
            return days + (days === 1 ? ' day ago' : ' days ago');
        } else if (seconds < 31536000) { // 365 days
            const months = Math.floor(seconds / 2592000);
            return months + (months === 1 ? ' month ago' : ' months ago');
        } else {
            const years = Math.floor(seconds / 31536000);
            return years + (years === 1 ? ' year ago' : ' years ago');
        }
    }

    updateNotificationData(notifications) {
        this.notifications = notifications;
        this.updateTimestamps();
    }

    // Fetch fresh timestamps from server
    async fetchFreshTimestamps() {
        try {
            const response = await fetch('get_notification_timestamps.php');
            const data = await response.json();
            
            if (data.success) {
                console.log('Fresh timestamps fetched:', data);
                
                // Update notification elements with fresh timestamps
                Object.values(data.timestamps).forEach(timestampData => {
                    const element = document.querySelector(`[data-notification-id="${timestampData.id}"]`);
                    if (element) {
                        const timeElement = element.querySelector('.notification-time, small');
                        if (timeElement) {
                            // Find if notification is read
                            const notification = this.notifications.find(n => n.id == timestampData.id);
                            const isRead = notification ? notification.is_read : false;
                            
                            const clockIcon = '<i class="fas fa-clock"></i>';
                            const newBadge = isRead ? '' : '<span style="color: #1dd89c; font-weight: bold; margin-left: 0.5rem;"><i class="fas fa-circle" style="font-size: 0.5rem;"></i> New</span>';
                            
                            timeElement.innerHTML = `${clockIcon} ${timestampData.time_ago}${newBadge}`;
                        }
                    }
                });
                
                return true;
            } else {
                console.error('Failed to fetch fresh timestamps:', data.error);
                return false;
            }
        } catch (error) {
            console.error('Error fetching fresh timestamps:', error);
            return false;
        }
    }

    // Enhanced update method that can use server timestamps
    async updateTimestampsWithServer() {
        if (!this.isActive) return;
        
        // Try to fetch fresh timestamps from server
        const serverUpdateSuccess = await this.fetchFreshTimestamps();
        
        if (!serverUpdateSuccess) {
            // Fallback to client-side calculation
            this.updateTimestamps();
        }
    }

    destroy() {
        this.isActive = false;
        if (this.intervalId) {
            clearInterval(this.intervalId);
            this.intervalId = null;
        }
        
        // Remove event listeners
        document.removeEventListener('notificationsUpdated', this.handleNotificationUpdate);
        document.removeEventListener('notificationsRefreshed', this.handleNotificationUpdate);
        
        console.log('Notification Timestamp Updater destroyed');
    }
}

// Global instance
let timestampUpdater = null;

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    // Only initialize on notification page or pages with notifications
    if (window.location.pathname.includes('NOTIFICATION.php') || 
        document.querySelector('[data-notification-id]') ||
        document.querySelector('.notification')) {
        
        timestampUpdater = new NotificationTimestampUpdater();
        timestampUpdater.init();
        
        // Make globally available
        window.timestampUpdater = timestampUpdater;
    }
});

// Cleanup on page unload
window.addEventListener('beforeunload', function() {
    if (timestampUpdater) {
        timestampUpdater.destroy();
    }
});
