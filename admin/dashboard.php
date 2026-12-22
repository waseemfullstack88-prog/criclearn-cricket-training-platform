<?php
require '../includes/admin_auth_check.php';
require '../config/db.php';

// Quick stats query
$ruleCount = $pdo->query('SELECT COUNT(*) FROM rules')->fetchColumn();
$fieldingCount = $pdo->query('SELECT COUNT(*) FROM fielding_techniques')->fetchColumn();
$playerCount = $pdo->query('SELECT COUNT(*) FROM players')->fetchColumn();
$videoCount = $pdo->query('SELECT COUNT(*) FROM videos')->fetchColumn();
$quizCount = $pdo->query('SELECT COUNT(*) FROM quiz_questions')->fetchColumn();
$resultCount = $pdo->query('SELECT COUNT(*) FROM quiz_results')->fetchColumn();
$anatomyCount = $pdo->query('SELECT COUNT(*) FROM pitch_anatomy')->fetchColumn();
$forumCount = $pdo->query('SELECT COUNT(*) FROM forum_posts')->fetchColumn();

$pageTitle = 'Admin Dashboard';
include '../includes/admin_header.php';
?>

<main class="page-shell">
    <section class="page-intro">
        <h1>Admin Control Center</h1>
        <p>Manage training video tutorials, rules content, fielding techniques, player profiles, quiz questions, and test results.</p>
    </section>

    <section class="dashboard-grid">
        <a class="dashboard-card" href="manage_rules.php">
            <span>
                <span>📖 Manage Rules Cards</span>
                <span style="font-size: 0.85rem; background: rgba(6, 78, 59, 0.12); color: #047857; padding: 4px 10px; border-radius: 999px; font-weight: 700; font-family: sans-serif;"><?php echo $ruleCount; ?> Rules</span>
            </span>
            <p>Add, edit, upload rule images, or delete dynamic cricket rules cards displayed to students.</p>
        </a>

        <a class="dashboard-card" href="manage_fielding.php">
            <span>
                <span>🛡️ Manage Fielding</span>
                <span style="font-size: 0.85rem; background: rgba(13, 148, 136, 0.15); color: #0D9488; padding: 4px 10px; border-radius: 999px; font-weight: 700; font-family: sans-serif;"><?php echo $fieldingCount; ?> Techniques</span>
            </span>
            <p>Add, edit, upload images, set category & difficulty level for dynamic fielding techniques.</p>
        </a>

        <a class="dashboard-card" href="manage_players.php">
            <span>
                <span>⭐ Manage Players</span>
                <span style="font-size: 0.85rem; background: rgba(245, 158, 11, 0.2); color: #F59E0B; padding: 4px 10px; border-radius: 999px; font-weight: 700; font-family: sans-serif;"><?php echo $playerCount; ?> Profiles</span>
            </span>
            <p>Add, update, or remove famous cricketer profiles, bio details, and signature shot YouTube videos.</p>
        </a>

        <a class="dashboard-card" href="manage_videos.php">
            <span>
                <span>🎬 Manage Videos</span>
                <span style="font-size: 0.85rem; background: rgba(16, 185, 129, 0.2); color: #10B981; padding: 4px 10px; border-radius: 999px; font-weight: 700; font-family: sans-serif;"><?php echo $videoCount; ?> Videos</span>
            </span>
            <p>Add, edit, or remove batting, bowling, and fielding video masterclasses.</p>
        </a>

        <a class="dashboard-card" href="manage_quiz.php">
            <span>
                <span>❓ Manage Quizzes</span>
                <span style="font-size: 0.85rem; background: rgba(56, 189, 248, 0.2); color: #38BDF8; padding: 4px 10px; border-radius: 999px; font-weight: 700; font-family: sans-serif;"><?php echo $quizCount; ?> Questions</span>
            </span>
            <p>Add, edit, or remove multiple-choice quiz questions and answer keys.</p>
        </a>

        <a class="dashboard-card" href="view_results.php">
            <span>
                <span>📊 View Test Results</span>
                <span style="font-size: 0.85rem; background: rgba(168, 85, 247, 0.2); color: #C084FC; padding: 4px 10px; border-radius: 999px; font-weight: 700; font-family: sans-serif;"><?php echo $resultCount; ?> Submissions</span>
            </span>
            <p>Monitor student progress, score averages, and historical quiz submission data.</p>
        </a>

        <a class="dashboard-card" href="manage_pitch_anatomy.php">
            <span>
                <span>📐 Manage Pitch Anatomy</span>
                <span style="font-size: 0.85rem; background: rgba(212, 175, 55, 0.2); color: #D4AF37; padding: 4px 10px; border-radius: 999px; font-weight: 700; font-family: sans-serif;"><?php echo $anatomyCount; ?> Cards</span>
            </span>
            <p>Add, edit, upload images, or delete dynamic pitch and ground anatomy cards displayed as a slider.</p>
        </a>

        <a class="dashboard-card" href="manage_forum.php">
            <span>
                <span>💬 Manage Forum Q&A</span>
                <span style="font-size: 0.85rem; background: rgba(13, 148, 136, 0.2); color: #0D9488; padding: 4px 10px; border-radius: 999px; font-weight: 700; font-family: sans-serif;"><?php echo $forumCount; ?> Threads</span>
            </span>
            <p>Review student and guest questions across modules, post official admin answers, and delete threads.</p>
        </a>

        <a class="dashboard-card" href="change_password.php" style="background: linear-gradient(180deg, #FFFFFF 0%, #EBF8FF 100%); border-color: #93C5FD;">
            <span>
                <span>🔒 Change Admin Password</span>
                <span style="font-size: 0.85rem; background: rgba(59, 130, 246, 0.12); color: #2563EB; padding: 4px 10px; border-radius: 999px; font-weight: 700; font-family: sans-serif;">Secure Account</span>
            </span>
            <p>Update the admin password securely from the control center to keep your panel protected.</p>
        </a>
    </section>
</main>

<?php include '../includes/admin_footer.php'; ?>
