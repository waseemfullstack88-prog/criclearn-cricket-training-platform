<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pageTitle = $pageTitle ?? 'CricLearn';
$stylesheetPath = $stylesheetPath ?? '/criclearn/assets/css/premium.css';
$isLoggedIn = isset($_SESSION['user_id']);
$fullName = $_SESSION['full_name'] ?? '';
$brandHref = $isLoggedIn ? '/criclearn/student/dashboard.php' : '/criclearn/index.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> | CricLearn</title>
    <link rel="stylesheet" href="<?= htmlspecialchars($stylesheetPath) ?>?v=<?= time() ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
</head>
<body>

<header class="site-header" id="site-header">
    <div class="header-container">
        <!-- Brand -->
        <a class="brand" href="<?= htmlspecialchars($brandHref) ?>">
            <span class="brand-text">CricLearn</span>
        </a>

        <!-- Hamburger Toggle (mobile) -->
        <button class="nav-toggle" id="nav-toggle" type="button" aria-label="Toggle navigation" aria-expanded="false" aria-controls="site-nav">
            <span class="hamburger-line"></span>
            <span class="hamburger-line"></span>
            <span class="hamburger-line"></span>
        </button>

        <!-- Navigation -->
        <nav class="site-nav" id="site-nav">
            <?php if ($isLoggedIn): ?>
                <a href="/criclearn/student/dashboard.php" class="nav-link">Dashboard</a>
                <div class="nav-dropdown">
                    <button class="nav-link dropdown-toggle" type="button">
                        Progress <svg width="12" height="12" viewBox="0 0 12 12" fill="none"><path d="M3 5L6 8L9 5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                    <div class="dropdown-menu">
                        <a href="/criclearn/student/progress_dashboard.php">Progress Dashboard</a>
                        <a href="/criclearn/student/my_results.php">Results</a>
                    </div>
                </div>
                <a href="/criclearn/student/leaderboard.php" class="nav-link">Leaderboard</a>
                <a href="/criclearn/student/rules.php" class="nav-link">Rules</a>
                <div class="nav-dropdown">
                    <button class="nav-link dropdown-toggle" type="button">
                        Videos <svg width="12" height="12" viewBox="0 0 12 12" fill="none"><path d="M3 5L6 8L9 5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                    <div class="dropdown-menu">
                        <a href="/criclearn/student/batting.php">Batting</a>
                        <a href="/criclearn/student/bowling.php">Bowling</a>
                        <a href="/criclearn/student/fielding.php">Fielding</a>
                        <a href="/criclearn/student/fielding_positions.php">Fielding Diagram</a>
                    </div>
                </div>
                <a href="/criclearn/student/players.php" class="nav-link">Players</a>

                <div class="nav-dropdown">
                    <button class="nav-link dropdown-toggle" type="button">
                        Quiz <svg width="12" height="12" viewBox="0 0 12 12" fill="none"><path d="M3 5L6 8L9 5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                    <div class="dropdown-menu">
                        <a href="/criclearn/student/quiz.php?module=rules">Rules Quiz</a>
                        <a href="/criclearn/student/quiz.php?module=batting">Batting Quiz</a>
                        <a href="/criclearn/student/quiz.php?module=bowling">Bowling Quiz</a>
                        <a href="/criclearn/student/quiz.php?module=fielding">Fielding Quiz</a>
                    </div>
                </div>

                <a href="/criclearn/student/my_bookmarks.php" class="nav-link">My Bookmarks</a>

                <div class="nav-right">
                    <?php if ($fullName): ?>
                        <span class="user-badge">
                            <span class="user-avatar"><?= strtoupper(substr($fullName, 0, 1)) ?></span>
                            <?= htmlspecialchars($fullName) ?>
                        </span>
                    <?php endif; ?>
                    <a href="/criclearn/student/logout.php" class="nav-btn logout-btn">Logout</a>
                </div>
            <?php else: ?>
                <a href="/criclearn/student/fielding_positions.php" class="nav-link">Field Positions</a>
                <div class="nav-right">
                    <a href="/criclearn/student/login.php" class="nav-btn login-btn">Login</a>
                    <a href="/criclearn/student/register.php" class="nav-btn register-btn">Register</a>
                </div>
            <?php endif; ?>
        </nav>
    </div>
</header>

<script>
(function() {
    const toggle = document.getElementById('nav-toggle');
    const nav = document.getElementById('site-nav');
    const header = document.getElementById('site-header');

    // Mobile hamburger toggle
    toggle.addEventListener('click', function() {
        const isOpen = header.classList.toggle('nav-open');
        toggle.setAttribute('aria-expanded', isOpen);
    });

    // Dropdown toggle (click on desktop & mobile)
    document.querySelectorAll('.nav-dropdown').forEach(function(dd) {
        dd.querySelector('.dropdown-toggle').addEventListener('click', function(e) {
            e.stopPropagation();
            dd.classList.toggle('open');
        });
    });

    // Close dropdown when clicking outside
    document.addEventListener('click', function() {
        document.querySelectorAll('.nav-dropdown.open').forEach(function(dd) {
            dd.classList.remove('open');
        });
    });

    // Sticky header with shadow on scroll
    let lastScroll = 0;
    window.addEventListener('scroll', function() {
        const current = window.scrollY;
        if (current > 10) {
            header.classList.add('scrolled');
        } else {
            header.classList.remove('scrolled');
        }
        lastScroll = current;
    });
})();
</script>

<main class="site-main">
