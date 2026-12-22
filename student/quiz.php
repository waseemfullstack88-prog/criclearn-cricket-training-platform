<?php require '../includes/auth_check.php'; ?>
<?php
require '../config/db.php';

$allowedModules = ['rules', 'batting', 'bowling', 'fielding'];
$module = trim($_GET['module'] ?? '');

if (!in_array($module, $allowedModules, true)) {
    header('Location: dashboard.php?error=invalid_module');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM quiz_questions WHERE module_type = ?');
$stmt->execute([$module]);
$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
shuffle($questions);

$pageTitle = ucfirst($module) . ' Quiz';
include '../includes/header.php';
?>

<style>
.quiz-container {
    max-width: 800px;
    margin: 40px auto;
    padding: 0 20px 60px 20px;
    font-family: 'Inter', sans-serif;
}

.quiz-card {
    background: #FFFFFF;
    border: 1px solid var(--border-color);
    border-radius: 24px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.03);
    padding: 40px;
    position: relative;
    overflow: hidden;
}

/* Header & Timer Bar */
.quiz-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.quiz-progress-text {
    font-family: 'Outfit', sans-serif;
    font-weight: 700;
    color: var(--text-muted);
    font-size: 0.95rem;
}

.quiz-timer-text {
    font-family: 'Outfit', sans-serif;
    font-weight: 800;
    color: var(--emerald);
    font-size: 1.25rem;
    display: flex;
    align-items: center;
    gap: 6px;
}

.timer-bar-track {
    width: 100%;
    height: 8px;
    background: #F3F4F6;
    border-radius: 4px;
    margin-bottom: 30px;
    overflow: hidden;
}

.timer-bar-fill {
    height: 100%;
    width: 100%;
    background: var(--emerald);
    border-radius: 4px;
    transition: width 1s linear, background-color 0.3s ease;
}

.timer-warn {
    background-color: #EF4444;
}

/* Question Dots Indicator */
.question-dots {
    display: flex;
    gap: 8px;
    margin-bottom: 35px;
    justify-content: center;
    flex-wrap: wrap;
}

.dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: #E5E7EB;
    transition: all 0.3s ease;
}

.dot.active {
    background: var(--emerald);
    transform: scale(1.3);
    box-shadow: 0 0 8px rgba(16, 185, 129, 0.4);
}

.dot.answered {
    background: #A7F3D0;
}

.dot.timed-out {
    background: #FCA5A5;
}

/* Slide Transition Animations */
.quiz-slide {
    display: none;
    animation: slideIn 0.4s cubic-bezier(0.16, 1, 0.3, 1);
}

.quiz-slide.active {
    display: block;
}

@keyframes slideIn {
    from { opacity: 0; transform: translateY(15px); }
    to { opacity: 1; transform: translateY(0); }
}

.quiz-question-text {
    font-family: 'Outfit', sans-serif;
    font-size: 1.45rem;
    color: var(--text-dark);
    margin-top: 0;
    margin-bottom: 28px;
    line-height: 1.45;
    font-weight: 700;
}

/* Premium Option Selection Cards */
.quiz-options-list {
    display: flex;
    flex-direction: column;
    gap: 14px;
    margin-bottom: 35px;
}

.quiz-option-card {
    display: flex;
    align-items: center;
    background: #F9FAFB;
    border: 2px solid #E5E7EB;
    border-radius: 14px;
    padding: 18px 24px;
    cursor: pointer;
    transition: all 0.25s ease;
    user-select: none;
}

.quiz-option-card:hover {
    border-color: #A7F3D0;
    background: #F0FDF4;
    transform: translateX(4px);
}

.quiz-option-card.selected {
    border-color: var(--emerald);
    background: #ECFDF5;
    box-shadow: 0 4px 15px rgba(16, 185, 129, 0.05);
}

.option-circle {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: #FFFFFF;
    border: 2px solid #D1D5DB;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    color: #4B5563;
    font-family: 'Outfit', sans-serif;
    font-size: 0.9rem;
    margin-right: 18px;
    transition: all 0.2s ease;
    flex-shrink: 0;
}

.quiz-option-card:hover .option-circle {
    border-color: var(--emerald);
    color: var(--emerald);
}

.quiz-option-card.selected .option-circle {
    background: var(--emerald);
    border-color: var(--emerald);
    color: #FFFFFF;
}

.option-label-text {
    font-size: 1.05rem;
    color: var(--text-dark);
    font-weight: 500;
}

.quiz-option-card.selected .option-label-text {
    font-weight: 600;
}

/* Footer & Control buttons */
.quiz-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-top: 1px solid var(--border-color);
    padding-top: 24px;
}

.skip-btn {
    background: transparent;
    border: 1px solid #D1D5DB;
    color: #4B5563;
    padding: 12px 28px;
    border-radius: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
    font-size: 0.95rem;
}

.skip-btn:hover {
    background: #F3F4F6;
    border-color: #9CA3AF;
}
</style>

<div class="quiz-container">
    <!-- Quiz Card Wrapper -->
    <div class="quiz-card">
        <?php if (count($questions) === 0): ?>
            <div style="text-align: center; padding: 40px;">
                <h2 style="font-family: 'Outfit', sans-serif; margin-bottom: 12px;">No Questions Available 🏏</h2>
                <p style="color: var(--text-muted); margin-bottom: 24px;">No quiz questions are registered for this training module yet.</p>
                <a href="dashboard.php" class="primary-button" style="text-decoration: none; display: inline-block;">Return to Dashboard</a>
            </div>
        <?php else: ?>
            <!-- Timer & Question Progress Header -->
            <div class="quiz-header">
                <span class="quiz-progress-text" id="progress-text">Question 1 of <?= count($questions) ?></span>
                <span class="quiz-timer-text">
                    ⏱️ <span id="timer-text">30s</span>
                </span>
            </div>

            <!-- Timer Countdown Track -->
            <div class="timer-bar-track">
                <div class="timer-bar-fill" id="timer-fill"></div>
            </div>

            <!-- Dots Nav Bar -->
            <div class="question-dots">
                <?php foreach ($questions as $i => $q): ?>
                    <span class="dot <?= $i === 0 ? 'active' : '' ?>"></span>
                <?php endforeach; ?>
            </div>

            <!-- Form submission container -->
            <form id="quiz-form" method="POST" action="quiz_submit.php" class="quiz-form">
                <input type="hidden" name="module" value="<?= htmlspecialchars($module) ?>">

                <?php foreach ($questions as $index => $question): ?>
                    <div class="quiz-slide <?= $index === 0 ? 'active' : '' ?>">
                        <h3 class="quiz-question-text">
                            <?= htmlspecialchars($question['question_text']) ?>
                        </h3>

                        <div class="quiz-options-list">
                            <label class="quiz-option-card">
                                <input type="radio" name="answers[<?= htmlspecialchars($question['id']) ?>]" value="A" style="display: none;">
                                <span class="option-circle">A</span>
                                <span class="option-label-text"><?= htmlspecialchars($question['option_a']) ?></span>
                            </label>

                            <label class="quiz-option-card">
                                <input type="radio" name="answers[<?= htmlspecialchars($question['id']) ?>]" value="B" style="display: none;">
                                <span class="option-circle">B</span>
                                <span class="option-label-text"><?= htmlspecialchars($question['option_b']) ?></span>
                            </label>

                            <label class="quiz-option-card">
                                <input type="radio" name="answers[<?= htmlspecialchars($question['id']) ?>]" value="C" style="display: none;">
                                <span class="option-circle">C</span>
                                <span class="option-label-text"><?= htmlspecialchars($question['option_c']) ?></span>
                            </label>

                            <label class="quiz-option-card">
                                <input type="radio" name="answers[<?= htmlspecialchars($question['id']) ?>]" value="D" style="display: none;">
                                <span class="option-circle">D</span>
                                <span class="option-label-text"><?= htmlspecialchars($question['option_d']) ?></span>
                            </label>
                        </div>

                        <!-- Card Footer actions -->
                        <div class="quiz-footer">
                            <button type="button" class="skip-btn">Skip Question</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </form>
        <?php endif; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const slides = document.querySelectorAll('.quiz-slide');
    if (slides.length === 0) return;

    const dots = document.querySelectorAll('.dot');
    const timerFill = document.getElementById('timer-fill');
    const timerText = document.getElementById('timer-text');
    const progressText = document.getElementById('progress-text');
    const form = document.getElementById('quiz-form');
    
    let currentIdx = 0;
    const totalQuestions = slides.length;
    const timeLimit = 30; // 30 seconds
    let timeLeft = timeLimit;
    let timerInterval = null;

    function startTimer() {
        clearInterval(timerInterval);
        timeLeft = timeLimit;
        updateTimerVisuals();
        
        timerInterval = setInterval(() => {
            timeLeft--;
            updateTimerVisuals();
            
            if (timeLeft <= 0) {
                clearInterval(timerInterval);
                handleTimeout();
            }
        }, 1000);
    }

    function updateTimerVisuals() {
        const percentage = (timeLeft / timeLimit) * 100;
        timerFill.style.width = percentage + '%';
        timerText.textContent = timeLeft + 's';
        
        if (timeLeft <= 8) {
            timerFill.classList.add('timer-warn');
        } else {
            timerFill.classList.remove('timer-warn');
        }
    }

    function handleTimeout() {
        // Mark dot as timed out (wrong)
        if (dots[currentIdx]) {
            dots[currentIdx].classList.add('timed-out');
        }
        
        // Highlight timed out card visually
        const activeSlide = slides[currentIdx];
        activeSlide.style.pointerEvents = 'none';
        
        // Briefly flash warning styling
        timerFill.style.width = '0%';
        timerText.textContent = "Time's Up!";
        
        setTimeout(() => {
            activeSlide.style.pointerEvents = 'auto';
            goToNextQuestion();
        }, 800);
    }

    function goToNextQuestion() {
        currentIdx++;
        if (currentIdx < totalQuestions) {
            // Update slides
            slides.forEach(s => s.classList.remove('active'));
            slides[currentIdx].classList.add('active');
            
            // Update dots
            dots.forEach(d => d.classList.remove('active'));
            if (dots[currentIdx]) {
                dots[currentIdx].classList.add('active');
            }
            
            // Update progress text
            progressText.textContent = `Question ${currentIdx + 1} of ${totalQuestions}`;
            
            // Restart timer
            startTimer();
        } else {
            // End of quiz - submit form!
            submitQuiz();
        }
    }

    function submitQuiz() {
        clearInterval(timerInterval);
        timerText.textContent = 'Saving...';
        form.submit();
    }

    // Set up option click listeners
    const optionCards = document.querySelectorAll('.quiz-option-card');
    optionCards.forEach(card => {
        card.addEventListener('click', function() {
            // Select radio input
            const radio = this.querySelector('input[type="radio"]');
            radio.checked = true;
            
            // Highlight selected option card
            const container = this.closest('.quiz-options-list');
            container.querySelectorAll('.quiz-option-card').forEach(c => c.classList.remove('selected'));
            this.classList.add('selected');
            
            // Mark dot as answered
            if (dots[currentIdx]) {
                dots[currentIdx].classList.add('answered');
            }
            
            // Wait 500ms and advance
            clearInterval(timerInterval);
            container.style.pointerEvents = 'none'; // prevent double clicking
            setTimeout(() => {
                container.style.pointerEvents = 'auto';
                goToNextQuestion();
            }, 400);
        });
    });

    // Skip button click listener
    const skipBtns = document.querySelectorAll('.skip-btn');
    skipBtns.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            clearInterval(timerInterval);
            goToNextQuestion();
        });
    });

    // Start first timer on load
    startTimer();
});
</script>

<?php include '../includes/footer.php'; ?>
