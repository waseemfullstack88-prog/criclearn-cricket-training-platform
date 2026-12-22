<?php require '../includes/admin_auth_check.php'; ?>
<?php
require '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $playerName = trim($_POST['player_name'] ?? '');
        $country = trim($_POST['country'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $videoUrl = trim($_POST['signature_shot_youtube_url'] ?? '');
        $status = trim($_POST['status'] ?? 'Active');
        $displayOrder = (int)($_POST['display_order'] ?? 0);

        if ($playerName !== '') {
            $stmt = $pdo->prepare(
                'INSERT INTO players (player_name, country, description, signature_shot_youtube_url, status, display_order) VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$playerName, $country, $description, $videoUrl, $status, $displayOrder]);

            header('Location: manage_players.php?success=added');
            exit;
        }
    }

    if ($action === 'edit') {
        $id = (int) ($_POST['id'] ?? 0);
        $playerName = trim($_POST['player_name'] ?? '');
        $country = trim($_POST['country'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $videoUrl = trim($_POST['signature_shot_youtube_url'] ?? '');
        $status = trim($_POST['status'] ?? 'Active');
        $displayOrder = (int)($_POST['display_order'] ?? 0);

        if ($id > 0 && $playerName !== '') {
            $stmt = $pdo->prepare(
                'UPDATE players SET player_name = ?, country = ?, description = ?, signature_shot_youtube_url = ?, status = ?, display_order = ? WHERE id = ?'
            );
            $stmt->execute([$playerName, $country, $description, $videoUrl, $status, $displayOrder, $id]);

            header('Location: manage_players.php?success=edited');
            exit;
        }
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);

        if ($id > 0) {
            $stmt = $pdo->prepare('DELETE FROM players WHERE id = ?');
            $stmt->execute([$id]);

            header('Location: manage_players.php?success=deleted');
            exit;
        }
    }

    header('Location: manage_players.php?success=invalid');
    exit;
}

$stmt = $pdo->prepare('SELECT p.*, (SELECT COUNT(*) FROM player_techniques WHERE player_id = p.id) as technique_count FROM players p ORDER BY p.display_order ASC, p.player_name ASC');
$stmt->execute();
$players = $stmt->fetchAll(PDO::FETCH_ASSOC);

$successMessages = [
    'added' => '✓ Player profile created successfully.',
    'edited' => '✓ Player profile updated successfully.',
    'deleted' => '✓ Player profile deleted successfully.',
    'invalid' => '⚠️ Please check the form fields and try again.',
];
$success = $_GET['success'] ?? '';
?>
<?php
$pageTitle = 'Manage Players';
include '../includes/admin_header.php';
?>
    <main class="page-shell content-page">
        <section class="page-intro">
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 16px;">
                <div>
                    <h1>Manage Famous Players & Videos</h1>
                    <p>Add, edit, or remove legendary player profiles, signature shot videos, and technique tutorials.</p>
                </div>
                <div style="background: rgba(245, 158, 11, 0.15); border: 1px solid rgba(245, 158, 11, 0.4); color: #F59E0B; padding: 8px 16px; border-radius: 999px; font-weight: 700; font-size: 0.9rem;">
                    Total Players: <?php echo count($players); ?>
                </div>
            </div>
        </section>

        <?php if (isset($successMessages[$success])): ?>
            <div class="message <?php echo $success === 'invalid' ? 'error' : 'success'; ?>">
                <?php echo htmlspecialchars($successMessages[$success]); ?>
            </div>
        <?php endif; ?>

        <!-- Section 1: Existing Players List -->
        <section class="content-section">
            <h2><span>⭐</span> Existing Player Profiles</h2>

            <?php if (count($players) === 0): ?>
                <p style="color: var(--text-muted); font-style: italic;">No player profiles found. Add your first player using the form below.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="results-table admin-table">
                        <thead>
                            <tr>
                                <th style="width: 60px;">ID</th>
                                <th>Player Details & Video Highlights</th>
                                <th style="width: 120px; text-align: center;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($players as $player): ?>
                                <tr>
                                    <td>
                                        <span style="font-weight: 700; color: var(--accent-gold); font-size: 0.9rem;">
                                            #<?php echo htmlspecialchars($player['id']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <form method="POST" action="manage_players.php" class="table-edit-form">
                                            <input type="hidden" name="action" value="edit">
                                            <input type="hidden" name="id" value="<?php echo htmlspecialchars($player['id']); ?>">

                                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                                                <label>
                                                    Player Name
                                                    <input type="text" name="player_name" value="<?php echo htmlspecialchars($player['player_name']); ?>" required>
                                                </label>

                                                <label>
                                                    Country
                                                    <input type="text" name="country" value="<?php echo htmlspecialchars($player['country'] ?? ''); ?>" placeholder="e.g. Pakistan">
                                                </label>
                                            </div>

                                            <label class="full-width">
                                                Player Bio & Highlights
                                                <textarea name="description" rows="2"><?php echo htmlspecialchars($player['description'] ?? ''); ?></textarea>
                                            </label>

                                            <label class="full-width">
                                                Signature Shot Video URL (YouTube Embed Link)
                                                <input type="url" name="signature_shot_youtube_url" value="<?php echo htmlspecialchars($player['signature_shot_youtube_url'] ?? ''); ?>" placeholder="https://www.youtube.com/embed/VIDEO_ID">
                                            </label>

                                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 8px;">
                                                <label style="margin:0;">
                                                    Status
                                                    <select name="status" required>
                                                        <option value="Active" <?= $player['status'] === 'Active' ? 'selected' : '' ?>>Active</option>
                                                        <option value="Inactive" <?= $player['status'] === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                                                    </select>
                                                </label>
                                                <label style="margin:0;">
                                                    Display Order
                                                    <input type="number" name="display_order" value="<?= (int)$player['display_order'] ?>" min="0" required>
                                                </label>
                                            </div>

                                            <div class="form-actions" style="display: flex; gap: 12px; align-items: center; margin-top: 12px; flex-wrap: wrap;">
                                                <button type="submit" class="small-button">Save Changes</button>
                                                <a href="manage_player_techniques.php?player_id=<?php echo $player['id']; ?>" class="small-button" style="background: var(--emerald); color: white; text-decoration: none; border-color: var(--emerald); display: inline-flex; align-items: center; justify-content: center;">
                                                    🎥 Manage Technique Videos (<?php echo htmlspecialchars($player['technique_count']); ?>)
                                                </a>
                                            </div>
                                        </form>
                                    </td>
                                    <td style="text-align: center; vertical-align: middle;">
                                        <form method="POST" action="manage_players.php" onsubmit="return confirm('Are you sure you want to delete this player profile?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo htmlspecialchars($player['id']); ?>">
                                            <button type="submit" class="danger-button">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <!-- Section 2: Add New Player Form -->
        <section class="content-section">
            <h2><span>➕</span> Add New Player Profile & Video</h2>
            <form method="POST" action="manage_players.php" class="admin-form" style="max-width: 800px;">
                <input type="hidden" name="action" value="add">

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 18px;">
                    <label for="player_name">
                        Player Name *
                        <input type="text" id="player_name" name="player_name" placeholder="e.g. Babar Azam" required>
                    </label>

                    <label for="country">
                        Country
                        <input type="text" id="country" name="country" placeholder="e.g. Pakistan">
                    </label>
                </div>

                <label for="player_description">
                    Player Description & Profile Highlights
                    <textarea id="player_description" name="description" rows="3" placeholder="Brief overview of player achievements, batting/bowling style, and signature shot..."></textarea>
                </label>

                <label for="signature_shot_youtube_url">
                    Signature Shot Video URL (YouTube Embed Link)
                    <input type="url" id="signature_shot_youtube_url" name="signature_shot_youtube_url" placeholder="https://www.youtube.com/embed/Kwu1yIC-ssg">
                </label>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 18px; margin-bottom: 18px;">
                    <label for="add-status">
                        Status
                        <select id="add-status" name="status" required>
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </label>
                    <label for="add-order">
                        Display Order
                        <input type="number" id="add-order" name="display_order" value="0" min="0" required>
                    </label>
                </div>

                <div>
                    <button type="submit" class="primary-button">Add Player Profile & Video &rarr;</button>
                </div>
            </form>
        </section>
    </main>
<?php include '../includes/admin_footer.php'; ?>
