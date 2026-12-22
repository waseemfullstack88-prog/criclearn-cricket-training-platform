<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$pageTitle = 'Master the Game of Cricket';
$stylesheetPath = '/criclearn/assets/css/premium.css';
include 'includes/header.php';
require_once 'config/db.php';

// Fetch dynamic pitch anatomy cards
$stmtAnatomy = $pdo->query("SELECT * FROM pitch_anatomy WHERE status = 'Active' ORDER BY display_order ASC, id ASC");
$anatomyCards = $stmtAnatomy->fetchAll(PDO::FETCH_ASSOC);

// Fetch dynamic players
$stmtPlayers = $pdo->query("SELECT * FROM players WHERE status = 'Active' ORDER BY display_order ASC, player_name ASC");
$players = $stmtPlayers->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- Hero Section -->
<section class="hero-section fade-in visible">
    <div class="hero-content" style="max-width: 1150px; padding: 40px 20px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 36px;">
        <div style="flex: 1 1 500px; text-align: left;">
            <div class="hero-badge">
                <span>🏏</span> #1 Interactive Cricket Learning Platform
            </div>
            <h1 class="hero-title" style="text-align: left;">Master the Art & Science of Cricket</h1>
            <p class="hero-subtitle" style="text-align: left; margin-left: 0;">
                From technical batting shots and bowling variations to fielding agility, pitch dynamics, and official ICC match laws — elevate your cricket intelligence today.
            </p>
            <div class="hero-cta" style="justify-content: flex-start;">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a class="primary-button" style="font-size: 1.05rem; padding: 14px 28px;" href="student/dashboard.php">Go to My Dashboard</a>
                    <a class="secondary-button" style="font-size: 1.05rem; padding: 14px 28px; background: rgba(255,255,255,0.15); color: #fff; border-color: #fff;" href="student/rules.php">Explore Pitch Rules</a>
                <?php else: ?>
                    <a class="primary-button" style="font-size: 1.05rem; padding: 14px 28px;" href="student/register.php">Create Free Account</a>
                    <a class="secondary-button" style="font-size: 1.05rem; padding: 14px 28px; background: rgba(255,255,255,0.15); color: #fff; border-color: #fff;" href="student/login.php">Student Login</a>
                <?php endif; ?>
            </div>
        </div>

        <div style="flex: 1 1 400px; max-width: 520px; width: 100%;">
            <div style="border-radius: 18px; overflow: hidden; border: 2px solid rgba(212,175,55,0.6); box-shadow: 0 20px 40px rgba(0,0,0,0.5); position: relative;">
                <img src="/criclearn/assets/img/hero_bg.png" alt="Cricket Stadium Arena" style="width: 100%; height: 320px; object-fit: cover; display: block;">
                <div style="position: absolute; bottom: 0; left: 0; right: 0; background: linear-gradient(180deg, transparent 0%, rgba(6,78,59,0.95) 100%); padding: 18px; color: #fff; text-align: left;">
                    <span style="font-size: 0.8rem; font-weight: 700; color: #D4AF37; text-transform: uppercase; letter-spacing: 1px;">Premier Stadium View</span>
                    <h4 style="margin: 4px 0 0; color: #fff; font-size: 1.15rem;">Interactive Masterclasses & Pitch Laws</h4>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Stats Bar -->
<div style="padding: 0 20px;">
    <section class="stats-section">
        <div class="stats-grid">
            <div class="stat-item">
                <h3>4 Core</h3>
                <p>Training Modules</p>
            </div>
            <div class="stat-item">
                <h3>15+ HD</h3>
                <p>Video Masterclasses</p>
            </div>
            <div class="stat-item">
                <h3>50+ Qs</h3>
                <p>Interactive Quizzes</p>
            </div>
            <div class="stat-item">
                <h3>100%</h3>
                <p>Score & Result Analytics</p>
            </div>
        </div>
    </section>
</div>

<!-- Section 1: Core Learning Modules (With High Quality Pictures) -->
<section class="section-header-custom fade-in">
    <span class="section-badge">Structured Training</span>
    <h2>Interactive Learning Modules</h2>
    <p>Comprehensive video guides and step-by-step technical breakdowns curated for beginners and intermediate cricketers.</p>
</section>

<div class="cards-grid-custom fade-in">
    <!-- Card 1: Batting -->
    <div class="feature-image-card">
        <div class="card-img-wrapper">
            <img src="/criclearn/assets/img/batting_preview.png" alt="Batting Masterclass">
            <span class="card-tag">Batting Module</span>
        </div>
        <div class="card-body-custom">
            <h3>Batting Mastery & Technique</h3>
            <p>Master stance, balance, front-foot drives, pull shots, sweep technique, and shot selection against pace and spin.</p>
            <a href="student/batting.php" class="card-action-btn">Explore Batting Tutorials &rarr;</a>
        </div>
    </div>

    <!-- Card 2: Bowling -->
    <div class="feature-image-card">
        <div class="card-img-wrapper">
            <img src="/criclearn/assets/img/bowling_preview.png" alt="Bowling Masterclass">
            <span class="card-tag">Bowling Module</span>
        </div>
        <div class="card-body-custom">
            <h3>Pace, Swing & Spin Bowling</h3>
            <p>Learn run-up rhythm, wrist seam position, outswing, inswing, leg breaks, off-spin, and deadly yorker deliveries.</p>
            <a href="student/bowling.php" class="card-action-btn">Explore Bowling Tutorials &rarr;</a>
        </div>
    </div>

    <!-- Card 3: Fielding -->
    <div class="feature-image-card">
        <div class="card-img-wrapper">
            <img src="/criclearn/assets/img/fielding_preview.png" alt="Fielding Agility">
            <span class="card-tag">Fielding Module</span>
        </div>
        <div class="card-body-custom">
            <h3>Fielding, Catching & Agility</h3>
            <p>Develop high-ball catch cup technique, diving saves, direct-hit throws, and wicketkeeping reflexes.</p>
            <a href="student/fielding_positions.php" class="card-action-btn">Explore Field Positions Diagram &rarr;</a>
            <?php if (isset($_SESSION['user_id'])): ?>
            <a href="student/fielding.php" class="card-action-btn" style="margin-top: 10px; display: inline-block; background: transparent; color: var(--emerald); border: 1px solid var(--emerald);">Watch Fielding Tutorials &rarr;</a>
            <?php else: ?>
            <a href="student/login.php" class="card-action-btn" style="margin-top: 10px; display: inline-block; background: transparent; color: var(--emerald); border: 1px solid var(--emerald);">Login for Video Tutorials &rarr;</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Card 4: Rules & Pitch -->
    <div class="feature-image-card">
        <div class="card-img-wrapper">
            <img src="/criclearn/assets/img/pitch_preview.png" alt="Cricket Pitch Guide">
            <span class="card-tag">Rules & Pitch</span>
        </div>
        <div class="card-body-custom">
            <h3>Laws, Pitch & Match Format</h3>
            <p>Understand the 22-yard pitch specifications, popping crease, LBW rules, dismissal types, and format differences (Test, ODI, T20).</p>
            <a href="student/rules.php" class="card-action-btn">Study Rules & Pitch &rarr;</a>
        </div>
    </div>
</div>

<!-- Section 2: Informative Pitch Anatomy Section -->
<section style="padding: 20px;" class="fade-in">
    <div class="pitch-anatomy-container" style="max-width: 1200px; margin: 0 auto;">
        <div class="section-header-custom" style="margin-top: 0; margin-bottom: 20px;">
            <span class="section-badge">Informative Guide</span>
            <h2>Anatomy of a Cricket Pitch & Ground</h2>
            <p>Key dimensions, field markings, and boundaries that define every official match.</p>
        </div>

        <?php if (empty($anatomyCards)): ?>
            <div class="premium-card" style="text-align: center; padding: 40px; background: #FFFFFF; border-radius: 16px; border: 1px solid var(--border-color);">
                <p style="color: var(--text-muted); margin: 0;">No pitch anatomy cards currently listed.</p>
            </div>
        <?php else: ?>
            <div class="anatomy-slider-container">
                <button class="anatomy-slider-btn prev-btn" aria-label="Previous">&larr;</button>
                <div class="anatomy-slider-wrapper">
                    <?php foreach ($anatomyCards as $card): ?>
                        <div class="anatomy-card">
                            <div class="anatomy-card-body">
                                <h3><?= htmlspecialchars($card['title']) ?></h3>
                                <p><?= nl2br(htmlspecialchars($card['description'])) ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <button class="anatomy-slider-btn next-btn" aria-label="Next">&rarr;</button>
                <div class="anatomy-slider-dots"></div>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Section 3: Featured Cricket Legends -->
<section class="section-header-custom fade-in">
    <span class="section-badge">World-Class Mastery</span>
    <h2>Study Iconic Player Techniques</h2>
    <p>Analyze how legendary modern cricketers execute their trademark shots and match-winning spells.</p>
</section>

<!-- Search Bar -->
<div class="fade-in" style="max-width: 480px; margin: 0 auto 20px auto; padding: 0 20px;">
    <input type="text" id="player-search" class="player-search-bar" placeholder="🔍 Search players by name...">
</div>

<div class="player-slider-container fade-in">
    <?php if (empty($players)): ?>
        <p style="text-align: center; color: var(--text-muted); font-style: italic;">No players found.</p>
    <?php else: ?>
        <button class="player-slider-btn prev-btn" aria-label="Previous">&larr;</button>
        <div class="player-slider-wrapper">
            <?php foreach ($players as $p): ?>
                <a href="student/players.php#player-<?= $p['id'] ?>" class="player-showcase-card" data-name="<?= htmlspecialchars($p['player_name']) ?>">
                    <div>
                        <?php if (!empty($p['country'])): ?>
                            <span class="player-country-tag" style="background: rgba(212, 175, 55, 0.15); color: #B45309; border: 1px solid rgba(212, 175, 55, 0.3); font-weight: 700; font-size: 0.75rem; padding: 2px 8px; border-radius: 999px; display: inline-block; margin-bottom: 8px;">
                                🌍 <?= htmlspecialchars($p['country']) ?>
                            </span>
                        <?php endif; ?>
                        <h3 style="margin: 0 0 8px 0; font-size: 1.25rem; color: var(--emerald); font-family: 'Outfit', sans-serif; font-weight: 800;"><?= htmlspecialchars($p['player_name']) ?></h3>
                        <p style="margin: 0; font-size: 0.92rem; line-height: 1.5; color: var(--text-muted); display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;"><?= htmlspecialchars($p['description']) ?></p>
                    </div>
                    <span style="color: var(--emerald); font-weight: 700; font-size: 0.88rem; margin-top: 16px; display: inline-flex; align-items: center; gap: 4px;">
                        Watch Techniques &rarr;
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
        <button class="player-slider-btn next-btn" aria-label="Next">&rarr;</button>
        <div class="player-slider-dots"></div>
    <?php endif; ?>
</div>

<div id="player-empty-state" style="display: none; text-align: center; color: var(--text-muted); font-style: italic; margin: 30px 0; font-size: 1.05rem;">
    ❌ No players match your search query.
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('player-search');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const query = this.value.toLowerCase().trim();
            const cards = document.querySelectorAll('.player-showcase-card');
            let visibleCount = 0;
            
            cards.forEach(card => {
                const name = card.getAttribute('data-name').toLowerCase();
                if (name.includes(query)) {
                    card.style.display = '';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });
            
            // Dispatch resize to trigger slider.js recalculation
            window.dispatchEvent(new Event('resize'));
            
            const emptyState = document.getElementById('player-empty-state');
            const sliderContainer = document.querySelector('.player-slider-container');
            if (emptyState && sliderContainer) {
                if (visibleCount === 0) {
                    emptyState.style.display = 'block';
                    sliderContainer.style.display = 'none';
                } else {
                    emptyState.style.display = 'none';
                    sliderContainer.style.display = 'block';
                }
            }
        });
    }
});
</script>

<!-- Section 4: How CricLearn Works (Learning Journey) -->
<section class="section-header-custom fade-in">
    <span class="section-badge">4-Step Journey</span>
    <h2>How CricLearn Works</h2>
    <p>Follow our structured training pathway to turn theoretical knowledge into match readiness.</p>
</section>

<div class="workflow-grid fade-in">
    <div class="workflow-card">
        <div class="workflow-step-num">1</div>
        <h4>Watch Video Tutorials</h4>
        <p>HD video demonstrations of batting strokes, bowling grips, and fielding drills.</p>
    </div>

    <div class="workflow-card">
        <div class="workflow-step-num">2</div>
        <h4>Study Pitch & Laws</h4>
        <p>Clear rules breakdown, dismissal conditions, and match format tactics.</p>
    </div>

    <div class="workflow-card">
        <div class="workflow-step-num">3</div>
        <h4>Take Module Quizzes</h4>
        <p>Test your knowledge with multiple-choice quizzes after each module.</p>
    </div>

    <div class="workflow-card">
        <div class="workflow-step-num">4</div>
        <h4>Track Your Progress</h4>
        <p>View your test history, score breakdown, and retake quizzes anytime in your dashboard.</p>
    </div>
</div>

<!-- Section 5: Call to Action Banner -->
<section style="padding: 0 20px;" class="fade-in">
    <div class="cta-banner-custom">
        <h2>Ready to Master the Game of Cricket?</h2>
        <p>Join CricLearn today, complete video tutorials, test your knowledge with interactive quizzes, and track your scoring performance.</p>
        <div style="display: flex; gap: 16px; justify-content: center; flex-wrap: wrap;">
            <?php if (isset($_SESSION['user_id'])): ?>
                <a class="primary-button" style="background: #D4AF37; color: #064E3B; font-weight: 700;" href="student/dashboard.php">Go to Student Dashboard</a>
            <?php else: ?>
                <a class="primary-button" style="background: #D4AF37; color: #064E3B; font-weight: 700;" href="student/register.php">Register Now</a>
                <a class="secondary-button" style="background: transparent; color: #FFFFFF; border-color: #FFFFFF;" href="student/login.php">Login</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<script src="/criclearn/assets/js/slider.js?v=<?= time() ?>"></script>
<?php include 'includes/footer.php'; ?>
