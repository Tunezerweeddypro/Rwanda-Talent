<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Privacy Policy';
?>
<!DOCTYPE html>
<html lang="<?php echo isset($_SESSION['language']) ? $_SESSION['language'] : 'en'; ?>" data-theme="dark">
<script>document.documentElement.setAttribute('data-theme','dark');</script>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo sanitize($pageTitle); ?> - <?php echo sanitize(SITE_NAME); ?></title>
<meta name="description" content="Read the privacy policy for impano yawe and learn how your personal data is protected.">
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
<link href="assets/css/style.css" rel="stylesheet">
<link href="assets/css/modern-ui.css" rel="stylesheet">
</head>
<body class="has-navbar">
<?php include __DIR__ . '/includes/navbar.php'; ?>
<div class="page-wrap" style="padding-top: 0px;">
  <div class="page-content">
    <div class="container py-5">
      <div class="section-header mb-4">
        <h1 class="section-title">Privacy Policy</h1>
      </div>

      <div class="rts-card p-4 mb-4">
        <p>impano yawe respects your privacy and is committed to protecting any personal information you share through our platform.</p>
        <p>We collect only the information needed to operate your account, improve your experience, and secure the service.</p>
      </div>

      <div class="mb-4">
        <h3>Information we collect</h3>
        <ul>
          <li>Account details like name, email, and profile data.</li>
          <li>Uploaded videos and the content you share.</li>
          <li>Usage data such as view counts, likes, and search activity.</li>
        </ul>
      </div>

      <div class="mb-4">
        <h3>How we use it</h3>
        <p>We use your information to:</p>
        <ul>
          <li>Provide and secure your account.</li>
          <li>Deliver a personalized experience.</li>
          <li>Improve the platform and respond to support requests.</li>
        </ul>
      </div>

      <div>
        <h3>Third parties and sharing</h3>
        <p>We do not sell your personal data. We may share limited information with service providers only when necessary to operate and improve impano yawe.</p>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
<script>window.isLoggedIn = <?php echo isLoggedIn() ? 'true' : 'false'; ?>;</script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>
