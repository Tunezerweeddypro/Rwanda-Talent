<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Terms of Use';
?>
<!DOCTYPE html>
<html lang="<?php echo isset($_SESSION['language']) ? $_SESSION['language'] : 'en'; ?>" data-theme="dark">
<script>document.documentElement.setAttribute('data-theme','dark');</script>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo sanitize($pageTitle); ?> - <?php echo sanitize(SITE_NAME); ?></title>
<meta name="description" content="Read the terms of use for impano yawe and learn the rules for using the platform.">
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
        <h1 class="section-title">Terms of Use</h1>
      </div>

      <div class="rts-card p-4 mb-4">
        <p>By using impano yawe, you agree to follow the platform rules and respect other members of the community.</p>
      </div>

      <div class="mb-4">
        <h3>Acceptable use</h3>
        <p>Do not post illegal content, hate speech, harassment, or material that violates intellectual property rights. Keep interactions respectful and safe.</p>
      </div>

      <div class="mb-4">
        <h3>Content ownership</h3>
        <p>You retain ownership of your uploaded videos, but you grant impano yawe a license to display and distribute them on the platform.</p>
      </div>

      <div class="mb-4">
        <h3>Account suspension</h3>
        <p>We may suspend or remove accounts that violate these terms, including repeated abuse, copyright infringement, or other prohibited behavior.</p>
      </div>

      <div>
        <h3>Changes to these terms</h3>
        <p>We may update the terms from time to time. Continued use of the service after any changes means you accept the revised terms.</p>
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
