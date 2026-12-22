<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'My Bookmarks';
$userId = $_SESSION['user_id'];

// Fetch bookmarked videos
$stmtVid = $pdo->prepare("
    SELECT v.* 
    FROM bookmarks b 
    JOIN videos v ON b.item_id = v.id 
    WHERE b.user_id = ? AND b.item_type = 'video' 
    ORDER BY b.saved_at DESC
");
$stmtVid->execute([$userId]);
$bookmarkedVideos = $stmtVid->fetchAll(PDO::FETCH_ASSOC);

// Fetch bookmarked players
$stmtPlayers = $pdo->prepare("
    SELECT p.* 
    FROM bookmarks b 
    JOIN players p ON b.item_id = p.id 
    WHERE b.user_id = ? AND b.item_type = 'player' 
    ORDER BY b.saved_at DESC
");
$stmtPlayers->execute([$userId]);
$bookmarkedPlayers = $stmtPlayers->fetchAll(PDO::FETCH_ASSOC);

// Fetch watched video IDs for current user
$stmtWatched = $pdo->prepare("SELECT video_id FROM video_progress WHERE user_id = ?");
$stmtWatched->execute([$userId]);
$watchedVideoIds = $stmtWatched->fetchAll(PDO::FETCH_COLUMN);

// Fetch all bookmarked IDs for state
$stmtAllBookmarkedVideos = $pdo->prepare("SELECT item_id FROM bookmarks WHERE user_id = ? AND item_type = 'video'");
$stmtAllBookmarkedVideos->execute([$userId]);
$bookmarkedVideoIds = $stmtAllBookmarkedVideos->fetchAll(PDO::FETCH_COLUMN);

$stmtAllBookmarkedPlayers = $pdo->prepare("SELECT item_id FROM bookmarks WHERE user_id = ? AND item_type = 'player'");
$stmtAllBookmarkedPlayers->execute([$userId]);
$bookmarkedPlayerIds = $stmtAllBookmarkedPlayers->fetchAll(PDO::FETCH_COLUMN);

include '../includes/header.php';
?>

<div style="max-width: 1200px; margin: 0 auto; padding: 40px 20px;">
    <!-- Hero Banner -->
    <div class="student-hero-banner fade-in visible" style="margin-bottom: 40px;">
        <div class="student-hero-content">
            <div class="student-greeting">
                <span class="hero-badge" style="background: rgba(245, 158, 11, 0.2); border-color: rgba(245, 158, 11, 0.5); color: #D97706; margin-bottom: 12px;">
                    ⭐ Saved Library
                </span>
                <h1>My Bookmarks</h1>
                <p>Access all your saved video masterclasses and favorite player profiles in one place.</p>
            </div>
        </div>
    </div>

    <!-- Saved Videos Section -->
    <section style="margin-bottom: 60px;">
        <div class="section-header-custom" style="margin-top: 0; margin-bottom: 24px;">
            <span class="section-badge">Masterclasses</span>
            <h2>Saved Videos</h2>
            <p>Video tutorials and coaching clips you have bookmarked for practice.</p>
        </div>

        <?php if (empty($bookmarkedVideos)): ?>
            <div class="premium-card" style="text-align: center; padding: 40px; background: #FFFFFF; border-radius: 16px; border: 1px solid var(--border-color);">
                <p style="color: var(--text-muted); margin: 0 0 16px; font-size: 1rem;">You haven't bookmarked any videos yet.</p>
                <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;">
                    <a href="batting.php" class="nav-btn login-btn" style="text-decoration: none; padding: 8px 16px; font-size: 0.9rem;">Explore Batting</a>
                    <a href="bowling.php" class="nav-btn login-btn" style="text-decoration: none; padding: 8px 16px; font-size: 0.9rem;">Explore Bowling</a>
                    <a href="fielding.php" class="nav-btn login-btn" style="text-decoration: none; padding: 8px 16px; font-size: 0.9rem;">Explore Fielding</a>
                </div>
            </div>
        <?php else: ?>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 24px;">
                <?php foreach ($bookmarkedVideos as $row): ?>
                    <?php
                    $embedUrl = get_youtube_embed_url($row['youtube_url']);
                    if ($embedUrl === '') continue;
                    $isWatched = in_array($row['id'], $watchedVideoIds);
                    $isBookmarked = in_array($row['id'], $bookmarkedVideoIds);
                    ?>

                    <div id="video-card-<?= $row['id'] ?>" style="background: #FFFFFF; border-radius: 14px; overflow: hidden; border: 1px solid var(--border-color); box-shadow: 0 2px 10px rgba(0,0,0,0.04); display: flex; flex-direction: column;">
                        <iframe width="100%" height="200" src="<?= htmlspecialchars($embedUrl) ?>" frameborder="0" allowfullscreen loading="lazy" style="display: block;"></iframe>
                        <div style="padding: 16px; display: flex; flex-direction: column; flex-grow: 1; justify-content: space-between;">
                            <div>
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; margin-bottom: 6px;">
                                    <h4 style="margin: 0; font-size: 1.1rem; color: var(--emerald); font-family: 'Outfit', sans-serif;"><?= htmlspecialchars($row['title']) ?></h4>
                                    <button type="button" class="btn-toggle-bookmark" data-item-type="video" data-item-id="<?= $row['id'] ?>" data-card-id="video-card-<?= $row['id'] ?>" style="background: none; border: none; font-size: 1.4rem; cursor: pointer; color: <?= $isBookmarked ? '#F59E0B' : '#94A3B8' ?>; transition: transform 0.2s ease; padding: 0; line-height: 1;" title="<?= $isBookmarked ? 'Remove Bookmark' : 'Save Bookmark' ?>">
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
        <?php endif; ?>
    </section>

    <!-- Saved Players Section -->
    <section style="margin-bottom: 40px;">
        <div class="section-header-custom" style="margin-top: 0; margin-bottom: 24px;">
            <span class="section-badge">Pro Profiles</span>
            <h2>Saved Players</h2>
            <p>Famous cricket players you have saved for technique analysis.</p>
        </div>

        <?php if (empty($bookmarkedPlayers)): ?>
            <div class="premium-card" style="text-align: center; padding: 40px; background: #FFFFFF; border-radius: 16px; border: 1px solid var(--border-color);">
                <p style="color: var(--text-muted); margin: 0 0 16px; font-size: 1rem;">You haven't bookmarked any players yet.</p>
                <a href="players.php" class="nav-btn login-btn" style="text-decoration: none; padding: 8px 16px; font-size: 0.9rem;">View All Players</a>
            </div>
        <?php else: ?>
            <div style="display: flex; flex-direction: column; gap: 32px; max-width: 1000px; margin: 0 auto;">
                <?php foreach ($bookmarkedPlayers as $row): ?>
                    <?php
                    $isBookmarked = in_array($row['id'], $bookmarkedPlayerIds);
                    // Fetch techniques for player
                    $stmtTech = $pdo->prepare("SELECT * FROM player_techniques WHERE player_id = ? AND status = 'Active' ORDER BY display_order ASC, id ASC");
                    $stmtTech->execute([$row['id']]);
                    $techniques = $stmtTech->fetchAll(PDO::FETCH_ASSOC);
                    ?>

                    <article id="player-card-<?= $row['id'] ?>" class="premium-card" style="background: #FFFFFF; border-radius: 20px; border: 1px solid var(--border-color); box-shadow: 0 10px 30px rgba(0, 0, 0, 0.04); overflow: hidden; padding: 32px; text-align: left;">
                        <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 2px solid var(--border-color); padding-bottom: 16px; margin-bottom: 24px; flex-wrap: wrap; gap: 12px;">
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <h2 style="font-size: 1.8rem; color: var(--emerald); margin: 0; font-family: 'Outfit', sans-serif; font-weight: 800;">
                                    <?= htmlspecialchars($row['player_name']) ?>
                                </h2>
                                <button type="button" class="btn-toggle-bookmark" data-item-type="player" data-item-id="<?= $row['id'] ?>" data-card-id="player-card-<?= $row['id'] ?>" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: <?= $isBookmarked ? '#F59E0B' : '#94A3B8' ?>; transition: transform 0.2s ease; padding: 0; line-height: 1;" title="<?= $isBookmarked ? 'Remove Bookmark' : 'Save Bookmark' ?>">
                                    <?= $isBookmarked ? '★' : '☆' ?>
                                </button>
                            </div>
                            <?php if (!empty($row['country'])): ?>
                                <span style="background: rgba(212, 175, 55, 0.15); color: #B45309; border: 1px solid rgba(212, 175, 55, 0.3); font-weight: 700; font-size: 0.85rem; padding: 4px 12px; border-radius: 999px; font-family: sans-serif;">
                                    🌍 <?= htmlspecialchars($row['country']) ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($row['description'])): ?>
                            <p style="color: var(--text-muted); font-size: 1.05rem; line-height: 1.6; margin: 0 0 30px 0; font-style: italic;">
                                <?= htmlspecialchars($row['description']) ?>
                            </p>
                        <?php endif; ?>

                        <?php if (empty($techniques) && empty($row['signature_shot_youtube_url'])): ?>
                            <p style="color: var(--text-muted); font-style: italic; margin: 0;">No signature techniques currently published for this player.</p>
                        <?php else: ?>
                            <div style="display: flex; flex-direction: column; gap: 32px;">
                                <?php if (!empty($row['signature_shot_youtube_url'])): ?>
                                    <?php 
                                    $sigYoutube = strpos($row['signature_shot_youtube_url'], 'youtube.com') !== false || strpos($row['signature_shot_youtube_url'], 'youtu.be') !== false;
                                    $sigEmbed = $sigYoutube ? get_youtube_embed_url($row['signature_shot_youtube_url']) : $row['signature_shot_youtube_url'];
                                    ?>
                                    <div class="technique-block" style="border-bottom: 1px dashed var(--border-color); padding-bottom: 24px;">
                                        <div>
                                            <h3 style="font-size: 1.25rem; color: var(--emerald); font-family: 'Outfit', sans-serif; font-weight: 700; margin-top: 0; margin-bottom: 12px; display: flex; align-items: center; gap: 8px;">
                                                <span style="background: var(--gold); color: #fff; width: 28px; height: 28px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 0.9rem; font-family: sans-serif; font-weight: bold;">
                                                    ⭐
                                                </span>
                                                Signature Shot Highlight
                                            </h3>
                                            <p style="color: var(--text-muted); font-size: 0.98rem; line-height: 1.6; margin: 0;">
                                                Official signature stroke showcase video for <?= htmlspecialchars($row['player_name']) ?>.
                                            </p>
                                        </div>

                                        <div>
                                            <div style="border-radius: 12px; overflow: hidden; background: #000; box-shadow: 0 4px 15px rgba(0,0,0,0.15); width: 100%; aspect-ratio: 16/9; display: flex; align-items: center; justify-content: center;">
                                                <?php if ($sigYoutube): ?>
                                                    <iframe width="100%" height="100%" src="<?= htmlspecialchars($sigEmbed) ?>" frameborder="0" allowfullscreen style="border: 0;"></iframe>
                                                <?php else: ?>
                                                    <video src="<?= htmlspecialchars($sigEmbed) ?>" controls style="width: 100%; height: 100%; object-fit: cover;"></video>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <?php foreach ($techniques as $index => $tech): ?>
                                    <?php 
                                    $isYoutube = strpos($tech['video_url'], 'youtube.com') !== false || strpos($tech['video_url'], 'youtu.be') !== false;
                                    $embedUrl = $isYoutube ? get_youtube_embed_url($tech['video_url']) : '';
                                    ?>
                                    <div class="technique-block" style="<?= $index < count($techniques) - 1 ? 'border-bottom: 1px dashed var(--border-color);' : '' ?>">
                                        <div>
                                            <h3 style="font-size: 1.25rem; color: var(--emerald); font-family: 'Outfit', sans-serif; font-weight: 700; margin-top: 0; margin-bottom: 12px; display: flex; align-items: center; gap: 8px;">
                                                <span style="background: var(--emerald); color: #fff; width: 28px; height: 28px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 0.9rem; font-family: sans-serif; font-weight: bold;">
                                                    <?= chr(97 + $index) ?>
                                                </span>
                                                <?= htmlspecialchars($tech['technique_name']) ?>
                                            </h3>
                                            <p style="color: var(--text-muted); font-size: 0.98rem; line-height: 1.6; margin: 0;">
                                                <?= nl2br(htmlspecialchars($tech['explanation'])) ?>
                                            </p>
                                        </div>

                                        <div>
                                            <div style="border-radius: 12px; overflow: hidden; background: #000; box-shadow: 0 4px 15px rgba(0,0,0,0.15); width: 100%; aspect-ratio: 16/9; display: flex; align-items: center; justify-content: center;">
                                                <?php if (empty($tech['video_url'])): ?>
                                                    <span style="color: #9CA3AF; font-size: 0.9rem;">No Video Link</span>
                                                <?php else: ?>
                                                    <?php if ($isYoutube): ?>
                                                        <iframe width="100%" height="100%" src="<?= htmlspecialchars($embedUrl) ?>" frameborder="0" allowfullscreen style="border: 0;"></iframe>
                                                    <?php else: ?>
                                                        <video src="<?= htmlspecialchars($tech['video_url']) ?>" controls style="width: 100%; height: 100%; object-fit: cover;"></video>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Mark video as watched script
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
            const cardId = this.getAttribute('data-card-id');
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
                        if (cardId && document.getElementById(cardId)) {
                            document.getElementById(cardId).style.transition = 'opacity 0.3s ease';
                            document.getElementById(cardId).style.opacity = '0';
                            setTimeout(() => {
                                document.getElementById(cardId).remove();
                            }, 300);
                        }
                    }
                }
            })
            .catch(err => console.error(err));
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>
