// Event-Driven Notification System - No Time Dependencies
// Prevent duplicate class declaration
if (typeof EventDrivenNotificationSystem === 'undefined') {
class EventDrivenNotificationSystem {
    constructor() {
        this.isActive = true;
        this.lastEventId = 0;
        this.shownToastIds = new Set();
        this.lastNotificationCount = 0;
        this.isPolling = false;
        this.pollTimeout = null;
        this.retryCount = 0;
        this.maxRetries = 3;
        this.baseRetryDelay = 1000; // 1 second
        this.init();
    }

    init() {
        // Load previously shown toast IDs
        this.loadShownToastIds();
        
        // Get initial state
        this.getInitialState();
        
        // Handle page visibility changes
        document.addEventListener('visibilitychange', () => {
            this.isActive = !document.hidden;
            if (this.isActive) {
                this.checkForEvents();
            }
        });
        
        // Handle window focus
        window.addEventListener('focus', () => {
            this.isActive = true;
            this.checkForEvents();
        });
        
        // Handle page unload
        window.addEventListener('beforeunload', () => {
            this.destroy();
        });
    }

    async getInitialState() {
        try {
            // Get current notification count and last event ID
            const response = await fetch('get_notification_state.php');
            const data = await response.json();
            
            if (data.success) {
                this.lastNotificationCount = data.unread_count;
                this.lastEventId = data.last_event_id || 0;
                this.displayBadge(data.unread_count);
                
                // Start event polling only if there might be events
                this.startEventPolling();
            } else {
                console.error('Failed to get initial notification state:', data.error);
                this.handleError();
            }
        } catch (error) {
            console.error('Error getting initial notification state:', error);
            this.handleError();
        }
    }

    startEventPolling() {
        if (this.isPolling) return;
        
        this.isPolling = true;
        this.checkForEvents();
    }

    async checkForEvents() {
        if (!this.isActive || !this.isPolling) return;

        try {
            // Only check for events newer than our last processed event
            const response = await fetch(`get_notification_events.php?last_event_id=${this.lastEventId}`);
            const data = await response.json();
            
            if (data.success) {
                this.retryCount = 0; // Reset retry count on success
                
                if (data.events && data.events.length > 0) {
                    // Process new events
                    await this.processEvents(data.events);
                    
                    // Update last event ID
                    this.lastEventId = Math.max(...data.events.map(e => e.id));
                    
                    // Continue polling immediately for more events
                    this.scheduleNextPoll(100); // Very short delay for rapid updates
                } else {
                    // No new events, wait longer before next check
                    this.scheduleNextPoll(5000); // 5 seconds when no events
                }
            } else {
                console.error('Failed to get notification events:', data.error);
                this.handleError();
            }
        } catch (error) {
            console.error('Error checking for notification events:', error);
            this.handleError();
        }
    }

    async processEvents(events) {
        let notificationCountChanged = false;
        let newNotifications = [];

        for (const event of events) {
            switch (event.event_type) {
                case 'new_notification':
                    notificationCountChanged = true;
                    
                    // Parse event data
                    const eventData = typeof event.event_data === 'string' 
                        ? JSON.parse(event.event_data) 
                        : event.event_data;
                    
                    newNotifications.push({
                        id: eventData.notification_id,
                        type: eventData.type,
                        title: eventData.title,
                        message: eventData.message,
                        created_at: eventData.created_at
                    });
                    break;
                    
                case 'notification_read':
                case 'notification_deleted':
                    notificationCountChanged = true;
                    break;
            }
        }

        // Update notification count if changed
        if (notificationCountChanged) {
            await this.updateNotificationCount();
        }

        // Show toast notifications for new notifications
        if (newNotifications.length > 0) {
            this.handleNewNotifications(newNotifications);
        }

        // Trigger page refresh if we're on notification page
        if (notificationCountChanged && window.location.pathname.includes('NOTIFICATION.php')) {
            if (window.refreshNotifications) {
                window.refreshNotifications();
                // Note: refreshNotifications() calls displayNotifications() which already updates statistics
            }
        }
    }

    async updateNotificationCount() {
        try {
            const response = await fetch('get_notification_count.php');
            const data = await response.json();

            if (data.success) {
                this.lastNotificationCount = data.unread_count;
                this.displayBadge(data.unread_count);
            }
        } catch (error) {
            console.error('Error updating notification count:', error);
        }
    }

    handleNewNotifications(notifications) {
        // Filter out notifications we've already shown
        const unshownNotifications = notifications.filter(notification => 
            !this.shownToastIds.has(notification.id)
        );

        if (unshownNotifications.length > 0) {
            // Mark these notifications as shown
            unshownNotifications.forEach(notification => {
                this.shownToastIds.add(notification.id);
            });

            // Store in sessionStorage
            sessionStorage.setItem('shownToastIds', JSON.stringify([...this.shownToastIds]));

            // Show toast notification if not on notification page
            if (!window.location.pathname.includes('NOTIFICATION.php')) {
                const message = unshownNotifications.length === 1 
                    ? `New notification: ${unshownNotifications[0].title}`
                    : `You have ${unshownNotifications.length} new notifications!`;
                
                this.createToastNotification(message, unshownNotifications[0]);
            }
        }
    }

    scheduleNextPoll(delay) {
        if (this.pollTimeout) {
            clearTimeout(this.pollTimeout);
        }
        
        this.pollTimeout = setTimeout(() => {
            this.checkForEvents();
        }, delay);
    }

    handleError() {
        this.retryCount++;
        
        if (this.retryCount <= this.maxRetries) {
            const retryDelay = this.baseRetryDelay * Math.pow(2, this.retryCount - 1); // Exponential backoff
            console.log(`Retrying in ${retryDelay}ms (attempt ${this.retryCount}/${this.maxRetries})`);
            this.scheduleNextPoll(retryDelay);
        } else {
            console.error('Max retries reached, stopping event polling');
            this.isPolling = false;
            // Fallback to manual refresh after 30 seconds
            setTimeout(() => {
                this.retryCount = 0;
                this.startEventPolling();
            }, 30000);
        }
    }

    displayBadge(count) {
        const badge = document.querySelector('.notification-badge');
        if (badge) {
            if (count > 0) {
                badge.textContent = count > 99 ? '99+' : count;
                badge.style.display = 'block';
            } else {
                badge.style.display = 'none';
            }
        }
    }

    createToastNotification(message, notification) {
        // Remove any existing toast
        const existingToast = document.querySelector('.notification-toast');
        if (existingToast) {
            existingToast.remove();
        }

        // Create toast element
        const toast = document.createElement('div');
        toast.className = 'notification-toast';
        toast.innerHTML = `
            <div class="toast-content">
                <div class="toast-icon">
                    <i class="fas fa-bell"></i>
                </div>
                <div class="toast-message">
                    <strong>New Notification</strong>
                    <p>${message}</p>
                </div>
                <button class="toast-close" onclick="this.closest('.notification-toast').remove()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;

        // Add styles if not already present
        if (!document.querySelector('#notification-toast-styles')) {
            const styles = document.createElement('style');
            styles.id = 'notification-toast-styles';
            styles.textContent = `
                .notification-toast {
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    background: white;
                    border: 1px solid #ddd;
                    border-radius: 8px;
                    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                    z-index: 10000;
                    min-width: 300px;
                    max-width: 400px;
                    animation: slideInRight 0.3s ease-out;
                }
                .toast-content {
                    display: flex;
                    align-items: flex-start;
                    padding: 16px;
                    gap: 12px;
                }
                .toast-icon {
                    color: #007bff;
                    font-size: 20px;
                    margin-top: 2px;
                }
                .toast-message {
                    flex: 1;
                }
                .toast-message strong {
                    display: block;
                    margin-bottom: 4px;
                    color: #333;
                }
                .toast-message p {
                    margin: 0;
                    color: #666;
                    font-size: 14px;
                    line-height: 1.4;
                }
                .toast-close {
                    background: none;
                    border: none;
                    color: #999;
                    cursor: pointer;
                    font-size: 16px;
                    padding: 0;
                    width: 20px;
                    height: 20px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                }
                .toast-close:hover {
                    color: #666;
                }
                @keyframes slideInRight {
                    from {
                        transform: translateX(100%);
                        opacity: 0;
                    }
                    to {
                        transform: translateX(0);
                        opacity: 1;
                    }
                }
            `;
            document.head.appendChild(styles);
        }

        // Add to page
        document.body.appendChild(toast);

        // Auto-remove after 5 seconds
        setTimeout(() => {
            if (toast.parentNode) {
                toast.remove();
            }
        }, 5000);
    }

    loadShownToastIds() {
        try {
            const stored = sessionStorage.getItem('shownToastIds');
            if (stored) {
                this.shownToastIds = new Set(JSON.parse(stored));
            }
        } catch (error) {
            console.error('Error loading shown toast IDs:', error);
            this.shownToastIds = new Set();
        }
    }

    clearShownToasts() {
        this.shownToastIds.clear();
        sessionStorage.removeItem('shownToastIds');
    }

    // Manual refresh method for fallback
    async manualRefresh() {
        await this.getInitialState();
    }

    // Compatibility method for existing code
    async updateBadge() {
        await this.updateNotificationCount();
    }

    // Note: Statistics refresh is handled automatically by displayNotifications()
    // No separate statistics refresh needed

    destroy() {
        this.isActive = false;
        this.isPolling = false;
        if (this.pollTimeout) {
            clearTimeout(this.pollTimeout);
        }
    }
}

// Initialize the event-driven notification system
let notificationSystem;
document.addEventListener('DOMContentLoaded', function() {
    notificationSystem = new EventDrivenNotificationSystem();

    // Make it globally available for debugging and manual refresh
    window.notificationBadge = notificationSystem;
});

} // End of EventDrivenNotificationSystem class check
