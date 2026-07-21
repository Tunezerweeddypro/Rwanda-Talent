<?php
http_response_code(404);
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
$base = SITE_URL;
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>404 – Page Not Found</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="../assets/css/style.css" rel="stylesheet">
<link href="../assets/css/typography.css" rel="stylesheet">
</head>
<body>
<?php include __DIR__ . '/../includes/navbar.php'; ?>

<div style="display:flex; align-items:center; justify-content:center; min-height:calc(100vh - 64px); text-align:center; padding: 40px 20px;">
  <div>
    <div class="error-num" style="font-size:clamp(3.5rem,12vw,8rem); font-weight:900; color:#C9A84C; line-height:1;">404</div>
    <h2 style="margin:16px 0 8px; color:#ffffff;">Page Not Found</h2>
    <p style="color:#555555;margin-bottom:30px;">The page you're looking for doesn't exist or has been moved.</p>
    <a href="<?php echo $base; ?>/index.php" class="btn-gold" style="background:#C9A84C; color:#000; border:none; border-radius:50px; padding:10px 24px; font-weight:700; text-decoration:none;"><i class="fa fa-home me-2"></i>Go Home</a>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
<script src="../assets/js/app.js"></script>
</body>
</html>
