<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$pageTitle = 'Privacy Policy';
$stylesheetPath = '/criclearn/assets/css/premium.css';
include 'includes/header.php';
?>

<div style="max-width: 900px; margin: 40px auto; padding: 0 20px;">
    <div class="premium-card fade-in visible" style="padding: 40px;">
        <span class="hero-badge" style="background: rgba(6, 78, 59, 0.1); border-color: rgba(6, 78, 59, 0.2); color: var(--emerald); margin-bottom: 16px;">
            🔒 Legal & Security
        </span>
        <h1 style="font-size: 2.2rem; margin-bottom: 10px;">Privacy Policy</h1>
        <p style="color: var(--text-muted); margin-bottom: 30px; font-size: 0.95rem;">Last updated: July 2026</p>

        <hr style="border: none; border-top: 1px solid var(--border-color); margin-bottom: 30px;">

        <div style="line-height: 1.8; color: var(--text-primary);">
            <h2 style="font-size: 1.4rem; margin-top: 24px; margin-bottom: 12px;">1. Information We Collect</h2>
            <p style="margin-bottom: 16px;">At CricLearn, we respect your privacy and are committed to protecting your personal data. We collect information necessary to provide you with the best cricket learning experience, including:</p>
            <ul style="margin-bottom: 20px; padding-left: 20px;">
                <li>Account details such as full name, email address, and account credentials when registering.</li>
                <li>Quiz participation scores, video progress, and learning statistics.</li>
                <li>System logs and analytics for performance optimization.</li>
            </ul>

            <h2 style="font-size: 1.4rem; margin-top: 24px; margin-bottom: 12px;">2. How We Use Your Information</h2>
            <p style="margin-bottom: 16px;">Your data is strictly used to:</p>
            <ul style="margin-bottom: 20px; padding-left: 20px;">
                <li>Personalize your student dashboard and track course completions.</li>
                <li>Generate academy test results and performance statistics.</li>
                <li>Maintain portal security and prevent unauthorized access.</li>
            </ul>

            <h2 style="font-size: 1.4rem; margin-top: 24px; margin-bottom: 12px;">3. Data Protection & Security</h2>
            <p style="margin-bottom: 16px;">We utilize industry-standard encryption protocols and secure server configurations to ensure your password and profile data remain safe. We do not sell or trade your personal information to third parties.</p>

            <h2 style="font-size: 1.4rem; margin-top: 24px; margin-bottom: 12px;">4. Cookies & Local Storage</h2>
            <p style="margin-bottom: 16px;">CricLearn uses session cookies to maintain your login state while navigating the platform. These session tokens are strictly functional and essential for app security.</p>

            <h2 style="font-size: 1.4rem; margin-top: 24px; margin-bottom: 12px;">5. Contact Us</h2>
            <p style="margin-bottom: 0;">If you have any questions or concerns regarding our Privacy Policy, please feel free to reach out to our support team.</p>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
