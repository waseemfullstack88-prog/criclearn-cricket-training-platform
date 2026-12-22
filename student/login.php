<?php
session_start();
require '../config/db.php';

$error = '';
$email = '';
$registered = isset($_GET['registered']) && $_GET['registered'] == '1';
$reset = isset($_GET['reset']) && $_GET['reset'] == '1';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    $stmt = $pdo->prepare('SELECT id, full_name, email, password FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($password, $user['password'])) {
        $error = 'Invalid email or password.';
    } else {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['full_name'] = $user['full_name'];

        header('Location: dashboard.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Login | CricLearn</title>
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
                    <h2>Master the Game</h2>
                    <p>Log in to access your interactive training modules, video masterclasses, and track your quiz progress.</p>
                    
                    <ul class="auth-feature-list">
                        <li><span>✓</span> HD Batting, Bowling & Fielding Masterclasses</li>
                        <li><span>✓</span> Official ICC Rules & 22-Yard Pitch Specs</li>
                        <li><span>✓</span> Interactive Quizzes & Instant Performance Reports</li>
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
                    <h1>Student Login</h1>
                    <p>Enter your credentials to access your student dashboard.</p>
                </div>

                <?php if ($registered): ?>
                    <p class="message success" style="margin-bottom: 18px;">Registration successful! Please log in.</p>
                <?php endif; ?>

                <?php if ($reset): ?>
                    <p class="message success" style="margin-bottom: 18px; line-height: 1.5;">
                        Password changed successfully.<br>
                        Please login using your new password.
                    </p>
                <?php endif; ?>

                <?php if ($error !== ''): ?>
                    <p class="message error" style="margin-bottom: 18px;"><?php echo htmlspecialchars($error); ?></p>
                <?php endif; ?>

                <form method="POST" action="login.php" class="auth-form">
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="form-control"
                            placeholder="e.g. player@criclearn.com"
                            value="<?php echo htmlspecialchars($email); ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <label for="password">Password</label>
                            <a href="forgot_password.php" style="font-size: 0.85rem; color: var(--emerald); font-weight: 600; text-decoration: none; transition: color 0.2s;" onmouseover="this.style.color='var(--gold)'" onmouseout="this.style.color='var(--emerald)'">Forgot Password?</a>
                        </div>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control"
                            placeholder="Enter your password"
                            required
                        >
                    </div>

                    <button type="submit" class="auth-submit-btn">Log In to Dashboard &rarr;</button>
                </form>

                <div class="auth-footer-links">
                    Need an account? <a href="register.php">Create Free Account</a>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
