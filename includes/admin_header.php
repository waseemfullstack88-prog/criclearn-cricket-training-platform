<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$pageTitle = $pageTitle ?? 'Admin Portal';
$stylesheetPath = $stylesheetPath ?? '/criclearn/assets/css/admin.css';
$currentScript = basename($_SERVER['SCRIPT_NAME']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> | CricLearn Admin</title>
    <link rel="stylesheet" href="<?= htmlspecialchars($stylesheetPath) ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
</head>
<body>

<header class="site-header" id="site-header">
    <div class="header-container">
        <!-- Brand + Admin Badge -->
        <a class="brand" href="/criclearn/admin/dashboard.php">
            <span class="brand-text">CricLearn</span>
            <span class="admin-badge">ADMIN</span>
        </a>

        <!-- Navigation -->
        <nav class="site-nav" id="admin-nav">
            <!-- 1. Dashboard -->
            <a href="/criclearn/admin/dashboard.php" class="nav-link <?= $currentScript === 'dashboard.php' ? 'active' : '' ?>">
                <span>Dashboard</span>
            </a>

            <!-- 2. Rules -->
            <a href="/criclearn/admin/manage_rules.php" class="nav-link <?= $currentScript === 'manage_rules.php' ? 'active' : '' ?>">
                <span>Rules</span>
            </a>

            <!-- 3. Fielding (with Sub-dropdown for Batting, Bowling, Techniques) -->
            <div class="nav-item-dropdown">
                <a href="/criclearn/admin/manage_fielding.php" class="nav-link <?= in_array($currentScript, ['manage_fielding.php', 'manage_batting.php', 'manage_bowling.php', 'manage_player_techniques.php']) ? 'active' : '' ?>">
                    <span>Fielding</span>
                </a>
                <div class="sub-dropdown-menu">
                    <a href="/criclearn/admin/manage_fielding.php" class="sub-dropdown-item <?= $currentScript === 'manage_fielding.php' ? 'active' : '' ?>">Fielding</a>
                    <a href="/criclearn/admin/manage_batting.php" class="sub-dropdown-item <?= $currentScript === 'manage_batting.php' ? 'active' : '' ?>">Batting</a>
                    <a href="/criclearn/admin/manage_bowling.php" class="sub-dropdown-item <?= $currentScript === 'manage_bowling.php' ? 'active' : '' ?>">Bowling</a>
                    <a href="/criclearn/admin/manage_player_techniques.php" class="sub-dropdown-item <?= $currentScript === 'manage_player_techniques.php' ? 'active' : '' ?>">Techniques</a>
                </div>
            </div>

            <!-- 4. Anatomy -->
            <a href="/criclearn/admin/manage_pitch_anatomy.php" class="nav-link <?= $currentScript === 'manage_pitch_anatomy.php' ? 'active' : '' ?>">
                <span>Anatomy</span>
            </a>

            <!-- 5. Videos -->
            <a href="/criclearn/admin/manage_videos.php" class="nav-link <?= $currentScript === 'manage_videos.php' ? 'active' : '' ?>">
                <span>Videos</span>
            </a>

            <!-- 6. Players -->
            <a href="/criclearn/admin/manage_players.php" class="nav-link <?= $currentScript === 'manage_players.php' ? 'active' : '' ?>">
                <span>Players</span>
            </a>

            <!-- 7. Quizzes -->
            <a href="/criclearn/admin/manage_quiz.php" class="nav-link <?= $currentScript === 'manage_quiz.php' ? 'active' : '' ?>">
                <span>Quizzes</span>
            </a>

            <!-- 8. Results -->
            <a href="/criclearn/admin/view_results.php" class="nav-link <?= $currentScript === 'view_results.php' ? 'active' : '' ?>">
                <span>Results</span>
            </a>

            <!-- 9. Forum Q&A -->
            <a href="/criclearn/admin/manage_forum.php" class="nav-link <?= $currentScript === 'manage_forum.php' ? 'active' : '' ?>">
                <span>Forum</span>
            </a>

            <!-- 10. Change Password -->
            <a href="/criclearn/admin/change_password.php" class="nav-link <?= $currentScript === 'change_password.php' ? 'active' : '' ?>">
                <span>Change Password</span>
            </a>

            <!-- User Profile Dropdown -->
            <div class="nav-right">
                <div class="user-dropdown" id="user-dropdown">
                    <button class="user-dropdown-btn" id="user-dropdown-btn" type="button" aria-expanded="false">
                        <span class="user-avatar">A</span>
                        <span class="user-name">Admin</span>
                        <svg class="dropdown-chevron" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>
                    <div class="user-dropdown-menu" id="user-dropdown-menu">
                        <div class="user-dropdown-header">
                            <span class="dropdown-user-role">Administrator</span>
                            <span class="dropdown-user-sub">System Access</span>
                        </div>
                        <div class="user-dropdown-divider"></div>
                        <a href="/criclearn/index.php" class="user-dropdown-item">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
                            <span>Main Website</span>
                        </a>
                        <a href="/criclearn/admin/logout.php" class="user-dropdown-item logout-item">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                            <span>Logout</span>
                        </a>
                    </div>
                </div>
            </div>
        </nav>
    </div>
</header>

<script>
(function() {
    const header = document.getElementById('site-header');
    const profileBtn = document.getElementById('user-dropdown-btn');
    const profileMenu = document.getElementById('user-dropdown-menu');

    if (profileBtn && profileMenu) {
        profileBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            const isOpen = profileMenu.classList.toggle('show');
            profileBtn.setAttribute('aria-expanded', isOpen);
        });

        document.addEventListener('click', function(e) {
            if (!profileBtn.contains(e.target) && !profileMenu.contains(e.target)) {
                profileMenu.classList.remove('show');
                profileBtn.setAttribute('aria-expanded', 'false');
            }
        });
    }

    window.addEventListener('scroll', function() {
        if (window.scrollY > 10) {
            header.classList.add('scrolled');
        } else {
            header.classList.remove('scrolled');
        }
    });
})();
</script>
