# Clickable Notifications Setup

## Step 1: Run Database Migration

Open phpMyAdmin and run this SQL:

```sql
USE rwanda_talent_show;

-- Add video_id and comment_id to notifications
ALTER TABLE notifications
ADD COLUMN video_id INT AFTER from_user_id,
ADD COLUMN comment_id INT AFTER video_id;

-- Add indexes
ALTER TABLE notifications
ADD INDEX idx_video_id (video_id),
ADD INDEX idx_comment_id (comment_id);
```

## Step 2: Files Already Updated

The following files have been automatically updated:

✅ `ajax/comment.php` - Stores video_id + comment_id in notifications
✅ `ajax/like.php` - Creates like notifications with video_id
✅ `ajax/follow.php` - Stores from_user_id in notifications
✅ `user/notifications.php` - Makes notifications clickable with follow-back

## How It Works:

### **Comment Notifications:**
1. User A comments on User B's video
2. Notification created with video_id and comment_id
3. User B sees notification: "User A commented on your video"
4. User B **clicks the notification** → taken directly to the video
5. User B sees the comment at the video

### **Like Notifications:**
1. User A likes User B's video
2. Notification created with video_id
3. User B sees notification: "User A liked your video"
4. User B **clicks the notification** → taken directly to the video
5. User B sees the video that was liked

### **Follow Notifications:**
1. User A follows User B
2. Notification created with from_user_id (follower's ID)
3. User B sees notification with:
   - User A's profile picture
   - "User A started following you"
   - **"Follow back" button**
4. User B clicks "Follow back" → automatically follows User A
5. Button changes to "Following"

## Features:
- ✅ Clickable comment notifications → take you to video
- ✅ Clickable like notifications → take you to video
- ✅ Follow notifications show profile picture
- ✅ "Follow back" button on follow notifications
- ✅ Button changes to "Following" after follow-back
- ✅ All notifications work seamlessly together
- ✅ Database-efficient with proper indexes

## Notification Types:

| Type | Clickable? | Links To |
|------|------------|----------|
| Comment | ✅ Yes | Video page |
| Like | ✅ Yes | Video page |
| Follow | ✅ Yes (with button) | Follow back action |
| Message | ❌ No | - |
| System | ❌ No | - |

## Quick Setup Summary:

1. **Run the SQL migration** in phpMyAdmin
2. **All files already updated** - no changes needed
3. **Test it out!** Create comments/likes/follows and see notifications
