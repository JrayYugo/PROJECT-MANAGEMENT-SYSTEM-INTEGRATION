# Notification System Rules

## 📋 **Implemented Notification Rules**

### **🔒 Read/Unread Rules**

1. **✅ Can Mark as Read**: Users can mark unread notifications as read
2. **❌ Cannot Unmark**: Once a notification is marked as read, it CANNOT be unmarked
3. **🔒 Disabled State**: Read notifications show a disabled checkbox that cannot be unchecked

### **🗑️ Delete Rules**

1. **❌ Cannot Delete Unread**: Users CANNOT delete notifications that are unread
2. **✅ Can Delete Read**: Users can ONLY delete notifications that have been marked as read
3. **🚫 Disabled Button**: Delete button is disabled and grayed out for unread notifications

### **🎨 Visual Indicators**

#### **Unread Notifications**
- ⬜ **Checkbox**: Empty, clickable to mark as read
- 🗑️ **Delete Button**: Disabled, grayed out, shows tooltip "Mark as read first to delete"
- 💡 **Tooltip**: "Mark as read" on checkbox

#### **Read Notifications**
- ✅ **Checkbox**: Checked, disabled, cannot be unchecked
- 🗑️ **Delete Button**: Enabled, red color, clickable
- 💡 **Tooltip**: "Read (cannot be unmarked)" on checkbox, "Delete notification" on delete button

### **⚠️ User Feedback**

#### **Attempt to Unmark Read Notification**
```
Alert: "Cannot unmark a read notification. Once marked as read, it cannot be changed."
```

#### **Attempt to Delete Unread Notification**
```
Alert: "You can only delete notifications that have been marked as read. Please mark this notification as read first."
```

### **🔧 Backend Validation**

#### **toggle_notification_read.php**
- ✅ Allows marking unread notifications as read
- ❌ Prevents unmarking read notifications
- ❌ Rejects requests to set is_read = 0

#### **delete_notification.php**
- ✅ Allows deletion of read notifications only
- ❌ Prevents deletion of unread notifications
- 🔍 Validates notification is_read status before deletion

### **🎯 User Workflow**

1. **New Notification Arrives**
   - Shows as unread with empty checkbox
   - Delete button is disabled and grayed out

2. **User Marks as Read**
   - Checkbox becomes checked and disabled
   - Delete button becomes enabled and red
   - Notification moves to "read" state permanently

3. **User Can Delete**
   - Only after marking as read
   - Confirmation dialog appears
   - Notification is permanently removed

### **🛡️ Security Features**

- **User Ownership**: All operations verify notification belongs to current user
- **Status Validation**: Backend validates current notification status
- **Prevent Manipulation**: Frontend and backend both enforce rules
- **Error Handling**: Graceful error messages for invalid operations

### **📊 Statistics Impact**

- **Total**: Shows all notifications (read + unread)
- **Read**: Shows count of read notifications
- **Unread**: Shows count of unread notifications
- **Auto-Update**: Statistics update automatically when status changes

### **🔄 Event-Driven Updates**

- **Real-time**: Changes reflect immediately without page refresh
- **Badge Updates**: Notification badge updates automatically
- **Toast Clearing**: Read notifications removed from toast memory
- **No Polling**: Uses event-driven system, no constant server requests

## 🎯 **Summary**

This notification system implements a **one-way read state** where:
- Notifications start as **unread** and **undeletable**
- Users can **mark as read** (one-time action)
- Once **read**, they become **deletable** but **cannot be unmarked**
- This ensures important notifications are acknowledged before removal
- Provides clear visual feedback and prevents accidental actions
