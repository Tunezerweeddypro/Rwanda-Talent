<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>MoMoPay Checkout - impano yawe</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="../assets/css/style.css" rel="stylesheet">
<style>
.widget-container { max-width: 700px; margin: 80px auto; padding: 0 24px; }
.rts-card { padding: 40px; }
</style>
</head>
<body>
<?php include __DIR__ . '/../includes/navbar.php'; ?>

<div class="payment-container">
    <div class="rts-card payment-card">
        <div class="payment-header">
            <div>
                <h2><i class="fa fa-credit-card me-3" style="color: #FFCC00;"></i>MoMoPay Checkout</h2>
                <div class="payment-note">This widget page is a modern topup experience built for MTN MoMo.</div>
            </div>
        </div>

        <?php if (isLoggedIn()): ?>
            <form id="paymentForm">
                <div class="mb-3">
                    <label class="form-label">Phone Number (MTN MoMo)</label>
                    <input type="text" id="phoneNumber" class="form-control" 
                           placeholder="e.g., 250787795644" required>
                    <small class="text-muted">International format (250 for Rwanda)</small>
                </div>
                <div class="mb-3">
                    <label class="form-label">Amount (RWF)</label>
                    <input type="number" id="amount" class="form-control" 
                           placeholder="1000" min="100" required>
                </div>
                <div class="mb-4">
                    <label class="form-label">Note (Optional)</label>
                    <input type="text" id="note" class="form-control" 
                           placeholder="Supporting creators">
                </div>
                <button type="button" id="payButton" class="btn btn-gold w-100">
                    <i class="fa fa-mobile-alt me-2"></i> Pay with MoMoPay
                </button>
                <div id="widgetStatus" class="payment-widget-note"></div>
            </form>
        <?php else: ?>
            <div class="text-center py-4">
                <p class="text-muted mb-4">Please log in to make a payment.</p>
                <a href="../auth/login.php" class="btn-gold">
                    <i class="fa fa-sign-in-alt me-2"></i> Log In
                </a>
            </div>
        <?php endif; ?>

        <div class="mt-4">
            <a href="index.php" class="btn btn-outline-gold">
                <i class="fa fa-arrow-left me-2"></i> Back to Mock Payment
            </a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<!-- TODO: You'll need to get the actual MoMo Widget script from your MTN MoMo portal! -->
<!-- Replace this script tag with the one from your "Impano Yawe" / Collection Widget product -->
<script>
const widgetStatus = document.getElementById('widgetStatus');
const payButton = document.getElementById('payButton');
if (payButton) {
  payButton.addEventListener('click', function() {
    const phone = document.getElementById('phoneNumber').value.trim();
    const amount = document.getElementById('amount').value.trim();
    const note = document.getElementById('note').value.trim() || 'Support';

    if (!phone || !amount || Number(amount) <= 0) {
      if (widgetStatus) {
        widgetStatus.textContent = 'Please enter a valid phone number and amount.';
      }
      return;
    }

    if (widgetStatus) {
      widgetStatus.textContent = 'Preparing your MoMo widget payment...';
    }

    alert('This is a placeholder for the MoMo Widget!\n\nPlease log into your MTN MoMo portal, go to your "Impano Yawe" or "Collection Widget" product, and get the actual widget script tag to embed here!\n\nPhone: ' + phone + '\nAmount: ' + amount + ' RWF\nNote: ' + note);
  });
}
</script>
</body>
</html>
