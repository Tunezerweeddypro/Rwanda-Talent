<?php
// ============================================================
// Rwanda Talent Show – Reliable Gmail SMTP Mailer
// Uses Gmail App Password for secure, reliable delivery
// ============================================================

require_once __DIR__ . '/../config/mail.php';
require_once __DIR__ . '/../config/config.php';

class RtsMailer {

    private $fromName;
    private $fromEmail;
    private $smtpHost;
    private $smtpPort;
    private $smtpUser;
    private $smtpPass;

    public function __construct() {
        $this->fromName  = MAIL_FROM_NAME;
        $this->fromEmail = MAIL_FROM_EMAIL;
        $this->smtpHost  = MAIL_HOST;
        $this->smtpPort  = MAIL_PORT;
        $this->smtpUser  = MAIL_USERNAME;
        $this->smtpPass  = MAIL_PASSWORD;
    }

    // ── Send Email via Gmail SMTP (Reliable) ───────────────
    public function send($toEmail, $toName, $subject, $htmlBody) {
        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        // Try multiple methods for reliability
        $result = $this->sendViaSockets($toEmail, $toName, $subject, $htmlBody);
        
        if (!$result) {
            $result = $this->sendViaMail($toEmail, $toName, $subject, $htmlBody);
        }

        return $result;
    }

    // ── Method 1: Direct SMTP via fsockopen ─────────────────
    private function sendViaSockets($toEmail, $toName, $subject, $htmlBody) {
        try {
            $timeout = 10;
            
            // Try SSL on 465 first (more reliable for Gmail)
            $fp = @fsockopen('ssl://smtp.gmail.com', 465, $errno, $errstr, $timeout);
            
            if (!$fp) {
                // Fallback to TLS on 587
                $fp = @fsockopen('tls://smtp.gmail.com', 587, $errno, $errstr, $timeout);
                if (!$fp) {
                    return false;
                }
            }

            $this->readResponse($fp);

            // EHLO
            fputs($fp, "EHLO localhost\r\n");
            $this->readResponse($fp);

            // AUTH LOGIN
            fputs($fp, "AUTH LOGIN\r\n");
            $this->readResponse($fp);

            fputs($fp, base64_encode($this->smtpUser) . "\r\n");
            $this->readResponse($fp);

            fputs($fp, base64_encode($this->smtpPass) . "\r\n");
            $this->readResponse($fp);

            // MAIL FROM
            fputs($fp, "MAIL FROM: <{$this->fromEmail}>\r\n");
            $this->readResponse($fp);

            // RCPT TO
            fputs($fp, "RCPT TO: <{$toEmail}>\r\n");
            $this->readResponse($fp);

            // DATA
            fputs($fp, "DATA\r\n");
            $this->readResponse($fp);

            // Build email with proper headers
            $boundary = md5(uniqid(time()));
            $safeName = str_replace(["\r","\n"], '', $this->fromName);
            $safeTo   = str_replace(["\r","\n"], '', $toName);
            $safeSubj = str_replace(["\r","\n"], '', $subject);
            $data  = "From: {$safeName} <{$this->fromEmail}>\r\n";
            $data .= "To: {$safeTo} <{$toEmail}>\r\n";
            $data .= "Subject: {$safeSubj}\r\n";
            $data .= "MIME-Version: 1.0\r\n";
            $data .= "Content-Type: multipart/alternative; boundary=\"{$boundary}\"\r\n";
            $data .= "\r\n";
            $data .= "--{$boundary}\r\n";
            $data .= "Content-Type: text/plain; charset=UTF-8\r\n\r\n";
            $data .= strip_tags($htmlBody) . "\r\n\r\n";
            $data .= "--{$boundary}\r\n";
            $data .= "Content-Type: text/html; charset=UTF-8\r\n\r\n";
            $data .= $htmlBody . "\r\n\r\n";
            $data .= "--{$boundary}--\r\n";
            $data .= ".\r\n";

            fputs($fp, $data);
            $this->readResponse($fp);

            // QUIT
            fputs($fp, "QUIT\r\n");
            fclose($fp);

            return true;

        } catch (Exception $e) {
            return false;
        }
    }

    // ── Method 2: PHP mail() Fallback ───────────────────────
    private function sendViaMail($toEmail, $toName, $subject, $htmlBody) {
        $boundary = md5(uniqid(time()));
        $safeName = str_replace(["\r","\n"], '', $this->fromName);
        $safeTo   = str_replace(["\r","\n"], '', $toName);
        $safeSubj = str_replace(["\r","\n"], '', $subject);
        $headers  = "From: {$safeName} <{$this->fromEmail}>\r\n";
        $headers .= "To: {$safeTo} <{$toEmail}>\r\n";
        $headers .= "Subject: {$safeSubj}\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: multipart/alternative; boundary=\"{$boundary}\"\r\n";
        $headers .= "X-Mailer: PHP/" . phpversion();

        $message  = "--{$boundary}\r\n";
        $message .= "Content-Type: text/plain; charset=UTF-8\r\n\r\n";
        $message .= strip_tags($htmlBody) . "\r\n\r\n";
        $message .= "--{$boundary}\r\n";
        $message .= "Content-Type: text/html; charset=UTF-8\r\n\r\n";
        $message .= $htmlBody . "\r\n\r\n";
        $message .= "--{$boundary}--";

        return @mail($toEmail, $subject, $message, $headers);
    }

    private function readResponse($fp) {
        $response = '';
        while ($str = fgets($fp, 515)) {
            $response .= $str;
            if (substr($str, 3, 1) == ' ') {
                break;
            }
        }
        return $response;
    }

    // ── Send OTP Email ──────────────────────────────────────
    public function sendOTP($toEmail, $toName, $otp, $expireMinutes) {
        return $this->send($toEmail, $toName,
            'Your impano yawe Verification Code',
            $this->otpTemplate($toName, $otp, $expireMinutes)
        );
    }

    // ── Send Welcome Email ──────────────────────────────────
    public function sendWelcome($toEmail, $toName) {
        return $this->send($toEmail, $toName,
            'Welcome to impano yawe!',
            $this->welcomeTemplate($toName)
        );
    }

    // ── Professional OTP Template ───────────────────────────
    private function otpTemplate($name, $otp, $expireMinutes) {
        return '<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="margin:0;padding:0;background:#f5f5f5;font-family:Arial,Helvetica,sans-serif;">
  <table width="100%" cellpadding="0" cellspacing="0" style="background:#f5f5f5;padding:30px 10px;">
    <tr>
      <td align="center">
        <table width="520" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,0.08);">
          
          <!-- Header -->
          <tr>
            <td style="background:linear-gradient(135deg,#1a1a2e 0%,#0f3460 100%);padding:30px 20px;text-align:center;border-radius:12px 12px 0 0;">
              <div style="font-size:28px;font-weight:900;color:#D4AF37;letter-spacing:1px;">impano yawe</div>
              <div style="color:#aaa;font-size:14px;margin-top:6px;">Email Verification</div>
            </td>
          </tr>
          
          <!-- Body -->
          <tr>
            <td style="padding:35px 30px;text-align:center;">
              <p style="color:#fff;font-size:17px;margin:0 0 12px;">Hello, <strong style="color:#D4AF37;">' . htmlspecialchars($name) . '</strong></p>
              <p style="color:#fff;font-size:14px;margin:0 0 25px;">Use this verification code to complete your registration:</p>
              
              <!-- OTP Code -->
              <div style="background:#fafafa;border:2px solid #D4AF37;border-radius:12px;padding:20px 15px;display:inline-block;">
                <div style="font-size:36px;font-weight:900;color:#D4AF37;letter-spacing:12px;font-family:monospace;">' . $otp . '</div>
              </div>
              
              <p style="color:#888;font-size:13px;margin:20px 0 0;">This code expires in <strong>' . $expireMinutes . ' minutes</strong>.</p>
              <p style="color:#aaa;font-size:12px;margin:10px 0 0;">If you did not create an account, you can safely ignore this email.</p>
            </td>
          </tr>
          
          <!-- Footer -->
          <tr>
            <td style="background:#fafafa;padding:18px 20px;text-align:center;border-top:1px solid #eee;border-radius:0 0 12px 12px;">
              <p style="color:#888;font-size:12px;margin:0;">&copy; ' . date('Y') . ' impano yawe. All rights reserved.</p>
            </td>
          </tr>
          
        </table>
      </td>
    </tr>
  </table>
</body>
</html>';
    }

    // ── Professional Welcome Template ───────────────────────
    private function welcomeTemplate($name) {
        return '<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="margin:0;padding:0;background:#f5f5f5;font-family:Arial,Helvetica,sans-serif;">
  <table width="100%" cellpadding="0" cellspacing="0" style="background:#f5f5f5;padding:30px 10px;">
    <tr>
      <td align="center">
        <table width="520" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,0.08);">
          
          <!-- Header -->
          <tr>
            <td style="background:linear-gradient(135deg,#1a1a2e 0%,#0f3460 100%);padding:30px 20px;text-align:center;border-radius:12px 12px 0 0;">
              <div style="font-size:28px;font-weight:900;color:#D4AF37;letter-spacing:1px;">impano yawe</div>
            </td>
          </tr>
          
          <!-- Body -->
          <tr>
            <td style="padding:35px 30px;text-align:center;">
              <p style="color:#fff;font-size:20px;margin:0 0 12px;">Welcome, <strong style="color:#D4AF37;">' . htmlspecialchars($name) . '</strong>!</p>
              <p style="color:#fff;font-size:14px;margin:0 0 25px;">Your account has been verified. You can now share your talent with Rwanda!</p>
              
                <a href="/" style="display:inline-block;background:#D4AF37;color:#fff;font-weight:700;padding:14px 32px;border-radius:50px;text-decoration:none;font-size:16px;">
                Explore Now
              </a>
            </td>
          </tr>
          
          <!-- Footer -->
          <tr>
            <td style="background:#fafafa;padding:18px 20px;text-align:center;border-top:1px solid #eee;border-radius:0 0 12px 12px;">
              <p style="color:#888;font-size:12px;margin:0;">&copy; ' . date('Y') . ' impano yawe. All rights reserved.</p>
            </td>
          </tr>
          
        </table>
      </td>
    </tr>
  </table>
</body>
</html>';
    }
}
