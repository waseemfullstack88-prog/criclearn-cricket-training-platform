<?php
$scriptPath = $scriptPath ?? '/criclearn/assets/js/script.js';
?>
    <footer class="site-footer">
        <p>&copy; <?= date('Y') ?> CricLearn — Admin Panel</p>
    </footer>
    <script src="<?= htmlspecialchars($scriptPath) ?>"></script>
</body>
</html>
