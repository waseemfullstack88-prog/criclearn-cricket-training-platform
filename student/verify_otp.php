<?php
session_start();
require_once '../config/db.php';
require_once '../config/mail.php';
require_once '../includes/mailer.php';

$email = $_SESSION['reset_email'] ?? '';
if ($email === '') {
    header('Location: forgot_password.php');
    exit;
}

// Generate CSRF token if not exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$success = '';
$ip = $_SERVER['REMOTE_ADDR'];
$ua = $_SERVER['HTTP_USER_AGENT'] ?? '';

// Helper to mask email address
function mask_email($email) {
    $parts = explode('@', $email);
    if (count($parts) < 2) return $email;
    $name = $parts[0];
    $domain = $parts[1];
    $len = strlen($name);
    if ($len <= 2) {
        $maskedName = str_repeat('*', $len);
    } else {
        $maskedName = substr($name, 0, 1) . str_repeat('*', $len - 2) . substr($name, -1);
    }
    return $maskedName . '@' . $domain;
}

$maskedEmail = mask_email($email);

// Calculate resend countdown
$lastSentAt = $_SESSION['last_otp_sent_at'] ?? 0;
$timeSinceLastSent = time() - $lastSentAt;
$secondsRemaining = max(0, 60 - $timeSinceLastSent);

// Handle Resend Code action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'resend') {
    // Validate CSRF token
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        die('CSRF token validation failed.');
    }

    if ($secondsRemaining > 0) {
        $error = "Please wait at least 60 seconds before requesting a new code.";
    } else {
        // Find user
        $stmtUser = $pdo->prepare('SELECT id, full_name FROM users WHERE email = ?');
        $stmtUser->execute([$email]);
        $user = $stmtUser->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            // Invalidate older OTPs
            $stmtInvalidate = $pdo->prepare('UPDATE password_resets SET is_used = 1 WHERE email = ? AND is_used = 0');
            $stmtInvalidate->execute([$email]);

            // Generate completely new OTP
            $otp = sprintf("%06d", mt_rand(0, 999999));
            $expiresAt = date('Y-m-d H:i:s', strtotime('+10 minutes'));

            // Save new OTP
            $stmtSave = $pdo->prepare('INSERT INTO password_resets (user_id, email, otp_code, expires_at, is_used, attempt_count) VALUES (?, ?, ?, ?, 0, 0)');
            $stmtSave->execute([$user['id'], $email, $otp, $expiresAt]);

            // Log resend request
            $stmtLog = $pdo->prepare('INSERT INTO password_reset_logs (user_id, email, event_type, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)');
            $stmtLog->execute([$user['id'], $email, 'resend', $ip, $ua]);

            // Send SMTP
            $mailError = '';
            $mailSent = send_otp_email($email, $user['full_name'], $otp, $mailError);

            $_SESSION['last_otp_sent_at'] = time();
            $secondsRemaining = 60;

            if (!$mailSent) {
                $_SESSION['simulated_otp'] = $otp;
                $_SESSION['simulated_otp_error'] = $mailError;
            } else {
                unset($_SESSION['simulated_otp']);
                unset($_SESSION['simulated_otp_error']);
            }

            $success = "A new verification code has been sent.";
        } else {
            $error = "Error resending code. Account not found.";
        }
    }
}

// Handle OTP Verification submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (!isset($_POST['action']) || $_POST['action'] !== 'resend')) {
    // Validate CSRF token
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        die('CSRF token validation failed.');
    }

    // Combine separate digit inputs
    $code = '';
    for ($i = 1; $i <= 6; $i++) {
        $code .= trim($_POST['digit' . $i] ?? '');
    }

    if (strlen($code) !== 6 || !is_numeric($code)) {
        $error = 'Please enter a valid 6-digit numeric verification code.';
    } else {
        // Look up the active code for the email
        $stmtOtp = $pdo->prepare('SELECT * FROM password_resets WHERE email = ? ORDER BY created_at DESC LIMIT 1');
        $stmtOtp->execute([$email]);
        $otpRecord = $stmtOtp->fetch(PDO::FETCH_ASSOC);

        if (!$otpRecord) {
            $error = 'Invalid code.';
        } else {
            $user_id = $otpRecord['user_id'];
            $maxAttempts = 5;

            if ($otpRecord['attempt_count'] >= $maxAttempts) {
                $error = 'Too many failed attempts. Please request a new code.';
            } elseif (strtotime($otpRecord['expires_at']) < time()) {
                $error = 'Code expired.';
            } elseif ($otpRecord['is_used'] == 1 && $otpRecord['verified_at'] === null) {
                // If it was already marked as used (or invalid) but not verified
                $error = 'Code already used.';
            } elseif ($otpRecord['otp_code'] !== $code) {
                // Increment attempt count
                $newAttempts = $otpRecord['attempt_count'] + 1;
                $stmtInc = $pdo->prepare('UPDATE password_resets SET attempt_count = ? WHERE id = ?');
                $stmtInc->execute([$newAttempts, $otpRecord['id']]);

                // Log verify failure
                $stmtLog = $pdo->prepare('INSERT INTO password_reset_logs (user_id, email, event_type, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)');
                $stmtLog->execute([$user_id, $email, 'verify_failed', $ip, $ua]);

                $remaining = $maxAttempts - $newAttempts;
                if ($remaining <= 0) {
                    $error = 'Too many failed attempts. Please request a new code.';
                } else {
                    $error = "Invalid code. Remaining attempts: $remaining";
                }
            } else {
                // OTP matches perfectly!
                // Update database: mark as verified and invalidate OTP
                $stmtVerify = $pdo->prepare('UPDATE password_resets SET verified_at = NOW(), is_used = 1 WHERE id = ?');
                $stmtVerify->execute([$otpRecord['id']]);

                // Log verify success
                $stmtLog = $pdo->prepare('INSERT INTO password_reset_logs (user_id, email, event_type, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)');
                $stmtLog->execute([$user_id, $email, 'verify_success', $ip, $ua]);

                // Store verified state in session
                $_SESSION['otp_verified'] = true;
                $_SESSION['otp_verified_email'] = $email;
                $_SESSION['otp_verified_time'] = time();

                // Redirect to password reset page
                header('Location: reset_password.php');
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
    <title>Verify Code | CricLearn</title>
    <link rel="stylesheet" href="/criclearn/assets/css/premium.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=Outfit:wght@600;700&display=swap" rel="stylesheet">
    <style>
        .otp-inputs-wrapper {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            margin: 24px 0;
        }
        .otp-digit-input {
            width: 100%;
            max-width: 54px;
            height: 56px;
            font-size: 1.6rem;
            font-weight: 700;
            text-align: center;
            border: 2px solid #CBD5E1;
            border-radius: 12px;
            background: #F8FAFC;
            color: #1E293B;
            transition: all 0.2s ease;
            box-shadow: inset 0 2px 4px rgba(0,0,0,0.02);
        }
        .otp-digit-input:focus {
            outline: none;
            border-color: #064E3B;
            box-shadow: 0 0 0 4px rgba(6, 78, 59, 0.12);
            background: #FFFFFF;
        }
        .resend-timer-wrapper {
            margin-top: 18px;
            font-size: 0.9rem;
            color: var(--text-muted);
            text-align: center;
        }
        .resend-btn {
            border: none;
            background: none;
            font-family: inherit;
            font-size: inherit;
            color: #064E3B;
            font-weight: 700;
            cursor: pointer;
            text-decoration: underline;
            padding: 0;
            transition: color 0.2s;
        }
        .resend-btn:hover {
            color: var(--gold);
        }
        .resend-btn:disabled {
            color: #94A3B8;
            cursor: not-allowed;
            text-decoration: none;
        }
    </style>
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
                    <h2>Verify Your Code</h2>
                    <p>Enter the 6-digit security code that we sent to your registered email to continue resetting your password.</p>
                    
                    <ul class="auth-feature-list">
                        <li><span>✓</span> Expiration verification</li>
                        <li><span>✓</span> Rate-limited authentication</li>
                        <li><span>✓</span> Automated single-use security checks</li>
                    </ul>
                </div>

                <div>
                    <a href="forgot_password.php" class="back-home-btn">&larr; Change Email</a>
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
                    <a href="forgot_password.php" style="font-size:0.85rem; color:#064E3B; font-weight:600; text-decoration:none;">&larr; Back</a>
                </div>

                <div class="auth-header">
                    <h1>Verification Code</h1>
                    <p>A verification code was sent to <strong style="color: #064E3B;"><?php echo htmlspecialchars($maskedEmail); ?></strong>.</p>
                </div>

                <?php if ($success !== ''): ?>
                    <p class="message success" style="margin-bottom: 18px;"><?php echo htmlspecialchars($success); ?></p>
                <?php endif; ?>

                <?php if ($error !== ''): ?>
                    <p class="message error" style="margin-bottom: 18px;"><?php echo htmlspecialchars($error); ?></p>
                <?php endif; ?>

                <?php if (!PROD_MODE && isset($_SESSION['simulated_otp'])): ?>
                    <div class="message info" style="margin-bottom: 18px; border-left: 4px solid var(--gold); padding: 14px; background: #FEF3C7; color: #78350F; border-radius: 10px; font-size: 0.88rem; line-height: 1.5;">
                        <strong style="color: #92400E; display: block; margin-bottom: 2px;">🛠️ Local Simulation Mode:</strong>
                        Your verification code is: <strong style="font-size: 1.15rem; color: #064E3B; font-family: monospace; letter-spacing: 2px; margin-left: 4px;"><?php echo htmlspecialchars($_SESSION['simulated_otp']); ?></strong>
                        <?php if (isset($_SESSION['simulated_otp_error']) && !empty($_SESSION['simulated_otp_error'])): ?>
                            <br><span style="font-size: 0.8rem; color: #B45309; opacity: 0.95;">(SMTP Error: <?php echo htmlspecialchars($_SESSION['simulated_otp_error']); ?>)</span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="verify_otp.php" class="auth-form" id="otpForm">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                    <div class="form-group">
                        <label style="text-align: center; display: block; margin-bottom: 4px;">Enter 6-Digit Code</label>
                        <div class="otp-inputs-wrapper">
                            <input type="text" pattern="[0-9]*" inputmode="numeric" maxlength="1" required name="digit1" id="d1" class="otp-digit-input" autocomplete="off" autofocus>
                            <input type="text" pattern="[0-9]*" inputmode="numeric" maxlength="1" required name="digit2" id="d2" class="otp-digit-input" autocomplete="off">
                            <input type="text" pattern="[0-9]*" inputmode="numeric" maxlength="1" required name="digit3" id="d3" class="otp-digit-input" autocomplete="off">
                            <input type="text" pattern="[0-9]*" inputmode="numeric" maxlength="1" required name="digit4" id="d4" class="otp-digit-input" autocomplete="off">
                            <input type="text" pattern="[0-9]*" inputmode="numeric" maxlength="1" required name="digit5" id="d5" class="otp-digit-input" autocomplete="off">
                            <input type="text" pattern="[0-9]*" inputmode="numeric" maxlength="1" required name="digit6" id="d6" class="otp-digit-input" autocomplete="off">
                        </div>
                    </div>

                    <button type="submit" class="auth-submit-btn">Verify Code &rarr;</button>
                </form>

                <div class="resend-timer-wrapper">
                    <form method="POST" action="verify_otp.php" id="resendForm" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <input type="hidden" name="action" value="resend">
                        Didn't receive the code? 
                        <button type="submit" id="resendBtn" class="resend-btn" <?php echo ($secondsRemaining > 0) ? 'disabled' : ''; ?>>
                            Resend Code
                        </button>
                        <span id="countdownSpan" style="<?php echo ($secondsRemaining === 0) ? 'display:none;' : ''; ?>">
                            (in <span id="countdownSecs"><?php echo $secondsRemaining; ?></span>s)
                        </span>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Auto-tab and input logic for separate OTP inputs
        const inputs = document.querySelectorAll('.otp-digit-input');
        
        inputs.forEach((input, index) => {
            input.addEventListener('input', (e) => {
                const value = e.target.value;
                // Only allow numbers
                if (!/^[0-9]$/.test(value)) {
                    e.target.value = '';
                    return;
                }
                
                // Shift focus to next input
                if (index < inputs.length - 1) {
                    inputs[index + 1].focus();
                }
            });
            
            input.addEventListener('keydown', (e) => {
                if (e.key === 'Backspace') {
                    // If current is empty, clear previous and focus it
                    if (input.value === '') {
                        if (index > 0) {
                            inputs[index - 1].value = '';
                            inputs[index - 1].focus();
                        }
                    } else {
                        // Just clear current
                        input.value = '';
                    }
                    e.preventDefault();
                }
            });

            // Handle pasting of full 6-digit code
            input.addEventListener('paste', (e) => {
                const pasteData = (e.clipboardData || window.clipboardData).getData('text');
                if (/^[0-9]{6}$/.test(pasteData.trim())) {
                    const digits = pasteData.trim().split('');
                    inputs.forEach((inp, idx) => {
                        inp.value = digits[idx];
                    });
                    inputs[inputs.length - 1].focus();
                    e.preventDefault();
                }
            });
        });

        // Resend countdown timer
        var secondsRemaining = <?php echo $secondsRemaining; ?>;
        var resendBtn = document.getElementById('resendBtn');
        var countdownSpan = document.getElementById('countdownSpan');
        var countdownSecs = document.getElementById('countdownSecs');

        if (secondsRemaining > 0) {
            var interval = setInterval(function() {
                secondsRemaining--;
                countdownSecs.innerText = secondsRemaining;
                if (secondsRemaining <= 0) {
                    clearInterval(interval);
                    resendBtn.disabled = false;
                    countdownSpan.style.display = 'none';
                }
            }, 1000);
        }
    </script>
</body>
</html>
