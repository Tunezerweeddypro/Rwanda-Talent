# Developer Quick Reference - Using New Utilities

## 🎯 Quick Start Examples

### Frontend - Form Validation

#### Basic Email Validation
```javascript
// In your HTML form
<form id="contactForm">
  <input type="email" name="email" class="form-control">
  <div class="invalid-feedback"></div>
</form>

// In your JavaScript
const isValid = FormValidator.isValidEmail('user@example.com');
if (isValid) {
  // Process form
}
```

#### Form-Wide Validation
```javascript
const rules = {
  email: [
    { type: 'required', message: 'Email is required' },
    { type: 'email', message: 'Invalid email format' }
  ],
  password: [
    { type: 'required', message: 'Password is required' },
    { type: 'minLength', value: 8, message: 'Minimum 8 characters' }
  ],
  confirm: [
    { type: 'match', value: 'password', message: 'Passwords do not match' }
  ]
};

const result = FormValidator.validateForm('registerForm', rules);
if (result.isValid) {
  // Submit form
} else {
  console.log('Errors:', result.errors);
}
```

#### Show/Clear Errors
```javascript
// Show error
FormValidator.showFieldError('email', 'This email is already in use');

// Clear error
FormValidator.clearFieldError('email');
```

### Frontend - API Calls

#### Simple GET Request
```javascript
const result = await AjaxManager.get('ajax/trending.php', {
  category: 'music',
  limit: 10
});

if (result.success) {
  console.log('Videos:', result.data);
} else {
  showFlash('error', result.error);
}
```

#### POST Request
```javascript
const result = await AjaxManager.post('ajax/like.php', {
  video_id: 123,
  csrf_token: csrfToken
});

if (result.success) {
  UIHelper.showToast('Video liked!', 'success');
} else {
  UIHelper.showToast(result.error, 'error');
}
```

#### File Upload with Progress
```javascript
try {
  const response = await AjaxManager.uploadFile(
    'ajax/upload_avatar.php',
    fileInput.files[0],
    (progress) => {
      console.log(`Upload progress: ${progress}%`);
      progressBar.value = progress;
    }
  );
  
  showFlash('success', 'Upload complete!');
} catch (error) {
  showFlash('error', error.message);
}
```

### Frontend - UI Helpers

#### Show Toast Notification
```javascript
// Success
UIHelper.showToast('Account created successfully!', 'success', 3000);

// Error
UIHelper.showToast('Something went wrong', 'error', 4000);

// Info
UIHelper.showToast('Please wait...', 'info', 2000);
```

#### Loading State
```javascript
const button = document.getElementById('submitBtn');

// Set loading
UIHelper.setLoading(button, true); // Shows spinner, disables button

// Clear loading
UIHelper.setLoading(button, false); // Restores original HTML, enables button
```

#### Form Management
```javascript
// Disable form
UIHelper.disableForm('uploadForm');

// Enable form
UIHelper.enableForm('uploadForm');

// Clear form
UIHelper.clearForm('uploadForm');
```

#### Debounce Search
```javascript
const debouncedSearch = UIHelper.debounce((query) => {
  console.log('Searching for:', query);
  // Make API call
}, 300);

// In your search input event
searchInput.addEventListener('input', (e) => {
  debouncedSearch(e.target.value);
});
```

### Backend - Rate Limiting

#### Protect Login Endpoint
```php
<?php
require_once __DIR__ . '/../includes/helpers.php';

$rateLimiter = new RateLimiter($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];
    $ip = $_SERVER['REMOTE_ADDR'];
    
    // Check rate limit (5 attempts per 5 minutes)
    if (!$rateLimiter->checkLimit($ip . '_' . $email, 'login', 5, 300)) {
        http_response_code(429);
        die('Too many login attempts. Please try again in 5 minutes.');
    }
    
    // Process login
}
?>
```

#### Reset Rate Limit After Success
```php
$rateLimiter->resetLimit($ip . '_' . $email, 'login');
// User is now logged in, reset the counter
```

### Backend - Input Validation

#### Validate String
```php
$result = InputValidator::validateString($_POST['bio'], 1, 500);
if (!$result['valid']) {
    echo $result['error']; // "Maximum length is 500 characters"
}
$bio = $result['value'];
```

#### Validate Email
```php
$result = InputValidator::validateEmail($_POST['email']);
if (!$result['valid']) {
    echo $result['error']; // "Invalid email format"
}
$email = $result['value']; // Lowercase, trimmed
```

#### Validate Enum
```php
$result = InputValidator::validateEnum(
    $_POST['role'],
    ['user', 'judge', 'admin']
);

if (!$result['valid']) {
    echo "Invalid role selection";
}
```

### Backend - API Responses

#### Success Response
```php
ApiResponse::success(
    data: ['video_id' => 123, 'title' => 'My Video'],
    message: 'Video created successfully',
    statusCode: 201
);
// Returns: { "success": true, "message": "...", "data": {...} }
```

#### Error Response
```php
ApiResponse::error(
    message: 'Video not found',
    statusCode: 404
);
// Returns: { "success": false, "error": "..." }
```

#### Paginated Response
```php
$db = new DatabaseHelper($pdo);
$result = $db->paginate(
    "SELECT * FROM videos WHERE user_id = ?",
    [$userId],
    page: 1,
    perPage: 12
);

ApiResponse::paginated(
    items: $result['items'],
    total: $result['total'],
    page: $result['page'],
    perPage: $result['per_page']
);
// Returns: { "success": true, "data": [...], "pagination": {...} }
```

### Backend - Database Helper

#### Paginated Query
```php
$db = new DatabaseHelper($pdo);
$result = $db->paginate(
    "SELECT v.*, u.username FROM videos v JOIN users u WHERE v.category_id = ?",
    [5], // params
    2,   // page
    20   // per page
);

echo "Page {$result['page']} of " . ceil($result['total'] / $result['per_page']);
foreach ($result['items'] as $video) {
    echo $video['title'];
}
```

#### Safe Fetch
```php
$user = $db->fetchOne(
    "SELECT * FROM users WHERE email = ? LIMIT 1",
    [$email]
);

$videos = $db->fetchAll(
    "SELECT * FROM videos WHERE user_id = ? ORDER BY created_at DESC",
    [$userId]
);
```

### Backend - File Upload

#### Process Upload
```php
$result = FileUploadHelper::processUpload(
    $_FILES['profile_image'],
    __DIR__ . '/../uploads/profiles/',
    ['image/jpeg', 'image/png', 'image/webp'],
    5 * 1024 * 1024 // 5 MB
);

if (!$result['success']) {
    echo $result['error'];
} else {
    $filename = $result['filename'];
    // Save filename to database
}
```

#### Format File Size
```php
$size = FileUploadHelper::formatFileSize(1048576); // "1 MB"
```

### Backend - Caching

#### Get Cached Data
```php
$cache = new CacheHelper(__DIR__ . '/../cache');

// Try to get from cache
$trendingVideos = $cache->get('trending_videos_homepage');

if (!$trendingVideos) {
    // Not in cache, fetch from database
    $trendingVideos = $pdo->query("...")->fetchAll();
    
    // Cache for 5 minutes
    $cache->set('trending_videos_homepage', $trendingVideos, 300);
}

echo json_encode($trendingVideos);
```

#### Invalidate Cache
```php
$cache->delete('trending_videos_homepage');
$cache->delete('user_profile_' . $userId);
```

## 🔐 Security Patterns

### Secure API Endpoint Template
```php
<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json');

try {
    // 1. Check authentication
    if (!isLoggedIn()) {
        ApiResponse::error('Authentication required', 401);
    }

    // 2. Validate request method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        ApiResponse::error('Invalid request method', 405);
    }

    // 3. Validate CSRF token
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        ApiResponse::error('Security token invalid', 403);
    }

    // 4. Validate input
    $validator = new InputValidator();
    $video_id = (int)($_POST['video_id'] ?? 0);
    
    if ($video_id <= 0) {
        ApiResponse::error('Invalid video ID', 400);
    }

    // 5. Check authorization (can user perform this action?)
    $stmt = $pdo->prepare('SELECT user_id FROM videos WHERE video_id = ?');
    $stmt->execute([$video_id]);
    $video = $stmt->fetch();
    
    if (!$video || $video['user_id'] != $_SESSION['user_id']) {
        ApiResponse::error('Unauthorized', 403);
    }

    // 6. Perform action
    // ... do the work ...

    // 7. Return success
    ApiResponse::success(['updated' => true], 'Success');

} catch (Exception $e) {
    error_log('API Error: ' . $e->getMessage());
    ApiResponse::error('Server error', 500);
}
?>
```

## 📝 HTML Form Template with Validation

```html
<form id="loginForm" method="POST" action="auth/login.php">
  <div class="form-group">
    <label class="form-label">Email <span class="required">*</span></label>
    <input 
      type="email" 
      name="email" 
      class="form-control" 
      placeholder="your@email.com"
      required
      aria-label="Email address"
    >
    <div class="invalid-feedback"></div>
  </div>

  <div class="form-group">
    <label class="form-label">Password <span class="required">*</span></label>
    <input 
      type="password" 
      name="password" 
      class="form-control" 
      placeholder="Enter password"
      required
      aria-label="Password"
    >
    <div class="invalid-feedback"></div>
  </div>

  <button type="submit" class="btn-gold">
    <i class="fa fa-sign-in"></i> Login
  </button>
</form>

<script>
// Setup validation rules
const rules = {
  email: [
    { type: 'required', message: 'Email is required' },
    { type: 'email', message: 'Invalid email format' }
  ],
  password: [
    { type: 'required', message: 'Password is required' },
    { type: 'minLength', value: 6, message: 'Minimum 6 characters' }
  ]
};

// Handle form submission
document.getElementById('loginForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  
  const validation = FormValidator.validateForm('loginForm', rules);
  if (!validation.isValid) {
    showFlash('error', 'Please fix form errors');
    return;
  }

  const formData = new FormData(e.target);
  const btn = e.target.querySelector('button');
  UIHelper.setLoading(btn, true);

  const result = await AjaxManager.post(
    e.target.getAttribute('action'),
    Object.fromEntries(formData)
  );

  UIHelper.setLoading(btn, false);

  if (result.success) {
    showFlash('success', 'Login successful!');
    setTimeout(() => window.location.href = 'dashboard.php', 1500);
  } else {
    showFlash('error', result.error);
  }
});
</script>
```

## 🎨 CSS Classes Available

```css
/* Accessibility */
.skip-link              /* Hide until focused */

/* Loading & Progress */
.loading                /* Opacity 0.6, pointer-events none */
.spinner                /* Animated spinner icon */
.skeleton               /* Animated skeleton loader */

/* Forms */
.form-group             /* Wrapper with margin-bottom */
.is-invalid             /* Red border on invalid field */
.invalid-feedback       /* Red error message */

/* Flash Messages */
.flash-success          /* Green background */
.flash-error            /* Red background */
.flash-info             /* Blue background */

/* Alerts */
.alert                  /* Generic alert styling */
.alert-danger           /* Red alert */
.alert-success          /* Green alert */
```

---

**Last Updated**: Phase 1 Complete
**Status**: Ready for Phase 2 Implementation
