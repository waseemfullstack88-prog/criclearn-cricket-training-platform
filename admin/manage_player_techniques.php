<?php
require '../includes/admin_auth_check.php';
require '../config/db.php';
require '../includes/functions.php';

$playerId = (int)($_GET['player_id'] ?? 0);
if ($playerId <= 0) {
    header('Location: manage_players.php');
    exit;
}

// Fetch player details
$stmt = $pdo->prepare("SELECT * FROM players WHERE id = ?");
$stmt->execute([$playerId]);
$player = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$player) {
    header('Location: manage_players.php');
    exit;
}

$uploadDir = '../assets/video/';
$webUploadDir = '/criclearn/assets/video/';

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$error = '';
$success = '';

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim($_POST['technique_name'] ?? '');
        $explanation = trim($_POST['explanation'] ?? '');
        $displayOrder = (int)($_POST['display_order'] ?? 0);
        $status = trim($_POST['status'] ?? 'Active');
        $videoUrl = '';

        if (empty($name) || empty($explanation)) {
            $error = 'Technique Name and Explanation are required fields.';
        } else {
            // Check file upload first
            if (isset($_FILES['video_file']) && $_FILES['video_file']['error'] === UPLOAD_ERR_OK) {
                $fileTmp = $_FILES['video_file']['tmp_name'];
                $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', basename($_FILES['video_file']['name']));
                $targetPath = $uploadDir . $fileName;

                $allowedExts = ['mp4', 'webm', 'ogg', 'mov'];
                $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

                if (in_array($ext, $allowedExts)) {
                    if (move_uploaded_file($fileTmp, $targetPath)) {
                        $videoUrl = $webUploadDir . $fileName;
                    } else {
                        $error = 'Failed to upload video to server.';
                    }
                } else {
                    $error = 'Invalid video file format. Allowed: MP4, WEBM, OGG, MOV.';
                }
            } elseif (!empty($_POST['youtube_url'])) {
                $videoUrl = trim($_POST['youtube_url']);
            }

            if (empty($error)) {
                $stmt = $pdo->prepare("INSERT INTO player_techniques (player_id, technique_name, explanation, video_url, display_order, status) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$playerId, $name, $explanation, $videoUrl, $displayOrder, $status]);
                header("Location: manage_player_techniques.php?player_id={$playerId}&success=added");
                exit;
            }
        }
    }

    if ($action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['technique_name'] ?? '');
        $explanation = trim($_POST['explanation'] ?? '');
        $displayOrder = (int)($_POST['display_order'] ?? 0);
        $status = trim($_POST['status'] ?? 'Active');

        if ($id <= 0 || empty($name) || empty($explanation)) {
            $error = 'Technique ID, Name, and Explanation are required.';
        } else {
            // Fetch existing record
            $stmt = $pdo->prepare("SELECT video_url FROM player_techniques WHERE id = ? AND player_id = ?");
            $stmt->execute([$id, $playerId]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                $videoUrl = $existing['video_url'];

                if (isset($_FILES['video_file']) && $_FILES['video_file']['error'] === UPLOAD_ERR_OK) {
                    $fileTmp = $_FILES['video_file']['tmp_name'];
                    $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', basename($_FILES['video_file']['name']));
                    $targetPath = $uploadDir . $fileName;

                    $allowedExts = ['mp4', 'webm', 'ogg', 'mov'];
                    $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

                    if (in_array($ext, $allowedExts)) {
                        if (move_uploaded_file($fileTmp, $targetPath)) {
                            $videoUrl = $webUploadDir . $fileName;
                        } else {
                            $error = 'Failed to upload new video.';
                        }
                    } else {
                        $error = 'Invalid video format.';
                    }
                } elseif (!empty($_POST['youtube_url'])) {
                    $videoUrl = trim($_POST['youtube_url']);
                }

                if (empty($error)) {
                    $stmt = $pdo->prepare("UPDATE player_techniques SET technique_name = ?, explanation = ?, video_url = ?, display_order = ?, status = ? WHERE id = ? AND player_id = ?");
                    $stmt->execute([$name, $explanation, $videoUrl, $displayOrder, $status, $id, $playerId]);
                    header("Location: manage_player_techniques.php?player_id={$playerId}&success=updated");
                    exit;
                }
            }
        }
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM player_techniques WHERE id = ? AND player_id = ?");
            $stmt->execute([$id, $playerId]);
            header("Location: manage_player_techniques.php?player_id={$playerId}&success=deleted");
            exit;
        }
    }
}

// Fetch all techniques for this player
$stmt = $pdo->prepare("SELECT * FROM player_techniques WHERE player_id = ? ORDER BY display_order ASC, id ASC");
$stmt->execute([$playerId]);
$techniques = $stmt->fetchAll(PDO::FETCH_ASSOC);

$messages = [
    'added' => 'Technique added successfully!',
    'updated' => 'Technique updated successfully!',
    'deleted' => 'Technique deleted successfully!'
];

$successMsg = $messages[$_GET['success'] ?? ''] ?? '';

$pageTitle = 'Manage Player Techniques';
include '../includes/admin_header.php';
?>

<main class="page-shell">
    <section class="page-intro" style="margin-bottom: 20px;">
        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 16px;">
            <div>
                <a href="manage_players.php" style="color: var(--emerald); text-decoration: none; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; margin-bottom: 8px;">
                    &larr; Back to Players List
                </a>
                <h1>Manage Techniques for <?= htmlspecialchars($player['player_name']) ?></h1>
                <p>Add, edit, or remove iconic techniques and signature shots for this player profile.</p>
            </div>
            <div style="background: rgba(4, 120, 87, 0.12); color: var(--emerald); padding: 8px 16px; border-radius: 999px; font-weight: 700; font-size: 0.9rem;">
                Total Techniques: <?= count($techniques) ?>
            </div>
        </div>
    </section>

    <?php if ($successMsg): ?>
        <p class="message success">✅ <?= htmlspecialchars($successMsg) ?></p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="message error">❌ <?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <!-- Add New Section -->
    <section class="content-section">
        <h2>➕ Add New Technique</h2>
        <form method="POST" action="manage_player_techniques.php?player_id=<?= $playerId ?>" enctype="multipart/form-data" class="admin-form">
            <input type="hidden" name="action" value="add">

            <div style="display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 18px; width: 100%;">
                <div class="form-group">
                    <label for="add-name">Technique / Shot Name *</label>
                    <input type="text" id="add-name" name="technique_name" placeholder="e.g. Cover Drive" required>
                </div>
                <div class="form-group">
                    <label for="add-status">Status</label>
                    <select id="add-status" name="status" required>
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="add-order">Display Order</label>
                    <input type="number" id="add-order" name="display_order" value="1" min="0" required>
                </div>
            </div>

            <div class="form-group">
                <label for="add-explanation">Explanation / Description *</label>
                <textarea id="add-explanation" name="explanation" rows="4" placeholder="Explain the execution, stance, and details of this technique..." required></textarea>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 18px; width: 100%;">
                <div class="form-group">
                    <label for="add-youtube">Paste YouTube URL</label>
                    <input type="url" id="add-youtube" name="youtube_url" placeholder="https://www.youtube.com/embed/...">
                </div>
                <div class="form-group">
                    <label for="add-video">Or Upload MP4 Video</label>
                    <input type="file" id="add-video" name="video_file" accept="video/*">
                </div>
            </div>

            <button type="submit" class="primary-button" style="margin-top: 10px;">Save & Publish Technique</button>
        </form>
    </section>

    <!-- Existing Techniques list -->
    <section class="content-section">
        <h2>📜 Existing Techniques (<?= count($techniques) ?>)</h2>

        <?php if (empty($techniques)): ?>
            <p style="color: var(--text-muted); font-style: italic;">No techniques currently loaded for this player. Add one above!</p>
        <?php else: ?>
            <div style="display: flex; flex-direction: column; gap: 24px; margin-top: 20px;">
                <?php foreach ($techniques as $tech): ?>
                    <div class="dashboard-card" style="display: grid; grid-template-columns: 3fr 2fr; gap: 24px; border-radius: 14px; background: var(--bg-white); padding: 24px; box-sizing: border-box; align-items: start;">
                        <!-- Edit Form -->
                        <div>
                            <form method="POST" action="manage_player_techniques.php?player_id=<?= $playerId ?>" enctype="multipart/form-data" class="admin-form" style="gap: 12px; padding: 0;">
                                <input type="hidden" name="action" value="edit">
                                <input type="hidden" name="id" value="<?= $tech['id'] ?>">

                                <div style="display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 12px;">
                                    <div class="form-group">
                                        <label>Technique Name</label>
                                        <input type="text" name="technique_name" value="<?= htmlspecialchars($tech['technique_name']) ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Status</label>
                                        <select name="status" required>
                                            <option value="Active" <?= $tech['status'] === 'Active' ? 'selected' : '' ?>>Active</option>
                                            <option value="Inactive" <?= $tech['status'] === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label>Display Order</label>
                                        <input type="number" name="display_order" value="<?= (int)$tech['display_order'] ?>" min="0" required>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label>Explanation</label>
                                    <textarea name="explanation" rows="3" required><?= htmlspecialchars($tech['explanation']) ?></textarea>
                                </div>

                                <div class="form-group">
                                    <label>Change Video Source (Pasted YouTube URL or file upload)</label>
                                    <input type="text" name="youtube_url" value="<?= htmlspecialchars(strpos($tech['video_url'], 'youtube.com') !== false || strpos($tech['video_url'], 'youtu.be') !== false ? $tech['video_url'] : '') ?>" placeholder="YouTube URL link..." style="margin-bottom: 8px;">
                                    <input type="file" name="video_file" accept="video/*">
                                </div>

                                <div style="display: flex; gap: 10px; margin-top: 10px;">
                                    <button type="submit" class="small-button" style="flex: 1;">Update Details</button>
                                </div>
                            </form>
                        </div>

                        <!-- Video Preview & Delete -->
                        <div style="display: flex; flex-direction: column; justify-content: space-between; height: 100%;">
                            <div>
                                <h4 style="margin: 0 0 10px; font-size: 1rem; color: var(--emerald);">Video Preview:</h4>
                                <div style="border-radius: 8px; overflow: hidden; background: #000; height: 180px; width: 100%; display: flex; align-items: center; justify-content: center; position: relative;">
                                    <?php if (empty($tech['video_url'])): ?>
                                        <span style="color: #6B7280; font-size: 0.85rem;">No Video Linked</span>
                                    <?php else: ?>
                                        <?php if (strpos($tech['video_url'], 'youtube.com') !== false || strpos($tech['video_url'], 'youtu.be') !== false): ?>
                                            <?php $embedUrl = get_youtube_embed_url($tech['video_url']); ?>
                                            <iframe width="100%" height="100%" src="<?= htmlspecialchars($embedUrl) ?>" frameborder="0" allowfullscreen style="border: 0;"></iframe>
                                        <?php else: ?>
                                            <video src="<?= htmlspecialchars($tech['video_url']) ?>" controls style="width: 100%; height: 100%; object-fit: cover;"></video>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($tech['video_url']) && strpos($tech['video_url'], 'youtube.com') === false && strpos($tech['video_url'], 'youtu.be') === false): ?>
                                    <span style="font-size: 0.8rem; color: var(--text-muted); display: block; margin-top: 4px; overflow-wrap: break-word;">Local File: <?= htmlspecialchars($tech['video_url']) ?></span>
                                <?php endif; ?>
                            </div>

                            <form method="POST" action="manage_player_techniques.php?player_id=<?= $playerId ?>" onsubmit="return confirm('Are you sure you want to delete this technique?');" style="margin-top: 20px; padding: 0;">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $tech['id'] ?>">
                                <button type="submit" class="danger-button" style="width: 100%;">Delete Technique</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php include '../includes/admin_footer.php'; ?>
