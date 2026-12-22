<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$pageTitle = 'Terms of Service';
$stylesheetPath = '/criclearn/assets/css/premium.css';
include 'includes/header.php';
?>

<div style="max-width: 900px; margin: 40px auto; padding: 0 20px;">
    <div class="premium-card fade-in visible" style="padding: 40px;">
        <span class="hero-badge" style="background: rgba(212, 175, 55, 0.1); border-color: rgba(212, 175, 55, 0.3); color: #B45309; margin-bottom: 16px;">
            📜 Terms & Agreements
        </span>
        <h1 style="font-size: 2.2rem; margin-bottom: 10px;">Terms of Service</h1>
        <p style="color: var(--text-muted); margin-bottom: 30px; font-size: 0.95rem;">Effective date: July 2026</p>

        <hr style="border: none; border-top: 1px solid var(--border-color); margin-bottom: 30px;">

        <div style="line-height: 1.8; color: var(--text-primary);">
            <h2 style="font-size: 1.4rem; margin-top: 24px; margin-bottom: 12px;">1. Acceptance of Terms</h2>
            <p style="margin-bottom: 16px;">By accessing and using the CricLearn platform, you agree to comply with and be bound by these Terms of Service. If you do not agree with any part of these terms, you may not use our services.</p>

            <h2 style="font-size: 1.4rem; margin-top: 24px; margin-bottom: 12px;">2. User Conduct & Account Responsibilities</h2>
            <p style="margin-bottom: 16px;">When creating an account on CricLearn, you agree to provide accurate registration information and keep your credentials confidential. You are responsible for all activities occurring under your account.</p>

            <h2 style="font-size: 1.4rem; margin-top: 24px; margin-bottom: 12px;">3. Intellectual Property Rights</h2>
            <p style="margin-bottom: 16px;">All learning modules, video tutorials, quiz content, graphics, and design elements are the property of CricLearn. Content may not be reproduced, modified, or distributed without explicit written permission.</p>

            <h2 style="font-size: 1.4rem; margin-top: 24px; margin-bottom: 12px;">4. Use of Educational Resources</h2>
            <p style="margin-bottom: 16px;">CricLearn provides cricket rules, batting, bowling, and fielding tutorials for personal educational purposes. Quizzes and test scores are designed to evaluate personal mastery of cricket rules and techniques.</p>

            <h2 style="font-size: 1.4rem; margin-top: 24px; margin-bottom: 12px;">5. Modifications & Service Availability</h2>
            <p style="margin-bottom: 0;">We reserve the right to update, modify, or discontinue any feature of the platform at any time to enhance system quality and security.</p>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
