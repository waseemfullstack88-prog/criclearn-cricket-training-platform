<?php
session_start();
require '../config/db.php';

$error = '';
$fullName = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirmPassword = trim($_POST['confirm_password'] ?? '');

    if ($fullName === '' || $email === '' || $password === '' || $confirmPassword === '') {
        $error = 'Please fill in all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Password and confirm password do not match.';
    } else {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $error = 'An account with this email already exists.';
        } else {
            $hashed = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare('INSERT INTO users (full_name, email, password) VALUES (?, ?, ?)');
            $stmt->execute([$fullName, $email, $hashed]);

            header('Location: login.php?registered=1');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Free Account | CricLearn</title>
    <link rel="stylesheet" href="/criclearn/assets/css/premium.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=Outfit:wght@600;700&display=swap" rel="stylesheet">
</head>
<body>
    <main class="auth-page">
        <div class="auth-container">
            <!-- Left Branding Side (Desktop) -->
            <div class="auth-brand-side">
                <div>
                    <a href="/criclearn/index.php" class="auth-brand-logo">
                        <img src="/criclearn/assets/img/logo.png" alt="CricLearn Logo">
                        <span>CricLearn</span>
                    </a>
                </div>

                <div class="auth-brand-content">
                    <h2>Join the Academy</h2>
                    <p>Create your free student account to unlock interactive cricket masterclasses, video tutorials, and retakeable quizzes.</p>
                    
                    <ul class="auth-feature-list">
                        <li><span>✓</span> 100% Free Access to All Training Modules</li>
                        <li><span>✓</span> Comprehensive Rules & Shot Selection Breakdown</li>
                        <li><span>✓</span> Personalized Quiz Analytics & Score History</li>
                    </ul>
                </div>

                <div>
                    <a href="/criclearn/index.php" class="back-home-btn">&larr; Back to Home</a>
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
                    <a href="/criclearn/index.php" style="font-size:0.85rem; color:#064E3B; font-weight:600; text-decoration:none;">&larr; Home</a>
                </div>

                <div class="auth-header">
                    <h1>Create Free Account</h1>
                    <p>Enter your details below to get started immediately.</p>
                </div>

                <?php if ($error !== ''): ?>
                    <p class="message error" style="margin-bottom: 18px;"><?php echo htmlspecialchars($error); ?></p>
                <?php endif; ?>

                <form method="POST" action="register.php" class="auth-form">
                    <div class="form-group">
                        <label for="full_name">Full Name</label>
                        <input
                            type="text"
                            id="full_name"
                            name="full_name"
                            class="form-control"
                            placeholder="e.g. John Doe"
                            value="<?php echo htmlspecialchars($fullName); ?>"
                            required
                        >
                    </div>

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

                    <div class="form-grid-2col">
                        <div class="form-group">
                            <label for="password">Password (Min 8 chars)</label>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="form-control"
                                placeholder="Create password"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="confirm_password">Confirm Password</label>
                            <input
                                type="password"
                                id="confirm_password"
                                name="confirm_password"
                                class="form-control"
                                placeholder="Confirm password"
                                required
                            >
                        </div>
                    </div>

                    <button type="submit" class="auth-submit-btn">Create Free Account &rarr;</button>
                </form>

                <div class="auth-footer-links">
                    Already have an account? <a href="login.php">Log In</a>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
