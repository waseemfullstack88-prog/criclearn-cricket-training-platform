<?php
require '../includes/admin_auth_check.php';
require '../config/db.php';

$uploadDir = '../assets/img/fielding/';
$webUploadDir = '/criclearn/assets/img/fielding/';

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$error = '';
$success = '';

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $title = trim($_POST['title'] ?? '');
        $category = trim($_POST['category'] ?? 'Ground Fielding');
        $difficulty = trim($_POST['difficulty_level'] ?? 'Beginner');
        $description = trim($_POST['description'] ?? '');
        $status = trim($_POST['status'] ?? 'Active');
        $displayOrder = (int)($_POST['display_order'] ?? 0);
        $imagePath = '';

        if (empty($title) || empty($description)) {
            $error = 'Title and Description are required.';
        } else {
            // Image Upload Handling
            if (isset($_FILES['technique_image']) && $_FILES['technique_image']['error'] === UPLOAD_ERR_OK) {
                $fileTmp = $_FILES['technique_image']['tmp_name'];
                $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', basename($_FILES['technique_image']['name']));
                $targetPath = $uploadDir . $fileName;

                $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
                $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

                if (in_array($ext, $allowedExts)) {
                    if (move_uploaded_file($fileTmp, $targetPath)) {
                        $imagePath = $webUploadDir . $fileName;
                    } else {
                        $error = 'Failed to upload image file to server.';
                    }
                } else {
                    $error = 'Invalid image format. Allowed: JPG, PNG, WEBP, GIF.';
                }
            } elseif (!empty($_POST['image_url'])) {
                $imagePath = trim($_POST['image_url']);
            } else {
                $imagePath = '/criclearn/assets/img/fielding_preview.png';
            }

            if (empty($error)) {
                $stmt = $pdo->prepare("INSERT INTO fielding_techniques (title, category, difficulty_level, description, image_path, status, display_order) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$title, $category, $difficulty, $description, $imagePath, $status, $displayOrder]);
                header('Location: manage_fielding.php?success=added');
                exit;
            }
        }
    }

    if ($action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $category = trim($_POST['category'] ?? 'Ground Fielding');
        $difficulty = trim($_POST['difficulty_level'] ?? 'Beginner');
        $description = trim($_POST['description'] ?? '');
        $status = trim($_POST['status'] ?? 'Active');
        $displayOrder = (int)($_POST['display_order'] ?? 0);

        if ($id <= 0 || empty($title) || empty($description)) {
            $error = 'Technique ID, Title, and Description are required.';
        } else {
            // Fetch existing
            $stmt = $pdo->prepare("SELECT image_path FROM fielding_techniques WHERE id = ?");
            $stmt->execute([$id]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                $imagePath = $existing['image_path'];

                if (isset($_FILES['technique_image']) && $_FILES['technique_image']['error'] === UPLOAD_ERR_OK) {
                    $fileTmp = $_FILES['technique_image']['tmp_name'];
                    $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', basename($_FILES['technique_image']['name']));
                    $targetPath = $uploadDir . $fileName;

                    $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
                    $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

                    if (in_array($ext, $allowedExts)) {
                        if (move_uploaded_file($fileTmp, $targetPath)) {
                            $imagePath = $webUploadDir . $fileName;
                        } else {
                            $error = 'Failed to upload new image file.';
                        }
                    } else {
                        $error = 'Invalid image format.';
                    }
                } elseif (!empty($_POST['image_url'])) {
                    $imagePath = trim($_POST['image_url']);
                }

                if (empty($error)) {
                    $stmt = $pdo->prepare("UPDATE fielding_techniques SET title = ?, category = ?, difficulty_level = ?, description = ?, image_path = ?, status = ?, display_order = ? WHERE id = ?");
                    $stmt->execute([$title, $category, $difficulty, $description, $imagePath, $status, $displayOrder, $id]);
                    header('Location: manage_fielding.php?success=updated');
                    exit;
                }
            }
        }
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM fielding_techniques WHERE id = ?");
            $stmt->execute([$id]);
            header('Location: manage_fielding.php?success=deleted');
            exit;
        }
    }
}

// Fetch all fielding techniques
$stmt = $pdo->query("SELECT * FROM fielding_techniques ORDER BY display_order ASC, id DESC");
$techniques = $stmt->fetchAll(PDO::FETCH_ASSOC);

$messages = [
    'added' => 'Fielding technique added successfully!',
    'updated' => 'Fielding technique updated successfully!',
    'deleted' => 'Fielding technique deleted successfully!'
];

$successMsg = $messages[$_GET['success'] ?? ''] ?? '';

$pageTitle = 'Manage Fielding Techniques';
include '../includes/admin_header.php';
?>

<main class="page-shell">
    <section class="page-intro">
        <h1>Manage Fielding Masterclasses</h1>
        <p>Add, edit, upload images, or delete fielding techniques displayed to students.</p>
    </section>

    <?php if ($successMsg): ?>
        <p class="message success">✅ <?= htmlspecialchars($successMsg) ?></p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="message error">❌ <?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <!-- Add New Technique Form -->
    <section class="content-section">
        <h2>➕ Add New Fielding Technique</h2>
        <form method="POST" action="manage_fielding.php" enctype="multipart/form-data" class="admin-form">
            <input type="hidden" name="action" value="add">

            <div class="form-grid-2col" style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label for="add-title">Technique Title *</label>
                    <input type="text" id="add-title" name="title" placeholder="e.g. High Cup Catching" required>
                </div>

                <div class="form-group">
                    <label for="add-category">Category</label>
                    <select id="add-category" name="category" class="form-control">
                        <option value="Catching">Catching</option>
                        <option value="Ground Fielding">Ground Fielding</option>
                        <option value="Throwing">Throwing</option>
                        <option value="Wicketkeeping">Wicketkeeping</option>
                        <option value="Slip Fielding">Slip Fielding</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="add-difficulty">Difficulty Level</label>
                <select id="add-difficulty" name="difficulty_level" class="form-control">
                    <option value="Beginner">Beginner</option>
                    <option value="Intermediate">Intermediate</option>
                    <option value="Advanced">Advanced</option>
                </select>
            </div>

            <div class="form-group">
                <label for="add-desc">Technique Description *</label>
                <textarea id="add-desc" name="description" rows="4" placeholder="Explain proper hand position, body balance, and drills..." required></textarea>
            </div>

            <div class="form-group">
                <label for="add-image">Technique Image File (Upload)</label>
                <input type="file" id="add-image" name="technique_image" accept="image/*" onchange="previewImage(this, 'add-f-preview')">
                <div id="add-f-preview-wrap" style="margin-top: 10px; display: none;">
                    <span style="font-size:0.85rem; color:var(--text-muted); display:block; margin-bottom:4px;">Image Preview:</span>
                    <img id="add-f-preview" src="" alt="Preview" style="max-height: 140px; border-radius: 8px; border: 1px solid var(--border-color); object-fit: cover;">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; width: 100%;">
                <div class="form-group">
                    <label for="add-status">Status</label>
                    <select id="add-status" name="status" required>
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="add-order">Display Order</label>
                    <input type="number" id="add-order" name="display_order" value="0" min="0" required>
                </div>
            </div>

            <div class="form-group">
                <label for="add-url">Or Image URL (Fallback)</label>
                <input type="text" id="add-url" name="image_url" placeholder="/criclearn/assets/img/fielding_preview.png">
            </div>

            <button type="submit" class="primary-button">Save & Publish Technique</button>
        </form>
    </section>

    <!-- Existing Techniques Cards -->
    <section class="content-section">
        <h2>🛡️ Existing Fielding Techniques (<?= count($techniques) ?>)</h2>

        <?php if (empty($techniques)): ?>
            <p>No fielding techniques added yet.</p>
        <?php else: ?>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 24px; margin-top: 20px;">
                <?php foreach ($techniques as $tech): ?>
                    <div class="dashboard-card" style="display: flex; flex-direction: column; justify-content: space-between; border-radius: 14px; overflow: hidden; background: var(--bg-white);">
                        <div>
                            <div style="height: 180px; width: 100%; overflow: hidden; position: relative; border-radius: 10px; margin-bottom: 14px;">
                                <img src="<?= htmlspecialchars($tech['image_path'] ?: '/criclearn/assets/img/fielding_preview.png') ?>" alt="<?= htmlspecialchars($tech['title']) ?>" style="width:100%; height:100%; object-fit: cover;">
                                <span style="position: absolute; top: 10px; left: 10px; background: rgba(6,78,59,0.85); color: #fff; font-size: 0.75rem; padding: 4px 10px; border-radius: 20px; font-weight: 700; backdrop-filter: blur(4px);">
                                    <?= htmlspecialchars($tech['category']) ?>
                                </span>
                            </div>

                            <form method="POST" action="manage_fielding.php" enctype="multipart/form-data" class="admin-form" style="gap: 12px;">
                                <input type="hidden" name="action" value="edit">
                                <input type="hidden" name="id" value="<?= $tech['id'] ?>">

                                <div class="form-group">
                                    <label>Title</label>
                                    <input type="text" name="title" value="<?= htmlspecialchars($tech['title']) ?>" required>
                                </div>

                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                                    <div class="form-group">
                                        <label>Category</label>
                                        <select name="category" class="form-control">
                                            <option value="Catching" <?= $tech['category'] === 'Catching' ? 'selected' : '' ?>>Catching</option>
                                            <option value="Ground Fielding" <?= $tech['category'] === 'Ground Fielding' ? 'selected' : '' ?>>Ground Fielding</option>
                                            <option value="Throwing" <?= $tech['category'] === 'Throwing' ? 'selected' : '' ?>>Throwing</option>
                                            <option value="Wicketkeeping" <?= $tech['category'] === 'Wicketkeeping' ? 'selected' : '' ?>>Wicketkeeping</option>
                                            <option value="Slip Fielding" <?= $tech['category'] === 'Slip Fielding' ? 'selected' : '' ?>>Slip Fielding</option>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label>Difficulty</label>
                                        <select name="difficulty_level" class="form-control">
                                            <option value="Beginner" <?= $tech['difficulty_level'] === 'Beginner' ? 'selected' : '' ?>>Beginner</option>
                                            <option value="Intermediate" <?= $tech['difficulty_level'] === 'Intermediate' ? 'selected' : '' ?>>Intermediate</option>
                                            <option value="Advanced" <?= $tech['difficulty_level'] === 'Advanced' ? 'selected' : '' ?>>Advanced</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label>Description</label>
                                    <textarea name="description" rows="3" required><?= htmlspecialchars($tech['description']) ?></textarea>
                                </div>

                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 8px;">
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
                                    <label>Change Image (Optional)</label>
                                    <input type="file" name="technique_image" accept="image/*" onchange="previewImage(this, 'edit-f-preview-<?= $tech['id'] ?>')">
                                    <div style="margin-top: 6px;">
                                        <img id="edit-f-preview-<?= $tech['id'] ?>" src="<?= htmlspecialchars($tech['image_path']) ?>" style="max-height: 80px; border-radius: 6px; display: block;">
                                    </div>
                                </div>

                                <button type="submit" class="small-button" style="width: 100%; margin-top: 6px;">Update Technique</button>
                            </form>
                        </div>

                        <form method="POST" action="manage_fielding.php" onsubmit="return confirm('Are you sure you want to delete this technique?');" style="margin-top: 14px;">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $tech['id'] ?>">
                            <button type="submit" class="danger-button" style="width: 100%;">Delete Technique</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</main>

<script>
function previewImage(input, previewId) {
    const preview = document.getElementById(previewId);
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
            const wrap = document.getElementById(previewId + '-wrap');
            if (wrap) wrap.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php include '../includes/admin_footer.php'; ?>
