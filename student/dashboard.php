<?php
require '../includes/auth_check.php';
require '../config/db.php';

$userId = $_SESSION['user_id'];
$fullName = $_SESSION['full_name'] ?? 'Student';

// Fetch student's quiz statistics
$stmt = $pdo->prepare('SELECT COUNT(*) as total_attempts, AVG(score * 100.0 / total_questions) as avg_percentage FROM quiz_results WHERE user_id = ?');
$stmt->execute([$userId]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

$totalAttempts = (int) ($stats['total_attempts'] ?? 0);
$avgPercentage = round((float) ($stats['avg_percentage'] ?? 0));

$pageTitle = 'Student Dashboard';
include '../includes/header.php';
?>

<div style="max-width: 1200px; margin: 0 auto; padding: 30px 20px;">
    <!-- Welcome Banner with Personal Score Chips -->
    <div class="student-hero-banner fade-in visible">
        <div class="student-hero-content">
            <div class="student-greeting">
                <span class="hero-badge" style="background: rgba(212, 175, 55, 0.2); border-color: rgba(212, 175, 55, 0.5); color: #F59E0B; margin-bottom: 12px;">
                    🎓 Student Academy Portal
                </span>
                <h1>Welcome Back, <?php echo htmlspecialchars($fullName); ?>! 🏏</h1>
                <p>Track your masterclass progress, study pitch rules, watch video tutorials, and take practice quizzes.</p>
            </div>

            <div class="student-stats-chips">
                <div class="stat-chip">
                    <span><?php echo $totalAttempts; ?></span>
                    <label>Quizzes Completed</label>
                </div>
                <div class="stat-chip">
                    <span><?php echo $totalAttempts > 0 ? $avgPercentage . '%' : 'N/A'; ?></span>
                    <label>Average Accuracy</label>
                </div>
            </div>
        </div>
    </div>

    <!-- Student Training Modules Grid -->
    <div class="student-dashboard-grid fade-in visible">
        <!-- Module 1: Batting -->
        <a class="student-card" href="batting.php">
            <div class="student-card-img">
                <img src="/criclearn/assets/img/batting_preview.png" alt="Batting Masterclasses">
                <span class="card-tag">Batting Module</span>
            </div>
            <div class="student-card-body">
                <h3>Batting Masterclasses</h3>
                <p>Master stance, balance, front-foot drives, pull technique, and shot selection against pace & spin.</p>
                <span class="card-action-btn">Watch Batting Videos &rarr;</span>
            </div>
        </a>

        <!-- Module 2: Bowling -->
        <a class="student-card" href="bowling.php">
            <div class="student-card-img">
                <img src="/criclearn/assets/img/bowling_preview.png" alt="Bowling Tutorials">
                <span class="card-tag">Bowling Module</span>
            </div>
            <div class="student-card-body">
                <h3>Bowling Masterclasses</h3>
                <p>Learn run-up rhythm, wrist seam position, outswing, inswing, leg spin, off spin, and deadly yorkers.</p>
                <span class="card-action-btn">Watch Bowling Videos &rarr;</span>
            </div>
        </a>

        <!-- Module 3: Fielding -->
        <a class="student-card" href="fielding.php">
            <div class="student-card-img">
                <img src="/criclearn/assets/img/fielding_preview.png" alt="Fielding Agility">
                <span class="card-tag">Fielding Module</span>
            </div>
            <div class="student-card-body">
                <h3>Fielding & Wicketkeeping</h3>
                <p>Improve high-ball cup catching, ground diving saves, direct hit throwing, and wicketkeeping reflexes.</p>
                <span class="card-action-btn">Watch Fielding Videos &rarr;</span>
            </div>
        </a>

        <!-- Module 4: Rules & Pitch -->
        <a class="student-card" href="rules.php">
            <div class="student-card-img">
                <img src="/criclearn/assets/img/pitch_preview.png" alt="Rules & Pitch Specs">
                <span class="card-tag">Laws & Pitch</span>
            </div>
            <div class="student-card-body">
                <h3>Rules, Pitch & Match Format</h3>
                <p>Study the 22-yard pitch specs, popping crease, dismissal laws (LBW, caught, run out), and Test/ODI/T20 rules.</p>
                <span class="card-action-btn">Study Rules & Pitch &rarr;</span>
            </div>
        </a>

        <!-- Module 5: Famous Players -->
        <a class="student-card" href="players.php">
            <div class="student-card-img">
                <img src="/criclearn/assets/img/hero_bg.png" alt="Famous Player Legends">
                <span class="card-tag">Famous Cricketers</span>
            </div>
            <div class="student-card-body">
                <h3>Famous Player Profiles</h3>
                <p>Analyze iconic modern player techniques and signature shot masterclass clips (Babar, Kohli, Stokes).</p>
                <span class="card-action-btn">View Player Profiles &rarr;</span>
            </div>
        </a>

        <!-- Module 6: Interactive Quizzes Hub -->
        <div class="student-card" style="cursor: default;">
            <div class="student-card-body" style="justify-content: space-between;">
                <div>
                    <span class="card-tag" style="position: static; display: inline-block; margin-bottom: 12px;">Interactive Quiz Hub</span>
                    <h3 style="margin-top: 4px;">Practice & Assessment Quizzes</h3>
                    <p>Test your retention on individual modules and earn score certificates.</p>
                </div>

                <div class="quiz-chips-container">
                    <a href="quiz.php?module=rules" class="quiz-chip-btn">Rules Quiz</a>
                    <a href="quiz.php?module=batting" class="quiz-chip-btn">Batting Quiz</a>
                    <a href="quiz.php?module=bowling" class="quiz-chip-btn">Bowling Quiz</a>
                    <a href="quiz.php?module=fielding" class="quiz-chip-btn">Fielding Quiz</a>
                </div>
            </div>
        </div>

        <!-- Module 7: My Results -->
        <a class="student-card" href="my_results.php" style="background: linear-gradient(180deg, #FFFFFF 0%, #F8FAF9 100%);">
            <div class="student-card-body">
                <span class="card-tag" style="position: static; display: inline-block; margin-bottom: 12px; background: #064E3B;">Score History</span>
                <h3 style="margin-top: 4px;">My Quiz Results & Analytics</h3>
                <p>Review your personal attempt history, breakdown by module, and retake quizzes to improve your score.</p>
                <span class="card-action-btn">View My Results &rarr;</span>
            </div>
        </a>

        <!-- Module 8: Learning Progress Dashboard -->
        <a class="student-card" href="progress_dashboard.php" style="background: linear-gradient(180deg, #FFFFFF 0%, #F0FDF4 100%); border-color: #A7F3D0;">
            <div class="student-card-body">
                <span class="card-tag" style="position: static; display: inline-block; margin-bottom: 12px; background: #0D9488;">Visual Progress</span>
                <h3 style="margin-top: 4px;">Learning Progress Dashboard</h3>
                <p>Track your video watch completion and best quiz performance metrics with visual progress bars.</p>
                <span class="card-action-btn">View Progress Dashboard &rarr;</span>
            </div>
        </a>

        <!-- Module 9: Student Leaderboard -->
        <a class="student-card" href="leaderboard.php" style="background: linear-gradient(180deg, #FFFFFF 0%, #FFFBEB 100%); border-color: #FDE68A;">
            <div class="student-card-body">
                <span class="card-tag" style="position: static; display: inline-block; margin-bottom: 12px; background: #D97706;">🏆 Academy Rankings</span>
                <h3 style="margin-top: 4px;">Student Leaderboard</h3>
                <p>Compare your overall quiz average against top academy students and climb the rankings.</p>
                <span class="card-action-btn">View Leaderboard &rarr;</span>
            </div>
        </a>

        <!-- Module 10: Community Discussion Forum -->
        <a class="student-card" href="forum.php" style="background: linear-gradient(180deg, #FFFFFF 0%, #F5F3FF 100%); border-color: #DDD6FE;">
            <div class="student-card-body">
                <span class="card-tag" style="position: static; display: inline-block; margin-bottom: 12px; background: #7C3AED;">💬 Q&A Forum</span>
                <h3 style="margin-top: 4px;">Community Discussion Forum</h3>
                <p>Ask module questions, join discussion threads, and get help from coaches and fellow students.</p>
                <span class="card-action-btn">Join Q&A Discussions &rarr;</span>
            </div>
        </a>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
