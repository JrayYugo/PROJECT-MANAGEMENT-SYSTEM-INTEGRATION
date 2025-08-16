# Event-Driven Notification System

## Overview

The ProManage notification system has been upgraded from time-based polling to an event-driven architecture that only fetches notifications when they are actually created or updated. This eliminates the constant reloading issue and significantly improves performance.

## What Changed

### Before (Time-Based System)
- **NOTIFICATION.php**: Refreshed every 10 seconds with `setInterval(loadNotifications, 10000)`
- **notification_realtime_simple.js**: Checked every 3 seconds with `setInterval(..., 3000)`
- **notification_badge.js**: Updated every 15 seconds with `setInterval(..., 15000)`
- **notification_stream.php**: Server-side polling every 1 second with heartbeats every 5 seconds

This created a constant reloading loop where different systems were continuously checking for updates at different intervals.

### After (Event-Driven System)
- **Single notification system**: `notification_event_driven.js`
- **Database triggers**: Automatically create events when notifications are inserted or updated
- **Event polling**: Only checks for new events, not time-based
- **Efficient querying**: Uses event IDs to fetch only new events since last check

## New Database Structure

### notification_queue Table
```sql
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
```

### notification_events Table
```sql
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
```

### Database Triggers

#### after_notification_insert
Automatically creates queue and event entries when a new notification is inserted.

#### after_notification_update
Creates an event when a notification is marked as read.

## How It Works

1. **Notification Creation**: When a task is assigned, the trigger automatically:
   - Adds entry to `notification_queue`
   - Creates event in `notification_events`

2. **Event Polling**: The JavaScript system:
   - Polls for events using the last processed event ID
   - Only fetches new events since last check
   - Marks events as consumed after processing

3. **Real-time Updates**: When events are found:
   - Updates notification badge immediately
   - Shows toast notifications
   - Refreshes notification page if open

4. **Automatic Cleanup**: Old events are automatically cleaned up:
   - Consumed events older than 1 hour
   - Unconsumed events older than 24 hours
   - Processed queue entries older than 7 days

## Files Updated

### New Files
- `notification_event_driven.js` - Main event-driven notification system
- `get_notification_state.php` - Gets initial notification state and last event ID
- `get_notification_events.php` - Fetches new events since last check
- `migrate_event_driven_notifications.php` - Database migration script
- `cleanup_notification_events.php` - Cleanup script for old events
- `test_event_driven_notifications.php` - Test page for the new system

### Updated Files
- `promanage_database.sql` - Added new tables and triggers
- `NOTIFICATION.php` - Removed time-based polling, added event-driven refresh
- `BOARDS.php` - Updated to use new notification system
- `Settings.php` - Updated to use new notification system
- `dash.php` - Updated to use new notification system
- `PROFILE.php` - Updated to use new notification system
- `PROJECT.php` - Updated to use new notification system

### Deprecated Files (No Longer Used)
- `notification_badge.js` - Replaced by event-driven system
- `notification_realtime.js` - Replaced by event-driven system
- `notification_realtime_simple.js` - Replaced by event-driven system
- `notification_stream.php` - Replaced by event-driven system

## Migration Instructions

1. **Run the migration script**:
   ```
   http://your-domain/migrate_event_driven_notifications.php
   ```

2. **Test the system**:
   ```
   http://your-domain/test_event_driven_notifications.php
   ```

3. **Create a test notification**:
   - Go to Board page
   - Create a task assigned to another user
   - Check that notifications appear immediately

## Performance Benefits

- **Reduced Server Load**: No constant polling every few seconds
- **Faster Response**: Immediate updates when events occur
- **Better User Experience**: No more constant page refreshing
- **Scalable**: System only works when there are actual events
- **Efficient**: Uses database indexes and event IDs for fast queries

## Monitoring and Debugging

Use the test page (`test_event_driven_notifications.php`) to:
- Monitor system status
- View event logs
- Check polling statistics
- Test manual refresh
- Simulate user activity

## Automatic Cleanup

The system includes automatic cleanup to prevent database bloat:
- Run `cleanup_notification_events.php` periodically (can be set up as a cron job)
- Or add cleanup logic to your existing maintenance scripts

## Troubleshooting

If notifications aren't working:

1. Check that the migration ran successfully
2. Verify database triggers exist: `SHOW TRIGGERS LIKE 'notifications'`
3. Check browser console for JavaScript errors
4. Use the test page to monitor system activity
5. Verify that new events are being created in `notification_events` table

## Future Enhancements

The event-driven architecture makes it easy to add:
- WebSocket support for true real-time updates
- Push notifications for mobile devices
- Email notifications for important events
- Notification preferences and filtering
- Bulk notification operations
