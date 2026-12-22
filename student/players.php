<?php require '../includes/auth_check.php'; ?>
<?php
require '../config/db.php';
require '../includes/functions.php';

$pageTitle = 'Players';
$userId = $_SESSION['user_id'] ?? 0;

$stmt = $pdo->prepare("SELECT * FROM players WHERE status = 'Active' ORDER BY display_order ASC, player_name ASC");
$stmt->execute();
$players = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch bookmarked player IDs for current user
$stmtBookmarks = $pdo->prepare("SELECT item_id FROM bookmarks WHERE user_id = ? AND item_type = 'player'");
$stmtBookmarks->execute([$userId]);
$bookmarkedPlayerIds = $stmtBookmarks->fetchAll(PDO::FETCH_COLUMN);

include '../includes/header.php';
?>

<section class="page-shell content-page">
    <section class="page-intro">
        <h1>Famous Players & Techniques</h1>
        <p>Analyze how legendary modern cricketers execute their signature techniques and match-winning strokes.</p>
    </section>

    <div style="display: flex; flex-direction: column; gap: 32px; max-width: 1000px; margin: 0 auto; padding: 0 20px 40px 20px;">
        <?php foreach ($players as $row): ?>
            <?php
            $isBookmarked = in_array($row['id'], $bookmarkedPlayerIds);
            // Fetch techniques for this player ordered by display_order
            $stmtTech = $pdo->prepare("SELECT * FROM player_techniques WHERE player_id = ? AND status = 'Active' ORDER BY display_order ASC, id ASC");
            $stmtTech->execute([$row['id']]);
            $techniques = $stmtTech->fetchAll(PDO::FETCH_ASSOC);
            ?>
            <article id="player-<?= $row['id'] ?>" class="premium-card" style="background: #FFFFFF; border-radius: 20px; border: 1px solid var(--border-color); box-shadow: 0 10px 30px rgba(0, 0, 0, 0.04); overflow: hidden; padding: 32px; margin-bottom: 20px; text-align: left; scroll-margin-top: 100px;">
                <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 2px solid var(--border-color); padding-bottom: 16px; margin-bottom: 24px; flex-wrap: wrap; gap: 12px;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <h2 style="font-size: 1.8rem; color: var(--emerald); margin: 0; font-family: 'Outfit', sans-serif; font-weight: 800;">
                            <?= htmlspecialchars($row['player_name']) ?>
                        </h2>
                        <button type="button" class="btn-toggle-bookmark" data-item-type="player" data-item-id="<?= $row['id'] ?>" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: <?= $isBookmarked ? '#F59E0B' : '#94A3B8' ?>; transition: transform 0.2s ease; padding: 0; line-height: 1;" title="<?= $isBookmarked ? 'Remove Bookmark' : 'Save Bookmark' ?>">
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
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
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
