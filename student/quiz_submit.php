<?php require '../includes/auth_check.php'; ?>
<?php
require '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit;
}

$allowedModules = ['rules', 'batting', 'bowling', 'fielding'];
$module = trim($_POST['module'] ?? '');
$answers = $_POST['answers'] ?? [];

if (!in_array($module, $allowedModules, true) || !is_array($answers) || count($answers) === 0) {
    header('Location: dashboard.php?error=invalid_quiz_submission');
    exit;
}

$stmt = $pdo->prepare('SELECT id, correct_option FROM quiz_questions WHERE module_type = ?');
$stmt->execute([$module]);
$dbQuestions = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalQuestions = count($dbQuestions);
if ($totalQuestions === 0) {
    header('Location: dashboard.php?error=invalid_quiz_submission');
    exit;
}

$score = 0;
foreach ($dbQuestions as $q) {
    $qId = (int)$q['id'];
    $selectedOption = isset($answers[$qId]) ? strtoupper(trim($answers[$qId])) : '';
    if ($selectedOption === $q['correct_option']) {
        $score++;
    }
}

require_once 'check_certificate_eligibility.php';

$userId = $_SESSION['user_id'];

$insertStmt = $pdo->prepare(
    'INSERT INTO quiz_results (user_id, module_type, score, total_questions, attempted_at) VALUES (?, ?, ?, ?, NOW())'
);
$insertStmt->execute([$userId, $module, $score, $totalQuestions]);

// Certificate Unlocking Logic
$hasCertificate = false;
$justUnlockedCert = false;

if (isEligibleForCertificate($pdo, $userId, $module)) {
    $certStmt = $pdo->prepare('SELECT id FROM certificates WHERE user_id = ? AND module_type = ?');
    $certStmt->execute([$userId, $module]);
    $existingCert = $certStmt->fetch(PDO::FETCH_ASSOC);

    if (!$existingCert) {
        $addCertStmt = $pdo->prepare('INSERT INTO certificates (user_id, module_type, issued_at) VALUES (?, ?, NOW())');
        $addCertStmt->execute([$userId, $module]);
        $justUnlockedCert = true;
    }
    $hasCertificate = true;
}

$pageTitle = 'Quiz Result';
include '../includes/header.php';
?>

<?php
$percentage = $totalQuestions > 0 ? round(($score / $totalQuestions) * 100) : 0;

// Determine badge, title and text based on accuracy
$badgeText = '🌱 Rookie Novice';
$badgeClass = 'badge-rookie';
$fillClass = 'fill-rookie';
$titleFeedback = 'Back to the Nets!';
$descFeedback = 'Rewatch the masterclass drills and tutorials to sharpen your cricket rules and execution skills.';

if ($percentage >= 90) {
    $badgeText = '👑 Cricket Legend';
    $badgeClass = 'badge-legend';
    $fillClass = 'fill-legend';
    $titleFeedback = 'Incredible Innings!';
    $descFeedback = 'Masterclass boundary hitting! You have demonstrated exceptional understanding of the game.';
} elseif ($percentage >= 70) {
    $badgeText = '🏏 Pro Player';
    $badgeClass = 'badge-pro';
    $fillClass = 'fill-pro';
    $titleFeedback = 'Excellent Knock!';
    $descFeedback = 'A few minor adjustments to timing and details and you will reach absolute perfection.';
} elseif ($percentage >= 50) {
    $badgeText = '🛡️ Varsity Batter';
    $badgeClass = 'badge-varsity';
    $fillClass = 'fill-varsity';
    $titleFeedback = 'Solid Defense!';
    $descFeedback = 'Good effort. Revisit the training instructions and videos to boost your match day scoring.';
}

// SVG math: circumference of radius 70 is 2*pi*70 = ~440
$strokeDashArray = 440;
$strokeDashOffset = $strokeDashArray - ($strokeDashArray * ($percentage / 100));
?>

<style>
.result-container {
    max-width: 650px;
    margin: 60px auto;
    padding: 0 20px 60px 20px;
    font-family: 'Inter', sans-serif;
}

.result-card-custom {
    background: #FFFFFF;
    border: 1px solid var(--border-color);
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.03);
    border-radius: 24px;
    padding: 50px 40px;
    text-align: center;
}

.result-badge {
    display: inline-block;
    padding: 8px 16px;
    border-radius: 20px;
    font-weight: 700;
    font-size: 0.9rem;
    margin-bottom: 24px;
}

.badge-legend { background: #ECFDF5; color: #047857; border: 1px solid #A7F3D0; }
.badge-pro { background: #EFF6FF; color: #1D4ED8; border: 1px solid #BFDBFE; }
.badge-varsity { background: #FFF7ED; color: #C2410C; border: 1px solid #FFEDD5; }
.badge-rookie { background: #FEF2F2; color: #B91C1C; border: 1px solid #FECACA; }

.score-circle-wrapper {
    position: relative;
    width: 160px;
    height: 160px;
    margin: 0 auto 30px auto;
}

/* Circular score rendering */
.score-circle-bg {
    fill: none;
    stroke: #F3F4F6;
    stroke-width: 10;
}

.score-circle-fill {
    fill: none;
    stroke-width: 10;
    stroke-linecap: round;
    transform: rotate(-90deg);
    transform-origin: 50% 50%;
    transition: stroke-dashoffset 1s ease-out;
}

.fill-legend { stroke: var(--emerald); }
.fill-pro { stroke: #2563EB; }
.fill-varsity { stroke: #F59E0B; }
.fill-rookie { stroke: #EF4444; }

.score-percentage {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    font-size: 2.2rem;
    font-weight: 800;
    color: var(--text-dark);
    font-family: 'Outfit', sans-serif;
}

.feedback-title {
    font-family: 'Outfit', sans-serif;
    font-size: 1.8rem;
    font-weight: 700;
    color: var(--text-dark);
    margin: 0 0 10px 0;
}

.feedback-desc {
    color: var(--text-muted);
    font-size: 1.05rem;
    line-height: 1.6;
    margin: 0 0 35px 0;
}

/* Detailed scoreboard */
.scoreboard-box {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 16px;
    background: #F9FAFB;
    border: 1px solid #E5E7EB;
    border-radius: 16px;
    padding: 20px;
    margin-bottom: 40px;
}

.score-item {
    display: flex;
    flex-direction: column;
    align-items: center;
}

.score-value {
    font-size: 1.4rem;
    font-weight: 700;
    color: var(--text-dark);
    font-family: 'Outfit', sans-serif;
}

.score-label {
    font-size: 0.75rem;
    color: var(--text-muted);
    margin-top: 4px;
    font-weight: 600;
    text-transform: uppercase;
}

/* Actions Row */
.result-actions {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.result-actions .primary-button {
    text-decoration: none;
    text-align: center;
    padding: 14px 28px;
    font-size: 1rem;
    border-radius: 12px;
}

.secondary-actions {
    display: flex;
    gap: 12px;
}

.secondary-actions a {
    flex: 1;
    text-decoration: none;
    text-align: center;
    border: 1px solid #D1D5DB;
    color: #4B5563;
    padding: 14px 20px;
    border-radius: 12px;
    font-weight: 600;
    background: #FFFFFF;
    transition: all 0.2s ease;
    font-size: 0.95rem;
}

.secondary-actions a:hover {
    background: #F3F4F6;
    border-color: #9CA3AF;
}
</style>

<div class="result-container">
    <div class="result-card-custom fade-in visible">
        <!-- Rank Badge -->
        <span class="result-badge <?= $badgeClass ?>">
            <?= htmlspecialchars($badgeText) ?>
        </span>

        <!-- Circular Score Progress SVG -->
        <div class="score-circle-wrapper">
            <svg width="160" height="160" viewBox="0 0 160 160">
                <circle class="score-circle-bg" cx="80" cy="80" r="70" />
                <circle class="score-circle-fill <?= $fillClass ?>" cx="80" cy="80" r="70" 
                        stroke-dasharray="<?= $strokeDashArray ?>" 
                        stroke-dashoffset="<?= $strokeDashOffset ?>" />
            </svg>
            <div class="score-percentage"><?= htmlspecialchars($percentage) ?>%</div>
        </div>

        <!-- Feedback Messages -->
        <h2 class="feedback-title"><?= htmlspecialchars($titleFeedback) ?></h2>
        <p class="feedback-desc"><?= htmlspecialchars($descFeedback) ?></p>

        <?php if ($hasCertificate): ?>
            <div class="cert-unlocked-banner" style="background: linear-gradient(135deg, #059669 0%, #10B981 100%); color: #FFFFFF; border-radius: 16px; padding: 24px 20px; margin-bottom: 30px; text-align: center; box-shadow: 0 10px 25px rgba(16, 185, 129, 0.25);">
                <div style="font-size: 2.2rem; margin-bottom: 6px;">🏆 📜</div>
                <h3 style="font-family: 'Outfit', sans-serif; font-size: 1.4rem; margin: 0 0 6px 0; font-weight: 700;">
                    <?= $justUnlockedCert ? 'Certificate Unlocked!' : 'Official Certificate Available!' ?>
                </h3>
                <p style="margin: 0 0 16px 0; opacity: 0.95; font-size: 0.95rem;">
                    You scored 70% or higher and earned the official CricLearn Certificate of Completion for <strong><?= htmlspecialchars(ucfirst($module)) ?></strong>!
                </p>
                <a href="download_certificate.php?module=<?= urlencode($module) ?>" style="display: inline-flex; align-items: center; gap: 8px; background: #FFFFFF; color: #047857; font-weight: 700; padding: 12px 24px; border-radius: 12px; text-decoration: none; font-size: 0.95rem; box-shadow: 0 4px 12px rgba(0,0,0,0.12); transition: transform 0.2s ease;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    Download Certificate (PDF)
                </a>
            </div>
        <?php endif; ?>

        <!-- Detailed Scoreboard Box -->
        <div class="scoreboard-box">
            <div class="score-item">
                <span class="score-value" style="color: var(--emerald);"><?= htmlspecialchars($score) ?></span>
                <span class="score-label">Correct</span>
            </div>
            <div class="score-item">
                <span class="score-value" style="color: #EF4444;"><?= htmlspecialchars($totalQuestions - $score) ?></span>
                <span class="score-label">Incorrect</span>
            </div>
            <div class="score-item">
                <span class="score-value" style="color: var(--text-dark);"><?= htmlspecialchars($totalQuestions) ?></span>
                <span class="score-label">Total</span>
            </div>
        </div>

        <!-- Navigation Buttons -->
        <div class="result-actions">
            <a href="quiz.php?module=<?= urlencode($module) ?>" class="primary-button">Retake Practice Quiz</a>
            <div class="secondary-actions">
                <a href="my_results.php">View History Log</a>
                <a href="dashboard.php">Dashboard</a>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
