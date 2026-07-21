# Follow Notification Setup

## Step 1: Run Database Migration

Open phpMyAdmin and run this SQL:

```sql
USE rwanda_talent_show;

ALTER TABLE notifications
ADD COLUMN from_user_id INT AFTER user_id;

ALTER TABLE notifications
ADD INDEX idx_from_user_id (from_user_id);
```

## Step 2: Files Already Updated

The following files have been automatically updated:
- `ajax/follow.php` - Stores `from_user_id` in notifications
- `user/notifications.php` - Shows follow notifications with follow-back button
- `database/add_from_user_id.sql` - Migration file (if needed)

## How It Works:

1. **User A follows User B**
2. **Notification created** with User A's info
3. **User B sees notification** with:
   - User A's profile picture
   - "User A started following you" text
   - "Follow back" button
4. **User B clicks "Follow back"** → automatically follows User A
5. **Button changes** to "Following"

## Features:
- ✅ Shows follower's profile picture
- ✅ "Follow back" button for new followers
- ✅ Button changes to "Following" after follow-back
- ✅ Works with existing notification system
- ✅ Database-efficient queries
