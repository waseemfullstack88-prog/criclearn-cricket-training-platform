<?php
$scriptPath = $scriptPath ?? '/criclearn/assets/js/script.js';
?>
    </main>
    <footer class="site-footer">
        <div class="footer-inner" style="display:flex; flex-direction:column; align-items:center; gap:14px; padding: 20px 0;">
            <img src="/criclearn/assets/img/logo.png" alt="CricLearn logo" style="height:34px;">
            <p style="margin:0; font-size:0.9rem; color: var(--text-muted);">© <?= date('Y') ?> CricLearn. All rights reserved.</p>
            <div class="footer-links" style="display:flex; gap:20px; flex-wrap:wrap; justify-content:center;">
                <a href="/criclearn/privacy.php">Privacy Policy</a>
                <a href="/criclearn/terms.php">Terms of Service</a>
                <a href="/criclearn/admin/login.php">Admin Login</a>
            </div>
        </div>
    </footer>

    <!-- Floating Ask a Question Button (Bottom Right Corner) -->
    <a href="/criclearn/student/forum.php" class="floating-ask-btn" title="Ask a Question">
        <span style="font-size: 1.2rem;">💬</span>
        <span>Ask a Question</span>
    </a>

    <style>
    .floating-ask-btn {
        position: fixed;
        bottom: 24px;
        right: 24px;
        z-index: 9999;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 12px 20px;
        background: #064E3B;
        color: #FFFFFF !important;
        font-weight: 700;
        font-size: 0.92rem;
        border-radius: 50px;
        box-shadow: 0 8px 24px rgba(6, 78, 59, 0.35);
        text-decoration: none !important;
        transition: transform 0.25s ease, background 0.25s ease, box-shadow 0.25s ease;
        border: 2px solid rgba(255, 255, 255, 0.2);
    }
    .floating-ask-btn:hover {
        transform: translateY(-4px) scale(1.05);
        background: #059669;
        box-shadow: 0 12px 30px rgba(5, 150, 105, 0.45);
    }
    </style>

    <script src="<?= htmlspecialchars($scriptPath) ?>"></script>
</body>
</html>
