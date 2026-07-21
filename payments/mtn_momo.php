<?php
// Rwanda Talent Show - MTN MoMo Payment Integration
require_once __DIR__ . '/../config/config.php';

class MTNMoMo {

    private $baseUrl;
    private $subscriptionKey;
    private $apiUser;
    private $apiKey;
    private $environment;
    private $useMock;

    public function __construct() {
        $this->baseUrl         = MOMO_BASE_URL;
        $this->subscriptionKey = MOMO_SUBSCRIPTION_KEY;
        $this->apiUser         = MOMO_API_USER;
        $this->apiKey          = MOMO_API_KEY;
        $this->environment     = 'sandbox';
        $this->useMock         = defined('MOMO_USE_MOCK') && MOMO_USE_MOCK === true;
    }

    public function getAccessToken() {
        $debug = '';
        
        if ($this->useMock) {
            $debug .= "<p style='color:green;'>✓ Using MOCK MODE</p>";
            $debug .= "<p>Mock Token: mock-token-" . time() . "</p>";
            return ['token' => 'mock-token-' . time(), 'debug' => $debug];
        }

        $credentials = base64_encode($this->apiUser . ':' . $this->apiKey);
        $url = $this->baseUrl . '/collection/token/';
        $debug .= "<p>Token URL: " . htmlspecialchars($url) . "</p>";
        
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_HTTPHEADER     => array(
                'Authorization: Basic ' . $credentials,
                'Ocp-Apim-Subscription-Key: ' . $this->subscriptionKey,
            ),
        ));
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        $debug .= "<p>HTTP Code: " . htmlspecialchars($httpCode) . "</p>";
        if ($curlError) {
            $debug .= "<p style='color:red;'>cURL Error: " . htmlspecialchars($curlError) . "</p>";
        }
        $debug .= "<p>Response: " . htmlspecialchars($response) . "</p>";
        
        if ($httpCode !== 200) {
            return ['token' => null, 'debug' => $debug];
        }
        $data = json_decode($response, true);
        return ['token' => isset($data['access_token']) ? $data['access_token'] : null, 'debug' => $debug];
    }

    public function requestPayment($phone, $amount, $reference, $note) {
        if (!$note) $note = 'Support';
        
        $tokenResult = $this->getAccessToken();
        $token = $tokenResult['token'];
        $debug = $tokenResult['debug'];
        
        if ($this->useMock) {
            $referenceId = $this->generateUUID();
            $debug .= "<p style='color:green;'>✓ Mock payment successful!</p>";
            $debug .= "<p>Phone: " . htmlspecialchars($phone) . "</p>";
            $debug .= "<p>Amount: " . htmlspecialchars($amount) . " RWF</p>";
            $debug .= "<p>Reference: " . htmlspecialchars($reference) . "</p>";
            return array('success' => true, 'reference' => $referenceId, 'message' => 'Mock payment request sent successfully!', 'debug' => $debug);
        }
        
        if (!$token) {
            return array('success' => false, 'message' => 'Could not authenticate with payment provider.', 'debug' => $debug);
        }

        $referenceId = $this->generateUUID();
        $payload = json_encode(array(
            'amount'       => (string) round($amount),
            'currency'     => 'RWF',
            'externalId'   => $reference,
            'payer'        => array('partyIdType' => 'MSISDN', 'partyId' => $phone),
            'payerMessage' => $note,
            'payeeNote'    => $note,
        ));

        $debug .= "<p>Payment URL: " . htmlspecialchars($this->baseUrl . '/collection/v1_0/requesttopay') . "</p>";
        $debug .= "<p>Payload: " . htmlspecialchars($payload) . "</p>";
        
        $ch = curl_init($this->baseUrl . '/collection/v1_0/requesttopay');
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_HTTPHEADER     => array(
                'Authorization: Bearer ' . $token,
                'X-Reference-Id: ' . $referenceId,
                'X-Target-Environment: ' . $this->environment,
                'Ocp-Apim-Subscription-Key: ' . $this->subscriptionKey,
                'Content-Type: application/json',
            ),
        ));

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        $debug .= "<p>Payment HTTP Code: " . htmlspecialchars($httpCode) . "</p>";
        if ($curlError) {
            $debug .= "<p style='color:red;'>Payment cURL Error: " . htmlspecialchars($curlError) . "</p>";
        }
        $debug .= "<p>Payment Response: " . htmlspecialchars($response) . "</p>";

        if ($httpCode === 202) {
            return array('success' => true, 'reference' => $referenceId, 'message' => 'Payment request sent.', 'debug' => $debug);
        }
        $error = json_decode($response, true);
        return array('success' => false, 'message' => isset($error['message']) ? $error['message'] : 'Payment request failed.', 'debug' => $debug);
    }

    public function checkStatus($referenceId) {
        if ($this->useMock) {
            return array(
                'status' => 'SUCCESSFUL',
                'amount' => '1000',
                'currency' => 'RWF',
                'financialTransactionId' => 'mock-transaction-' . time(),
                'externalId' => 'mock-reference'
            );
        }

        $tokenResult = $this->getAccessToken();
        $token = $tokenResult['token'];
        if (!$token) return array('status' => 'FAILED', 'message' => 'Auth failed.');

        $ch = curl_init($this->baseUrl . '/collection/v1_0/requesttopay/' . $referenceId);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_HTTPHEADER     => array(
                'Authorization: Bearer ' . $token,
                'X-Target-Environment: ' . $this->environment,
                'Ocp-Apim-Subscription-Key: ' . $this->subscriptionKey,
            ),
        ));
        $response = curl_exec($ch);
        curl_close($ch);
        $data = json_decode($response, true);
        return $data ? $data : array('status' => 'FAILED');
    }

    private function generateUUID() {
        return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0,0xffff), mt_rand(0,0xffff), mt_rand(0,0xffff),
            mt_rand(0,0x0fff)|0x4000, mt_rand(0,0x3fff)|0x8000,
            mt_rand(0,0xffff), mt_rand(0,0xffff), mt_rand(0,0xffff));
    }
}
