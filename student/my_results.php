<?php require '../includes/auth_check.php'; ?>
<?php
require '../config/db.php';

$userId = $_SESSION['user_id'];
$stmt = $pdo->prepare('SELECT * FROM quiz_results WHERE user_id = ? ORDER BY attempted_at DESC');
$stmt->execute([$userId]);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch earned certificates
$certStmt = $pdo->prepare('SELECT module_type, issued_at FROM certificates WHERE user_id = ? ORDER BY issued_at DESC');
$certStmt->execute([$userId]);
$earnedCertificates = $certStmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate stats for chips
$totalAttempts = count($results);
$avgPercentage = 0;
$highestPercentage = 0;
$passCount = 0;

if ($totalAttempts > 0) {
    $sumPercent = 0;
    foreach ($results as $res) {
        $pct = $res['total_questions'] > 0 ? round(($res['score'] / $res['total_questions']) * 100) : 0;
        $sumPercent += $pct;
        if ($pct > $highestPercentage) {
            $highestPercentage = $pct;
        }
        if ($pct >= 50) {
            $passCount++;
        }
    }
    $avgPercentage = round($sumPercent / $totalAttempts);
}

$pageTitle = 'My Results';
include '../includes/header.php';
?>

<style>
.results-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 40px 20px;
    font-family: 'Inter', sans-serif;
}

.results-stats-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
    margin-bottom: 40px;
}

.stat-card-custom {
    background: #FFFFFF;
    border: 1px solid var(--border-color);
    box-shadow: 0 4px 20px rgba(0,0,0,0.02);
    border-radius: 16px;
    padding: 24px;
    display: flex;
    align-items: center;
    gap: 20px;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.stat-card-custom:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 30px rgba(0,0,0,0.06);
}

.stat-card-icon {
    font-size: 2.2rem;
    padding: 12px;
    border-radius: 12px;
    background: #F0FDF4;
    color: var(--emerald);
    display: flex;
    align-items: center;
    justify-content: center;
    width: 50px;
    height: 50px;
    box-sizing: border-box;
}

.stat-card-icon.blue-bg { background: #EFF6FF; color: #2563EB; }
.stat-card-icon.yellow-bg { background: #FEF9C3; color: #CA8A04; }

.stat-card-info {
    display: flex;
    flex-direction: column;
}

.stat-card-info span {
    font-size: 1.8rem;
    font-weight: 800;
    color: var(--text-dark);
    line-height: 1.2;
    font-family: 'Outfit', sans-serif;
}

.stat-card-info label {
    font-size: 0.85rem;
    color: var(--text-muted);
    font-weight: 500;
    margin-top: 4px;
}

/* Custom Table Styles */
.results-table-card {
    background: #FFFFFF;
    border: 1px solid var(--border-color);
    box-shadow: 0 4px 20px rgba(0,0,0,0.02);
    border-radius: 16px;
    overflow: hidden;
    margin-top: 20px;
}

.modern-table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
}

.modern-table th {
    background: #F9FAFB;
    padding: 18px 24px;
    font-weight: 700;
    font-size: 0.85rem;
    color: var(--text-muted);
    border-bottom: 2px solid var(--border-color);
    text-transform: uppercase;
    letter-spacing: 0.05em;
    font-family: 'Outfit', sans-serif;
}

.modern-table td {
    padding: 18px 24px;
    border-bottom: 1px solid var(--border-color);
    font-size: 0.95rem;
    color: var(--text-dark);
    vertical-align: middle;
}

.modern-table tbody tr:last-child td {
    border-bottom: none;
}

.modern-table tbody tr {
    transition: background-color 0.2s ease;
}

.modern-table tbody tr:hover {
    background-color: #F8FAFC;
}

/* Badges */
.module-badge {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.02em;
}

.badge-rules { background: #ECFDF5; color: #065F46; border: 1px solid #A7F3D0; }
.badge-batting { background: #EFF6FF; color: #1E40AF; border: 1px solid #BFDBFE; }
.badge-bowling { background: #FEF2F2; color: #991B1B; border: 1px solid #FECACA; }
.badge-fielding { background: #FFF7ED; color: #9A3412; border: 1px solid #FFEDD5; }
.badge-default { background: #F3F4F6; color: #374151; border: 1px solid #E5E7EB; }

.score-text {
    font-weight: 700;
    font-family: 'Outfit', sans-serif;
    color: var(--text-dark);
}

.pct-badge {
    font-weight: 800;
    font-size: 1rem;
}

.color-high { color: var(--emerald); }
.color-medium { color: #D97706; }
.color-low { color: #DC2626; }

/* Progress bar container */
.pct-bar-wrapper {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 150px;
}

.pct-bar-track {
    flex-grow: 1;
    height: 8px;
    background: #E5E7EB;
    border-radius: 4px;
    overflow: hidden;
}

.pct-bar-fill {
    height: 100%;
    border-radius: 4px;
}

.fill-high { background: var(--emerald); }
.fill-medium { background: #F59E0B; }
.fill-low { background: #EF4444; }

.empty-state-card {
    text-align: center;
    padding: 60px 40px;
    background: #FFFFFF;
    border: 1px solid var(--border-color);
    box-shadow: 0 4px 20px rgba(0,0,0,0.02);
    border-radius: 16px;
    max-width: 600px;
    margin: 40px auto;
}

.empty-state-card h2 {
    font-family: 'Outfit', sans-serif;
    color: var(--text-dark);
    font-size: 1.8rem;
    margin: 0 0 12px 0;
}

.empty-state-card p {
    color: var(--text-muted);
    font-size: 1rem;
    line-height: 1.6;
    margin: 0 0 24px 0;
}

@media(max-width: 768px) {
    .modern-table, .modern-table thead, .modern-table tbody, .modern-table th, .modern-table td, .modern-table tr {
        display: block;
    }
    
    .modern-table thead {
        display: none;
    }
    
    .modern-table td {
        position: relative;
        padding-left: 50%;
        text-align: right;
        border-bottom: 1px solid #F3F4F6;
    }
    
    .modern-table td:before {
        content: attr(data-label);
        position: absolute;
        left: 20px;
        width: 45%;
        text-align: left;
        font-weight: 700;
        color: var(--text-muted);
        font-family: 'Outfit', sans-serif;
        text-transform: uppercase;
        font-size: 0.75rem;
    }
    
    .pct-bar-wrapper {
        justify-content: flex-end;
    }
}
</style>

<div class="results-container">
    <!-- Hero Banner -->
    <div class="student-hero-banner fade-in visible" style="margin-bottom: 30px;">
        <div class="student-hero-content">
            <div class="student-greeting">
                <span class="hero-badge" style="background: rgba(16, 185, 129, 0.2); border-color: rgba(16, 185, 129, 0.5); color: var(--emerald); margin-bottom: 12px;">
                    📊 Performance Tracker
                </span>
                <h1>My Quiz Results</h1>
                <p>Review your historical scores, track learning progress, and challenge yourself to reach 100% accuracy.</p>
            </div>
        </div>
    </div>

    <?php if ($totalAttempts === 0): ?>
        <div class="empty-state-card fade-in visible">
            <h2>No Attempts Yet 🏏</h2>
            <p>You haven't completed any masterclass quizzes yet. Test your knowledge on batting, bowling, fielding, and rules!</p>
            <a href="dashboard.php" class="primary-button" style="text-decoration: none; display: inline-block;">Explore Training Modules</a>
        </div>
    <?php else: ?>
        <!-- Performance Statistics Row -->
        <div class="results-stats-row fade-in visible">
            <div class="stat-card-custom">
                <div class="stat-card-icon">⚡</div>
                <div class="stat-card-info">
                    <span><?= htmlspecialchars($totalAttempts) ?></span>
                    <label>Quizzes Completed</label>
                </div>
            </div>
            
            <div class="stat-card-custom">
                <div class="stat-card-icon blue-bg">🎯</div>
                <div class="stat-card-info">
                    <span><?= htmlspecialchars($avgPercentage) ?>%</span>
                    <label>Average Accuracy</label>
                </div>
            </div>

            <div class="stat-card-custom">
                <div class="stat-card-icon yellow-bg">🏆</div>
                <div class="stat-card-info">
                    <span><?= htmlspecialchars($highestPercentage) ?>%</span>
                    <label>Highest Score</label>
                </div>
            </div>
        </div>

        <!-- Certificates Earned Section -->
        <section class="fade-in visible" style="margin-bottom: 45px;">
            <div class="section-header-custom" style="margin-top: 0; margin-bottom: 24px;">
                <span class="section-badge" style="background: #ECFDF5; color: #047857; border: 1px solid #A7F3D0;">Official Accreditations</span>
                <h2>Certificates Earned 🎓</h2>
                <p>Official CricLearn certificates awarded for scoring 70% or higher on module assessments.</p>
            </div>

            <?php if (empty($earnedCertificates)): ?>
                <div style="background: #FFFFFF; border: 1px dashed var(--border-color); border-radius: 16px; padding: 30px; text-align: center; color: var(--text-muted);">
                    <div style="font-size: 2rem; margin-bottom: 8px;">📜</div>
                    <p style="margin: 0; font-size: 0.95rem;">No certificates earned yet. Score <strong>70% or higher</strong> on any practice quiz to unlock your official certificate!</p>
                </div>
            <?php else: ?>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 20px;">
                    <?php foreach ($earnedCertificates as $cert): ?>
                        <?php
                        $certModule = strtolower($cert['module_type']);
                        $dateEarned = date('M j, Y', strtotime($cert['issued_at']));
                        $moduleNames = [
                            'rules' => 'Cricket Rules & Laws',
                            'batting' => 'Batting Masterclass',
                            'bowling' => 'Bowling Fundamentals',
                            'fielding' => 'Fielding & Strategy'
                        ];
                        $title = $moduleNames[$certModule] ?? ucfirst($certModule);
                        $badgeClass = 'badge-default';
                        if ($certModule === 'rules') $badgeClass = 'badge-rules';
                        elseif ($certModule === 'batting') $badgeClass = 'badge-batting';
                        elseif ($certModule === 'bowling') $badgeClass = 'badge-bowling';
                        elseif ($certModule === 'fielding') $badgeClass = 'badge-fielding';
                        ?>
                        <div style="background: #FFFFFF; border: 1px solid var(--border-color); border-radius: 16px; padding: 24px; display: flex; flex-direction: column; justify-content: space-between; box-shadow: 0 4px 20px rgba(0,0,0,0.02); transition: transform 0.2s, box-shadow 0.2s;">
                            <div>
                                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                                    <span class="module-badge <?= $badgeClass ?>">
                                        <?= htmlspecialchars(ucfirst($certModule)) ?>
                                    </span>
                                    <span style="font-size: 0.8rem; color: var(--text-muted); font-weight: 500;">
                                        <?= htmlspecialchars($dateEarned) ?>
                                    </span>
                                </div>
                                <h3 style="font-family: 'Outfit', sans-serif; font-size: 1.15rem; color: var(--text-dark); margin: 0 0 6px 0; font-weight: 700;">
                                    <?= htmlspecialchars($title) ?>
                                </h3>
                                <p style="font-size: 0.85rem; color: var(--text-muted); margin: 0 0 20px 0;">
                                    Verified Certificate of Completion
                                </p>
                            </div>
                            <a href="download_certificate.php?module=<?= urlencode($certModule) ?>" class="primary-button" style="text-decoration: none; text-align: center; padding: 10px 16px; font-size: 0.9rem; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; gap: 8px;">
                                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                Download Certificate
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- Quiz Attempts History -->
        <section class="fade-in visible">
            <div class="section-header-custom" style="margin-top: 0; margin-bottom: 24px;">
                <span class="section-badge">History Log</span>
                <h2>Attempt History</h2>
                <p>Detailed performance breakdown of all training module assessments completed.</p>
            </div>

            <div class="results-table-card">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>Training Module</th>
                            <th>Correct Answers</th>
                            <th>Total Questions</th>
                            <th>Accuracy</th>
                            <th>Date Attempted</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($results as $result): ?>
                            <?php
                            $totalQuestions = (int) $result['total_questions'];
                            $score = (int) $result['score'];
                            $percentage = $totalQuestions > 0 ? round(($score / $totalQuestions) * 100) : 0;
                            $dateAttempted = date('M j, Y, g:i A', strtotime($result['attempted_at']));
                            
                            // Module Badge class selection
                            $moduleType = strtolower($result['module_type']);
                            $badgeClass = 'badge-default';
                            if ($moduleType === 'rules') $badgeClass = 'badge-rules';
                            elseif ($moduleType === 'batting') $badgeClass = 'badge-batting';
                            elseif ($moduleType === 'bowling') $badgeClass = 'badge-bowling';
                            elseif ($moduleType === 'fielding') $badgeClass = 'badge-fielding';

                            // Percentage Accent classes
                            $accentClass = 'low';
                            if ($percentage >= 80) $accentClass = 'high';
                            elseif ($percentage >= 50) $accentClass = 'medium';
                            ?>
                            <tr>
                                <td data-label="Training Module">
                                    <span class="module-badge <?= $badgeClass ?>">
                                        <?= htmlspecialchars(ucfirst($result['module_type'])) ?>
                                    </span>
                                </td>
                                <td data-label="Correct Answers">
                                    <span class="score-text color-<?= $accentClass ?>"><?= htmlspecialchars($score) ?></span>
                                </td>
                                <td data-label="Total Questions">
                                    <span class="score-text" style="color: var(--text-muted);"><?= htmlspecialchars($totalQuestions) ?></span>
                                </td>
                                <td data-label="Accuracy">
                                    <div class="pct-bar-wrapper">
                                        <div class="pct-bar-track">
                                            <div class="pct-bar-fill fill-<?= $accentClass ?>" style="width: <?= $percentage ?>%;"></div>
                                        </div>
                                        <span class="pct-badge color-<?= $accentClass ?>"><?= htmlspecialchars($percentage) ?>%</span>
                                    </div>
                                </td>
                                <td data-label="Date Attempted" style="color: var(--text-muted); font-size: 0.9rem;">
                                    <?= htmlspecialchars($dateAttempted) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
