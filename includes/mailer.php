<?php
require_once __DIR__ . '/../config/mail.php';

class SmtpMailer {
    private $host;
    private $port;
    private $user;
    private $pass;
    private $secure;
    private $error = '';

    public function __construct($host, $port, $user, $pass, $secure = '') {
        $this->host = $host;
        $this->port = (int)$port;
        $this->user = $user;
        $this->pass = $pass;
        $this->secure = strtolower(trim($secure));
    }

    public function getLastError() {
        return $this->error;
    }

    public function send($to, $subject, $bodyHTML, $bodyText = '') {
        $from = MAIL_FROM;
        $fromName = MAIL_FROM_NAME;

        if (empty($this->host)) {
            $this->error = "SMTP Host is not configured.";
            return false;
        }

        $remote = $this->host . ':' . $this->port;
        if ($this->secure === 'ssl') {
            $remote = 'ssl://' . $remote;
        }

        $socket = @stream_socket_client($remote, $errno, $errstr, 10, STREAM_CLIENT_CONNECT);
        if (!$socket) {
            $this->error = "Connection failed: $errstr ($errno)";
            return false;
        }

        $getResponse = function($socket) {
            $response = "";
            while (($line = fgets($socket, 512)) !== false) {
                $response .= $line;
                if (substr($line, 3, 1) === ' ') {
                    break;
                }
            }
            return $response;
        };

        $sendCommand = function($socket, $cmd) use ($getResponse) {
            fwrite($socket, $cmd . "\r\n");
            return $getResponse($socket);
        };

        // Welcome response
        $resp = $getResponse($socket);
        if (substr($resp, 0, 3) !== '220') {
            $this->error = "Server welcome failed: $resp";
            fclose($socket);
            return false;
        }

        // EHLO
        $heloHost = !empty($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
        $resp = $sendCommand($socket, "EHLO " . $heloHost);
        if (substr($resp, 0, 3) !== '250') {
            $this->error = "EHLO failed: $resp";
            fclose($socket);
            return false;
        }

        // STARTTLS
        if ($this->secure === 'tls') {
            $resp = $sendCommand($socket, "STARTTLS");
            if (substr($resp, 0, 3) !== '220') {
                $this->error = "STARTTLS failed: $resp";
                fclose($socket);
                return false;
            }
            // Enable crypto on existing stream
            if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT)) {
                $this->error = "TLS encryption initialization failed.";
                fclose($socket);
                return false;
            }
            // Re-identify after TLS
            $resp = $sendCommand($socket, "EHLO " . $heloHost);
        }

        // Auth Login
        if (!empty($this->user)) {
            $resp = $sendCommand($socket, "AUTH LOGIN");
            if (substr($resp, 0, 3) !== '334') {
                $this->error = "AUTH LOGIN command failed: $resp";
                fclose($socket);
                return false;
            }

            $resp = $sendCommand($socket, base64_encode($this->user));
            if (substr($resp, 0, 3) !== '334') {
                $this->error = "Username authentication failed: $resp";
                fclose($socket);
                return false;
            }

            $resp = $sendCommand($socket, base64_encode($this->pass));
            if (substr($resp, 0, 3) !== '235') {
                $this->error = "Password authentication failed: $resp";
                fclose($socket);
                return false;
            }
        }

        // MAIL FROM
        $resp = $sendCommand($socket, "MAIL FROM:<$from>");
        if (substr($resp, 0, 3) !== '250') {
            $this->error = "MAIL FROM failed: $resp";
            fclose($socket);
            return false;
        }

        // RCPT TO
        $resp = $sendCommand($socket, "RCPT TO:<$to>");
        if (substr($resp, 0, 3) !== '250' && substr($resp, 0, 3) !== '251') {
            $this->error = "RCPT TO failed: $resp";
            fclose($socket);
            return false;
        }

        // DATA
        $resp = $sendCommand($socket, "DATA");
        if (substr($resp, 0, 3) !== '354') {
            $this->error = "DATA command failed: $resp";
            fclose($socket);
            return false;
        }

        // Send Email Content
        $boundary = "----=" . md5(uniqid(rand(), true));
        $headers = "From: =?UTF-8?B?" . base64_encode($fromName) . "?= <$from>\r\n";
        $headers .= "To: <$to>\r\n";
        $headers .= "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: multipart/alternative; boundary=\"$boundary\"\r\n\r\n";

        $content = "--$boundary\r\n";
        $content .= "Content-Type: text/plain; charset=\"UTF-8\"\r\n";
        $content .= "Content-Transfer-Encoding: 7bit\r\n\r\n";
        $content .= ($bodyText ?: strip_tags($bodyHTML)) . "\r\n\r\n";

        $content .= "--$boundary\r\n";
        $content .= "Content-Type: text/html; charset=\"UTF-8\"\r\n";
        $content .= "Content-Transfer-Encoding: 7bit\r\n\r\n";
        $content .= $bodyHTML . "\r\n\r\n";
        $content .= "--$boundary--\r\n";

        // SMTP Data terminator is <CRLF>.<CRLF>
        $data = $headers . $content . "\r\n.\r\n";
        fwrite($socket, $data);
        $resp = $getResponse($socket);
        if (substr($resp, 0, 3) !== '250') {
            $this->error = "Sending data failed: $resp";
            fclose($socket);
            return false;
        }

        // QUIT
        $sendCommand($socket, "QUIT");
        fclose($socket);
        return true;
    }
}

/**
 * Sends a secure verification OTP code to the student's email.
 *
 * @param string $email Registered recipient email.
 * @param string $name Recipient's full name.
 * @param string $otp 6-digit verification code.
 * @param string &$errorRef Passed by reference to capture any SMTP error details.
 * @return bool True if successfully sent, false otherwise.
 */
function send_otp_email($email, $name, $otp, &$errorRef = '') {
    $subject = "Reset Your Password";

    // Text Plain Body fallback
    $bodyText = "Hello,\n\n";
    $bodyText .= "We received a request to reset your password.\n\n";
    $bodyText .= "Your verification code is:\n\n";
    $bodyText .= "$otp\n\n";
    $bodyText .= "This code is valid for 10 minutes.\n\n";
    $bodyText .= "If you did not request this password reset, please ignore this email.\n\n";
    $bodyText .= "Thank you.";

    // HTML Body template
    $bodyHTML = '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reset Your Password</title>
</head>
<body style="font-family: \'Inter\', sans-serif; background-color: #F3F4F6; margin: 0; padding: 40px 20px;">
    <table cellpadding="0" cellspacing="0" width="100%" style="max-width: 600px; margin: 0 auto; background-color: #FFFFFF; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05); border: 1px solid #E5E7EB;">
        <tr>
            <td style="background-color: #064E3B; padding: 32px; text-align: center;">
                <h1 style="color: #FFFFFF; margin: 0; font-size: 24px; font-weight: 700; letter-spacing: -0.5px;">CricLearn</h1>
            </td>
        </tr>
        <tr>
            <td style="padding: 40px 32px; color: #1F2937;">
                <p style="font-size: 16px; line-height: 1.6; margin: 0 0 24px;">Hello ' . htmlspecialchars($name) . ',</p>
                <p style="font-size: 16px; line-height: 1.6; margin: 0 0 24px;">We received a request to reset your password for your CricLearn student account.</p>
                <p style="font-size: 16px; line-height: 1.6; margin: 0 0 12px;">Your verification code is:</p>
                
                <div style="background-color: #F3F4F6; border: 1px solid #E5E7EB; border-radius: 12px; padding: 20px; text-align: center; margin: 0 0 24px;">
                    <span style="font-family: \'Courier New\', monospace; font-size: 36px; font-weight: 700; color: #064E3B; letter-spacing: 6px;">' . htmlspecialchars($otp) . '</span>
                </div>
                
                <p style="font-size: 14px; color: #6B7280; line-height: 1.6; margin: 0 0 24px;">This code is valid for 10 minutes and can only be used once.</p>
                <p style="font-size: 16px; line-height: 1.6; margin: 0 0 32px;">If you did not request this password reset, please ignore this email.</p>
                
                <hr style="border: none; border-top: 1px solid #E5E7EB; margin: 0 0 24px;">
                
                <p style="font-size: 14px; color: #9CA3AF; margin: 0; text-align: center;">This is an automated message. Please do not reply to this email.</p>
            </td>
        </tr>
    </table>
</body>
</html>';

    $mailer = new SmtpMailer(SMTP_HOST, SMTP_PORT, SMTP_USER, SMTP_PASS, SMTP_SECURE);
    $result = $mailer->send($email, $subject, $bodyHTML, $bodyText);
    
    if (!$result) {
        $errorRef = $mailer->getLastError();
    }
    return $result;
}
