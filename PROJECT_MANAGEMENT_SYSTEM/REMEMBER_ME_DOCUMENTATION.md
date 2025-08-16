# Remember Me Functionality - ProManage

## Overview
The Remember Me functionality allows users to stay logged in across browser sessions by using secure, persistent tokens stored in HTTP-only cookies.

## Implementation Details

### Database Changes
- **New Table**: `remember_tokens`
  - `id` (Primary Key)
  - `user_id` (Foreign Key to users table)
  - `token_hash` (Hashed version of the token)
  - `expires_at` (Token expiration date)
  - `created_at` (Token creation timestamp)

### Security Features
1. **Secure Token Generation**: Uses `random_bytes(32)` for cryptographically secure tokens
2. **Token Hashing**: Tokens are hashed using `password_hash()` before database storage
3. **HTTP-Only Cookies**: Prevents JavaScript access to tokens
4. **SameSite Protection**: Cookies set with `SameSite=Strict`
5. **Token Expiration**: 30-day expiration with automatic cleanup
6. **One Token Per User**: New login clears existing tokens

### Files Modified

#### 1. LOGIN.php
- Added remember me checkbox handling
- Added `setRememberMeToken()` function
- Added `checkRememberMeToken()` function
- Auto-login check on page load

#### 2. session_check.php
- Added remember me token validation
- Auto-login for valid tokens

#### 3. admin_session_check.php
- Added remember me token validation for admin pages
- Maintains admin role verification

#### 4. session_check_ajax.php
- Added remember me token validation for AJAX requests
- Maintains session consistency

#### 5. logout.php
- Added token cleanup on logout
- Cookie deletion

### New Files Created

#### 1. add_remember_tokens_table.sql
- Database schema for remember tokens table
- Run this in phpMyAdmin to create the table

#### 2. cleanup_expired_tokens.php
- Maintenance script for cleaning expired tokens
- Can be run manually or via cron job

## Usage Instructions

### 1. Database Setup
```sql
-- Run this in phpMyAdmin
USE promanage;
CREATE TABLE IF NOT EXISTS `remember_tokens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `token_hash` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `expires_at` (`expires_at`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 2. User Experience
- Users can check "Remember me" during login
- If checked, they'll stay logged in for 30 days
- Logging out clears the remember me token
- Multiple devices can have separate remember me tokens

### 3. Maintenance
- Run `cleanup_expired_tokens.php` periodically to clean expired tokens
- Tokens automatically expire after 30 days
- Old tokens (60+ days) are also cleaned up as a safety measure

## Security Considerations

### Token Security
- Tokens are 64-character hex strings (256-bit entropy)
- Stored as hashed values in database
- Never logged or exposed in plain text

### Cookie Security
- HTTP-only flag prevents JavaScript access
- SameSite=Strict prevents CSRF attacks
- Secure flag should be enabled for HTTPS

### Database Security
- Foreign key constraints ensure data integrity
- Automatic cleanup prevents token accumulation
- User deletion cascades to token deletion

## Testing

### Test Cases
1. **Basic Remember Me**: Check box, login, close browser, return - should auto-login
2. **Token Expiration**: Wait 30 days or manually expire token - should require login
3. **Logout Clearing**: Login with remember me, logout - should require login on return
4. **Multiple Devices**: Login with remember me on multiple devices - all should work
5. **Admin Users**: Admin users with remember me should maintain admin access

### Manual Testing
1. Login with remember me checked
2. Close browser completely
3. Reopen browser and navigate to any protected page
4. Should automatically log in without credentials

## Troubleshooting

### Common Issues
1. **Tokens not working**: Check if `remember_tokens` table exists
2. **Auto-login failing**: Check error logs for database connection issues
3. **Cookies not set**: Verify cookie settings and domain configuration

### Error Logging
- All remember me operations are logged to PHP error log
- Check logs for debugging information

## Future Enhancements
- Device management (view/revoke active sessions)
- Configurable token expiration
- Email notifications for new device logins
- Token rotation on each use
