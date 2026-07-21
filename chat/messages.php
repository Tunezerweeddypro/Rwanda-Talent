<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$myId = (int) $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send'])) {
    $csrf_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if (verifyCSRF($csrf_token)) {
        $receiverId = (int)(isset($_POST['receiver_id']) ? $_POST['receiver_id'] : 0);
        $message    = sanitize(isset($_POST['message'])  ? $_POST['message']    : '');
        if ($receiverId && $receiverId !== $myId && !empty($message)) {
            $pdo->prepare('INSERT INTO messages (sender_id, receiver_id, message) VALUES (?,?,?)')
                ->execute(array($myId, $receiverId, $message));
            $notifText = sanitize(isset($_SESSION['username']) ? $_SESSION['username'] : '') . ' sent you a message.';
            $pdo->prepare('INSERT INTO notifications (user_id, from_user_id, notification_text, type) VALUES (?,?,?,"message")')
                ->execute(array($receiverId, $myId, $notifText));
        }
    }
    $rid = isset($_POST['receiver_id']) ? (int)$_POST['receiver_id'] : 0;
    header('Location: ' . $_SERVER['PHP_SELF'] . '?with=' . $rid);
    exit();
}

$withId = isset($_GET['with']) ? (int)$_GET['with'] : 0;

// Get existing conversations with last message
$convsStmt = $pdo->prepare('
    SELECT DISTINCT
        CASE WHEN m.sender_id = ? THEN m.receiver_id ELSE m.sender_id END AS other_id,
        MAX(m.created_at) AS last_time,
        (SELECT message FROM messages 
         WHERE (sender_id = ? AND receiver_id = other_id) 
            OR (sender_id = other_id AND receiver_id = ?)
         ORDER BY created_at DESC LIMIT 1) AS last_message,
        SUM(CASE WHEN m.sender_id != ? AND m.receiver_id = ? AND m.is_seen = 0 THEN 1 ELSE 0 END) AS unread
    FROM messages m
    WHERE m.sender_id = ? OR m.receiver_id = ?
    GROUP BY other_id ORDER BY last_time DESC LIMIT 30
');
$convsStmt->execute(array($myId, $myId, $myId, $myId, $myId, $myId, $myId));
$convIds = $convsStmt->fetchAll();

$conversations = array();
$convUserIds = array();
foreach ($convIds as $row) {
    $uStmt = $pdo->prepare('SELECT user_id, username, full_name, profile_image FROM users WHERE user_id=? LIMIT 1');
    $uStmt->execute(array($row['other_id']));
    $u = $uStmt->fetch();
    if ($u) {
        $u['unread']       = (int) $row['unread'];
        $u['last_time']    = $row['last_time'];
        $u['last_message'] = $row['last_message'];
        $u['has_conv']     = true;
        $conversations[]   = $u;
        $convUserIds[]     = $row['other_id'];
    }
}

// Get followers who aren't in conversations yet
$followersStmt = $pdo->prepare('
    SELECT u.user_id, u.username, u.full_name, u.profile_image
    FROM followers f
    JOIN users u ON f.follower_id = u.user_id
    WHERE f.following_id = ? AND f.follower_id != ?
    ORDER BY f.follow_id DESC
');
$followersStmt->execute(array($myId, $myId));
$followers = $followersStmt->fetchAll();

// Add followers to the list if they're not already in conversations
foreach ($followers as $follower) {
    if (!in_array($follower['user_id'], $convUserIds)) {
        $follower['has_conv'] = false;
        $follower['unread'] = 0;
        $conversations[] = $follower;
    }
}

$messages = array();
$chatUser = null;
if ($withId) {
    $uStmt = $pdo->prepare('SELECT user_id, username, full_name, profile_image FROM users WHERE user_id=? LIMIT 1');
    $uStmt->execute(array($withId));
    $chatUser = $uStmt->fetch();
    if ($chatUser) {
        $msgStmt = $pdo->prepare('
            SELECT m.message_id, m.sender_id, m.receiver_id, m.message, m.media_file, m.is_seen, m.created_at, u.username, u.profile_image FROM messages m
            JOIN users u ON m.sender_id = u.user_id
            WHERE (m.sender_id=? AND m.receiver_id=?) OR (m.sender_id=? AND m.receiver_id=?)
            ORDER BY m.created_at ASC LIMIT 100
        ');
        $msgStmt->execute(array($myId, $withId, $withId, $myId));
        $messages = $msgStmt->fetchAll();
        $pdo->prepare('UPDATE messages SET is_seen=1 WHERE sender_id=? AND receiver_id=? AND is_seen=0')
            ->execute(array($withId, $myId));
    }
}

$csrf = generateCSRF();
?>
<?php $GLOBALS['_hide_catbar'] = true; ?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Messages - impano yawe</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="../assets/css/style.css" rel="stylesheet">
<link href="../assets/css/modern-ui.css" rel="stylesheet">
<style>
/* Compact Messages Page */
.page-container{display:flex;flex-direction:column;min-height:calc(100vh - 64px);background:var(--bg);}
.content-area{flex:1;padding-top:0;}
.inbox-wrap{display:flex;height:calc(100vh - 64px);overflow:hidden;background:var(--bg);max-width:1400px;margin:0 auto;width:100%;}
.inbox-sidebar{width:320px;border-right:1px solid var(--border);background:var(--bg2);display:flex;flex-direction:column;flex-shrink:0;}
.inbox-header{padding:16px;border-bottom:1px solid var(--border);background:var(--bg2);display:flex;justify-content:space-between;align-items:center;}
.inbox-header h5{font-family:'Poppins',sans-serif;margin:0;color:var(--text);font-size:16px;font-weight:600;}
.inbox-header-actions{display:flex;gap:12px;}
.inbox-header-actions i{color:var(--text-muted);font-size:16px;cursor:pointer;transition:color 0.2s;}
.inbox-header-actions i:hover{color:var(--text);}
.conv-item{display:flex;align-items:center;gap:12px;padding:10px 16px;cursor:pointer;transition:background 0.2s;text-decoration:none;color:var(--text);border-bottom:1px solid var(--border);}
.conv-item:hover,.conv-item.active{background:var(--bg3);}
.conv-item img{width:44px;height:44px;border-radius:50%;object-fit:cover;border:2px solid var(--border-md);}
.conv-item-content{flex:1;min-width:0;display:flex;flex-direction:column;gap:2px;}
.conv-item-name{font-weight:600;font-size:13px;color:var(--text);display:flex;align-items:center;gap:6px;}
.conv-item-preview{font-size:12px;color:var(--text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.unread-dot{width:8px;height:8px;border-radius:50%;background:var(--primary);margin-left:auto;flex-shrink:0;}
.follower-badge{background:#2ecc71;color:#fff;font-size:9px;padding:2px 6px;border-radius:8px;font-weight:600;}
.chat-area{flex:1;display:flex;flex-direction:column;background:var(--bg);border-left:1px solid var(--border);}
.chat-header{padding:12px 16px;border-bottom:1px solid var(--border);background:var(--bg2);display:flex;align-items:center;justify-content:space-between;}
.chat-header-left{display:flex;align-items:center;gap:10px;}
.chat-header img{width:36px;height:36px;border-radius:50%;object-fit:cover;border:2px solid var(--border-md);}
.chat-header-name{font-weight:600;color:var(--text);font-size:14px;}
.chat-header-username{color:var(--text-muted);font-size:12px;}
.chat-header-actions{display:flex;gap:12px;}
.chat-header-actions i{color:var(--text-muted);font-size:16px;cursor:pointer;transition:color 0.2s;}
.chat-header-actions i:hover{color:var(--text);}
.chat-messages{flex:1;overflow-y:auto;padding:16px;display:flex;flex-direction:column;gap:6px;background:var(--bg);}
.msg-bubble{max-width:60%;padding:10px 14px;border-radius:18px;font-size:13px;line-height:1.4;overflow-wrap:break-word;word-break:break-word;}
.msg-mine{background:var(--primary);color:#fff;align-self:flex-end;border-bottom-right-radius:4px;}
.msg-theirs{background:var(--bg3);color:var(--text);align-self:flex-start;border-bottom-left-radius:4px;}
.msg-time{font-size:10px;color:var(--text-muted);margin-top:2px;}
.chat-input{padding:12px 16px;border-top:1px solid var(--border);background:var(--bg2);display:flex;align-items:center;gap:10px;}
.chat-input .form-control{background:var(--bg3);border:1px solid var(--border-md);border-radius:20px;color:var(--text);padding:10px 16px;flex:1;font-size:13px;}
.chat-input .form-control:focus{background:var(--bg3);border-color:var(--border-md);box-shadow:none;}
.chat-input button{background:var(--primary);border:none;border-radius:50%;width:36px;height:36px;display:flex;align-items:center;justify-content:center;cursor:pointer;transition:background 0.2s;}
.chat-input button:hover{background:#e03a4e;}
.no-chat{flex:1;display:flex;align-items:center;justify-content:center;flex-direction:column;color:var(--text-muted);background:var(--bg);}
.no-chat i{font-size:40px;margin-bottom:12px;color:var(--text-muted);}
.no-chat h5{color:var(--text);font-weight:600;margin-bottom:6px;font-size:16px;}
.no-chat p{color:var(--text-muted);font-size:13px;margin:0;}

/* Responsive */
@media(max-width:768px){
  .inbox-wrap{flex-direction:column;}
  .inbox-sidebar{width:100%;height:100%;border-right:none;border-bottom:1px solid var(--border);}
  .chat-area{display:none;}
  .chat-area.active{display:flex;position:absolute;top:0;left:0;right:0;bottom:0;z-index:10;}
}
/* Dashboard Sidebar Styles */
body { background: #0f0f0f; }
.studio-container { display: flex; min-height: 100vh; }
.studio-sidebar {
  width: 240px;
  background: #0f0f0f;
  border-right: 1px solid rgba(255,255,255,0.1);
  padding: 16px 0;
  position: fixed;
  left: 0;
  top: 56px;
  height: calc(100vh - 56px);
  overflow-y: auto;
  transition: width 0.3s ease;
  z-index: 900;
}
.studio-sidebar.collapsed {
  width: 72px;
}
.studio-sidebar.collapsed .studio-nav-item span {
  display: none;
}
.studio-sidebar.collapsed .studio-nav-item {
  justify-content: center;
  padding: 12px;
}
.studio-sidebar.collapsed .studio-nav-item i {
  width: auto;
}
.studio-main {
  margin-left: 240px;
  flex: 1;
  padding: 24px 32px;
  transition: margin-left 0.3s ease;
}
.studio-main.expanded {
  margin-left: 72px;
}
.studio-nav-item {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 12px 24px;
  color: #fff;
  text-decoration: none;
  font-size: 14px;
  font-weight: 500;
  transition: background 0.2s;
}
.studio-nav-item:hover, .studio-nav-item.active {
  background: rgba(255,255,255,0.1);
}
.studio-nav-item i { width: 24px; text-align: center; color: #fff; }
.studio-nav-item.active { color: #3ea6ff; }
.studio-nav-item.active i { color: #3ea6ff; }

@media (max-width: 1200px) {
  .studio-sidebar { width: 72px; }
  .studio-main { margin-left: 72px; }
  .studio-nav-item span { display: none; }
  .studio-nav-item { justify-content: center; padding: 12px; }
  .studio-nav-item i { width: auto; }
}
@media (max-width: 768px) {
  .studio-sidebar { display: none; }
  .studio-main { margin-left: 0; }
}
</style>
</head>
<body>
<?php 
$base = SITE_URL;
include __DIR__ . '/../includes/navbar.php'; 
?>

<div class="studio-container">
  <!-- Sidebar -->
  <div class="studio-sidebar collapsed" id="studioSidebar">
    <a href="<?php echo $base; ?>/index.php" class="studio-nav-item">
      <i class="fa fa-home"></i>
      <span>Home</span>
    </a>
    <a href="<?php echo $base; ?>/videos/explore.php" class="studio-nav-item">
      <i class="fa fa-compass"></i>
      <span>Explore</span>
    </a>
    <a href="<?php echo $base; ?>/competitions/competitions.php" class="studio-nav-item">
      <i class="fa fa-trophy"></i>
      <span>Competitions</span>
    </a>
    <a href="<?php echo $base; ?>/trending_talents.php" class="studio-nav-item">
      <i class="fa fa-fire"></i>
      <span>Trending</span>
    </a>
    <a href="<?php echo $base; ?>/upload/upload_video.php" class="studio-nav-item">
      <i class="fa fa-video"></i>
      <span>Upload</span>
    </a>
    <a href="<?php echo $base; ?>/user/profile.php" class="studio-nav-item">
      <i class="fa fa-user"></i>
      <span>Profile</span>
    </a>
    <a href="<?php echo $base; ?>/user/dashboard.php" class="studio-nav-item">
      <i class="fa fa-tachometer-alt"></i>
      <span>Dashboard</span>
    </a>
    <a href="<?php echo $base; ?>/user/notifications.php" class="studio-nav-item">
      <i class="fa fa-bell"></i>
      <span>Notifications</span>
    </a>
    <a href="<?php echo $base; ?>/chat/messages.php" class="studio-nav-item active">
      <i class="fa fa-comment-dots"></i>
      <span>Messages</span>
    </a>
  </div>

  <!-- Main Content -->
  <div class="studio-main expanded">

<div class="page-container">
  <div class="content-area">
    <div class="inbox-wrap">

  <div class="inbox-sidebar">
    <div class="inbox-header">
      <h5>Messages</h5>
      <div class="inbox-header-actions">
        <i class="fa fa-square-o"></i>
        <i class="fa fa-pencil"></i>
      </div>
    </div>
    <div style="overflow-y:auto;flex:1;">
      <?php if (empty($conversations)): ?>
        <div class="p-4 text-center" style="color:#a8a8a8;">No conversations yet.</div>
      <?php else: ?>
        <?php foreach ($conversations as $conv): ?>
          <a href="messages.php?with=<?php echo $conv['user_id']; ?>"
             class="conv-item <?php echo $withId===(int)$conv['user_id'] ? 'active':''; ?>">
            <img src="../<?php echo UPLOAD_USERS . sanitize($conv['profile_image'] ? $conv['profile_image'] : 'default.png'); ?>"
                 alt=""
                 onerror="this.src='../assets/images/default/avatar.png'">
            <div class="conv-item-content">
              <div class="conv-item-name">
                <?php echo sanitize($conv['full_name']); ?>
                <?php if (empty($conv['has_conv'])): ?>
                  <span class="follower-badge">Follower</span>
                <?php endif; ?>
              </div>
              <div class="conv-item-preview">
                <?php if (!empty($conv['has_conv'])): ?>
                  <?php echo !empty($conv['last_message']) ? truncate($conv['last_message'], 30) : 'Message preview...'; ?> • <?php echo timeAgo($conv['last_time']); ?>
                <?php else: ?>
                  Start a conversation
                <?php endif; ?>
              </div>
            </div>
            <?php if ($conv['unread'] > 0): ?>
              <div class="unread-dot"></div>
            <?php endif; ?>
          </a>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <div class="chat-area">
    <?php if ($chatUser): ?>
      <div class="chat-header">
        <div class="chat-header-left">
          <a href="messages.php" style="color:#fafafa;text-decoration:none;margin-right:12px;">
            <i class="fa fa-arrow-left" style="font-size:20px;"></i>
          </a>
          <img src="../<?php echo UPLOAD_USERS . sanitize($chatUser['profile_image'] ? $chatUser['profile_image'] : 'default.png'); ?>"
               alt=""
               onerror="this.src='../assets/images/default/avatar.png'">
          <div>
            <div class="chat-header-name"><?php echo sanitize($chatUser['full_name']); ?></div>
          </div>
        </div>
        <div class="chat-header-actions">
          <i class="fa fa-square-o"></i>
          <i class="fa fa-times"></i>
        </div>
      </div>

      <div class="chat-messages" id="chatMessages">
        <?php foreach ($messages as $msg): ?>
          <div style="display:flex;<?php echo $msg['sender_id']==$myId ? 'justify-content:flex-end;':''; ?>margin-bottom:8px;" data-msg-id="<?php echo $msg['message_id']; ?>">
            <div style="display:flex;align-items:flex-end;gap:8px;<?php echo $msg['sender_id']==$myId ? 'flex-direction:row-reverse;':''; ?>">
              <?php if ($msg['sender_id'] != $myId): ?>
                <img src="../<?php echo UPLOAD_USERS . sanitize($chatUser['profile_image'] ? $chatUser['profile_image'] : 'default.png'); ?>"
                     style="width:28px;height:28px;border-radius:50%;object-fit:cover;"
                     alt=""
                     onerror="this.src='../assets/images/default/avatar.png'">
              <?php endif; ?>
              <div class="msg-bubble <?php echo $msg['sender_id']==$myId ? 'msg-mine':'msg-theirs'; ?>" style="position:relative;">
                <?php echo sanitize($msg['message']); ?>
              </div>
              <?php if ($msg['sender_id'] == $myId): ?>
                <div style="display:flex;flex-direction:column;gap:4px;color:#a8a8a8;cursor:pointer;">
                  <i class="fa fa-reply"></i>
                  <i class="fa fa-ellipsis-h"></i>
                </div>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="chat-input">
        <div style="display:flex;align-items:center;gap:12px;width:100%;">
          <button type="button" style="background:transparent;border:none;color:#a8a8a8;cursor:pointer;font-size:22px;">
            <i class="fa fa-smile-o"></i>
          </button>
          <div style="flex:1;display:flex;align-items:center;gap:12px;background:#262626;border-radius:25px;padding:0 16px;">
            <form id="chatForm" method="POST" style="flex:1;display:flex;">
              <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
              <input type="hidden" name="receiver_id" value="<?php echo $withId; ?>">
              <input type="hidden" name="send" value="1">
              <input type="text" name="message" id="messageInput" placeholder="Message..." style="flex:1;background:transparent;border:none;color:#fafafa;padding:12px 0;" required autocomplete="off">
            </form>
            <button type="submit" form="chatForm" style="background:#0095f6;border:none;border-radius:50%;width:36px;height:36px;cursor:pointer;display:flex;align-items:center;justify-content:center;">
              <i class="fa fa-paper-plane" style="color:#fff;font-size:16px;"></i>
            </button>
          </div>
        </div>
      </div>
    <?php else: ?>
      <div class="no-chat">
        <i class="fa fa-comment-dots"></i>
        <h5>Select a conversation</h5>
        <p>Choose someone from the list to start chatting.</p>
      </div>
    <?php endif; ?>
  </div>
</div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/app.js"></script>
<script>
var chatEl = document.getElementById('chatMessages');
if (chatEl) chatEl.scrollTop = chatEl.scrollHeight;

// Send message when pressing Enter
var messageInput = document.getElementById('messageInput');
if (messageInput) {
  messageInput.addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
      e.preventDefault();
      document.getElementById('chatForm').submit();
    }
  });
}

// Auto-refresh chat messages
var withId = <?php echo $withId ? $withId : '0'; ?>;
var lastMsgId = 0;
var chatMessages = document.getElementById('chatMessages');

if (withId > 0 && chatMessages) {
  // Get initial last message ID
  var lastMsgEl = chatMessages.lastElementChild;
  if (lastMsgEl) {
    var msgId = lastMsgEl.getAttribute('data-msg-id');
    if (msgId) lastMsgId = parseInt(msgId);
  }

  // Poll for new messages every 2 seconds
  setInterval(function() {
    fetch('../ajax/get_chat_messages.php?user_id=' + withId + '&last_id=' + lastMsgId)
      .then(response => response.json())
      .then(data => {
        if (data.messages && data.messages.length > 0) {
          data.messages.forEach(function(msg) {
            var isMine = msg.sender_id === data.my_id;
            var bubbleClass = isMine ? 'msg-mine' : 'msg-theirs';
            var justifyClass = isMine ? 'justify-content:flex-end;' : '';
            var flexDirClass = isMine ? 'flex-direction:row-reverse;' : '';
            
            var msgHtml = '<div style="display:flex;' + justifyClass + 'margin-bottom:8px;" data-msg-id="' + msg.message_id + '">' +
              '<div style="display:flex;align-items:flex-end;gap:8px;' + flexDirClass + '">';
            
            if (!isMine) {
              msgHtml += '<img src="../<?php echo UPLOAD_USERS . sanitize($chatUser['profile_image'] ? $chatUser['profile_image'] : 'default.png'); ?>" ' +
                'style="width:28px;height:28px;border-radius:50%;object-fit:cover;" alt="">';
            }
            
            msgHtml += '<div class="msg-bubble ' + bubbleClass + '" style="position:relative;">' +
              msg.message +
              '</div>';
            
            if (isMine) {
              msgHtml += '<div style="display:flex;flex-direction:column;gap:4px;color:#a8a8a8;cursor:pointer;">' +
                '<i class="fa fa-reply"></i>' +
                '<i class="fa fa-ellipsis-h"></i>' +
                '</div>';
            }
            
            msgHtml += '</div></div>';
            
            chatMessages.insertAdjacentHTML('beforeend', msgHtml);
            lastMsgId = msg.message_id;
          });
          
          // Auto-scroll to bottom
          chatMessages.scrollTop = chatMessages.scrollHeight;
        }
      })
      .catch(function(error) {
        console.log('Error fetching messages:', error);
      });
  }, 2000);
}
</script>
</div><!-- /content-area -->
</div><!-- /page-container -->
</div><!-- /studio-main -->
</div><!-- /studio-container -->

<script>
// Override navbar menu toggle for sidebar collapse
document.addEventListener('DOMContentLoaded', function() {
  const menuToggle = document.getElementById('menuToggle');
  const sidebar = document.getElementById('studioSidebar');
  const main = document.querySelector('.studio-main');

  if (menuToggle && sidebar) {
    // Remove existing click handler
    const newMenuToggle = menuToggle.cloneNode(true);
    menuToggle.parentNode.replaceChild(newMenuToggle, menuToggle);

    newMenuToggle.addEventListener('click', function() {
      sidebar.classList.toggle('collapsed');
      main.classList.toggle('expanded');
    });
  }
});
</script>
</body>
</html>
