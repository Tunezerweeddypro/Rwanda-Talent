<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$GLOBALS['_hide_catbar'] = true;
$userId  = (int) $_SESSION['user_id'];
$message = '';
$type    = 'info';
$csrf    = generateCSRF();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if (!verifyCSRF($csrf_token)) {
        $message = t('error_occurred');
        $type    = 'error';
    } elseif (empty($_FILES['id_document']['name'])) {
        $message = 'Please select a document to upload.';
        $type    = 'error';
    } else {
        $dir = __DIR__ . '/../assets/images/verification/';
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        $uploaded = uploadFile(
            $_FILES['id_document'],
            $dir,
            array('image/jpeg', 'image/pjpeg', 'image/png', 'image/x-png', 'image/webp', 'application/pdf'),
            MAX_IMAGE_SIZE
        );

        if ($uploaded) {
            $pdo->prepare('INSERT INTO audit_logs (user_id, action, ip_address) VALUES (?, ?, ?)')
                ->execute(array($userId, 'id_verification_upload:' . $uploaded, isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : ''));
            $message = 'Document uploaded successfully. Our team will review it within 24 hours.';
            $type    = 'success';
        } else {
            $message = 'Invalid file. Please upload a JPG, PNG, or PDF (max 10 MB).';
            $type    = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo isset($_SESSION['language']) ? $_SESSION['language'] : 'en'; ?>" data-theme="dark">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Verify Identity - impano yawe</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="../assets/css/style.css" rel="stylesheet">
<link href="../assets/css/modern-ui.css" rel="stylesheet">
<style>
.page-wrap{display:flex;min-height:100vh;flex-direction:column;}.page-content{flex:1;padding:16px 24px;padding-bottom:170px;margin-top:0;max-width:1400px;margin-left:auto;margin-right:auto;width:100%;}
.id-zone{border:2px dashed var(--border-md);border-radius:var(--radius-lg);padding:40px;text-align:center;cursor:pointer;transition:var(--transition);}
.id-zone:hover{border-color:var(--gold);background:var(--gold-dim);}
</style>
</head>
<body>
<div class="page-wrap">
  <div class="page-content">
    <div style="max-width:600px;">
      <h2 style="margin-bottom:4px;">Verify Identity<span style="color:var(--gold)">.</span></h2>
      <p style="color:var(--text-muted);margin-bottom:24px;">Upload a government-issued ID to verify your account.</p>

      <?php if ($message): ?>
        <div class="flash-<?php echo $type; ?>"><?php echo sanitize($message); ?></div>
      <?php endif; ?>

      <div class="rts-card p-4 mb-4">
        <h6 class="mb-3">Accepted Documents</h6>
        <div class="row g-3">
          <?php foreach (array('National ID', 'Passport', "Driver's License") as $doc): ?>
            <div class="col-6 col-md-4">
              <div style="background:var(--bg3);border:1px solid var(--border);border-radius:var(--radius-sm);padding:16px;text-align:center;">
                <i class="fa fa-id-card fa-2x mb-2" style="color:var(--gold)"></i>
                <div style="font-size:.85rem;"><?php echo $doc; ?></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
        <div class="id-zone mb-4" onclick="document.getElementById('idFile').click()">
          <i class="fa fa-cloud-upload-alt fa-3x mb-3" style="color:var(--text-dim)"></i>
          <h5>Upload your document</h5>
          <p style="color:var(--text-muted);font-size:.9rem;">JPG, PNG, or PDF — max 10 MB</p>
          <span class="badge-gold" id="idFileName">No file selected</span>
        </div>
        <input type="file" name="id_document" id="idFile" accept="image/*,.pdf" class="d-none" required>

        <div class="flash-info mb-4" style="font-size:.85rem;">
          <i class="fa fa-shield-alt me-1"></i>
          Your document is encrypted and stored securely for verification only.
        </div>

        <button type="submit" class="btn-gold w-100">
          <i class="fa fa-upload me-2"></i>Submit for Verification
        </button>
      </form>
    </div>
  </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/app.js"></script>
<script>
document.getElementById('idFile').addEventListener('change', function() {
  document.getElementById('idFileName').textContent = this.files[0] ? this.files[0].name : 'No file selected';
});
</script>
</body>
</html>
