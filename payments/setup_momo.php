<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config/config.php';

$message = '';
$apiUser = '';
$apiKey = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subscriptionKey = trim($_POST['subscription_key']);
    $callbackHost = trim($_POST['callback_host']);
    
    if (empty($subscriptionKey)) {
        $message = 'Please enter your subscription key!';
    } else {
        // Step 1: Generate a UUID for X-Reference-Id
        $xReferenceId = sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0,0xffff), mt_rand(0,0xffff), mt_rand(0,0xffff),
            mt_rand(0,0x0fff)|0x4000, mt_rand(0,0x3fff)|0x8000,
            mt_rand(0,0xffff), mt_rand(0,0xffff), mt_rand(0,0xffff));
        
        // Step 2: Create API User
        $ch = curl_init('https://sandbox.momodeveloper.mtn.com/v1_0/apiuser');
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_HTTPHEADER     => array(
                'Ocp-Apim-Subscription-Key: ' . $subscriptionKey,
                'X-Reference-Id: ' . $xReferenceId,
                'Content-Type: application/json',
            ),
            CURLOPT_POSTFIELDS => json_encode(array(
                'providerCallbackHost' => $callbackHost
            ))
        ));
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 201) {
            $apiUser = $xReferenceId;
            $message = 'API User created successfully! Now creating API Key...';
            
            // Step 3: Create API Key
            $ch2 = curl_init('https://sandbox.momodeveloper.mtn.com/v1_0/apiuser/' . $xReferenceId . '/apikey');
            curl_setopt_array($ch2, array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => false,
                CURLOPT_HTTPHEADER     => array(
                    'Ocp-Apim-Subscription-Key: ' . $subscriptionKey,
                )
            ));
            $response2 = curl_exec($ch2);
            $httpCode2 = curl_getinfo($ch2, CURLINFO_HTTP_CODE);
            curl_close($ch2);
            
            if ($httpCode2 === 201) {
                $data = json_decode($response2, true);
                $apiKey = $data['apiKey'];
                $message = 'Success! Here are your credentials:';
            } else {
                $message = 'Failed to create API Key! HTTP Code: ' . $httpCode2 . ' Response: ' . $response2;
            }
        } else {
            $message = 'Failed to create API User! HTTP Code: ' . $httpCode . ' Response: ' . $response;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Setup MTN MoMo API - impano yawe</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="../assets/css/style.css" rel="stylesheet">
<style>
.setup-container { max-width: 700px; margin: 80px auto; padding: 0 24px; }
.rts-card { padding: 40px; }
.credential-box { background: #1a1a1a; border: 1px solid #333; border-radius: 12px; padding: 20px; margin-top: 20px; }
.credential-label { color: #aaa; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 4px; }
.credential-value { color: #f1f1f1; font-family: monospace; font-size: 1rem; word-break: break-all; }
</style>
</head>
<body>
<?php include __DIR__ . '/../includes/navbar.php'; ?>

<div class="setup-container">
    <div class="rts-card">
        <h2 style="margin-bottom: 24px;">
            <i class="fa fa-cogs me-3" style="color: #FFCC00;"></i>Setup MTN MoMo API
        </h2>

        <?php if ($message): ?>
            <div class="alert <?php echo ($apiKey ? 'alert-success' : 'alert-warning'); ?>" role="alert">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if ($apiKey): ?>
            <div class="credential-box">
                <div class="mb-3">
                    <div class="credential-label">MOMO_SUBSCRIPTION_KEY</div>
                    <div class="credential-value"><?php echo htmlspecialchars($subscriptionKey); ?></div>
                </div>
                <div class="mb-3">
                    <div class="credential-label">MOMO_API_USER</div>
                    <div class="credential-value"><?php echo htmlspecialchars($apiUser); ?></div>
                </div>
                <div class="mb-3">
                    <div class="credential-label">MOMO_API_KEY</div>
                    <div class="credential-value"><?php echo htmlspecialchars($apiKey); ?></div>
                </div>
                <p class="text-muted mt-3">Copy these values into <code>config/config.php</code></p>
            </div>
        <?php else: ?>
            <form method="post" action="">
                <div class="mb-3">
                    <label class="form-label">Subscription Key (Primary Key)</label>
                    <input type="text" name="subscription_key" class="form-control" 
                           value="<?php echo htmlspecialchars(MOMO_SUBSCRIPTION_KEY); ?>" 
                           placeholder="Enter your primary subscription key" required>
                </div>
                <div class="mb-4">
                    <label class="form-label">Callback Host (can be any URL for testing)</label>
                    <input type="text" name="callback_host" class="form-control" 
                           value="https://example.com" placeholder="https://your-domain.com">
                </div>
                <button type="submit" class="btn btn-gold w-100">
                    <i class="fa fa-magic me-2"></i> Create API Credentials
                </button>
            </form>
        <?php endif; ?>

        <div class="mt-4">
            <a href="index.php" class="btn btn-outline-gold">
                <i class="fa fa-arrow-left me-2"></i> Back to Payment Page
            </a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
