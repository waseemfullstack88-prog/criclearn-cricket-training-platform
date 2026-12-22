<?php
require '../includes/auth_check.php';
require '../config/db.php';
require '../includes/functions.php';

$pageTitle = 'Fielding Techniques & Drills';

// Fetch dynamic fielding techniques
$stmt = $pdo->query("SELECT * FROM fielding_techniques WHERE status = 'Active' ORDER BY display_order ASC, id ASC");
$techniques = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch fielding video masterclasses
$stmtVid = $pdo->prepare("SELECT * FROM videos WHERE (module_type = 'fielding' OR module_type = '') AND status = 'Active' ORDER BY display_order ASC, id DESC");
$stmtVid->execute();
$videos = $stmtVid->fetchAll(PDO::FETCH_ASSOC);

// Fetch watched video IDs for current user
$userId = $_SESSION['user_id'];
$stmtWatched = $pdo->prepare("SELECT video_id FROM video_progress WHERE user_id = ?");
$stmtWatched->execute([$userId]);
$watchedVideoIds = $stmtWatched->fetchAll(PDO::FETCH_COLUMN);

// Fetch bookmarked video IDs for current user
$stmtBookmarks = $pdo->prepare("SELECT item_id FROM bookmarks WHERE user_id = ? AND item_type = 'video'");
$stmtBookmarks->execute([$userId]);
$bookmarkedVideoIds = $stmtBookmarks->fetchAll(PDO::FETCH_COLUMN);

include '../includes/header.php';
?>

<div style="max-width: 1200px; margin: 0 auto; padding: 40px 20px;">
    <!-- Hero Banner -->
    <div class="student-hero-banner fade-in visible" style="margin-bottom: 40px;">
        <div class="student-hero-content">
            <div class="student-greeting">
                <span class="hero-badge" style="background: rgba(13, 148, 136, 0.2); border-color: rgba(13, 148, 136, 0.5); color: #0D9488; margin-bottom: 12px;">
                    🛡️ Masterclass Defense
                </span>
                <h1>Cricket Fielding Masterclass</h1>
                <p>Sharpen your catching reflex, sliding boundary cutoffs, rapid throws, and wicketkeeping technique.</p>
            </div>
        </div>
    </div>

    <!-- Quick Link: Interactive Fielding Positions Diagram Banner -->
    <div style="background: linear-gradient(135deg, #064E3B 0%, #047857 100%); border-radius: 16px; padding: 24px 30px; color: #FFFFFF; display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; box-shadow: 0 4px 18px rgba(6, 78, 59, 0.2);" class="fade-in visible">
        <div>
            <span style="background: rgba(255,255,255,0.2); padding: 4px 12px; border-radius: 12px; font-size: 0.78rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Interactive Feature</span>
            <h3 style="margin: 8px 0 4px; font-size: 1.35rem; font-family: 'Outfit', sans-serif; font-weight: 700; color: #FFFFFF;">Interactive Fielding Positions Diagram</h3>
            <p style="margin: 0; color: #D1FAE5; font-size: 0.95rem;">Explore all 12 fielding positions mapped visually on a 3D-styled cricket field diagram with role breakdowns.</p>
        </div>
        <div>
            <a href="fielding_positions.php" style="display: inline-block; padding: 12px 24px; background: #F59E0B; color: #FFFFFF; font-weight: 700; border-radius: 10px; text-decoration: none; white-space: nowrap; transition: transform 0.2s ease, background 0.2s ease;">
                Open Diagram &rarr;
            </a>
        </div>
    </div>

    <!-- Dynamic Fielding Techniques Cards -->
    <section style="margin-bottom: 60px;">
        <div class="section-header-custom" style="margin-top: 0;">
            <span class="section-badge">Skill Modules</span>
            <h2>Core Fielding Techniques</h2>
            <p>Step-by-step breakdowns of essential fielding maneuvers with visual guides.</p>
        </div>

        <?php if (empty($techniques)): ?>
            <div class="premium-card" style="text-align: center; padding: 40px;">
                <p style="color: var(--text-muted); margin: 0;">No fielding techniques available yet.</p>
            </div>
        <?php else: ?>
            <div class="cards-grid-custom fade-in visible" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 28px;">
                <?php foreach ($techniques as $tech): ?>
                    <article class="feature-image-card" style="display: flex; flex-direction: column; background: #FFFFFF; border-radius: 16px; overflow: hidden; border: 1px solid var(--border-color); box-shadow: 0 4px 18px rgba(0, 0, 0, 0.05); transition: transform 0.3s ease, box-shadow 0.3s ease;">
                        <div class="card-img-wrapper" style="height: 210px; position: relative; overflow: hidden; background: #F3F4F6;">
                            <img
                                src="<?= htmlspecialchars($tech['image_path'] ?: '/criclearn/assets/img/fielding_high_catch.png') ?>"
                                alt="<?= htmlspecialchars($tech['title']) ?>"
                                style="width: 100%; height: 100%; object-fit: cover; transition: transform 0.4s ease;"
                            >
                            <!-- Category Badge -->
                            <span style="position: absolute; top: 12px; left: 12px; background: rgba(6, 78, 59, 0.88); color: #FFFFFF; font-size: 0.75rem; font-weight: 700; padding: 4px 12px; border-radius: 20px; backdrop-filter: blur(4px);">
                                <?= htmlspecialchars($tech['category']) ?>
                            </span>

                            <!-- Difficulty Badge -->
                            <?php
                            $diffColor = '#059669'; // Beginner
                            if (strtolower($tech['difficulty_level']) === 'intermediate') $diffColor = '#D97706';
                            if (strtolower($tech['difficulty_level']) === 'advanced') $diffColor = '#DC2626';
                            ?>
                            <span style="position: absolute; top: 12px; right: 12px; background: rgba(255, 255, 255, 0.92); color: <?= $diffColor ?>; font-size: 0.75rem; font-weight: 700; padding: 4px 10px; border-radius: 20px; border: 1px solid <?= $diffColor ?>;">
                                ⚡ <?= htmlspecialchars($tech['difficulty_level']) ?>
                            </span>
                        </div>

                        <div class="card-body-custom" style="padding: 24px; display: flex; flex-direction: column; flex-grow: 1;">
                            <h3 style="margin: 0 0 10px; font-size: 1.35rem; color: var(--emerald); font-family: 'Outfit', sans-serif; font-weight: 700;">
                                <?= htmlspecialchars($tech['title']) ?>
                            </h3>
                            <p style="color: var(--text-muted); font-size: 0.95rem; line-height: 1.6; margin: 0; flex-grow: 1;">
                                <?= nl2br(htmlspecialchars($tech['description'])) ?>
                            </p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Fielding Video Tutorials Section -->
    <?php if (!empty($videos)): ?>
        <section class="pitch-anatomy-container fade-in visible" style="margin-bottom: 40px;">
            <div style="text-align: center; max-width: 600px; margin: 0 auto 30px;">
                <span class="section-badge">Video Masterclasses</span>
                <h2 style="font-size: 1.8rem; margin: 0 0 8px;">Fielding Video Tutorials</h2>
                <p style="color: var(--text-muted); font-size: 0.95rem;">Watch pro fielding coaching clips and practice drills.</p>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 24px;">
                <?php foreach ($videos as $row): ?>
                    <?php
                    // Determine embed URL based on video source
                    $embedUrl = '';
                    if ($row['google_drive_id']) {
                        $embedUrl = get_google_drive_embed_url($row['google_drive_id']);
                    } elseif ($row['youtube_url']) {
                        $embedUrl = get_youtube_embed_url($row['youtube_url']);
                    }
                    
                    if ($embedUrl === '') continue;
                    
                    $isWatched = in_array($row['id'], $watchedVideoIds);
                    $isBookmarked = in_array($row['id'], $bookmarkedVideoIds);
                    
                    // Determine thumbnail - use custom or create placeholder
                    $thumbnailUrl = $row['thumbnail_url'] ?? null;
                    if (!$thumbnailUrl) {
                        // Generate placeholder thumbnail with title
                        $thumbnailUrl = 'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" width="300" height="200" viewBox="0 0 300 200"><rect fill="#0D9488" width="300" height="200"/><circle cx="150" cy="100" r="30" fill="#FFFFFF" opacity="0.9"/><polygon points="140,85 140,115 170,100" fill="#0D9488"/><text x="150" y="160" font-family="Arial" font-size="14" fill="#FFFFFF" text-anchor="middle" dominant-baseline="middle">Video Tutorial</text></svg>');
                    }
                    ?>

                    <div style="background: #FFFFFF; border-radius: 14px; overflow: hidden; border: 1px solid var(--border-color); box-shadow: 0 2px 10px rgba(0,0,0,0.04); display: flex; flex-direction: column;">
                        <div style="position: relative; width: 100%; height: 200px; overflow: hidden; background: #F3F4F6;">
                            <img src="<?= htmlspecialchars($thumbnailUrl) ?>" alt="<?= htmlspecialchars($row['title']) ?>" style="width: 100%; height: 100%; object-fit: cover;">
                            <button type="button" class="btn-play-video" data-embed-url="<?= htmlspecialchars($embedUrl) ?>" data-video-id="<?= $row['id'] ?>" style="position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; background: rgba(0, 0, 0, 0.3); border: none; cursor: pointer; transition: background 0.2s ease;" onmouseover="this.style.background='rgba(0, 0, 0, 0.5)'" onmouseout="this.style.background='rgba(0, 0, 0, 0.3)'">
                                <span style="width: 60px; height: 60px; background: #FFFFFF; border-radius: 50%; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 12px rgba(0,0,0,0.2);">
                                    <svg style="width: 24px; height: 24px; fill: #0D9488; margin-left: 4px;" viewBox="0 0 24 24"><polygon points="5 3 19 12 5 21"/></svg>
                                </span>
                            </button>
                        </div>
                        <div id="video-embed-<?= $row['id'] ?>" style="display: none;"></div>
                        <div style="padding: 16px; display: flex; flex-direction: column; flex-grow: 1; justify-content: space-between;">
                            <div>
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; margin-bottom: 6px;">
                                    <h4 style="margin: 0; font-size: 1.1rem; color: var(--emerald); font-family: 'Outfit', sans-serif;"><?= htmlspecialchars($row['title']) ?></h4>
                                    <button type="button" class="btn-toggle-bookmark" data-item-type="video" data-item-id="<?= $row['id'] ?>" style="background: none; border: none; font-size: 1.4rem; cursor: pointer; color: <?= $isBookmarked ? '#F59E0B' : '#94A3B8' ?>; transition: transform 0.2s ease; padding: 0; line-height: 1;" title="<?= $isBookmarked ? 'Remove Bookmark' : 'Save Bookmark' ?>">
                                        <?= $isBookmarked ? '★' : '☆' ?>
                                    </button>
                                </div>
                                <p style="margin: 0 0 14px; font-size: 0.88rem; color: var(--text-muted); line-height: 1.4;"><?= htmlspecialchars($row['description'] ?? '') ?></p>
                            </div>
                            <div class="watch-status-container" id="watch-container-<?= $row['id'] ?>">
                                <?php if ($isWatched): ?>
                                    <span class="watched-badge" style="display: inline-flex; align-items: center; gap: 4px; padding: 6px 14px; background: #ECFDF5; color: #059669; border: 1px solid #A7F3D0; border-radius: 8px; font-size: 0.85rem; font-weight: 600;">✓ Watched</span>
                                <?php else: ?>
                                    <button type="button" class="btn-mark-watched" data-video-id="<?= $row['id'] ?>" style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; background: #064E3B; color: #FFFFFF; border: none; border-radius: 8px; font-size: 0.85rem; font-weight: 600; cursor: pointer; transition: background 0.2s ease;">
                                        Mark as Watched
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Play video button script
    document.querySelectorAll('.btn-play-video').forEach(function(button) {
        button.addEventListener('click', function() {
            const embedUrl = this.getAttribute('data-embed-url');
            const videoId = this.getAttribute('data-video-id');
            const container = document.getElementById('video-embed-' + videoId);
            
            // Replace with iframe
            container.innerHTML = '<iframe width="100%" height="400" src="' + embedUrl + '" frameborder="0" allowfullscreen loading="lazy" style="display: block; margin-top: -200px;"></iframe>';
            container.style.display = 'block';
            container.scrollIntoView({ behavior: 'smooth', block: 'center' });
            
            // Mark as watched after 5 seconds
            setTimeout(() => {
                fetch('mark_watched.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'video_id=' + encodeURIComponent(videoId)
                })
                .catch(err => console.error(err));
            }, 5000);
        });
    });

    // Mark video as watched script (for legacy direct play)
    document.querySelectorAll('.btn-mark-watched').forEach(function(button) {
        button.addEventListener('click', function() {
            const videoId = this.getAttribute('data-video-id');
            const container = document.getElementById('watch-container-' + videoId);
            this.disabled = true;
            this.textContent = 'Saving...';

            fetch('mark_watched.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'video_id=' + encodeURIComponent(videoId)
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    container.innerHTML = '<span class="watched-badge" style="display: inline-flex; align-items: center; gap: 4px; padding: 6px 14px; background: #ECFDF5; color: #059669; border: 1px solid #A7F3D0; border-radius: 8px; font-size: 0.85rem; font-weight: 600;">✓ Watched</span>';
                } else {
                    this.disabled = false;
                    this.textContent = 'Mark as Watched';
                    alert('Error marking video as watched.');
                }
            })
            .catch(() => {
                this.disabled = false;
                this.textContent = 'Mark as Watched';
            });
        });
    });

    // Bookmark toggle script
    document.querySelectorAll('.btn-toggle-bookmark').forEach(function(button) {
        button.addEventListener('click', function() {
            const itemType = this.getAttribute('data-item-type');
            const itemId = this.getAttribute('data-item-id');
            const btn = this;

            fetch('toggle_bookmark.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'item_type=' + encodeURIComponent(itemType) + '&item_id=' + encodeURIComponent(itemId)
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    if (data.bookmarked) {
                        btn.textContent = '★';
                        btn.style.color = '#F59E0B';
                        btn.title = 'Remove Bookmark';
                    } else {
                        btn.textContent = '☆';
                        btn.style.color = '#94A3B8';
                        btn.title = 'Save Bookmark';
                    }
                }
            })
            .catch(err => console.error(err));
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>
