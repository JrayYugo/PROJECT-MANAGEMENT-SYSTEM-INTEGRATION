/**
 * Task Event-Driven System
 * Provides real-time task status updates across all pages without manual refresh
 * Similar to the notification system but for task updates
 */

class TaskEventDrivenSystem {
    constructor() {
        this.lastTaskEventId = 0;
        this.lastUserEventId = 0;
        this.isPolling = false;
        this.isActive = true;
        this.retryCount = 0;
        this.maxRetries = 5;
        this.pollTimeout = null;

        // Initialize the system
        this.init();
    }

    async init() {
        try {
            // Get initial state
            await this.getInitialState();
            
            // Handle page visibility changes
            document.addEventListener('visibilitychange', () => {
                if (document.hidden) {
                    this.isActive = false;
                    this.stopPolling();
                } else {
                    this.isActive = true;
                    this.startEventPolling();
                }
            });
            
            // Handle page unload
            window.addEventListener('beforeunload', () => {
                this.stopPolling();
            });
            
        } catch (error) {
            console.error('Failed to initialize task event system:', error);
            this.handleError();
        }
    }

    async getInitialState() {
        try {
            // Start with event ID 0 to get all unconsumed events
            this.lastTaskEventId = 0;
            this.lastUserEventId = 0;

            // Start event polling
            this.startEventPolling();

        } catch (error) {
            console.error('Error getting initial task event state:', error);
            this.handleError();
        }
    }

    startEventPolling() {
        if (this.isPolling) return;
        
        this.isPolling = true;
        this.checkForEvents();
    }

    stopPolling() {
        this.isPolling = false;
        if (this.pollTimeout) {
            clearTimeout(this.pollTimeout);
            this.pollTimeout = null;
        }
    }

    async checkForEvents() {
        if (!this.isActive || !this.isPolling) return;

        try {
            // Check for both task events and user events
            const [taskResponse, userResponse] = await Promise.all([
                fetch(`get_task_events.php?last_event_id=${this.lastTaskEventId}`),
                fetch(`get_user_events.php?last_event_id=${this.lastUserEventId}`)
            ]);

            const taskData = await taskResponse.json();
            const userData = await userResponse.json();

            let hasNewEvents = false;

            if (taskData.success && taskData.events && taskData.events.length > 0) {
                // Process new task events
                await this.processTaskEvents(taskData.events);

                // Update last task event ID
                this.lastTaskEventId = Math.max(...taskData.events.map(e => e.id));
                hasNewEvents = true;
            }

            if (userData.success && userData.events && userData.events.length > 0) {
                console.log('Processing', userData.events.length, 'new user events');
                // Process new user events
                await this.processUserEvents(userData.events);

                // Update last user event ID
                this.lastUserEventId = Math.max(...userData.events.map(e => e.id));
                hasNewEvents = true;
            }

            if (hasNewEvents) {
                this.retryCount = 0; // Reset retry count on success
                // Continue polling immediately for more events
                this.scheduleNextPoll(100); // Very short delay for rapid updates
            } else {
                // No new events, wait longer before next check
                this.scheduleNextPoll(5000); // 5 seconds when no events
            }

        } catch (error) {
            console.error('Error checking for events:', error);
            this.handleError();
        }
    }

    async processTaskEvents(events) {
        for (const event of events) {
            switch (event.event_type) {
                case 'task_created':
                    await this.handleTaskCreated(event);
                    break;

                case 'task_updated':
                    await this.handleTaskUpdated(event);
                    break;

                case 'task_completed':
                    await this.handleTaskCompleted(event);
                    break;

                case 'task_deleted':
                    await this.handleTaskDeleted(event);
                    break;
            }
        }
    }

    async processUserEvents(events) {
        for (const event of events) {
            console.log('Processing user event:', event.event_type, event);
            switch (event.event_type) {
                case 'user_profile_updated':
                    await this.handleUserProfileUpdated(event);
                    break;

                case 'user_eligible_for_tasks':
                    await this.handleUserEligibleForTasks(event);
                    break;

                default:
                    console.log('Unknown user event type:', event.event_type);
            }
        }
    }

    async handleTaskCreated(event) {
        console.log('Task created event:', event);
        this.refreshTaskDisplays();
    }

    async handleTaskUpdated(event) {
        console.log('Task updated event:', event);
        this.refreshTaskDisplays();

        // Task status change notifications are handled by the notification system
        // No toast notifications needed here
    }

    async handleTaskCompleted(event) {
        console.log('Task completed event:', event);
        this.refreshTaskDisplays();
    }

    async handleTaskDeleted(event) {
        console.log('Task deleted event:', event);
        this.refreshTaskDisplays();
    }

    async handleUserProfileUpdated(event) {
        console.log('User profile updated event:', event);
        this.refreshUserDropdown();
    }

    async handleUserEligibleForTasks(event) {
        console.log('User eligible for tasks event:', event);
        console.log('User data:', event.event_data);

        // Refresh the user dropdown immediately
        this.refreshUserDropdown();

        console.log('User dropdown refresh completed for:', event.event_data.display_name);
    }

    refreshTaskDisplays() {
        // Refresh task displays on different pages
        if (typeof loadTasks === 'function') {
            // BOARDS.php
            loadTasks();
        }

        if (typeof loadProjectTasks === 'function') {
            // PROJECT.php
            loadProjectTasks();
        }

        // Refresh any other task-related displays
        if (typeof updateStats === 'function') {
            // Only call updateStats on pages where it doesn't require parameters
            // BOARDS.php has updateStats() with no parameters for task statistics
            // NOTIFICATION.php has updateStats(total, read, unread) which we should avoid
            if (window.location.pathname.includes('BOARDS.php') ||
                window.location.pathname.includes('test_')) {
                // Safe to call updateStats without parameters on these pages
                setTimeout(updateStats, 500); // Small delay to ensure tasks are loaded first
            }
            // Skip calling updateStats on other pages to avoid parameter mismatches
        }
    }

    refreshUserDropdown() {
        // Refresh user dropdown on pages that have it
        if (typeof loadUsers === 'function') {
            console.log('Refreshing user dropdown due to user eligibility change');
            // BOARDS.php and other pages with user assignment dropdown
            loadUsers();
        } else {
            console.log('loadUsers function not available on this page');
        }
    }

    // showTaskStatusToast function removed - task status changes are handled by notification system

    // showUserEligibilityToast function removed - no toast notifications for user eligibility

    getStatusText(status) {
        switch (status) {
            case 'completed':
                return 'Completed';
            case 'in_progress':
                return 'In Progress';
            case 'pending':
                return 'Pending';
            default:
                return status;
        }
    }

    // createTaskToast function removed - task status changes are handled by notification system

    // createUserToast function removed - no toast notifications for user eligibility

    getStatusColor(status) {
        switch (status) {
            case 'completed':
                return '#28a745';
            case 'in_progress':
                return '#ffc107';
            case 'pending':
                return '#1dd89c';
            default:
                return '#6c757d';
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
            // Exponential backoff: 2^retryCount seconds, max 30 seconds
            const delay = Math.min(Math.pow(2, this.retryCount) * 1000, 30000);
            console.log(`Task event system error, retrying in ${delay/1000} seconds (attempt ${this.retryCount}/${this.maxRetries})`);
            this.scheduleNextPoll(delay);
        } else {
            console.error('Task event system failed after maximum retries, stopping polling');
            this.stopPolling();
        }
    }
}

// Initialize the task event-driven system
let taskEventSystem;
document.addEventListener('DOMContentLoaded', function() {
    taskEventSystem = new TaskEventDrivenSystem();
    
    // Make it globally available for debugging
    window.taskEventSystem = taskEventSystem;
});
