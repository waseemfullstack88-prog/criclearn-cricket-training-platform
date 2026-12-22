<?php
require '../includes/auth_check.php';
require '../config/db.php';

$userId = $_SESSION['user_id'];
$pageTitle = 'Student Leaderboard';

// Fetch all ranked users who have attempted quizzes
$query = "
    SELECT 
        u.id AS user_id,
        u.full_name,
        AVG(bm.best_module_pct) AS overall_avg,
        MAX(CASE WHEN bm.module_type = 'rules' THEN bm.best_module_pct END) AS rules_best,
        MAX(CASE WHEN bm.module_type = 'batting' THEN bm.best_module_pct END) AS batting_best,
        MAX(CASE WHEN bm.module_type = 'bowling' THEN bm.best_module_pct END) AS bowling_best,
        MAX(CASE WHEN bm.module_type = 'fielding' THEN bm.best_module_pct END) AS fielding_best
    FROM users u
    JOIN (
        SELECT 
            user_id, 
            module_type, 
            MAX(score * 100.0 / total_questions) AS best_module_pct
        FROM quiz_results
        GROUP BY user_id, module_type
    ) bm ON u.id = bm.user_id
    GROUP BY u.id, u.full_name
    ORDER BY overall_avg DESC, u.full_name ASC
";

$stmt = $pdo->prepare($query);
$stmt->execute();
$allRanked = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Process ranks and find logged-in user rank
$userRankData = null;
$userRankPos = null;

foreach ($allRanked as $index => $row) {
    $rank = $index + 1;
    if ((int)$row['user_id'] === (int)$userId) {
        $userRankPos = $rank;
        $userRankData = $row;
        $userRankData['rank'] = $rank;
    }
}

$top20 = array_slice($allRanked, 0, 20);

include '../includes/header.php';
?>

<div style="max-width: 1200px; margin: 0 auto; padding: 40px 20px;">
    <!-- Hero Banner -->
    <div class="student-hero-banner fade-in visible" style="margin-bottom: 40px;">
        <div class="student-hero-content">
            <div class="student-greeting">
                <span class="hero-badge" style="background: rgba(245, 158, 11, 0.2); border-color: rgba(245, 158, 11, 0.5); color: #D97706; margin-bottom: 12px;">
                    🏆 Academy Rankings
                </span>
                <h1>Student Quiz Leaderboard</h1>
                <p>Top performers ranked by their best quiz average percentage across all attempted modules.</p>
            </div>
        </div>
    </div>

    <!-- Leaderboard Table Container -->
    <div style="background: #FFFFFF; border-radius: 16px; border: 1px solid var(--border-color); box-shadow: 0 4px 18px rgba(0, 0, 0, 0.05); overflow: hidden; margin-bottom: 30px;" class="fade-in visible">
        <div style="padding: 20px 24px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; background: #F8FAF9;">
            <h2 style="margin: 0; font-size: 1.25rem; color: var(--emerald); font-family: 'Outfit', sans-serif;">Top 20 Students</h2>
            <span style="font-size: 0.85rem; color: var(--text-muted);">Rankings updated automatically</span>
        </div>

        <?php if (empty($top20)): ?>
            <div style="padding: 40px; text-align: center; color: var(--text-muted);">
                <p style="margin: 0;">No quiz results submitted yet. Be the first to take a quiz and claim #1 on the leaderboard!</p>
            </div>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.95rem;">
                    <thead>
                        <tr style="background: #F1F5F9; color: #475569; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px;">
                            <th style="padding: 14px 20px; width: 100px;">Rank</th>
                            <th style="padding: 14px 20px;">Student Name</th>
                            <th style="padding: 14px 20px; text-align: center;">Overall Avg %</th>
                            <th style="padding: 14px 20px;">Best Score per Module</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($top20 as $index => $row): ?>
                            <?php
                            $rank = $index + 1;
                            $isCurrentUser = ((int)$row['user_id'] === (int)$userId);

                            $medal = '';
                            if ($rank === 1) $medal = '🥇';
                            elseif ($rank === 2) $medal = '🥈';
                            elseif ($rank === 3) $medal = '🥉';

                            $rowStyle = $isCurrentUser 
                                ? 'background-color: #ECFDF5; border-left: 4px solid #059669;' 
                                : 'border-bottom: 1px solid #F1F5F9;';
                            ?>
                            <tr style="<?= $rowStyle ?> transition: background 0.2s ease;">
                                <td style="padding: 16px 20px; font-weight: 700; font-size: 1.05rem;">
                                    <?php if ($medal): ?>
                                        <span style="font-size: 1.2rem; margin-right: 4px;"><?= $medal ?></span>#<?= $rank ?>
                                    <?php else: ?>
                                        <span style="color: #64748B;">#<?= $rank ?></span>
                                    <?php endif; ?>
                                </td>

                                <td style="padding: 16px 20px; font-weight: 600; color: #0F172A;">
                                    <?= htmlspecialchars($row['full_name']) ?>
                                    <?php if ($isCurrentUser): ?>
                                        <span style="display: inline-block; margin-left: 8px; padding: 2px 8px; background: #059669; color: #FFFFFF; font-size: 0.72rem; font-weight: 700; border-radius: 12px; text-transform: uppercase;">You</span>
                                    <?php endif; ?>
                                </td>

                                <td style="padding: 16px 20px; text-align: center;">
                                    <span style="font-weight: 700; font-size: 1.1rem; color: #064E3B; background: #D1FAE5; padding: 4px 12px; border-radius: 20px; display: inline-block;">
                                        <?= round((float)$row['overall_avg']) ?>%
                                    </span>
                                </td>

                                <td style="padding: 16px 20px;">
                                    <div style="display: flex; flex-wrap: wrap; gap: 6px;">
                                        <?php if ($row['rules_best'] !== null): ?>
                                            <span style="padding: 3px 8px; border-radius: 6px; font-size: 0.78rem; font-weight: 600; background: #EFF6FF; color: #1D4ED8; border: 1px solid #BFDBFE;">
                                                Rules: <?= round((float)$row['rules_best']) ?>%
                                            </span>
                                        <?php endif; ?>

                                        <?php if ($row['batting_best'] !== null): ?>
                                            <span style="padding: 3px 8px; border-radius: 6px; font-size: 0.78rem; font-weight: 600; background: #ECFDF5; color: #047857; border: 1px solid #A7F3D0;">
                                                Batting: <?= round((float)$row['batting_best']) ?>%
                                            </span>
                                        <?php endif; ?>

                                        <?php if ($row['bowling_best'] !== null): ?>
                                            <span style="padding: 3px 8px; border-radius: 6px; font-size: 0.78rem; font-weight: 600; background: #FFFBEB; color: #B45309; border: 1px solid #FDE68A;">
                                                Bowling: <?= round((float)$row['bowling_best']) ?>%
                                            </span>
                                        <?php endif; ?>

                                        <?php if ($row['fielding_best'] !== null): ?>
                                            <span style="padding: 3px 8px; border-radius: 6px; font-size: 0.78rem; font-weight: 600; background: #FDF2F8; color: #BE185D; border: 1px solid #FBCFE8;">
                                                Fielding: <?= round((float)$row['fielding_best']) ?>%
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- If user is outside Top 20 or hasn't taken a quiz -->
    <?php if ($userRankPos !== null && $userRankPos > 20): ?>
        <div style="background: #ECFDF5; border: 2px solid #A7F3D0; border-radius: 14px; padding: 20px 24px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 4px 12px rgba(0,0,0,0.03);" class="fade-in visible">
            <div>
                <span style="font-size: 0.82rem; font-weight: 700; color: #059669; text-transform: uppercase; letter-spacing: 0.5px;">Your Ranking</span>
                <h3 style="margin: 4px 0 0; font-size: 1.2rem; color: #064E3B; font-family: 'Outfit', sans-serif;">
                    You are ranked <strong>#<?= $userRankPos ?></strong> out of <?= count($allRanked) ?> active students!
                </h3>
            </div>
            <div style="text-align: right;">
                <span style="font-size: 1.25rem; font-weight: 800; color: #064E3B; background: #FFFFFF; padding: 6px 16px; border-radius: 20px; border: 1px solid #A7F3D0; display: inline-block;">
                    Overall Avg: <?= round((float)$userRankData['overall_avg']) ?>%
                </span>
            </div>
        </div>
    <?php elseif ($userRankPos === null): ?>
        <div style="background: #F8FAF9; border: 1px dashed var(--border-color); border-radius: 14px; padding: 24px; text-align: center;" class="fade-in visible">
            <h3 style="margin: 0 0 8px; color: var(--emerald); font-family: 'Outfit', sans-serif;">Want to see your name on the Leaderboard?</h3>
            <p style="margin: 0 0 16px; color: var(--text-muted); font-size: 0.95rem;">You haven't attempted any module quizzes yet. Complete a quiz to get ranked!</p>
            <a href="dashboard.php" style="display: inline-block; padding: 10px 20px; background: #064E3B; color: #FFFFFF; font-weight: 600; border-radius: 8px; text-decoration: none;">
                Go to Practice Quizzes &rarr;
            </a>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
