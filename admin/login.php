<?php
session_start();
require '../config/db.php';

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    $stmt = $pdo->prepare('SELECT id, username, password FROM admins WHERE username = ?');
    $stmt->execute([$username]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$admin || !password_verify($password, $admin['password'])) {
        $error = 'Invalid username or password.';
    } else {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $admin['id'];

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
    <title>Admin Portal Login | CricLearn</title>
    <link rel="stylesheet" href="/criclearn/assets/css/premium.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=Outfit:wght@600;700&display=swap" rel="stylesheet">
</head>
<body>
    <main class="auth-page">
        <div class="auth-container" style="max-width: 880px;">
            <!-- Left Branding Side -->
            <div class="auth-brand-side" style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);">
                <div>
                    <a href="/criclearn/index.php" class="auth-brand-logo">
                        <img src="/criclearn/assets/img/logo.png" alt="CricLearn Logo">
                        <span>Admin Portal</span>
                    </a>
                </div>

                <div class="auth-brand-content">
                    <h2>Content & Quiz Control</h2>
                    <p>Manage training videos, featured players, quiz questions, and monitor overall student assessment results.</p>
                    
                    <ul class="auth-feature-list">
                        <li><span>🛡️</span> Secure Administrator Management</li>
                        <li><span>📹</span> Video & Module Content Editor</li>
                        <li><span>📊</span> Real-Time Score & Student Analytics</li>
                    </ul>
                </div>

                <div>
                    <a href="/criclearn/index.php" class="back-home-btn">&larr; Back to Public Site</a>
                </div>
            </div>

            <!-- Right Form Side -->
            <div class="auth-form-side">
                <div class="auth-header">
                    <h1 style="color: #0f172a;">Administrator Sign In</h1>
                    <p>Enter your administrative credentials to continue.</p>
                </div>

                <?php if ($error !== ''): ?>
                    <p class="message error" style="margin-bottom: 18px;"><?php echo htmlspecialchars($error); ?></p>
                <?php endif; ?>

                <form method="POST" action="login.php" class="auth-form">
                    <div class="form-group">
                        <label for="username">Admin Username</label>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            class="form-control"
                            placeholder="e.g. admin"
                            value="<?php echo htmlspecialchars($username); ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="password">Admin Password</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control"
                            placeholder="Enter administrative password"
                            required
                        >
                    </div>

                    <button type="submit" class="auth-submit-btn" style="background: linear-gradient(135deg, #0f172a 0%, #334155 100%);">Sign In to Portal &rarr;</button>
                </form>

                <div class="auth-footer-links">
                    Student Login? <a href="/criclearn/student/login.php">Go to Student Login</a>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
