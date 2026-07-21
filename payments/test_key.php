<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config/config.php';

$message = '';
$debug = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subscriptionKey = trim($_POST['subscription_key']);
    
    if (empty($subscriptionKey)) {
        $message = 'Please enter a subscription key!';
    } else {
        // First, let's try a simple API call to test the key
        $ch = curl_init('https://sandbox.momodeveloper.mtn.com/collection/token/');
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_HTTPHEADER     => array(
                'Ocp-Apim-Subscription-Key: ' . $subscriptionKey,
                'Content-Type: application/json',
            ),
            CURLOPT_POSTFIELDS => '{}'
        ));
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        $debug .= "<p><strong>Testing subscription key...</strong></p>";
        $debug .= "<p>HTTP Code: " . htmlspecialchars($httpCode) . "</p>";
        if ($curlError) {
            $debug .= "<p style='color:red;'>cURL Error: " . htmlspecialchars($curlError) . "</p>";
        }
        $debug .= "<p>Response: " . htmlspecialchars($response) . "</p>";
        
        if ($httpCode === 401) {
            $message = '❌ Subscription key is invalid! Please double-check:';
            $message .= '<ul>';
            $message .= '<li>You are in the <strong>Sandbox</strong> environment (not Production)</li>';
            $message .= '<li>You have an <strong>active Collection product</strong> subscription</li>';
            $message .= '<li>You are using the <strong>Primary Key</strong> (not Secondary)</li>';
            $message .= '<li>There are no extra spaces or newlines in the key</li>';
            $message .= '</ul>';
        } else {
            $message = '✅ Subscription key looks good! Now let\'s create your API credentials!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Test MTN MoMo Subscription Key - impano yawe</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="../assets/css/style.css" rel="stylesheet">
<style>
.test-container { max-width: 700px; margin: 80px auto; padding: 0 24px; }
.rts-card { padding: 40px; }
</style>
</head>
<body>
<?php include __DIR__ . '/../includes/navbar.php'; ?>

<div class="test-container">
    <div class="rts-card">
        <h2 style="margin-bottom: 24px;">
            <i class="fa fa-key me-3" style="color: #FFCC00;"></i>Test Your Subscription Key
        </h2>

        <?php if ($message): ?>
            <div class="alert <?php echo (strpos($message, '✅') !== false) ? 'alert-success' : 'alert-danger'; ?>" role="alert">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($debug): ?>
            <div class="rts-card mt-4" style="background: #1a1a1a; border: 1px solid #333;">
                <h4 style="color: #f1f1f1; margin-bottom: 16px;"><i class="fa fa-bug me-2"></i>Debug Output</h4>
                <div style="font-family: monospace; font-size: 0.9rem; line-height: 1.6; color: #aaa;"><?php echo $debug; ?></div>
            </div>
        <?php endif; ?>

        <form method="post" action="">
            <div class="mb-4">
                <label class="form-label">Subscription Key (Primary Key for Collection product)</label>
                <input type="text" name="subscription_key" class="form-control" 
                       value="<?php echo isset($_POST['subscription_key']) ? htmlspecialchars($_POST['subscription_key']) : htmlspecialchars(MOMO_SUBSCRIPTION_KEY); ?>" 
                       placeholder="Enter your primary subscription key" required>
            </div>
            <button type="submit" class="btn btn-gold w-100">
                <i class="fa fa-check-circle me-2"></i> Test Subscription Key
            </button>
        </form>

        <div class="mt-4 d-flex gap-3">
            <a href="index.php" class="btn btn-outline-gold">
                <i class="fa fa-arrow-left me-2"></i> Back to Payment Page
            </a>
            <a href="setup_momo.php" class="btn btn-outline-gold">
                <i class="fa fa-cogs me-2"></i> Go to Setup Page
            </a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
