<?php
session_start();
require_once '../config/db.php';

// Validate that the user completed the OTP verification step within the last 15 minutes
$verifiedEmail = $_SESSION['otp_verified_email'] ?? '';
$verifiedTime = $_SESSION['otp_verified_time'] ?? 0;
$isVerified = $_SESSION['otp_verified'] ?? false;

if (!$isVerified || $verifiedEmail === '' || (time() - $verifiedTime > 900)) {
    // Clear recovery session state and redirect
    unset($_SESSION['otp_verified']);
    unset($_SESSION['otp_verified_email']);
    unset($_SESSION['otp_verified_time']);
    header('Location: forgot_password.php');
    exit;
}

// Generate CSRF token if not exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$ip = $_SERVER['REMOTE_ADDR'];
$ua = $_SERVER['HTTP_USER_AGENT'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        die('CSRF token validation failed.');
    }

    $password = trim($_POST['password'] ?? '');
    $confirmPassword = trim($_POST['confirm_password'] ?? '');

    // Validate rules: Min 8 chars, 1 uppercase, 1 lowercase, 1 number, 1 special char
    if ($password === '' || $confirmPassword === '') {
        $error = 'Please fill in all password fields.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $error = 'Password must contain at least one uppercase letter.';
    } elseif (!preg_match('/[a-z]/', $password)) {
        $error = 'Password must contain at least one lowercase letter.';
    } elseif (!preg_match('/[0-9]/', $password)) {
        $error = 'Password must contain at least one number.';
    } elseif (!preg_match('/[\W_]/', $password)) {
        $error = 'Password must contain at least one special character.';
    } else {
        // Find user ID
        $stmtUser = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmtUser->execute([$verifiedEmail]);
        $user = $stmtUser->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            // Hash password using Bcrypt
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

            // Update user password in the database
            $stmtUpdate = $pdo->prepare('UPDATE users SET password = ? WHERE email = ?');
            $stmtUpdate->execute([$hashedPassword, $verifiedEmail]);

            // Invalidate/delete the OTP code records for this email
            $stmtCleanOtp = $pdo->prepare('UPDATE password_resets SET is_used = 1 WHERE email = ?');
            $stmtCleanOtp->execute([$verifiedEmail]);

            // Log the password reset success event
            $stmtLog = $pdo->prepare('INSERT INTO password_reset_logs (user_id, email, event_type, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)');
            $stmtLog->execute([$user['id'], $verifiedEmail, 'reset_success', $ip, $ua]);

            // Clear session state
            unset($_SESSION['reset_email']);
            unset($_SESSION['last_otp_sent_at']);
            unset($_SESSION['simulated_otp']);
            unset($_SESSION['simulated_otp_error']);
            unset($_SESSION['otp_verified']);
            unset($_SESSION['otp_verified_email']);
            unset($_SESSION['otp_verified_time']);

            // Redirect back to login page
            header('Location: login.php?reset=1');
            exit;
        } else {
            $error = 'User account not found.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | CricLearn</title>
    <link rel="stylesheet" href="/criclearn/assets/css/premium.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=Outfit:wght@600;700&display=swap" rel="stylesheet">
    <style>
        .checklist-group {
            margin-top: 8px;
            padding: 10px 14px;
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 10px;
        }
        .checklist-item {
            font-size: 0.8rem;
            color: #64748B;
            display: flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 4px;
        }
        .checklist-item.valid {
            color: #064E3B;
            font-weight: 600;
        }
        .checklist-item .indicator {
            font-weight: 700;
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
                    <h2>Secure Your Account</h2>
                    <p>Enter your new password below. Make sure it is strong and secure to protect your personal dashboard and quiz records.</p>
                    
                    <ul class="auth-feature-list">
                        <li><span>✓</span> Min 8 characters</li>
                        <li><span>✓</span> Strict case and numerical validation</li>
                        <li><span>✓</span> Automated event audits</li>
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
                    <h1>Reset Password</h1>
                    <p>Create a new strong, secure password for <strong style="color:#064E3B;"><?php echo htmlspecialchars($verifiedEmail); ?></strong>.</p>
                </div>

                <?php if ($error !== ''): ?>
                    <p class="message error" style="margin-bottom: 18px;"><?php echo htmlspecialchars($error); ?></p>
                <?php endif; ?>

                <form method="POST" action="reset_password.php" class="auth-form" id="resetForm">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                    <div class="form-group">
                        <label for="password">New Password</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control"
                            placeholder="Create new password"
                            required
                        >
                        <div class="checklist-group">
                            <div class="checklist-item" id="ruleLength"><span class="indicator">✗</span> At least 8 characters</div>
                            <div class="checklist-item" id="ruleUpper"><span class="indicator">✗</span> At least 1 uppercase letter</div>
                            <div class="checklist-item" id="ruleLower"><span class="indicator">✗</span> At least 1 lowercase letter</div>
                            <div class="checklist-item" id="ruleNumber"><span class="indicator">✗</span> At least 1 number</div>
                            <div class="checklist-item" id="ruleSpecial"><span class="indicator">✗</span> At least 1 special character</div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            class="form-control"
                            placeholder="Confirm new password"
                            required
                        >
                    </div>

                    <button type="submit" class="auth-submit-btn">Update Password &rarr;</button>
                </form>
            </div>
        </div>
    </main>

    <script>
        const passwordInput = document.getElementById('password');
        const ruleLength = document.getElementById('ruleLength');
        const ruleUpper = document.getElementById('ruleUpper');
        const ruleLower = document.getElementById('ruleLower');
        const ruleNumber = document.getElementById('ruleNumber');
        const ruleSpecial = document.getElementById('ruleSpecial');

        function validateRule(element, isValid) {
            if (isValid) {
                element.classList.add('valid');
                element.querySelector('.indicator').innerText = '✓';
            } else {
                element.classList.remove('valid');
                element.querySelector('.indicator').innerText = '✗';
            }
        }

        passwordInput.addEventListener('input', () => {
            const val = passwordInput.value;
            validateRule(ruleLength, val.length >= 8);
            validateRule(ruleUpper, /[A-Z]/.test(val));
            validateRule(ruleLower, /[a-z]/.test(val));
            validateRule(ruleNumber, /[0-9]/.test(val));
            validateRule(ruleSpecial, /[\W_]/.test(val));
        });
    </script>
</body>
</html>
