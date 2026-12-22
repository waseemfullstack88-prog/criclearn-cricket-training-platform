<?php
session_start();
require_once '../config/db.php';
require_once '../config/mail.php';
require_once '../includes/mailer.php';

// Generate CSRF token if it doesn't exist
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$success = false;
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        die('CSRF token validation failed.');
    }

    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $ip = $_SERVER['REMOTE_ADDR'];
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';

    if ($email === '') {
        $error = 'Please enter your email address.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        // Rate limiting check: max 5 requests per 15 minutes from this IP
        $stmtLimit = $pdo->prepare("SELECT COUNT(*) FROM password_reset_logs WHERE ip_address = ? AND event_type = 'request' AND created_at > NOW() - INTERVAL 15 MINUTE");
        $stmtLimit->execute([$ip]);
        $requestCount = $stmtLimit->fetchColumn();

        if ($requestCount >= 5) {
            $error = 'Too many password reset requests from this IP. Please try again after 15 minutes.';
        } else {
            // Check if user exists in the database
            $stmtUser = $pdo->prepare('SELECT id, full_name, email FROM users WHERE email = ?');
            $stmtUser->execute([$email]);
            $user = $stmtUser->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                // Log failed request attempt (without user_id)
                $stmtLog = $pdo->prepare('INSERT INTO password_reset_logs (user_id, email, event_type, ip_address, user_agent) VALUES (NULL, ?, ?, ?, ?)');
                $stmtLog->execute([$email, 'request_failed_no_user', $ip, $ua]);

                if (PROD_MODE) {
                    // Production mode: generic success message to prevent user enumeration
                    $_SESSION['reset_email'] = $email;
                    $_SESSION['last_otp_sent_at'] = time();
                    header('Location: verify_otp.php');
                    exit;
                } else {
                    // Development mode: specific error message per Req 1
                    $error = 'No account found with this email.';
                }
            } else {
                // Invalidate any previous OTP codes for this email
                $stmtInvalidate = $pdo->prepare('UPDATE password_resets SET is_used = 1 WHERE email = ? AND is_used = 0');
                $stmtInvalidate->execute([$email]);

                // Generate 6-digit numeric OTP code
                $otp = sprintf("%06d", mt_rand(0, 999999));
                $expiresAt = date('Y-m-d H:i:s', strtotime('+10 minutes'));

                // Save OTP to database
                $stmtSave = $pdo->prepare('INSERT INTO password_resets (user_id, email, otp_code, expires_at, is_used, attempt_count) VALUES (?, ?, ?, ?, 0, 0)');
                $stmtSave->execute([$user['id'], $email, $otp, $expiresAt]);

                // Log the request
                $stmtLog = $pdo->prepare('INSERT INTO password_reset_logs (user_id, email, event_type, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)');
                $stmtLog->execute([$user['id'], $email, 'request', $ip, $ua]);

                // Attempt to send email
                $mailError = '';
                $mailSent = send_otp_email($email, $user['full_name'], $otp, $mailError);

                // Save status and redirect details
                $_SESSION['reset_email'] = $email;
                $_SESSION['last_otp_sent_at'] = time();

                // If mail failed and NOT in production, display simulated OTP in session to verify in next page
                if (!$mailSent) {
                    $_SESSION['simulated_otp'] = $otp;
                    $_SESSION['simulated_otp_error'] = $mailError;
                } else {
                    unset($_SESSION['simulated_otp']);
                    unset($_SESSION['simulated_otp_error']);
                }

                header('Location: verify_otp.php');
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | CricLearn</title>
    <link rel="stylesheet" href="/criclearn/assets/css/premium.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=Outfit:wght@600;700&display=swap" rel="stylesheet">
</head>
<body>
    <main class="auth-page">
        <div class="auth-container">
            <!-- Left Branding Side -->
            <div class="auth-brand-side">
                <div>
                    <a href="/criclearn/index.php" class="auth-brand-logo">
                        <img src="/criclearn/assets/img/logo.png" alt="CricLearn Logo">
                        <span>CricLearn</span>
                    </a>
                </div>

                <div class="auth-brand-content">
                    <h2>Recover Your Account</h2>
                    <p>Don't worry! Enter your registered email address and we'll help you get back on track with your cricket learning.</p>
                    
                    <ul class="auth-feature-list">
                        <li><span>✓</span> Secure 6-Digit OTP Verification</li>
                        <li><span>✓</span> Expiration Throttling & Protection</li>
                        <li><span>✓</span> Audited Event Logs</li>
                    </ul>
                </div>

                <div>
                    <a href="login.php" class="back-home-btn">&larr; Back to Login</a>
                </div>
            </div>

            <!-- Right Form Side -->
            <div class="auth-form-side">
                <!-- Mobile Logo Header (Visible on Mobile) -->
                <div class="mobile-brand-header">
                    <a href="/criclearn/index.php" style="display:flex; align-items:center; gap:8px; text-decoration:none; color:#064E3B; font-weight:700; font-size:1.2rem;">
                        <img src="/criclearn/assets/img/logo.png" alt="CricLearn Logo">
                        <span>CricLearn</span>
                    </a>
                    <a href="login.php" style="font-size:0.85rem; color:#064E3B; font-weight:600; text-decoration:none;">&larr; Login</a>
                </div>

                <div class="auth-header">
                    <h1>Forgot Password</h1>
                    <p>Enter your registered email address to receive a secure password reset verification code.</p>
                </div>

                <?php if ($error !== ''): ?>
                    <p class="message error" style="margin-bottom: 18px;"><?php echo htmlspecialchars($error); ?></p>
                <?php endif; ?>

                <form method="POST" action="forgot_password.php" class="auth-form" id="forgotPasswordForm">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="form-control"
                            placeholder="e.g. student@criclearn.com"
                            value="<?php echo htmlspecialchars($email); ?>"
                            required
                        >
                    </div>

                    <button type="submit" class="auth-submit-btn" id="submitBtn">
                        <span class="btn-text">Send Verification Code &rarr;</span>
                        <span class="btn-loading" style="display: none; align-items: center; justify-content: center; gap: 8px;">
                            <svg class="animate-spin" style="width: 20px; height: 20px; animation: spin 1s linear infinite;" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none" style="opacity: 0.25;"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" style="opacity: 0.75;"></path>
                            </svg>
                            Sending Code...
                        </span>
                    </button>
                </form>

                <div class="auth-footer-links">
                    Remembered password? <a href="login.php">Back to Login</a>
                </div>
            </div>
        </div>
    </main>

    <style>
        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
    </style>

    <script>
        document.getElementById('forgotPasswordForm').addEventListener('submit', function() {
            var submitBtn = document.getElementById('submitBtn');
            var btnText = submitBtn.querySelector('.btn-text');
            var btnLoading = submitBtn.querySelector('.btn-loading');
            
            btnText.style.display = 'none';
            btnLoading.style.display = 'flex';
            submitBtn.disabled = true;
            submitBtn.style.opacity = '0.7';
            submitBtn.style.cursor = 'not-allowed';
        });
    </script>
</body>
</html>
