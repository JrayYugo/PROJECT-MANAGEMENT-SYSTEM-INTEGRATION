/**
 * Dashboard Event-Driven Updates
 * Handles real-time updates for dashboard statistics without manual refresh
 */
class DashboardEventManager {
    constructor() {
        this.lastNotificationEventId = 0;
        this.lastTaskEventId = 0;
        this.isPolling = false;
        this.retryCount = 0;
        this.maxRetries = 5;
        this.baseDelay = 1000; // 1 second base delay
        
        this.init();
    }

    async init() {
        console.log('Dashboard Event Manager initialized');

        // Load initial dashboard statistics, project summary, overall progress, and login logs
        await this.loadDashboardStats();
        await this.loadProjectSummary();
        await this.loadOverallProgress();
        await this.loadLoginLogs();

        // Start event polling
        this.startEventPolling();
    }

    async loadDashboardStats() {
        try {
            const response = await fetch('get_dashboard_stats.php');

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }

            const data = await response.json();

            if (data.success) {
                this.updateDashboardDisplay(data);
                console.log('Dashboard stats updated:', data);
            } else {
                console.error('Failed to load dashboard stats:', data.error);
                // Use fallback values if server returns error
                this.updateDashboardDisplay({
                    unread_notifications: data.unread_notifications || 0,
                    completed_tasks: data.completed_tasks || 0,
                    clients_waiting: data.clients_waiting || 0
                });
            }
        } catch (error) {
            console.error('Error loading dashboard stats:', error);
            // Don't update display on network errors to avoid showing zeros
        }
    }

    updateDashboardDisplay(data) {
        // Update unread notifications with animation
        const unreadElement = document.getElementById('unreadNotifications');
        if (unreadElement) {
            const oldValue = parseInt(unreadElement.textContent) || 0;
            const newValue = data.unread_notifications;

            if (oldValue !== newValue) {
                this.animateCounterUpdate(unreadElement, oldValue, newValue);
            }
        }

        // Update completed tasks (Project Last Update) with animation
        const completedElement = document.getElementById('completedTasks');
        if (completedElement) {
            const oldValue = parseInt(completedElement.textContent) || 0;
            const newValue = data.completed_tasks;

            if (oldValue !== newValue) {
                this.animateCounterUpdate(completedElement, oldValue, newValue);
            }
        }

        // Update clients waiting with animation
        const clientsElement = document.getElementById('clientsWaiting');
        if (clientsElement) {
            const oldValue = parseInt(clientsElement.textContent) || 0;
            const newValue = data.clients_waiting;

            if (oldValue !== newValue) {
                this.animateCounterUpdate(clientsElement, oldValue, newValue);
            }
        }
    }

    animateCounterUpdate(element, fromValue, toValue) {
        // Add a subtle animation class
        element.style.transition = 'all 0.3s ease';
        element.style.transform = 'scale(1.1)';
        element.style.color = '#e38b29';

        // Update the value
        element.textContent = toValue;

        // Reset animation after a short delay
        setTimeout(() => {
            element.style.transform = 'scale(1)';
            element.style.color = '';
        }, 300);
    }

    startEventPolling() {
        if (this.isPolling) return;
        
        this.isPolling = true;
        this.pollForEvents();
    }

    stopEventPolling() {
        this.isPolling = false;
    }

    async pollForEvents() {
        if (!this.isPolling) return;

        try {
            // Check for both notification events and task events
            const [notificationResponse, taskResponse] = await Promise.all([
                fetch(`get_notification_events.php?last_event_id=${this.lastNotificationEventId}`),
                fetch(`get_task_events.php?last_event_id=${this.lastTaskEventId}`)
            ]);

            const notificationData = await notificationResponse.json();
            const taskData = await taskResponse.json();

            let hasNewEvents = false;

            // Process notification events
            if (notificationData.success && notificationData.events && notificationData.events.length > 0) {
                await this.processNotificationEvents(notificationData.events);
                this.lastNotificationEventId = Math.max(...notificationData.events.map(e => e.id));
                hasNewEvents = true;
            }

            // Process task events
            if (taskData.success && taskData.events && taskData.events.length > 0) {
                await this.processTaskEvents(taskData.events);
                this.lastTaskEventId = Math.max(...taskData.events.map(e => e.id));
                hasNewEvents = true;
            }

            this.retryCount = 0; // Reset retry count on success

            if (hasNewEvents) {
                // Continue polling immediately for more events
                this.scheduleNextPoll(100); // Very short delay for rapid updates
            } else {
                // No new events, wait longer before next check
                this.scheduleNextPoll(5000); // 5 seconds when no events
            }

        } catch (error) {
            console.error('Error polling for dashboard events:', error);
            this.handleError();
        }
    }

    async processNotificationEvents(events) {
        let shouldUpdateStats = false;

        for (const event of events) {
            switch (event.event_type) {
                case 'new_notification':
                case 'notification_read':
                case 'notification_deleted':
                    shouldUpdateStats = true;
                    break;
            }
        }

        if (shouldUpdateStats) {
            await this.loadDashboardStats();
        }
    }

    async processTaskEvents(events) {
        let shouldUpdateStats = false;

        for (const event of events) {
            switch (event.event_type) {
                case 'task_created':
                case 'task_updated':
                case 'task_completed':
                case 'task_deleted':
                    shouldUpdateStats = true;
                    break;
            }
        }

        if (shouldUpdateStats) {
            await this.loadDashboardStats();
            await this.loadProjectSummary();
            await this.loadOverallProgress();
        }
    }

    scheduleNextPoll(delay) {
        if (!this.isPolling) return;
        
        setTimeout(() => {
            if (this.isPolling) {
                this.pollForEvents();
            }
        }, delay);
    }

    handleError() {
        this.retryCount++;
        
        if (this.retryCount >= this.maxRetries) {
            console.error('Max retries reached for dashboard events. Stopping polling.');
            this.stopEventPolling();
            return;
        }
        
        // Exponential backoff
        const delay = this.baseDelay * Math.pow(2, this.retryCount);
        console.log(`Dashboard event polling error. Retrying in ${delay}ms (attempt ${this.retryCount}/${this.maxRetries})`);
        
        this.scheduleNextPoll(delay);
    }

    async loadProjectSummary() {
        try {
            const response = await fetch('get_dashboard_project_summary.php');

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }

            const data = await response.json();

            if (data.success) {
                this.updateProjectSummaryDisplay(data.tasks);
                console.log('Project summary updated:', data.tasks.length, 'tasks');
            } else {
                console.error('Failed to load project summary:', data.error);
                this.updateProjectSummaryDisplay([]);
            }
        } catch (error) {
            console.error('Error loading project summary:', error);
            this.updateProjectSummaryDisplay([]);
        }
    }

    updateProjectSummaryDisplay(tasks) {
        const tbody = document.getElementById('projectSummaryTasks');
        if (!tbody) return;

        if (tasks.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4" style="text-align: center; color: #666; padding: 2rem;">No tasks created yet</td></tr>';
            return;
        }

        let html = '';
        tasks.forEach(task => {
            const formattedDate = new Date(task.due_date).toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'short',
                day: 'numeric'
            });

            const statusClass = task.display_status;
            const statusText = this.getStatusText(task.display_status);

            html += `
                <tr>
                    <td>${this.escapeHtml(task.title)}</td>
                    <td>${this.escapeHtml(task.assigned_to)}</td>
                    <td>${formattedDate}</td>
                    <td><span class="status ${statusClass}">${statusText}</span></td>
                </tr>
            `;
        });

        tbody.innerHTML = html;
    }

    getStatusText(status) {
        switch (status) {
            case 'completed':
                return 'Completed';
            case 'overdue':
                return 'Overdue';
            case 'pending':
            default:
                return 'Pending';
        }
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    async loadOverallProgress() {
        try {
            const response = await fetch('get_dashboard_overall_progress.php');

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }

            const data = await response.json();

            if (data.success) {
                this.updateOverallProgressDisplay(data.overall_progress);
                console.log('Overall progress updated:', data.overall_progress);
            } else {
                console.error('Failed to load overall progress:', data.error);
                this.updateOverallProgressDisplay(data.overall_progress);
            }
        } catch (error) {
            console.error('Error loading overall progress:', error);
            // Don't update display on network errors to avoid showing zeros
        }
    }

    updateOverallProgressDisplay(progress) {
        // Update completion percentage with animation
        const percentageElement = document.getElementById('overallPercentage');
        if (percentageElement) {
            const oldValue = parseInt(percentageElement.textContent) || 0;
            const newValue = progress.completion_percentage;

            if (oldValue !== newValue) {
                this.animateProgressUpdate(percentageElement, oldValue, newValue);
            }
        }

        // Update total tasks
        const totalElement = document.getElementById('totalTasks');
        if (totalElement) {
            const oldValue = parseInt(totalElement.textContent) || 0;
            const newValue = progress.total_tasks;

            if (oldValue !== newValue) {
                this.animateCounterUpdate(totalElement, oldValue, newValue);
            }
        }

        // Update completed tasks
        const completedElement = document.getElementById('completedTasksProgress');
        if (completedElement) {
            const oldValue = parseInt(completedElement.textContent) || 0;
            const newValue = progress.completed_tasks;

            if (oldValue !== newValue) {
                this.animateCounterUpdate(completedElement, oldValue, newValue);
            }
        }

        // Update overdue tasks
        const overdueElement = document.getElementById('overdueTasksProgress');
        if (overdueElement) {
            const oldValue = parseInt(overdueElement.textContent) || 0;
            const newValue = progress.overdue_tasks;

            if (oldValue !== newValue) {
                this.animateCounterUpdate(overdueElement, oldValue, newValue);
            }
        }

        // Update pending tasks
        const pendingElement = document.getElementById('pendingTasksProgress');
        if (pendingElement) {
            const oldValue = parseInt(pendingElement.textContent) || 0;
            const newValue = progress.pending_tasks;

            if (oldValue !== newValue) {
                this.animateCounterUpdate(pendingElement, oldValue, newValue);
            }
        }

        // Update current time
        const timeElement = document.getElementById('currentTime');
        if (timeElement) {
            timeElement.textContent = progress.current_time;
        }
    }

    animateProgressUpdate(element, fromValue, toValue) {
        // Special animation for percentage with color change
        element.style.transition = 'all 0.5s ease';
        element.style.transform = 'scale(1.2)';

        // Color based on progress
        let color = '#e38b29'; // Default orange
        if (toValue >= 80) {
            color = '#28a745'; // Green for high progress
        } else if (toValue >= 50) {
            color = '#ffc107'; // Yellow for medium progress
        } else if (toValue < 30) {
            color = '#dc3545'; // Red for low progress
        }

        element.style.color = color;
        element.textContent = toValue + '%';

        // Reset animation after delay
        setTimeout(() => {
            element.style.transform = 'scale(1)';
            element.style.color = color; // Keep the color
        }, 500);
    }

    async loadLoginLogs() {
        try {
            const response = await fetch('get_login_logs.php?limit=10');

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }

            const data = await response.json();

            if (data.success) {
                this.updateLoginLogsDisplay(data);
                console.log('Login logs updated:', data.logs.length, 'logs');
            } else {
                console.error('Failed to load login logs:', data.error);
                this.updateLoginLogsDisplay({ logs: [], statistics: { total_logins: 0, today_logins: 0, week_logins: 0 }, current_session: null });
            }
        } catch (error) {
            console.error('Error loading login logs:', error);
            this.updateLoginLogsDisplay({ logs: [], statistics: { total_logins: 0, today_logins: 0, week_logins: 0 }, current_session: null });
        }
    }

    updateLoginLogsDisplay(data) {
        // Update current session
        const currentSessionElement = document.getElementById('currentSession');
        if (currentSessionElement && data.current_session) {
            currentSessionElement.textContent = data.current_session.login_time;
        } else if (currentSessionElement) {
            currentSessionElement.textContent = 'No active session';
        }

        // Update statistics
        const totalElement = document.getElementById('totalLogins');
        if (totalElement) {
            totalElement.textContent = data.statistics.total_logins;
        }

        const todayElement = document.getElementById('todayLogins');
        if (todayElement) {
            todayElement.textContent = data.statistics.today_logins;
        }

        const weekElement = document.getElementById('weekLogins');
        if (weekElement) {
            weekElement.textContent = data.statistics.week_logins;
        }

        // Update login logs list
        const logsContainer = document.getElementById('loginLogs');
        if (!logsContainer) return;

        if (data.logs.length === 0) {
            logsContainer.innerHTML = '<div style="text-align: center; color: #666; padding: 2rem;">No login history found</div>';
            return;
        }

        let html = '';
        data.logs.forEach(log => {
            const deviceIcon = this.getDeviceIcon(log.device_type);
            const statusClass = log.session_status === 'Active' ? 'status-active' : 'status-completed';

            html += `
                <div class="login-log-item">
                    <div class="log-main-info">
                        <div class="log-time">
                            <i class="${deviceIcon} device-icon"></i>
                            ${log.login_display}
                        </div>
                        <div class="log-details">
                            ${log.browser_info} • ${log.ip_address} • ${log.login_relative}
                        </div>
                    </div>
                    <div class="log-status ${statusClass}">
                        ${log.session_status === 'Active' ? 'Active' : log.duration_display}
                    </div>
                </div>
            `;
        });

        logsContainer.innerHTML = html;
    }

    getDeviceIcon(deviceType) {
        switch (deviceType.toLowerCase()) {
            case 'mobile':
                return 'fas fa-mobile-alt';
            case 'tablet':
                return 'fas fa-tablet-alt';
            case 'desktop':
            default:
                return 'fas fa-desktop';
        }
    }

    // Method to manually refresh all dashboard components
    async refresh() {
        await this.loadDashboardStats();
        await this.loadProjectSummary();
        await this.loadOverallProgress();
        await this.loadLoginLogs();
    }
}

// Initialize dashboard event manager when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    // Only initialize on dashboard page
    if (window.location.pathname.includes('dash.php')) {
        window.dashboardEventManager = new DashboardEventManager();
    }
});

// Handle page visibility changes to pause/resume polling
document.addEventListener('visibilitychange', function() {
    if (window.dashboardEventManager) {
        if (document.hidden) {
            window.dashboardEventManager.stopEventPolling();
        } else {
            window.dashboardEventManager.startEventPolling();
            // Refresh stats when page becomes visible again
            window.dashboardEventManager.refresh();
        }
    }
});
