<?php
require '../includes/auth_check.php';
require '../config/db.php';

$userId = $_SESSION['user_id'];
$fullName = $_SESSION['full_name'] ?? 'Student';
$pageTitle = 'Learning Progress Dashboard';

$modules = [
    'batting'  => ['title' => 'Batting Masterclass', 'icon' => '🏏', 'preview' => '/criclearn/assets/img/batting_preview.png', 'url' => 'batting.php'],
    'bowling'  => ['title' => 'Bowling Masterclass', 'icon' => '🎯', 'preview' => '/criclearn/assets/img/bowling_preview.png', 'url' => 'bowling.php'],
    'fielding' => ['title' => 'Fielding & Wicketkeeping', 'icon' => '🛡️', 'preview' => '/criclearn/assets/img/fielding_preview.png', 'url' => 'fielding.php']
];

$moduleData = [];

foreach ($modules as $modKey => $modMeta) {
    // Total active videos in this module
    if ($modKey === 'fielding') {
        $stmtTot = $pdo->prepare("SELECT COUNT(*) FROM videos WHERE (module_type = 'fielding' OR module_type = '') AND status = 'Active'");
        $stmtTot->execute();
    } else {
        $stmtTot = $pdo->prepare("SELECT COUNT(*) FROM videos WHERE module_type = ? AND status = 'Active'");
        $stmtTot->execute([$modKey]);
    }
    $totalVideos = (int) $stmtTot->fetchColumn();

    // Watched videos by this user in this module
    if ($modKey === 'fielding') {
        $stmtWatch = $pdo->prepare("
            SELECT COUNT(DISTINCT vp.video_id) 
            FROM video_progress vp 
            JOIN videos v ON vp.video_id = v.id 
            WHERE vp.user_id = ? AND (v.module_type = 'fielding' OR v.module_type = '') AND v.status = 'Active'
        ");
        $stmtWatch->execute([$userId]);
    } else {
        $stmtWatch = $pdo->prepare("
            SELECT COUNT(DISTINCT vp.video_id) 
            FROM video_progress vp 
            JOIN videos v ON vp.video_id = v.id 
            WHERE vp.user_id = ? AND v.module_type = ? AND v.status = 'Active'
        ");
        $stmtWatch->execute([$userId, $modKey]);
    }
    $watchedVideos = (int) $stmtWatch->fetchColumn();

    $videoPct = $totalVideos > 0 ? round(($watchedVideos / $totalVideos) * 100) : 0;

    // Best quiz percentage for this module
    $stmtQuiz = $pdo->prepare("
        SELECT MAX(score * 100.0 / total_questions) as best_pct 
        FROM quiz_results 
        WHERE user_id = ? AND module_type = ?
    ");
    $stmtQuiz->execute([$userId, $modKey]);
    $rowQuiz = $stmtQuiz->fetch(PDO::FETCH_ASSOC);
    $bestQuizPct = isset($rowQuiz['best_pct']) && $rowQuiz['best_pct'] !== null ? round((float) $rowQuiz['best_pct']) : 0;

    $moduleData[$modKey] = [
        'title' => $modMeta['title'],
        'icon' => $modMeta['icon'],
        'preview' => $modMeta['preview'],
        'url' => $modMeta['url'],
        'totalVideos' => $totalVideos,
        'watchedVideos' => $watchedVideos,
        'videoPct' => min(100, max(0, $videoPct)),
        'quizPct' => min(100, max(0, $bestQuizPct))
    ];
}

include '../includes/header.php';
?>

<div style="max-width: 1200px; margin: 0 auto; padding: 40px 20px;">
    <!-- Hero Banner -->
    <div class="student-hero-banner fade-in visible" style="margin-bottom: 40px;">
        <div class="student-hero-content">
            <div class="student-greeting">
                <span class="hero-badge" style="background: rgba(13, 148, 136, 0.2); border-color: rgba(13, 148, 136, 0.5); color: #0D9488; margin-bottom: 12px;">
                    📊 Learning Progress
                </span>
                <h1>Student Progress Dashboard</h1>
                <p>Track your video completion and quiz performance across all cricket training modules.</p>
            </div>
        </div>
    </div>

    <!-- Modules Progress Cards (CSS Grid) -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 28px;" class="fade-in visible">
        <?php foreach ($moduleData as $key => $data): ?>
            <div style="background: #FFFFFF; border-radius: 16px; overflow: hidden; border: 1px solid var(--border-color); box-shadow: 0 4px 18px rgba(0, 0, 0, 0.05); display: flex; flex-direction: column;">
                <div style="height: 160px; position: relative; overflow: hidden; background: #F3F4F6;">
                    <img src="<?= htmlspecialchars($data['preview']) ?>" alt="<?= htmlspecialchars($data['title']) ?>" style="width: 100%; height: 100%; object-fit: cover;">
                    <div style="position: absolute; inset: 0; background: linear-gradient(180deg, rgba(0,0,0,0.1) 0%, rgba(0,0,0,0.6) 100%);"></div>
                    <div style="position: absolute; bottom: 16px; left: 16px; right: 16px; color: #FFFFFF;">
                        <h3 style="margin: 0; font-size: 1.3rem; font-family: 'Outfit', sans-serif; font-weight: 700;">
                            <?= $data['icon'] ?> <?= htmlspecialchars($data['title']) ?>
                        </h3>
                    </div>
                </div>

                <div style="padding: 24px; display: flex; flex-direction: column; flex-grow: 1; justify-content: space-between;">
                    <div style="display: flex; flex-direction: column; gap: 20px; margin-bottom: 24px;">
                        <!-- Video Progress Bar -->
                        <div>
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                                <span style="font-weight: 600; font-size: 0.92rem; color: #1E293B;">Videos Watched: <?= $data['videoPct'] ?>%</span>
                                <span style="font-size: 0.82rem; color: var(--text-muted);">(<?= $data['watchedVideos'] ?>/<?= $data['totalVideos'] ?> watched)</span>
                            </div>
                            <div style="background: #E2E8F0; border-radius: 999px; height: 12px; overflow: hidden; width: 100%;">
                                <div style="background: linear-gradient(90deg, #059669, #10B981); height: 100%; width: <?= $data['videoPct'] ?>%; border-radius: 999px; transition: width 0.5s ease;"></div>
                            </div>
                        </div>

                        <!-- Quiz Score Progress Bar -->
                        <div>
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                                <span style="font-weight: 600; font-size: 0.92rem; color: #1E293B;">Quiz Score: <?= $data['quizPct'] ?>%</span>
                                <span style="font-size: 0.82rem; color: var(--text-muted);">Best attempt</span>
                            </div>
                            <div style="background: #E2E8F0; border-radius: 999px; height: 12px; overflow: hidden; width: 100%;">
                                <div style="background: linear-gradient(90deg, #D97706, #F59E0B); height: 100%; width: <?= $data['quizPct'] ?>%; border-radius: 999px; transition: width 0.5s ease;"></div>
                            </div>
                        </div>
                    </div>

                    <a href="<?= htmlspecialchars($data['url']) ?>" style="display: inline-flex; align-items: center; justify-content: center; width: 100%; padding: 12px; background: #064E3B; color: #FFFFFF; font-weight: 600; border-radius: 10px; text-decoration: none; transition: background 0.2s ease;">
                        Go to Module Videos &rarr;
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
