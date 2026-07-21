<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
$csrf = generateCSRF();

$message = '';
if (isset($_GET['msg'])) {
    $message = htmlspecialchars($_GET['msg']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Upload Video - impano yawe</title>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <style>
    body {
      min-height: 100vh;
      background: #090909;
      color: #f8f9fa;
      font-family: Arial, Helvetica, sans-serif;
    }
    .upload-card {
      background: #111;
      border: 1px solid rgba(255,255,255,.08);
      border-radius: 1rem;
      padding: 2rem;
      box-shadow: 0 16px 40px rgba(0,0,0,.35);
    }
    .form-control, .btn {
      border-radius: .75rem;
    }
    .btn-gold {
      background: #d4af37;
      border-color: #d4af37;
      color: #111;
    }
    .btn-gold:hover {
      background: #c19b2f;
      border-color: #c19b2f;
    }
  </style>
</head>
<body>
  <div class="container py-5">
    <div class="row justify-content-center">
      <div class="col-lg-7">
        <div class="upload-card">
          <h1 class="h3 mb-3">Upload Your Video</h1>
          <p class="text-secondary mb-4">
            Choose a video file and upload it to the impano yawe platform.
          </p>

          <?php if ($message): ?>
            <div class="alert alert-info">
              <?= $message ?>
            </div>
          <?php endif; ?>

          <form action="process_upload.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
            <div class="mb-4">
              <label for="video" class="form-label">Video file</label>
              <input id="video" name="video" type="file" accept="video/*" class="form-control form-control-lg" required>
            </div>

            <div class="mb-4">
              <label for="title" class="form-label">Title (optional)</label>
              <input id="title" name="title" type="text" class="form-control" placeholder="Tell viewers what your video is about">
            </div>

            <button type="submit" class="btn btn-gold btn-lg w-100">
              <i class="fa fa-upload me-2"></i>Upload Video
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
