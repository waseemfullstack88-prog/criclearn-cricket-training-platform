<?php
require '../includes/auth_check.php';
require '../config/db.php';

$pageTitle = 'Cricket Rules & Regulations';

// Fetch dynamic rules from rules database table
$stmt = $pdo->query("SELECT * FROM rules WHERE status = 'Active' ORDER BY display_order ASC, id ASC");
$rules = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch dynamic pitch anatomy cards
$stmtAnatomy = $pdo->query("SELECT * FROM pitch_anatomy WHERE status = 'Active' ORDER BY display_order ASC, id ASC");
$anatomyCards = $stmtAnatomy->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
?>

<div style="max-width: 1200px; margin: 0 auto; padding: 40px 20px;">
    <!-- Intro Banner -->
    <div class="student-hero-banner fade-in visible" style="margin-bottom: 40px;">
        <div class="student-hero-content">
            <div class="student-greeting">
                <span class="hero-badge" style="background: rgba(212, 175, 55, 0.2); border-color: rgba(212, 175, 55, 0.5); color: #F59E0B; margin-bottom: 12px;">
                    📜 Official ICC Guidelines
                </span>
                <h1>Official Cricket Rules & Pitch Layout</h1>
                <p>Master fundamental cricket rules, match laws, dismissals, and stadium dimensions.</p>
            </div>
        </div>
    </div>

    <!-- Rules Section -->
    <section style="margin-bottom: 60px;">
        <div class="section-header-custom" style="margin-top: 0;">
            <span class="section-badge">Rulebook Cards</span>
            <h2>Core Match Rules</h2>
            <p>Explore essential cricket regulations explained with visual illustrations.</p>
        </div>

        <?php if (empty($rules)): ?>
            <div class="premium-card" style="text-align: center; padding: 40px;">
                <p style="color: var(--text-muted); margin: 0;">No rules currently listed. Please check back soon!</p>
            </div>
        <?php else: ?>
            <div class="cards-grid-custom fade-in visible" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 28px;">
                <?php foreach ($rules as $rule): ?>
                    <article class="feature-image-card" style="display: flex; flex-direction: column; background: #FFFFFF; border-radius: 16px; overflow: hidden; border: 1px solid var(--border-color); box-shadow: 0 4px 18px rgba(0, 0, 0, 0.05); transition: transform 0.3s ease, box-shadow 0.3s ease;">
                        <div class="card-img-wrapper" style="height: 210px; position: relative; overflow: hidden; background: #F3F4F6;">
                            <img
                                src="<?= htmlspecialchars($rule['image_path'] ?: '/criclearn/assets/img/rule_teams.png') ?>"
                                alt="<?= htmlspecialchars($rule['title']) ?>"
                                style="width: 100%; height: 100%; object-fit: cover; transition: transform 0.4s ease;"
                            >
                            <span class="card-tag">ICC Rule #<?= htmlspecialchars($rule['id']) ?></span>
                        </div>
                        <div class="card-body-custom" style="padding: 24px; display: flex; flex-direction: column; flex-grow: 1;">
                            <h3 style="margin: 0 0 10px; font-size: 1.35rem; color: var(--emerald); font-family: 'Outfit', sans-serif; font-weight: 700;">
                                <?= htmlspecialchars($rule['title']) ?>
                            </h3>
                            <p style="color: var(--text-muted); font-size: 0.95rem; line-height: 1.6; margin: 0; flex-grow: 1;">
                                <?= nl2br(htmlspecialchars($rule['description'])) ?>
                            </p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Ground Measurements & Creases Slider Section -->
    <section class="pitch-anatomy-container fade-in visible">
        <div style="text-align: center; max-width: 600px; margin: 0 auto 20px;">
            <span class="section-badge">Standard Dimensions</span>
            <h2 style="font-size: 1.8rem; margin: 0 0 8px;">Ground & Pitch Anatomy</h2>
            <p style="color: var(--text-muted); font-size: 0.95rem;">International Cricket Council (ICC) regulation pitch and crease markings.</p>
        </div>

        <?php if (empty($anatomyCards)): ?>
            <div class="premium-card" style="text-align: center; padding: 40px;">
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
    </section>
</div>

<script src="/criclearn/assets/js/slider.js?v=<?= time() ?>"></script>
<?php include '../includes/footer.php'; ?>
