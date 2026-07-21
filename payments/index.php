<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/mtn_momo.php';

$message = '';
$success = false;
$debugInfo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isLoggedIn()) {
    $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    $amount = isset($_POST['amount']) ? (int)$_POST['amount'] : 0;
    $note = isset($_POST['note']) ? trim($_POST['note']) : 'Support';

    if (!empty($phone) && $amount > 0) {
        $momo = new MTNMoMo();
        
        if (defined('APP_ENV') && APP_ENV === 'development') {
            $debugInfo .= "<h4>Debug Info:</h4>";
            $debugInfo .= "<p>Base URL: " . htmlspecialchars(MOMO_BASE_URL) . "</p>";
            $debugInfo .= "<p>API User: " . htmlspecialchars(MOMO_API_USER) . "</p>";
        }
        
        $reference = 'PAY-' . time() . '-' . bin2hex(secureRandomBytes(4));
        $result = $momo->requestPayment($phone, $amount, $reference, $note);

        if (isset($result['debug'])) {
            $debugInfo .= $result['debug'];
        }

        if ($result['success']) {
            $success = true;
            $message = $result['message'] . ' Reference ID: ' . $result['reference'];
        } else {
            $message = $result['message'];
        }
    } else {
        $message = 'Please enter a valid phone number and amount.';
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>MTN MoMo Payment - <?php echo sanitize(SITE_NAME); ?></title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="../assets/css/style.css" rel="stylesheet">
<style>
.payment-container { max-width: 600px; margin: 80px auto; padding: 0 24px; }
.rts-card { padding: 40px; }
.btn-gold { background: linear-gradient(135deg, #FFCC00, #FF9900); }
</style>
</head>
<body>
<?php include __DIR__ . '/../includes/navbar.php'; ?>

<div class="payment-container">
    <div class="rts-card payment-card">
        <div class="payment-header">
            <div>
                <h2><i class="fa fa-mobile-alt me-3" style="color: #FFCC00;"></i>Top up your wallet</h2>
                <div class="payment-note">Quickly fund your account with MTN MoMo and support creators on Rwanda Talent.</div>
            </div>
            <span class="payment-status"><i class="fa fa-bolt"></i>Fast topup</span>
        </div>

        <div class="payment-info-box">
            <strong>How it works:</strong>
            Enter your MTN MoMo phone number and amount, then confirm the request in the mobile prompt. Your payment request will be sent instantly.
        </div>

        <?php if ($message): ?>
            <div class="alert <?php echo $success ? 'alert-success payment-success' : 'alert-danger payment-error'; ?>" role="alert">
                <?php echo sanitize($message); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($debugInfo): ?>
            <div class="rts-card mt-4" style="background: #111; border: 1px solid rgba(255,255,255,0.1);">
                <h4 style="color: #f1f1f1; margin-bottom: 16px;"><i class="fa fa-bug me-2"></i>Debug Information</h4>
                <div style="font-family: monospace; font-size: 0.9rem; line-height: 1.6; color: #aaa;"><?php echo $debugInfo; ?></div>
            </div>
        <?php endif; ?>

        <?php if (isLoggedIn()): ?>
            <form method="post" action="">
                <div class="mb-3">
                    <label class="form-label">Phone Number (MTN MoMo) - International format</label>
                    <input type="text" name="phone" class="form-control" placeholder="e.g., 250787795644" required>
                    <small class="text-muted">Start with country code (250 for Rwanda), no leading zero</small>
                </div>
                <div class="mb-3">
                    <label class="form-label">Amount (RWF)</label>
                    <input type="number" name="amount" class="form-control" placeholder="1000" min="100" required>
                </div>
                <div class="mb-4">
                    <label class="form-label">Note (Optional)</label>
                    <input type="text" name="note" class="form-control" placeholder="Supporting creators">
                </div>
                <button type="submit" class="btn btn-gold w-100">
                    <i class="fa fa-credit-card me-2"></i> Send Payment Request
                </button>
            </form>
        <?php else: ?>
            <div class="text-center py-4">
                <p class="text-muted mb-4">Please log in to use topup features.</p>
                <a href="../auth/login.php" class="btn btn-gold">
                    <i class="fa fa-sign-in-alt me-2"></i> Log In
                </a>
            </div>
        <?php endif; ?>

        <div class="payment-actions">
            <a href="widget.php" class="btn btn-outline-gold w-100">
                <i class="fa fa-credit-card me-2"></i> Try MoMoPay Widget (Real USSD PIN)
            </a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
</body>
</html>
